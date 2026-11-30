<?php

declare(strict_types=1);

namespace App\Services\DocumentRequests;

use App\Models\DocumentRequest;
use App\Services\FilePreview\FilePreviewBuilder;

/**
 * Preview of an uploaded file of a document request (spec 0437): the file must be in the snapshot, its bytes come
 * from DocumentiOk through the same channel as the download.
 */
class DocumentRequestFilePreview
{
    public function __construct(
        private readonly DocumentRequestFileDownloader $downloader,
        private readonly FilePreviewBuilder $builder,
    ) {}

    /**
     * @return array<string, mixed>
     *
     * @throws DocumentDownloadException
     */
    public function handle(DocumentRequest $request, int $documentId): array
    {
        $document = $this->downloader->findDocument($request, $documentId);

        return $this->builder->build(
            is_string($document['mime_type'] ?? null) ? $document['mime_type'] : null,
            fn (int $maxBytes): ?string => $this->downloader->contents($request, $documentId, $maxBytes),
        );
    }
}
