<?php

declare(strict_types=1);

namespace App\Services\Tree;

use App\Enums\TreeDimension;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * What one module brings to the shared "Albero" (spec 0447, D-1): its records,
 * the group keys of each record per level, the values summed on every node and
 * the rows of a node's popup. TreeBuilder and TreeRecords do the rest.
 */
interface TreeSource
{
    /**
     * The levels the module offers.
     *
     * @return array<int, TreeDimension>
     */
    public function dimensions(): array;

    /**
     * The model whose `viewAny` gates the tree.
     *
     * @return class-string<Model>
     */
    public function modelClass(): string;

    /** Select of the ids of the records the actor sees, narrowed to the menu page's parent category. */
    public function ids(?int $parentCategoryId, User $actor): QueryBuilder;

    /**
     * The record ids (ascending) and, per requested dimension AND always for
     * the client (`registry`, the "Clienti" count), the keys of each record.
     *
     * @param  array<int, TreeDimension>  $dimensions
     * @return array{ids: array<int, int>, keys: array<string, array<int, array<int, string>>>}
     */
    public function keys(QueryBuilder $ids, array $dimensions): array;

    /**
     * The integer values summed on each node, per record; null for a value the actor may not see.
     *
     * @return array<string, array<int, int>|null>
     */
    public function values(QueryBuilder $ids, User $actor): array;

    /**
     * Table and name column of the module's own entity dimensions (the shared ones are TreeLabels').
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public function labelSources(): array;

    /**
     * The dimensions whose names the popup rows show, besides the client.
     *
     * @return array<int, TreeDimension>
     */
    public function recordDimensions(): array;

    /**
     * The popup rows of $ids, newest first.
     *
     * @param  array<int, int>  $ids
     * @param  array<string, array<int, array<int, string>>>  $keys
     * @param  array<string, array<string, string>>  $names  dimension => key => name
     * @param  array<string, array<int, int>|null>  $values
     * @return array<int, array<string, mixed>>
     */
    public function records(array $ids, array $keys, array $names, array $values): array;
}
