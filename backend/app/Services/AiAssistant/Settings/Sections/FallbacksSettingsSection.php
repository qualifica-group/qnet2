<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Enums\AiService;
use App\Http\Requests\AiAssistant\Sections\FallbacksSectionRequest;
use App\Http\Resources\AiAssistant\Sections\FallbacksSectionResource;
use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Catalog\ActiveServiceCatalog;
use App\Services\AiAssistant\Fallback\FallbackChainService;
use App\Services\AiAssistant\Fallback\FallbackRejection;
use App\Services\AiAssistant\Fallback\InvalidFallbackChainException;
use App\Services\AiAssistant\Prices\DirectModelPriceService;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use Illuminate\Validation\ValidationException;

/**
 * The reserve models of the chain (ADR 0031): up to four, of the active service, in the order they are tried.
 * They live in their own table, so the save is made here; a refusal comes back by position of the reserve.
 */
class FallbacksSettingsSection implements SettingsSection
{
    public function __construct(
        private readonly FallbackChainService $chain,
        private readonly ActiveServiceCatalog $catalog,
        private readonly DirectModelPriceService $prices,
        private readonly AiOperatingParametersService $parameters,
    ) {}

    public function key(): string
    {
        return 'fallbacks';
    }

    public function requestClass(): string
    {
        return FallbacksSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return FallbacksSectionResource::class;
    }

    public function read(AiAssistantSetting $row): mixed
    {
        return $this->chain->reserveIds();
    }

    /**
     * @throws ValidationException when the list is refused: one message per position, nothing saved
     */
    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        $reserves = array_values($validated['reserves']);

        // Removing every reserve needs no main model: it must stay possible when the main one left the catalog
        if ($reserves === []) {
            $this->chain->replace([], $actor);

            return;
        }

        // Step 1: the list fits the main model (inputs, duplicates, size)
        $models = $this->catalog->models($row);
        $main = $this->catalog->main($row, $models) ?? throw ValidationException::withMessages(['reserves' => __('ai_fallback.unknown_model')]);

        try {
            $this->chain->check($main, $reserves, $models);
        } catch (InvalidFallbackChainException $exception) {
            throw ValidationException::withMessages(collect($exception->rejections)->mapWithKeys(
                fn (FallbackRejection $rejection): array => ['reserves.'.($rejection->position - 1) => $rejection->message],
            )->all());
        }

        // Step 2: a direct service needs a price for every reserve
        $unavailable = $this->prices->unavailable(AiService::from($row->service ?? AiService::OpenRouter->value), $reserves);
        if ($unavailable !== []) {
            throw ValidationException::withMessages(collect($reserves)->filter(fn (string $id): bool => in_array($id, $unavailable, true))
                ->mapWithKeys(fn (string $id, int $index): array => ['reserves.'.$index => __('ai_fallback.price_missing', ['models' => $id])])->all());
        }

        // Step 3: every model of the chain fits in the turn duration at the model timeout
        $text = $this->parameters->chainViolation(1 + count($reserves));
        if ($text !== null) {
            throw ValidationException::withMessages(['reserves' => $text]);
        }

        $this->chain->replace($reserves, $actor);
    }
}
