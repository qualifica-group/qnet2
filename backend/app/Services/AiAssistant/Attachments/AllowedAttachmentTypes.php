<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Attachments;

use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Settings\AiOperatingParameters;
use Symfony\Component\Mime\MimeTypes;

/**
 * Which attachment types the chat accepts (spec 0456, ticket 20): sheets and CSV always, because QNET2 turns
 * them into text; images, PDF and audio only when the main model takes that input. Count and size come from
 * the operating parameters.
 */
final readonly class AllowedAttachmentTypes
{
    /** @var list<string> */
    public const array SHEET_EXTENSIONS = ['xlsx', 'xls', 'csv'];

    /**
     * What the content of a file with that extension sniffs as (`mimes:` together with `extensions:`): a `.csv`
     * is plain text, a `.xlsx` a zip, a `.xls` an OLE container. Anything else under a sheet extension is refused.
     *
     * @var array<string, list<string>>
     */
    private const array SHEET_SNIFFED_MIMES = [
        'csv' => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/x-zip-compressed'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2', 'application/x-cdf'],
    ];

    /** MIME types browsers report for sheets, exposed to the composer as the types to pick. */
    private const array SHEET_MIMES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-excel',
        'text/csv',
    ];

    /** Types the OpenRouter content parts can carry (`image_url`, `file`, `input_audio`). */
    private const array MODEL_INPUT_MIMES = [
        'image' => ['image/png', 'image/jpeg', 'image/webp'],
        'document' => ['application/pdf'],
        'audio' => ['audio/wav', 'audio/x-wav', 'audio/mpeg'],
    ];

    /**
     * @param  list<ModelInput>  $modelInputs  inputs of the main model
     */
    public function __construct(
        private array $modelInputs,
        public int $maxFiles,
        public int $maxFileSizeKb,
        public int $sheetMaxRows,
    ) {}

    /**
     * @param  list<ModelInput>  $modelInputs
     */
    public static function for(array $modelInputs, AiOperatingParameters $parameters): self
    {
        return new self($modelInputs, (int) $parameters->get('max_files'), (int) $parameters->get('max_file_size_kb'), (int) $parameters->get('sheet_max_rows'));
    }

    public function accepts(): bool
    {
        return $this->maxFiles > 0;
    }

    /**
     * @return list<string>
     */
    public function extensions(): array
    {
        return self::SHEET_EXTENSIONS;
    }

    /**
     * @return list<string>
     */
    public function mimes(): array
    {
        $mimes = self::SHEET_MIMES;
        foreach (self::MODEL_INPUT_MIMES as $input => $inputMimes) {
            if (in_array(ModelInput::from($input), $this->modelInputs, true)) {
                array_push($mimes, ...$inputMimes);
            }
        }

        return $mimes;
    }

    public function allows(string $mime, string $extension): bool
    {
        $sheetMimes = self::SHEET_SNIFFED_MIMES[strtolower($extension)] ?? null;
        if ($sheetMimes !== null) {
            return in_array($mime, $sheetMimes, true);
        }

        // The extension must belong to the sniffed MIME type: a program renamed `.pdf` or a PDF named `.exe` is refused.
        return ! in_array($mime, self::SHEET_MIMES, true)
            && in_array($mime, $this->mimes(), true)
            && in_array(strtolower($extension), MimeTypes::getDefault()->getExtensions($mime), true);
    }

    /**
     * The shape the chat configuration exposes to the composer.
     *
     * @return array{accepts_attachments: bool, accepted_mimes: list<string>, accepted_extensions: list<string>, max_files: int, max_file_size_kb: int, sheet_max_rows: int}
     */
    public function toArray(): array
    {
        return [
            'accepts_attachments' => $this->accepts(),
            'accepted_mimes' => $this->mimes(),
            'accepted_extensions' => $this->extensions(),
            'max_files' => $this->maxFiles,
            'max_file_size_kb' => $this->maxFileSizeKb,
            'sheet_max_rows' => $this->sheetMaxRows,
        ];
    }
}
