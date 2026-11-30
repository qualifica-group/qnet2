<?php

declare(strict_types=1);

namespace App\Services\Attachments;

use App\Models\Attachment;
use App\Services\FilePreview\FilePreviewBuilder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Preview of an attachment (spec 0437): the bytes come from its disk, or from the legacy QNet for a migrated link.
 */
class AttachmentPreview
{
    public function __construct(
        private readonly FilePreviewBuilder $builder,
        private readonly LegacyAttachmentFetcher $legacyFetcher,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(Attachment $attachment): array
    {
        return $this->builder->build($attachment->mime_type, fn (int $maxBytes): ?string => $this->contents($attachment, $maxBytes));
    }

    private function contents(Attachment $attachment, int $maxBytes): ?string
    {
        if ($attachment->isLegacyLink()) {
            try {
                return $this->legacyFetcher->contents($attachment, $maxBytes);
            } catch (ValidationException) {
                // The legacy fetcher refuses a file over the limit with a 422: here it only means "too large".
                return null;
            }
        }

        $disk = Storage::disk($attachment->disk);
        if (! $disk->exists($attachment->path)) {
            abort(404, 'The requested file no longer exists.');
        }

        return $disk->size($attachment->path) > $maxBytes ? null : (string) $disk->get($attachment->path);
    }
}
