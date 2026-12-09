<?php

declare(strict_types=1);

namespace App\Services\Tree;

use App\Enums\TreeDimension;
use App\Models\OperationalSite;
use App\Support\OperationalSiteLabel;
use Illuminate\Support\Facades\DB;

/**
 * The display names of the "Albero" nodes (specs 0445, 0447): one query per
 * entity dimension, for the keys in use only; the module adds its own
 * dimensions (TreeSource::labelSources). An operational site: its alias or its
 * address. The working phase has no label here: the client translates its enum value.
 */
final class TreeLabels
{
    /** Table and name column of the dimensions shared by every module. */
    private const array SOURCES = [
        TreeDimension::BusinessFunction->value => ['business_functions', 'name'],
        TreeDimension::ParentCategory->value => ['product_categories', 'name'],
        TreeDimension::SubCategory->value => ['product_categories', 'name'],
        TreeDimension::Company->value => ['companies', 'denomination'],
        TreeDimension::CompanySite->value => ['company_sites', 'name'],
        TreeDimension::Commercial->value => ['referents', 'name'],
        TreeDimension::CommercialPartner->value => ['referents', 'name'],
        TreeDimension::Reporter->value => ['referents', 'name'],
        TreeDimension::Supervisor->value => ['users', 'name'],
        TreeDimension::Registry->value => ['registries', 'name'],
    ];

    private const int CHUNK = 1000;

    /**
     * @param  array<string, array<int, string>>  $keysByDimension  dimension => keys in use
     * @return array<string, array<string, string>> dimension => key => name
     */
    public function resolve(array $keysByDimension, TreeSource $source): array
    {
        $sources = [...self::SOURCES, ...$source->labelSources()];
        $labels = [];

        foreach ($keysByDimension as $dimension => $keys) {
            if ($dimension === TreeDimension::OperationalSite->value) {
                $labels[$dimension] = $this->operationalSiteLabels($keys);

                continue;
            }

            if (! isset($sources[$dimension])) {
                continue;
            }

            [$table, $column] = $sources[$dimension];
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
