<?php

declare(strict_types=1);

namespace App\Services\FilePreview;

use App\Enums\DocumentPreviewKind;
use Closure;

/**
 * Preview of a file in the browser (spec 0437), built as the DocumentiOk backoffice does, for attachments and for
 * the files of the document requests:
 * - PDF and browser images: the kind only, the browser shows the bytes the caller already serves;
 * - HEIC/HEIF: converted to JPEG and returned as a data URL;
 * - Word, OpenDocument, plain text: the extracted text, cut at `documents.preview.max_text_chars`;
 * - Excel, OpenDocument spreadsheet, CSV: the cells of the first sheets;
 * - anything else, a file too large or one that cannot be read: "none" with the reason.
 * Writes nothing and never logs the content.
 */
class FilePreviewBuilder
{
    public function __construct(
        private readonly DocumentTextExtractor $textExtractor,
        private readonly SpreadsheetPreviewReader $spreadsheetReader,
        private readonly HeicConverter $heicConverter,
    ) {}

    /**
     * @param  Closure(int): (string|null)  $bytes  reads the file up to the given size; null when it is larger
     * @return array<string, mixed>
     */
    public function build(?string $mime, Closure $bytes): array
    {
        // Step 1: the kind comes from the mime type
        $mime = strtolower(trim((string) $mime));
        $kind = DocumentPreviewKind::forMime($mime);

        // Step 2: PDF, browser images and unknown formats need no bytes here
        if ($kind === DocumentPreviewKind::None) {
            return $this->unavailable('unsupported');
        }
        if ($kind === DocumentPreviewKind::Pdf || ($kind === DocumentPreviewKind::Image && ! in_array($mime, DocumentPreviewKind::HEIC, true))) {
            return ['kind' => $kind->value, 'data_url' => null];
        }

        // Step 3: read the file and build the preview on the server
        $contents = $bytes((int) config('documents.preview.max_bytes'));
        if ($contents === null) {
            return $this->unavailable('too_large');
        }

        try {
            return match ($kind) {
                DocumentPreviewKind::Image => $this->heic($contents),
                DocumentPreviewKind::Text => $this->text($contents, $mime),
                default => ['kind' => $kind->value, ...$this->spreadsheetReader->read($contents, $mime)],
            };
        } catch (UnreadableDocumentException) {
            return $this->unavailable('unreadable');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function heic(string $bytes): array
    {
        return [
            'kind' => DocumentPreviewKind::Image->value,
            'data_url' => 'data:image/jpeg;base64,'.base64_encode($this->heicConverter->toJpeg($bytes)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function text(string $bytes, string $mime): array
    {
        $text = $this->textExtractor->read($bytes, $mime);
        $max = (int) config('documents.preview.max_text_chars');
        $truncated = mb_strlen($text) > $max;

        return [
            'kind' => DocumentPreviewKind::Text->value,
            'text' => $truncated ? mb_substr($text, 0, $max) : $text,
            'truncated' => $truncated,
        ];
    }

    /**
     * @param  'unsupported'|'unreadable'|'too_large'  $reason
     * @return array<string, mixed>
     */
    private function unavailable(string $reason): array
    {
        return ['kind' => DocumentPreviewKind::None->value, 'reason' => $reason];
    }
}
