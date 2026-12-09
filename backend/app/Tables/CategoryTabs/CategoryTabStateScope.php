<?php

declare(strict_types=1);

namespace App\Tables\CategoryTabs;

use App\Tables\RequestManagement\RequestManagementScopedTableDefinition;
use App\Tables\TableDefinition;

/**
 * Spec 0452: the key under which a grid's saved column layout and saved
 * filters are stored. A grid with category tabs (Gestione Richieste/Iscritti)
 * keeps them per tab, so what the operator changes in one tab stays there;
 * the "Tutte" tab and every other grid use the grid-level key. The parent
 * category menu pages of Offerte/Commesse/Opportunita' (spec 0439) are not
 * tabs: they share the grid-level filters by design, so they stay out.
 */
final class CategoryTabStateScope
{
    /** The grid-level key: "Tutte", and every grid without category tabs. */
    private const string GRID = '';

    private const string CATEGORY_PREFIX = 'category:';

    private const string ROOT_PREFIX = 'root:';

    public static function for(TableDefinition $definition, ?int $productCategoryId, ?int $branchId): string
    {
        if (! $definition instanceof RequestManagementScopedTableDefinition) {
            return self::GRID;
        }

        if ($branchId !== null) {
            return self::ROOT_PREFIX.$branchId;
        }

        return $productCategoryId === null ? self::GRID : self::CATEGORY_PREFIX.$productCategoryId;
    }
}
