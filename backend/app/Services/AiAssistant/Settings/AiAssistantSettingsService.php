<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use App\Enums\AiService;
use App\Models\AiAssistantSetting;
use App\Models\AiFallbackModel;
use App\Models\AiOperatingParameterSetting;
use App\Models\AiWritePolicySetting;
use App\Models\User;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Instructions\AiInstructionSectionService;
use App\Services\AiAssistant\Settings\Sections\SettingsSection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reads the single settings row of the assistant and saves it section by section (spec 0433, ticket 03).
 * `effective()` is what the assistant turn calls to learn model, routing,
 * additional instructions and the general switch.
 */
class AiAssistantSettingsService
{
    public function __construct(private readonly AiEmptyScreenService $emptyScreens, private readonly ApiKeySource $keys) {}

    /** The active service has a saved key and a chosen model: what the assistant needs, on any of the three services. */
    public function modelReady(): bool
    {
        $settings = $this->effective();

        return $settings->modelId !== '' && $this->keys->keyFor($settings->service) !== null;
    }

    /**
     * The settings in force, from the settings row alone (no further query): what the cost caps and the
     * pages read. The fields kept in the other tables carry their defaults; `forTurn()` fills them.
     */
    public function effective(): AiEffectiveSettings
    {
        return $this->snapshot($this->current(), false);
    }

    /**
     * The full snapshot a turn runs with (spec 0456): the row plus the fallback models, write policy,
     * operating parameters, instruction sections and empty screen of their tables. Empty tables give the
     * defaults, which are the behaviour of today.
     */
    public function forTurn(): AiEffectiveSettings
    {
        // One transaction: the row and the tables are read from the same state, never half before and half after a save
        return DB::transaction(fn (): AiEffectiveSettings => $this->snapshot($this->current(), true));
    }

    private function snapshot(AiAssistantSetting $setting, bool $withTables): AiEffectiveSettings
    {
        $row = new AiEffectiveSettings(
            enabled: $setting->enabled,
            modelId: $setting->model_id,
            routing: $setting->routing(),
            spendCapPersonUsd: $setting->spend_cap_person_usd,
            spendCapTotalUsd: $setting->spend_cap_total_usd,
            // A row just created has no `service` loaded: the column default (OpenRouter) applies
            service: AiService::tryFrom((string) $setting->service) ?? AiService::OpenRouter,
            reasoningEffort: $setting->reasoning_effort,
            preferredProvider: $setting->preferred_provider,
            surfaces: new AiSurfaces(
                floatingEnabled: $setting->floating_enabled ?? (bool) config('ai-assistant.floating_enabled'),
                pageEnabled: $setting->page_enabled ?? (bool) config('ai-assistant.page_enabled'),
            ),
        );

        return $withTables ? $this->withTables($row) : $row;
    }

    private function withTables(AiEffectiveSettings $row): AiEffectiveSettings
    {
        return new AiEffectiveSettings(
            enabled: $row->enabled,
            modelId: $row->modelId,
            routing: $row->routing,
            spendCapPersonUsd: $row->spendCapPersonUsd,
            spendCapTotalUsd: $row->spendCapTotalUsd,
            service: $row->service,
            fallbackModelIds: AiFallbackModel::query()->orderBy('position')->pluck('model_id')->all(),
            reasoningEffort: $row->reasoningEffort,
            preferredProvider: $row->preferredProvider,
            writePolicy: AiWritePolicySetting::query()->first()?->toPolicy() ?? new AiWritePolicy,
            operatingParameters: new AiOperatingParameters(AiOperatingParameterSetting::query()->first()->values ?? []),
            instructionSections: app(AiInstructionSectionService::class)->effective(),
            emptyScreen: $this->emptyScreens->get(app()->getLocale()),
            surfaces: $row->surfaces,
        );
    }

    public function current(): AiAssistantSetting
    {
        $setting = AiAssistantSetting::query()->with('updatedBy')->orderBy('id')->first();

        if ($setting !== null) {
            return $setting;
        }

        // The sections of the instructions are born with the row, from the starting text
        $created = DB::transaction(function (): AiAssistantSetting {
            app(AiInstructionSectionService::class)->seed();

            return AiAssistantSetting::query()->create($this->initialValues());
        });

        return $created->load('updatedBy');
    }

    /**
     * Saves one section: the section applies its values, then the row is stamped with the author and saved
     * once, so the activity log records who changed what and when. Everything runs in one transaction, with the
     * settings row locked: it is the lock of every save, also of the tables the sections keep apart.
     *
     * @param  array<string, mixed>  $validated  values validated by the request of the section
     *
     * @throws ValidationException when the section refuses a value
     */
    public function saveSection(SettingsSection $section, array $validated, User $actor): AiAssistantSetting
    {
        return DB::transaction(function () use ($section, $validated, $actor): AiAssistantSetting {
            // The row is locked until commit: two saves of different sections never validate on a state the other is changing
            $row = AiAssistantSetting::query()->with('updatedBy')->lockForUpdate()->findOrFail($this->current()->getKey());

            $section->save($row, $validated, $actor);
            $row->updated_by_id = $actor->id;
            $row->save();

            return $row->load('updatedBy');
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function initialValues(): array
    {
        $routing = config('ai-assistant.settings.default_routing');

        return [
            'enabled' => true,
            'model_id' => config('ai-assistant.settings.default_model'),
            'routing_zdr' => $routing['zdr'],
            'routing_data_collection' => $routing['data_collection'],
            'routing_require_parameters' => $routing['require_parameters'],
            'spend_cap_total_usd' => config('ai-assistant.settings.default_spend_cap_total_usd'),
            'spend_cap_person_usd' => config('ai-assistant.settings.default_spend_cap_person_usd'),
        ];
    }
}
