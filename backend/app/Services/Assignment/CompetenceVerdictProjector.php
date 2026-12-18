<?php

declare(strict_types=1);

namespace App\Services\Assignment;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Projects the competence tier's verdict (spec 0340, AC-016) onto the rows a
 * query returns, with ONE query on the fetched ids after they are loaded.
 *
 * It used to be a correlated subquery in the row query itself: the database
 * evaluated it while scanning, ~380 of ~410 ms of a work orders grid page
 * (measured 2026-11-30 on a production copy). The verdict only feeds the
 * per-row Gate checks, so computing it on the page's ids is enough.
 */
final class CompetenceVerdictProjector
{
    /**
     * Sets `$attribute` on every model `$query` returns: its key when the row
     * is of competence, null when it is not. A row without the attribute (a
     * fetch that bypasses get(), such as cursor()) makes the caller's
     * isVisibleTo() fall back to its query: slower, never wider.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  Closure(QueryBuilder): QueryBuilder  $competent  narrows a query on the model's table to the competent rows
     * @return Builder<TModel>
     */
    public static function attach(Builder $query, string $attribute, Closure $competent): Builder
    {
        $model = $query->getModel();

        return $query->afterQuery(static function (mixed $result) use ($model, $attribute, $competent): void {
            // Step 1: only hydrated models of this query (pluck() hands its scalars here too)
            $rows = $result instanceof Collection
                ? $result->filter(static fn (mixed $row): bool => $row instanceof $model)
                : collect();

            if ($rows->isEmpty()) {
                return;
            }

            // Step 2: one query for the competent keys among the loaded ones
            $keyName = $model->getKeyName();
            $competentKeys = $competent(DB::table($model->getTable())->whereIn($keyName, $rows->map(static fn (Model $row): mixed => $row->getKey())->all()))
                ->pluck($keyName)
                ->flip();

            // Step 3: project the verdict as loaded data, so a later save never writes it
            foreach ($rows as $row) {
                $row->setAttribute($attribute, $competentKeys->has($row->getKey()) ? $row->getKey() : null);
                $row->syncOriginalAttribute($attribute);
            }
        });
    }
}
