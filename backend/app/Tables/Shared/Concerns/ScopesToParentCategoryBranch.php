<?php

declare(strict_types=1);

namespace App\Tables\Shared\Concerns;

use App\Tables\Shared\PresetListFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The `ProductCategoryScopable` side of a list page reached from a parent
 * category menu entry (spec 0439): Commesse, Offerte and Opportunita'
 * narrowed to one parent category, the way the legacy "Commesse ISO" pages
 * were. The rows are narrowed by the domain's OWN "Categoria madre" filter
 * with that one root, so the actor's limits and linked legacy roots apply
 * exactly as in the filter; the `attr.*` columns follow that root.
 *
 * The using class must expose `private readonly TableDefinition $inner`.
 */
trait ScopesToParentCategoryBranch
{
    private ?int $parentCategoryBranch = null;

    /** The list pages narrow by parent category only: a single-category scope does not apply to them. */
    public function scopeToProductCategory(?int $productCategoryId): void {}

    public function scopeToProductCategoryBranch(?int $rootId): void
    {
        $this->parentCategoryBranch = $rootId;
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function narrowToParentCategoryBranch(Builder $query): void
    {
        if ($this->parentCategoryBranch === null) {
            return;
        }

        foreach ($this->inner->advancedFilters() as $descriptor) {
            if (($descriptor['name'] ?? null) === PresetListFilters::PARENT_CATEGORY) {
                $this->inner->applyAdvancedFilter($query, PresetListFilters::PARENT_CATEGORY, $descriptor, [$this->parentCategoryBranch]);

                return;
            }
        }
    }

    /**
     * The advanced filters the `attr.*` columns follow: the page's parent
     * category wins over the filter's own value, which the page hides.
     *
     * @param  array<string, mixed>  $advancedFilters
     * @return array<string, mixed>
     */
    protected function attributeColumnFilters(array $advancedFilters): array
    {
        return $this->parentCategoryBranch === null
            ? $advancedFilters
            : [...$advancedFilters, PresetListFilters::PARENT_CATEGORY => [$this->parentCategoryBranch]];
    }
}
