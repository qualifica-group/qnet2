<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiService;
use App\Services\AiAssistant\Fallback\ChainPosition;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use App\Services\AiAssistant\Settings\AiEmptyScreen;
use App\Services\AiAssistant\Settings\AiInstructionSections;
use App\Services\AiAssistant\Settings\AiOperatingParameters;
use App\Services\AiAssistant\Settings\AiSurfaces;
use App\Services\AiAssistant\Settings\AiWritePolicy;

/**
 * The snapshot of the settings a turn started with, as the JSON a suspended turn keeps: the turn that
 * resumes after a confirmation runs with the same settings it began with (spec 0456). A new field of
 * the snapshot needs its line here; the test of the codec fails until it has one.
 */
final class AiEffectiveSettingsCodec
{
    /**
     * @return array<string, mixed>
     */
    public static function toArray(AiEffectiveSettings $settings): array
    {
        return [
            'enabled' => $settings->enabled,
            'model_id' => $settings->modelId,
            'routing' => $settings->routing,
            'spend_cap_person_usd' => $settings->spendCapPersonUsd,
            'spend_cap_total_usd' => $settings->spendCapTotalUsd,
            'service' => $settings->service->value,
            'reserves' => array_map(fn (ChainPosition $reserve): array => $reserve->toArray(), $settings->reserves),
            'reasoning_effort' => $settings->reasoningEffort,
            'preferred_providers' => $settings->preferredProviders,
            'write_policy' => $settings->writePolicy->toArray(),
            'operating_parameters' => $settings->operatingParameters->overrides(),
            'instruction_sections' => $settings->instructionSections->all(),
            'empty_screen' => $settings->emptyScreen?->toArray(),
            'surfaces' => ['floating' => $settings->surfaces->floatingEnabled, 'page' => $settings->surfaces->pageEnabled],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): AiEffectiveSettings
    {
        return new AiEffectiveSettings(
            enabled: $data['enabled'],
            modelId: $data['model_id'],
            routing: $data['routing'],
            spendCapPersonUsd: $data['spend_cap_person_usd'],
            spendCapTotalUsd: $data['spend_cap_total_usd'],
            service: AiService::from($data['service']),
            reserves: array_map(fn (array $reserve): ChainPosition => new ChainPosition($reserve['model_id'], $reserve['reasoning_effort'], self::providers($reserve)), $data['reserves'] ?? self::legacyReserves($data)),
            reasoningEffort: $data['reasoning_effort'],
            preferredProviders: self::providers($data),
            writePolicy: AiWritePolicy::fromArray($data['write_policy']),
            operatingParameters: new AiOperatingParameters($data['operating_parameters']),
            instructionSections: new AiInstructionSections($data['instruction_sections']),
            emptyScreen: $data['empty_screen'] === null ? null : new AiEmptyScreen($data['empty_screen']['text'], $data['empty_screen']['suggestions']),
            surfaces: new AiSurfaces($data['surfaces']['floating'], $data['surfaces']['page']),
        );
    }

    /**
     * A turn suspended before the list of providers (spec 0458) keeps one `preferred_provider` or none.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private static function providers(array $data): array
    {
        return $data['preferred_providers'] ?? (isset($data['preferred_provider']) ? [$data['preferred_provider']] : []);
    }

    /**
     * A turn suspended before the reserves had a level and a provider keeps only their ids: defaults for both.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{model_id: string, reasoning_effort: null, preferred_providers: list<string>}>
     */
    private static function legacyReserves(array $data): array
    {
        return array_map(fn (string $id): array => (new ChainPosition($id))->toArray(), $data['fallback_model_ids']);
    }
}
