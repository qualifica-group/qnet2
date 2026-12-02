<?php

declare(strict_types=1);

namespace App\Services\WorkOrders\Tree;

use App\Enums\WorkOrderTreeDimension;
use App\Models\OperationalSite;
use App\Support\OperationalSiteLabel;
use Illuminate\Support\Facades\DB;

/**
 * The display names of the Albero nodes (spec 0445): one query per entity
 * dimension, for the keys in use only (an operational site: its alias or its
 * address). The working phase has no label here: the client translates its
 * enum value.
 */
final class WorkOrderTreeLabels
{
    /** Table and name column of each entity dimension. */
    private const array SOURCES = [
        WorkOrderTreeDimension::BusinessFunction->value => ['business_functions', 'name'],
        WorkOrderTreeDimension::Company->value => ['companies', 'denomination'],
        WorkOrderTreeDimension::CompanySite->value => ['company_sites', 'name'],
        WorkOrderTreeDimension::Commercial->value => ['referents', 'name'],
        WorkOrderTreeDimension::CommercialPartner->value => ['referents', 'name'],
        WorkOrderTreeDimension::Reporter->value => ['referents', 'name'],
        WorkOrderTreeDimension::ParentCategory->value => ['product_categories', 'name'],
        WorkOrderTreeDimension::SubCategory->value => ['product_categories', 'name'],
        WorkOrderTreeDimension::WorkflowStatus->value => ['work_order_workflow_statuses', 'name'],
        WorkOrderTreeDimension::Supervisor->value => ['users', 'name'],
        WorkOrderTreeDimension::Registry->value => ['registries', 'name'],
    ];

    private const int CHUNK = 1000;

    /**
     * @param  array<string, array<int, string>>  $keysByDimension  dimension => keys in use
     * @return array<string, array<string, string>> dimension => key => name
     */
    public function resolve(array $keysByDimension): array
    {
        $labels = [];

        foreach ($keysByDimension as $dimension => $keys) {
            if ($dimension === WorkOrderTreeDimension::OperationalSite->value) {
                $labels[$dimension] = $this->operationalSiteLabels($keys);

                continue;
            }

            if (! isset(self::SOURCES[$dimension])) {
                continue;
            }

            [$table, $column] = self::SOURCES[$dimension];
            $labels[$dimension] = [];

            foreach (array_chunk(array_map('intval', $keys), self::CHUNK) as $chunk) {
                foreach (DB::table($table)->whereIn('id', $chunk)->pluck($column, 'id') as $id => $name) {
                    $labels[$dimension][(string) $id] = (string) $name;
                }
            }
        }

        return $labels;
    }

    /**
     * An operational site has no name of its own: its alias, else its address label (OperationalSiteLabel).
     *
     * @param  array<int, string>  $keys
     * @return array<string, string>
     */
    private function operationalSiteLabels(array $keys): array
    {
        $labels = [];

        foreach (array_chunk(array_map('intval', $keys), self::CHUNK) as $chunk) {
            foreach (OperationalSite::query()->with('addresses.city')->whereIn('id', $chunk)->get() as $site) {
                $labels[(string) $site->id] = OperationalSiteLabel::displayName($site);
            }
        }

        return $labels;
    }
}
