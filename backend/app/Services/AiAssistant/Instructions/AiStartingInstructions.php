<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Instructions;

use App\Services\AiAssistant\Settings\AiInstructionSections;

/**
 * The starting text of the instructions of the assistant (ADR 0029, rule 2): a versioned file of the
 * repository, in Italian, with the seven sections. It is initial content, not a setting: it seeds the
 * sections and is what "Ripristina predefinito" writes back.
 */
final class AiStartingInstructions
{
    public const string FILE = 'ai-assistant/default-instructions.it.txt';

    public static function text(): string
    {
        $text = file_get_contents(resource_path(self::FILE));

        return trim(str_replace("\r\n", "\n", $text === false ? '' : $text));
    }

    public static function sections(): AiInstructionSections
    {
        return AiInstructionSections::fromText(self::text());
    }
}
