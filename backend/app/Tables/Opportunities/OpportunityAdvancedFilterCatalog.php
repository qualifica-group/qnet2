<?php

namespace App\Tables\Opportunities;

use App\Enums\AdvancedFilterType;
use App\Enums\CategoryUsageArea;
use App\Tables\Shared\PresetListFilters;

/**
 * Advanced-filter catalogue for the `opportunities` domain (spec 0032/0040).
 * Curated from the domain's own derived columns (OpportunityColumnCatalog)
 * and the relations already eager-loaded by
 * OpportunitiesTableDefinition::baseQuery() — no invented column/relation.
 * `target` is the relation accessor name (generic whereHas-by-id via
 * AdvancedFilterApplier for every `relation` entry) or the real DB column.
 * `product_category` (amendment rev.3) targets the NESTED dot-path
 * `productLines.productCategory` (Eloquent's own `whereHas()` supports it);
 * `business_function` is applied by OpportunitiesTableDefinition through the
 * rows' categories, the business function being computed (spec 0446).
 * `operational_site` (spec 0056) has no relation-by-id equivalent (the site
 * has no own name) — it is a `text` search delegated to the shared
 * OperationalSiteColumn via OpportunitiesTableDefinition's
 * applyAdvancedFilter() override, mirroring LeadAdvancedFilterCatalog's own
 * `operational_site` entry.
 */
final class OpportunityAdvancedFilterCatalog
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function advancedFilters(): array
    {
        return [
            [
                'name' => 'registry',
                'label' => 'opportunities.advancedFilters.registry',
                'type' => AdvancedFilterType::Relation,
                'order' => 1,
                'required' => false,
                'visible' => true,
                'width' => 'md',
                'multiple' => true,
                'source' => ['resource' => 'registries'],
                'target' => 'registry',
            ],
            [
                'name' => 'referent',
                'label' => 'opportunities.advancedFilters.referent',
                'type' => AdvancedFilterType::Relation,
                'order' => 3,
                'required' => false,
                'visible' => true,
                'width' => 'md',
                'multiple' => true,
                'source' => ['resource' => 'referents'],
                'target' => 'referent',
            ],
            [
                'name' => 'commercial',
                'label' => 'opportunities.advancedFilters.commercial',
                'type' => AdvancedFilterType::Relation,
                'order' => 4,
                'required' => false,
                'visible' => true,
                'width' => 'md',
                'multiple' => true,
                'source' => ['resource' => 'referents'],
                'target' => 'commercial',
            ],
            [
                'name' => 'commercial_partner',
                'label' => 'opportunities.advancedFilters.commercial_partner',
                'type' => AdvancedFilterType::Relation,
                'order' => 5,
                'required' => false,
                'visible' => true,
                'width' => 'md',
                'multiple' => true,
                'source' => ['resource' => 'referents'],
                'target' => 'commercialPartner',
            ],
            [
                'name' => 'supervisor',
                'label' => 'opportunities.advancedFilters.supervisor',
                'type' => AdvancedFilterType::Relation,
                'order' => 6,
                'required' => false,
                'visible' => true,
                'width' => 'md',
                'multiple' => true,
                'source' => ['resource' => 'users'],
                'target' => 'supervisor',
            ],
            [
                'name' => 'managers',
                'label' => 'opportunities.advancedFilters.managers',
                'type' => AdvancedFilterType::Relation,
                'order' => 7,
                'required' => false,
                'visible' => true,
                'width' => 'md',
                'multiple' => true,
                'source' => ['resource' => 'users'],
                'target' => 'managers',
            ],
            [
                'name' => 'operational_site',
                'label' => 'opportunities.advancedFilters.operationalSite',
                'type' => AdvancedFilterType::Text,
                'order' => 8,
                'required' => false,
                'visible' => true,
                'width' => 'md',
                'multiple' => false,
                // Internal only: no real column/relation-by-id (the site has
                // no own name) — the domain override searches the site's
                // primary address line1.
                'target' => 'operational_site',
            ],
            [
                'name' => 'product_category',
                'label' => 'opportunities.advancedFilters.productCategory',
                'type' => AdvancedFilterType::Relation,
                'order' => 9,
                'required' => false,
                'visible' => true,
                'width' => 'md',
                'multiple' => true,
                // Spec 0389 rev.2: only the categories used in Opportunita'.
                'source' => ['resource' => 'product-categories', 'params' => ['include_inactive' => 1, ...PresetListFilters::areaParam(CategoryUsageArea::Opportunities)]],
                'target' => 'productLines.productCategory',
            ],
            [
                'name' => 'business_function',
                'label' => 'opportunities.advancedFilters.businessFunction',
                'type' => AdvancedFilterType::Relation,
                'order' => 10,
                'required' => false,
                'visible' => true,
                'width' => 'md',
                'multiple' => true,
                'source' => ['resource' => 'business-functions', 'params' => ['include_inactive' => 1]],
                // Spec 0446: applied by the table definition through the rows' categories (ProductLineBusinessFunctionFilter).
                'target' => 'productLines',
            ],
            [
                'name' => 'value_range',
                'label' => 'opportunities.advancedFilters.valueRange',
                'type' => AdvancedFilterType::NumberRange,
                'order' => 11,
                'required' => false,
                'visible' => true,
                'width' => 'sm',
                'multiple' => false,
                'target' => 'estimated_value',
            ],
            [
                'name' => 'created_range',
                'label' => 'opportunities.advancedFilters.createdRange',
                'type' => AdvancedFilterType::DateRange,
                'order' => 12,
                'required' => false,
                'visible' => true,
                'width' => 'md',
                'multiple' => false,
                'target' => 'created_at',
            ],
        ];
    }
}
