<?php

declare(strict_types=1);

namespace App\Exports\Runs\Kinds;

use App\Exports\Runs\ExportKind;
use App\Models\Attachment;
use App\Models\ExportRun;
use App\Models\User;
use App\Services\Attachments\AttachmentArchiveBuilder;

/**
 * "Scarica tutti" of the documents of an owner as one zip (spec 0393, 0465): state = `ids`, the attachments the
 * start endpoint authorized, newest first. The unit is the file, not the row.
 */
final class AttachmentsArchiveExport implements ExportKind
{
    public function __construct(private readonly AttachmentArchiveBuilder $builder) {}

    public function estimate(ExportRun $run, User $actor): ?int
    {
        return count($run->state['ids']);
    }

    public function syncLimit(): int
    {
        return (int) config('exports.sync_max_files');
    }

    public function write(ExportRun $run, User $actor, string $path): int
    {
        $ids = array_map(intval(...), $run->state['ids']);
        $position = array_flip($ids);
        $attachments = Attachment::query()->whereIn('id', $ids)->get()
            ->sortBy(static fn (Attachment $attachment): int => $position[$attachment->id])
            ->values();

        $this->builder->build($attachments, $path);

        return $attachments->count();
    }
}
