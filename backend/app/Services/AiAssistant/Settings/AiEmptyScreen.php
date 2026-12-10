<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use InvalidArgumentException;

/**
 * Text and three suggestions of the empty chat screen (spec 0456). Absent (null in the snapshot): the
 * frontend shows its own texts, as it does today.
 */
final readonly class AiEmptyScreen
{
    public const int SUGGESTIONS = 3;

    public const int TEXT_MAX = 600;

    public const int SUGGESTION_MAX = 160;

    /**
     * @param  list<string>  $suggestions  exactly three
     */
    public function __construct(
        public string $text,
        public array $suggestions,
    ) {
        if (trim($text) === '' || mb_strlen($text) > self::TEXT_MAX) {
            throw new InvalidArgumentException('The empty screen text is empty or too long.');
        }
        if (count($suggestions) !== self::SUGGESTIONS || ! array_is_list($suggestions)) {
            throw new InvalidArgumentException('The empty screen needs exactly three suggestions.');
        }
        foreach ($suggestions as $suggestion) {
            if (! is_string($suggestion) || trim($suggestion) === '' || mb_strlen($suggestion) > self::SUGGESTION_MAX) {
                throw new InvalidArgumentException('A suggestion is empty or too long.');
            }
        }
    }

    /**
     * @return array{text: string, suggestions: list<string>}
     */
    public function toArray(): array
    {
        return ['text' => $this->text, 'suggestions' => $this->suggestions];
    }
}
