<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\InstructionsSectionRequest;
use App\Http\Resources\AiAssistant\Sections\InstructionsSectionResource;

/** Additional instructions, appended to the fixed core. */
class InstructionsSettingsSection extends RowSettingsSection
{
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

    protected function columns(array $validated): array
    {
        // The column is not nullable: an emptied text is saved as empty
        return ['instructions' => $validated['instructions'] ?? ''];
    }
}
