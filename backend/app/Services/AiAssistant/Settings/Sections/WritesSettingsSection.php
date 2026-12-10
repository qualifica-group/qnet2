<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\WritesSectionRequest;
use App\Http\Resources\AiAssistant\Sections\WritesSectionResource;
use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use App\Services\AiAssistant\Settings\AiWriteCeilings;
use App\Services\AiAssistant\Settings\AiWritePolicyException;
use App\Services\AiAssistant\Settings\AiWritePolicyService;
use App\Services\McpLinks\AssistantClientNotConfiguredException;
use App\Services\McpLinks\AssistantLinkService;
use App\Services\McpLinks\AssistantSessionInvalidException;
use App\Services\McpLinks\FirstAccessPendingException;
use App\Services\McpLinks\McpLinkRejectedException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Thresholds and limits of the writes (ADR 0030): the policy QNET2 sends to the connector, with the ceilings
 * the connector states. It lives in its own table; the ceilings are read with the credential of the link of
 * the person who opens the page, the same the entry receives.
 */
class WritesSettingsSection implements SettingsSection
{
    public function __construct(
        private readonly AiWritePolicyService $policies,
        private readonly AiWriteCeilings $ceilings,
        private readonly AssistantLinkService $links,
        private readonly Request $request,
        private readonly AiOperatingParametersService $parameters,
    ) {}

    public function key(): string
    {
        return 'writes';
    }

    public function requestClass(): string
    {
        return WritesSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return WritesSectionResource::class;
    }

    /**
     * @return array{policy: array<string, mixed>, ceilings: array<string, mixed>|null, ceilings_reason: string|null}
     */
    public function read(AiAssistantSetting $row): array
    {
        $ceilings = $this->readCeilings($this->request->user());

        return [
            'policy' => $this->policies->current()->toArray(),
            'ceilings' => $ceilings->policy?->toArray(),
            'ceilings_reason' => $ceilings->reason,
        ];
    }

    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        try {
            $this->policies->save($validated, $this->readCeilings($actor));
        } catch (AiWritePolicyException $exception) {
            // The reason is the key: the page chooses its fixed text from it, never from the message.
            throw ValidationException::withMessages([$exception->reason => [__('The write policy is not valid.')]]);
        }
    }

    private function readCeilings(?User $person): AiWriteCeilings
    {
        $session = $person?->currentAccessToken();

        try {
            return $session instanceof PersonalAccessToken
                ? $this->ceilings->read($this->links->credentialFor($person, $session), $this->parameters->current())
                : new AiWriteCeilings(reason: AiWriteCeilings::REASON_REJECTED);
        } catch (AssistantClientNotConfiguredException) {
            return new AiWriteCeilings(reason: AiWriteCeilings::REASON_NOT_CONFIGURED);
        } catch (AssistantSessionInvalidException|McpLinkRejectedException|FirstAccessPendingException) {
            return new AiWriteCeilings(reason: AiWriteCeilings::REASON_REJECTED);
        }
    }
}
