<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Attachments;

/**
 * One sheet of an attached file as read for the model: its name, header row and rows, and whether it was
 * cut because the row limit of the file ran out inside it.
 */
final readonly class SpreadsheetSheet
{
    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    public function __construct(
        public string $name,
        public array $headers,
        public array $rows,
        public bool $truncated,
    ) {}
}
