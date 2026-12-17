<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Models\WorkOrder;
use App\Services\Wea\Orders\Blocks\ServiceBlocks;
use Illuminate\Support\Collection;

/**
 * `GET /api/wea/orders` and `GET /api/wea/orders/{id}` (spec 0464): the commesse of qnet-2 in the
 * shape of the legacy order rows. The page is filtered and counted on the commesse, then every
 * record a row embeds is loaded once for the whole page.
 */
final class OrderListService
{
    public function __construct(
        private readonly OrderListQuery $query,
        private readonly OrderPageLoader $loader,
        private readonly OrderPresenter $presenter,
        private readonly OrderExtraKeys $extraKeys,
    ) {}

    /**
     * @param  array<string, mixed>  $filters  validated OrderIndexRequest input
     * @param  int|null  $serviceCode  the `filter_service`: it also picks the block after the common keys
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function page(array $filters, int $page, int $perPage, ?int $serviceCode): array
    {
        // Step 1: the filtered, counted and ordered page of commesse
        $query = $this->query->build($filters);
        $total = $query->count();
        $this->query->sort($query, $filters);

        $orders = $query->with('latestNote')->offset(($page - 1) * $perPage)->limit($perPage)->get();

        // Step 2: their rows, with the block of the service when the filter has one
        return ['items' => $this->rows($orders, $serviceCode), 'total' => $total];
    }

    /**
     * The row of one commessa: the common keys, as the legacy `getSingleOrderById`, then the keys WeA adds.
     *
     * @return array<string, mixed>
     */
    public function single(WorkOrder $order): array
    {
        $order->loadMissing('latestNote');

        return $this->rows($order->newCollection([$order]), null)[0];
    }

    /**
     * @param  Collection<int, WorkOrder>  $orders
     * @return list<array<string, mixed>>
     */
    private function rows(Collection $orders, ?int $serviceCode): array
    {
        if ($orders->isEmpty()) {
            return [];
        }

        // Step 1: the records of the whole page
        [$data, $money] = $this->loader->load($orders);

        // Step 2: the 50 common keys of each commessa
        $common = [];

        foreach ($orders as $order) {
            $common[$order->id] = $this->presenter->common($order, $data, $money);
        }

        // Step 3: the block of the service (one query per source)
        $blocks = ServiceBlocks::for($serviceCode)?->rows($orders, $common) ?? [];

        // Step 4: the keys WeA adds: the extra ones a block lacks, then the identity
        $extras = $this->extraKeys->rows($orders, $common);

        return $orders
            ->map(fn (WorkOrder $order): array => [
                ...$common[$order->id],
                ...(($blocks[$order->id] ?? []) + $extras[$order->id]),
                ...$this->presenter->identity($order, $data),
            ])
            ->values()
            ->all();
    }
}
