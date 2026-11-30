<?php

declare(strict_types=1);

namespace App\Services\FilePreview;

use App\Enums\DocumentPreviewKind;
use XMLReader;
use ZipArchive;

/**
 * Text of a Word (docx), OpenDocument (odt) or plain text file, for the preview (spec 0437, D-3). Same reading as the
 * DocumentiOk backoffice: the Office archive is opened with ZipArchive and its XML walked with XMLReader, with no
 * network and no external entities.
 */
class DocumentTextExtractor
{
    /** Header, footer and note parts of a Word file read after the body. */
    private const int MAX_EXTRA_PARTS = 20;

    /**
     * @throws UnreadableDocumentException when the file cannot be read or holds no text
     */
    public function read(string $bytes, string $mime): string
    {
        $text = match ($mime) {
            DocumentPreviewKind::DOCX => $this->fromArchive($bytes, fn (ZipArchive $zip): string => $this->docx($zip)),
            DocumentPreviewKind::ODT => $this->fromArchive($bytes, fn (ZipArchive $zip): string => $this->odt($zip)),
            DocumentPreviewKind::TEXT => $this->plain($bytes),
            default => throw new UnreadableDocumentException('Unsupported text document.'),
        };

        $text = $this->tidy($text);
        if ($text === '') {
            throw new UnreadableDocumentException('The document holds no text.');
        }

        return $text;
    }

    /**
     * @param  callable(ZipArchive): string  $read
     */
    private function fromArchive(string $bytes, callable $read): string
    {
        $path = tempnam(sys_get_temp_dir(), 'qnpv');
        if ($path === false) {
            throw new UnreadableDocumentException('No temporary file available.');
        }

        $zip = new ZipArchive;
        $opened = false;

        try {
            file_put_contents($path, $bytes);
            $opened = $zip->open($path, ZipArchive::RDONLY) === true;
            if (! $opened) {
                throw new UnreadableDocumentException('Not a valid archive.');
            }

            return $read($zip);
        } finally {
            if ($opened) {
                $zip->close();
            }
            @unlink($path);
        }
    }

    /** Word: body, then headers, footers and notes. */
    private function docx(ZipArchive $zip): string
    {
        $body = $this->entry($zip, 'word/document.xml');
        if ($body === null) {
            throw new UnreadableDocumentException('Word body missing.');
        }

        $parts = [$this->wordXml($body)];
        foreach ($this->entryNames($zip, '/^word\/(header|footer|footnotes|endnotes)\d*\.xml$/') as $name) {
            $xml = $this->entry($zip, $name);
            if ($xml !== null) {
                $parts[] = $this->wordXml($xml);
            }
        }

        return implode("\n", $parts);
    }

    /** OpenDocument: body (content.xml), then headers and footers (styles.xml). */
    private function odt(ZipArchive $zip): string
    {
        $body = $this->entry($zip, 'content.xml');
        if ($body === null) {
            throw new UnreadableDocumentException('OpenDocument body missing.');
        }

        $parts = [$this->openDocumentXml($body, 'body')];
        $styles = $this->entry($zip, 'styles.xml');
        if ($styles !== null) {
            $parts[] = $this->openDocumentXml($styles, 'master-styles');
        }

        return implode("\n", $parts);
    }

    /** Plain text: UTF-8, UTF-16 with BOM, otherwise Windows-1252. */
    private function plain(string $bytes): string
    {
        if (str_starts_with($bytes, "\xEF\xBB\xBF")) {
            return substr($bytes, 3);
        }
        if (str_starts_with($bytes, "\xFF\xFE")) {
            return mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16LE');
        }
        if (str_starts_with($bytes, "\xFE\xFF")) {
            return mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE');
        }

        return mb_check_encoding($bytes, 'UTF-8') ? $bytes : mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');
    }

    private function wordXml(string $xml): string
    {
        $text = '';
        $inText = false;

        $this->walk($xml, function (XMLReader $reader) use (&$text, &$inText): void {
            $name = $reader->localName;

            if ($reader->nodeType === XMLReader::ELEMENT) {
                if ($name === 't') {
                    $inText = ! $reader->isEmptyElement;
                } elseif ($name === 'tab') {
                    $text .= "\t";
                } elseif ($name === 'br' || $name === 'cr') {
                    $text .= "\n";
                } elseif ($name === 'p' && $reader->isEmptyElement) {
                    $text .= "\n";
                }
            } elseif ($reader->nodeType === XMLReader::END_ELEMENT) {
                if ($name === 't') {
                    $inText = false;
                } elseif ($name === 'p') {
                    $text .= "\n";
                } elseif ($name === 'tc') {
                    // A table row stays on one line, its cells separated by tabs.
                    $text = rtrim($text, "\n")."\t";
                } elseif ($name === 'tr') {
                    $text = rtrim($text, "\t")."\n";
                }
            } elseif ($inText && self::isTextNode($reader)) {
                $text .= $reader->value;
            }
        });

        return $text;
    }

    /**
     * @param  string  $container  "office:" element holding the text to read
     */
    private function openDocumentXml(string $xml, string $container): string
    {
        $text = '';
        $depth = null;

        $this->walk($xml, function (XMLReader $reader) use (&$text, &$depth, $container): void {
            $name = $reader->localName;

            if ($reader->nodeType === XMLReader::ELEMENT) {
                if ($depth === null) {
                    if ($name === $container && ! $reader->isEmptyElement) {
                        $depth = $reader->depth;
                    }

                    return;
                }
                if ($name === 'tracked-changes') {
                    // Text deleted with tracked changes is not part of the document.
                    $reader->next();

                    return;
                }
                if ($name === 'tab') {
                    $text .= "\t";
                } elseif ($name === 'line-break') {
                    $text .= "\n";
                } elseif ($name === 's') {
                    $count = (int) ($reader->getAttribute('text:c') ?? 1);
                    $text .= str_repeat(' ', max(1, min($count, 100)));
                }
            } elseif ($reader->nodeType === XMLReader::END_ELEMENT) {
                if ($depth !== null && $reader->depth === $depth && $name === $container) {
                    $depth = null;
                } elseif ($depth !== null && ($name === 'p' || $name === 'h')) {
                    $text .= "\n";
                } elseif ($depth !== null && $name === 'table-cell') {
                    $text = rtrim($text, "\n")."\t";
                } elseif ($depth !== null && $name === 'table-row') {
                    $text = rtrim($text, "\t")."\n";
                }
            } elseif ($depth !== null && self::isTextNode($reader)) {
                $text .= $reader->value;
            }
        });

        return $text;
    }

    /**
     * Sequential read of the XML, with no network and no external entities.
     *
     * @param  callable(XMLReader): void  $visit
     */
    private function walk(string $xml, callable $visit): void
    {
        $previous = libxml_use_internal_errors(true);
        $reader = new XMLReader;

        try {
            if ($reader->XML($xml, null, LIBXML_NONET | LIBXML_COMPACT) !== true) {
                throw new UnreadableDocumentException('Invalid document content.');
            }

            while ($reader->read()) {
                $visit($reader);
            }

            $error = libxml_get_last_error();
            if ($error !== false && $error->level === LIBXML_ERR_FATAL) {
                throw new UnreadableDocumentException('Invalid document content.');
            }
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function isTextNode(XMLReader $reader): bool
    {
        return in_array($reader->nodeType, [XMLReader::TEXT, XMLReader::CDATA, XMLReader::WHITESPACE, XMLReader::SIGNIFICANT_WHITESPACE], true);
    }

    private function entry(ZipArchive $zip, string $name): ?string
    {
        $stat = $zip->statName($name);
        if ($stat === false) {
            return null;
        }

        // The declared size may lie: never read past the limit anyway.
        $limit = (int) config('documents.preview.max_xml_bytes');
        $data = $stat['size'] > $limit ? false : $zip->getFromName($name, $limit + 1);
        if ($data === false || strlen($data) > $limit) {
            throw new UnreadableDocumentException('Document part too large.');
        }

        return $data;
    }

    /**
     * @return list<string>
     */
    private function entryNames(ZipArchive $zip, string $pattern): array
    {
        $names = [];
        for ($i = 0; $i < $zip->numFiles && count($names) < self::MAX_EXTRA_PARTS; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && preg_match($pattern, $name) === 1) {
                $names[] = $name;
            }
        }
        sort($names);

        return $names;
    }

    /** Drops control characters and needless blanks. */
    private function tidy(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = (string) preg_replace('/[^\P{C}\n\t]/u', '', $text);
        $text = (string) preg_replace('/[ \t]+\n/', "\n", $text);
        $text = (string) preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }
}
