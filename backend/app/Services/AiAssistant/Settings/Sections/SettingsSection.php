<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Models\AiAssistantSetting;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One independent section of the assistant settings page (ticket 03, ADR 0029). A section owns its
 * validation (a FormRequest), its output (a JsonResource) and how it reads and writes its data; the
 * orchestration, the audit stamp and the registry stay in common code, so that adding or changing a
 * section touches only that section's files.
 */
interface SettingsSection
{
    /** Name used in the URL (`PUT /api/ai-assistant/settings/{key}`) and as the key of the section in the answer. */
    public function key(): string;

    /** @return class-string<FormRequest> */
    public function requestClass(): string;

    /** @return class-string<JsonResource> */
    public function resourceClass(): string;

    /** What the section resource wraps: the row, or the section's own data. */
    public function read(AiAssistantSetting $row): mixed;

    /**
     * Applies the validated values. A section on the settings row only fills `$row` (the orchestrator
     * saves it once, so the activity log gets one entry); a section on its own tables writes them here.
     *
     * @param  array<string, mixed>  $validated
     */
    public function save(AiAssistantSetting $row, array $validated, User $actor): void;
}
