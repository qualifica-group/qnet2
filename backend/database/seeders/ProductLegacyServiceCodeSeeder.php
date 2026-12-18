<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Migrations\Realign\LegacyRealignClient;
use App\Migrations\Sources\ProductsSource;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One-shot (spec 0464, D-10, user request 2026-12-17), after the migrations:
 * `php artisan db:seed --class=ProductLegacyServiceCodeSeeder --force`.
 *
 * Every product imported from the legacy `services` takes the `spec_service`
 * of its legacy service as `legacy_service_code`, the code WeA filters the
 * commesse by (`/api/wea/orders?filter_service=`). A product the legacy no
 * longer sends keeps its value.
 *
 * Needs the legacy migration API with `spec_service` and `only_ids` on
 * `migration/products`. Writes through the query builder: no activity entry,
 * `updated_at` unchanged. Re-running it changes nothing.
 */
class ProductLegacyServiceCodeSeeder extends Seeder
{
    private const string ENDPOINT = 'products';

    private const int LEGACY_TIMEOUT_SECONDS = 120;

    public function run(): void
    {
        // A legacy page of 100 records is slower than one import page; the client reads the timeout when built.
        config(['migrations.timeout' => self::LEGACY_TIMEOUT_SECONDS]);
        $client = app(LegacyRealignClient::class);
        $updated = 0;

        DB::table('products')
            ->where('old_source', ProductsSource::OLD_SOURCE)
            ->whereNotNull('old_id')
            ->select(['id', 'old_id', 'legacy_service_code'])
            ->chunkById(LegacyRealignClient::MAX_IDS_PER_REQUEST, function (Collection $rows) use ($client, &$updated): void {
                $products = $rows->keyBy(static fn (object $row): string => (string) $row->old_id);

                foreach ($client->records(self::ENDPOINT, $products->keys()->all()) as $record) {
                    $product = $products->get((string) ($record['id'] ?? ''));
                    $code = is_numeric($record['spec_service'] ?? null) ? (int) $record['spec_service'] : null;

                    $current = $product?->legacy_service_code === null ? null : (int) $product->legacy_service_code;

                    if ($product !== null && $current !== $code) {
                        $updated += DB::table('products')->where('id', $product->id)->update(['legacy_service_code' => $code]);
                    }
                }
            });

        $this->command?->info("Prodotti con il codice servizio del legacy aggiornato: {$updated}.");
    }
}
