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

/**
 * Service and keys (spec 0456, ADR 0029): the active service and the write-only key of each service. Changing the service clears the main
 * model, the reserves and the reasoning level, so a model the new service does not have is never saved.
 */
class ServiceSettingsSection implements SettingsSection
{
    public function __construct(
        private readonly AiServiceCredentialService $credentials,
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
        ];
    }

    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        // A different service starts from a clean choice of model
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
    }

    private function activeService(AiAssistantSetting $row): AiService
    {
        // A row just created has no `service` loaded: the column default (OpenRouter) applies
        return AiService::tryFrom((string) $row->service) ?? AiService::OpenRouter;
    }
}
