<?php

declare(strict_types=1);

namespace App\Tables\AiAssistant;

use App\Models\AiConversation;
use App\Models\User;
use App\Services\UserService;
use App\Tables\AbstractTableDefinition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Column schema of a client-side grid of the AI assistant settings (families, models, providers of the model catalog).
 *
 * The rows of these grids come from the model catalog of the service, not from the database, so the definition
 * serves no rows: it exists so that each person's column choice (order, visibility) is stored by the same
 * `tables/{domain}/preferences` endpoints as every other table. Like the settings routes, it is for the super-admin only.
 */
abstract class AiCatalogTableDefinition extends AbstractTableDefinition
{
    public function authorizeViewAny(User $actor): bool
    {
        return $actor->hasRole(UserService::PRIVILEGED_ROLE);
    }

    /** Placeholder: a definition needs a model, and with no rows the table never reads it. */
    public function modelClass(): string
    {
        return AiConversation::class;
    }

    /**
     * @return Builder<AiConversation>
     */
    public function baseQuery(): Builder
    {
        return AiConversation::query()->whereKey([]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function filters(): array
    {
        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function actions(): array
    {
        return [];
    }

    /**
     * @return array<int, array{columnId: string, direction: string}>
     */
    public function defaultSort(): array
    {
        return [];
    }

    /**
     * @return array{limit: int}
     */
    public function defaultPagination(): array
    {
        return ['limit' => 25];
    }

    /**
     * @return array<string, mixed>
     */
    public function mapRow(User $actor, Model $row): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    public function actionsFor(User $actor, Model $row): array
    {
        return [];
    }

    /**
     * @param  list<string>  $hiddenByDefault  columns the grid shows only when the person adds them from the panel
     * @param  list<string>  $ids  every column the grid can show, in its order
     * @return array<int, array<string, mixed>>
     */
    protected function columnsFrom(array $ids, array $hiddenByDefault = []): array
    {
        return array_map(
            fn (string $id): array => [
                'id' => $id,
                'label' => "aiAssistantCatalog.{$this->domain()}.{$id}",
                'type' => 'text',
                'visible' => ! in_array($id, $hiddenByDefault, true),
                'sortable' => false,
                'filterable' => false,
            ],
            $ids,
        );
    }
}
