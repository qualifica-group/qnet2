<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Instructions;

use App\Models\AiInstructionSection;
use App\Models\AiOperatingParameterSetting;
use App\Services\AiAssistant\Settings\AiInstructionSections;
use App\Services\AiAssistant\Settings\AiOperatingParameters;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves and restores the instructions of the assistant one section at a time (ADR 0029). The prompt
 * receives `effective()->compose()`: the sections in the fixed order, so the text is the same on every
 * call until an administrator saves a change.
 */
class AiInstructionSectionService
{
    public const string PARAMETER_MAX_CHARS = 'settings.instructions_max_chars';

    /**
     * The sections in force: the saved ones, or the starting text while none is saved.
     */
    public function effective(): AiInstructionSections
    {
        $saved = AiInstructionSection::query()->pluck('content', 'section')->all();

        return $saved === [] ? AiStartingInstructions::sections() : new AiInstructionSections($saved);
    }

    /**
     * @throws ValidationException when the section is unknown or its text is over the limit
     */
    public function save(string $section, string $content): void
    {
        $content = trim($content);
        $this->assertSection($section);
        $this->assertWithinLimit($section, $content);

        AiInstructionSection::query()->updateOrCreate(['section' => $section], ['content' => $content]);
    }

    /**
     * @throws ValidationException when the section is unknown or the starting text is over the limit
     */
    public function restore(string $section): void
    {
        $this->assertSection($section);
        $content = (string) AiStartingInstructions::sections()->get($section);
        $this->assertWithinLimit($section, $content);

        AiInstructionSection::query()->updateOrCreate(['section' => $section], ['content' => $content]);
    }

    /**
     * Writes the starting text as the seven sections in one query, leaving any section already saved: what
     * the settings row does when it is created (the row is read on every page, so no query per section).
     */
    public function seed(): void
    {
        $now = now();

        AiInstructionSection::query()->insertOrIgnore(array_map(
            fn (string $section, string $content): array => ['section' => $section, 'content' => $content, 'created_at' => $now, 'updated_at' => $now],
            array_keys(AiStartingInstructions::sections()->all()),
            AiStartingInstructions::sections()->all(),
        ));
    }

    public function restoreAll(): void
    {
        DB::transaction(function (): void {
            foreach (AiInstructionSections::KEYS as $section) {
                $this->restore($section);
            }
        });
    }

    public function maxChars(): int
    {
        $values = AiOperatingParameterSetting::query()->first()->values ?? [];

        return (int) (new AiOperatingParameters($values))->get(self::PARAMETER_MAX_CHARS);
    }

    private function assertWithinLimit(string $section, string $content): void
    {
        if (mb_strlen($content) > $this->maxChars()) {
            throw ValidationException::withMessages([$section => __('The text is longer than the allowed limit.')]);
        }
    }

    private function assertSection(string $section): void
    {
        if (! in_array($section, AiInstructionSections::KEYS, true)) {
            throw ValidationException::withMessages(['section' => __('The instruction section is not valid.')]);
        }
    }
}
