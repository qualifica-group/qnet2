<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\InstructionsSectionRequest;
use App\Http\Resources\AiAssistant\Sections\InstructionsSectionResource;
use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Instructions\AiInstructionSectionService;

/** The instructions of the assistant, one section at a time: they live in their own table, not on the row. */
class InstructionsSettingsSection extends PlaceholderSettingsSection
{
    public function __construct(private readonly AiInstructionSectionService $instructions) {}

    public function key(): string
    {
        return 'instructions';
    }

    public function requestClass(): string
    {
        return InstructionsSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return InstructionsSectionResource::class;
    }

    public function read(AiAssistantSetting $row): mixed
    {
        return [
            'instruction_sections' => $this->instructions->effective()->all(),
            'instructions_max_chars' => $this->instructions->maxChars(),
        ];
    }

    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        foreach ($validated['reset_instruction_sections'] ?? [] as $section) {
            $this->instructions->restore($section);
        }

        foreach ($validated['instruction_sections'] ?? [] as $section => $content) {
            $this->instructions->save($section, $content);
        }
    }
}
