<?php

declare(strict_types=1);

namespace App\Services\Tree;

use App\Tables\AbstractTableDefinition;
use App\Tables\Shared\PresetListFilters;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * The records of an "Albero" read off the module's list (spec 0447, D-2): the
 * rows its grid lists to the authenticated user (visibility scope, usage area)
 * narrowed by the menu page's parent category with the grid's own rule, none
 * of the list filters. The grid reads the actor from the request, as here.
 */
final class TableTreeScope
{
    /** Select of the ids, to be used as a subquery. */
    public static function ids(AbstractTableDefinition $definition, string $idColumn, ?int $parentCategoryId): QueryBuilder
    {
        $query = $definition->baseQuery();

        if ($parentCategoryId !== null) {
            $definition->applyAdvancedFilter($query, PresetListFilters::PARENT_CATEGORY, [], [$parentCategoryId]);
        }

        return $query->reorder()->select($idColumn)->toBase();
    }
}
