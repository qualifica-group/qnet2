<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\FallbacksSectionRequest;
use App\Http\Resources\AiAssistant\Sections\FallbacksSectionResource;
use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Catalog\ActiveServiceCatalog;
use App\Services\AiAssistant\Fallback\FallbackChainService;
use App\Services\AiAssistant\Fallback\FallbackRejection;
use App\Services\AiAssistant\Fallback\InvalidFallbackChainException;
use Illuminate\Validation\ValidationException;

/**
 * The reserve models of the chain (ADR 0031): up to four, of the active service, in the order they are tried.
 * They live in their own table, so the save is made here; a refusal comes back by position of the reserve.
 */
class FallbacksSettingsSection extends PlaceholderSettingsSection
{
    public function __construct(private readonly FallbackChainService $chain, private readonly ActiveServiceCatalog $catalog) {}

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
        $models = $this->catalog->models($row);
        $main = $this->catalog->main($row, $models);

        try {
            $this->chain->save($main ?? throw ValidationException::withMessages(['reserves' => __('ai_fallback.unknown_model')]), array_values($validated['reserves']), $models);
        } catch (InvalidFallbackChainException $exception) {
            throw ValidationException::withMessages(collect($exception->rejections)->mapWithKeys(
                fn (FallbackRejection $rejection): array => ['reserves.'.($rejection->position - 1) => $rejection->message],
            )->all());
        }
    }
}
