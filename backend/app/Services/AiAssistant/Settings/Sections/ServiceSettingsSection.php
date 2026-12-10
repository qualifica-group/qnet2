<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Enums\AiService;
use App\Http\Requests\AiAssistant\Sections\ServiceSectionRequest;
use App\Http\Resources\AiAssistant\Sections\ServiceSectionResource;
use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Credentials\AiServiceCredentialService;
use App\Services\AiAssistant\Fallback\FallbackChainService;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use Illuminate\Validation\ValidationException;

/**
 * Service and keys (spec 0456, ADR 0029): the active service, the write-only key of each service and the
 * prices of the direct services. Changing the service clears the main model, the reserves and the reasoning
 * level, so a model the new service does not have is never saved.
 */
class ServiceSettingsSection implements SettingsSection
{
    public function __construct(
        private readonly AiServiceCredentialService $credentials,
        private readonly DirectModelPriceService $prices,
        private readonly FallbackChainService $chain,
    ) {}

    public function key(): string
    {
        return 'service';
    }

    public function requestClass(): string
    {
        return ServiceSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return ServiceSectionResource::class;
    }

    public function read(AiAssistantSetting $row): mixed
    {
        $service = $this->activeService($row);
        $statuses = $this->credentials->statuses();

        return [
            'service' => $service->value,
            'credentials' => $statuses,
            'key_error' => $this->credentials->isRejected($service) ? 'rejected' : ($statuses[$service->value]['present'] ? null : 'missing'),
            'direct_prices' => $this->directPrices(),
        ];
    }

    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        // Step 1: the keys (an empty field keeps the saved one) and the prices
        $this->credentials->apply($validated['api_keys'] ?? [], $validated['remove_api_keys'] ?? [], $actor);
        if (array_key_exists('direct_prices', $validated)) {
            $this->savePrices($validated['direct_prices']);
        }

        // Step 2: a different service starts from a clean choice of model
        $service = isset($validated['service']) ? AiService::from($validated['service']) : null;
        if ($service !== null && $service !== $this->activeService($row)) {
            $row->fill([
                'service' => $service->value,
                'model_id' => '',
                'reasoning_effort' => null,
                'preferred_provider' => null,
            ]);
            $this->chain->replace([], $actor);
        }

        // Step 3: the models in use keep their price: a list that drops it would leave the assistant ready but stopped at the first turn
        if (array_key_exists('direct_prices', $validated)) {
            $inUse = array_values(array_filter([$row->model_id, ...$this->chain->reserveIds()], fn (?string $id): bool => $id !== null && $id !== ''));
            $unpriced = $this->prices->unpriced($this->activeService($row), $inUse);
            if ($unpriced !== []) {
                throw ValidationException::withMessages(['direct_prices' => __('ai_fallback.price_missing', ['models' => implode(', ', $unpriced)])]);
            }
        }
    }

    private function activeService(AiAssistantSetting $row): AiService
    {
        // A row just created has no `service` loaded: the column default (OpenRouter) applies
        return AiService::tryFrom((string) $row->service) ?? AiService::OpenRouter;
    }

    /**
     * @return list<array{service: string, model_id: string, prices: array<string, string|null>}>
     */
    private function directPrices(): array
    {
        return array_merge(...array_map(fn (AiService $service): array => $this->prices->forService($service), self::directServices()));
    }

    /**
     * The list is the whole set: a direct service with no row in it loses its prices.
     *
     * @param  list<array{service: string, model_id: string, prices: array<string, string|null>}>  $rows
     */
    private function savePrices(array $rows): void
    {
        foreach (self::directServices() as $service) {
            $own = array_values(array_filter($rows, fn (array $row): bool => $row['service'] === $service->value));
            $this->prices->save($service, array_map(fn (array $row): array => ['model_id' => $row['model_id'], 'prices' => $row['prices']], $own));
        }
    }

    /**
     * @return list<AiService>
     */
    public static function directServices(): array
    {
        return [AiService::Anthropic, AiService::OpenAi];
    }
}
