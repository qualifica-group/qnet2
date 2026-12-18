<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks;

use App\Models\WorkOrder;
use Illuminate\Support\Collection;

/**
 * The keys the legacy `GET /api/v2/orders?filter_service=X` adds after the 50
 * common keys for one service (spec 0464, legacy `buildSelectColumns`).
 */
interface ServiceBlock
{
    /**
     * The block for every commessa of the page, keys in legacy order, one query per source.
     *
     * @param  Collection<int, WorkOrder>  $workOrders  the page
     * @param  array<int, array<string, mixed>>  $commonRows  work order id => its common keys, already computed
     * @return array<int, array<string, mixed>> work order id => block keys
     */
    public function rows(Collection $workOrders, array $commonRows): array;
}
