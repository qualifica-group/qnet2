<?php

declare(strict_types=1);

namespace App\Services\Tree;

use App\Services\ProductCategories\CategoryHierarchy;
use Illuminate\Support\Facades\DB;

/**
 * The category levels of the "Albero" (specs 0445, 0447) from each record's
 * category ids (each module says which categories are its own):
 * "Categoria madre" = the root of the category; "Sottocategoria" = the
 * category itself (none when it is the root); "Funzione aziendale" = the
 * category's effective business function, computed on the fly (spec 0446).
 * A legacy category linked to a current one (`current_category_id`, e.g.
 * [OLD] FORMAZIONE -> Formazione) counts as the current one in the category
 * levels, as on the parent category menu pages.
 */
final class TreeCategoryKeys
{
    public function __construct(private readonly CategoryHierarchy $hierarchy) {}

    /**
     * @param  array<int, array<int, string>>  $categoriesByRecord
     * @return array{parent: array<int, array<int, string>>, sub: array<int, array<int, string>>}
     */
    public function parentAndSub(array $categoriesByRecord): array
    {
        $parentIdMap = $this->hierarchy->parentIdMap();
        $current = DB::table('product_categories')->whereNotNull('current_category_id')->pluck('current_category_id', 'id')
            ->map(static fn (mixed $id): int => (int) $id)->all();
        $fold = static fn (int $categoryId): string => (string) ($current[$categoryId] ?? $categoryId);
        $parent = [];
        $sub = [];

        foreach ($categoriesByRecord as $recordId => $categoryIds) {
            foreach ($categoryIds as $categoryId) {
                $categoryId = (int) $categoryId;
                $rootId = self::rootOf($categoryId, $parentIdMap);

                if ($rootId === null) {
                    continue;
                }

                $parent[$recordId][$fold($rootId)] = true;

                if ($categoryId !== $rootId) {
                    $sub[$recordId][$fold($categoryId)] = true;
                }
            }
        }

        $asKeys = static fn (array $set): array => array_map('strval', array_keys($set));

        return ['parent' => array_map($asKeys, $parent), 'sub' => array_map($asKeys, $sub)];
    }

    /**
     * The effective business functions of each record's categories, never a stored copy (spec 0446).
     *
     * @param  array<int, array<int, string>>  $categoriesByRecord
     * @return array<int, array<int, string>>
     */
    public function businessFunctions(array $categoriesByRecord): array
    {
        $functionIdByCategory = array_map(
            static fn (?array $summary): ?string => $summary === null ? null : (string) $summary['id'],
            $this->hierarchy->effectiveBusinessFunctionSummaries(),
        );

        return TreeKeyMaps::translate($categoriesByRecord, array_filter($functionIdByCategory, static fn (?string $id): bool => $id !== null));
    }

    /**
     * @param  array<int, int|null>  $parentIdMap
     */
    private static function rootOf(int $categoryId, array $parentIdMap): ?int
    {
        $seen = [];

        while (array_key_exists($categoryId, $parentIdMap) && ! isset($seen[$categoryId])) {
            $seen[$categoryId] = true;
            $parentId = $parentIdMap[$categoryId];

            if ($parentId === null) {
                return $categoryId;
            }

            $categoryId = $parentId;
        }

        return null;
    }
}
