<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How the preview of an uploaded file is shown (spec 0437, D-2/D-3), decided from its mime type.
 */
enum DocumentPreviewKind: string
{
    /** Pages drawn by react-pdf from the downloaded bytes. */
    case Pdf = 'pdf';
    /** Image shown from the downloaded bytes, or HEIC converted to JPEG on the server. */
    case Image = 'image';
    /** Text extracted on the server (Word, OpenDocument, plain text). */
    case Text = 'text';
    /** Cells read on the server (Excel, OpenDocument spreadsheet, CSV). */
    case Sheet = 'sheet';
    /** No preview: download only. */
    case None = 'none';

    public const string PDF = 'application/pdf';

    /** Images the browsers show as they are. */
    public const array BROWSER_IMAGES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /** Images converted to JPEG on the server. */
    public const array HEIC = ['image/heic', 'image/heif'];

    public const string DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    public const string ODT = 'application/vnd.oasis.opendocument.text';

    public const string TEXT = 'text/plain';

    public const array TEXT_DOCUMENTS = [self::DOCX, self::ODT, self::TEXT];

    public const array SPREADSHEETS = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-excel',
        'application/vnd.oasis.opendocument.spreadsheet',
        'text/csv',
    ];

    public static function forMime(?string $mime): self
    {
        $mime = strtolower(trim((string) $mime));

        return match (true) {
            $mime === self::PDF => self::Pdf,
            in_array($mime, self::BROWSER_IMAGES, true), in_array($mime, self::HEIC, true) => self::Image,
            in_array($mime, self::TEXT_DOCUMENTS, true) => self::Text,
            in_array($mime, self::SPREADSHEETS, true) => self::Sheet,
            default => self::None,
        };
    }
}
