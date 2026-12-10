<?php

declare(strict_types=1);

namespace App\Actions\AiAssistant;

use App\Services\AiAssistant\Attachments\SpreadsheetTable;
use App\Services\AiAssistant\Guides\GuideIndexEntry;
use Illuminate\Http\UploadedFile;

/**
 * Validated input of one chat turn (spec 0347).
 */
final readonly class SendAiMessageData
{
    /**
     * @param  list<array{module: string, id: int}>  $mentions
     * @param  list<UploadedFile>  $files
     * @param  list<GuideIndexEntry>  $guideIndex  the guides the person can see (spec 0456)
     * @param  array<int, SpreadsheetTable>  $sheets  the sheets among the files, read once at validation, by file position
     */
    public function __construct(
        public string $content,
        public array $mentions,
        public array $files,
        public ?string $pageGuideKey,
        public ?string $pageGuideText,
        public string $locale,
        public array $guideIndex = [],
        public array $sheets = [],
    ) {}
}
