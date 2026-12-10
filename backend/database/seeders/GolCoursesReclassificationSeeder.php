<?php

namespace Database\Seeders;

use App\Enums\QuoteLineType;
use App\Models\Product;
use App\Models\QuoteLine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One-shot (user request 2026-12-10):
 * `php artisan db:seed --class=GolCoursesReclassificationSeeder --force`.
 *
 * 34 course commesse of the GOL project F82E22000760007 came from the legacy with
 * their offer lines on the generic product "FOR_", so they sit in "[OLD] PROGETTI-"
 * while the other 97 courses of the same project are in "FOR_Classi_GOL". A commessa
 * born from an offer takes its category from the products of the offer's revenue
 * lines, so each "FOR_" line of these offers gets the GOL product its siblings use
 * for the same tariff (unit price): 131.63 class, 82.27 stage, 0.90 learner hour.
 * Quantities and amounts do not change. The "[OLD] PROGETTI-" line of their
 * opportunities moves to the category of those products.
 *
 * Commesse are matched by legacy id, products by legacy service id. A "FOR_" line
 * with another unit price is left as it is and reported. Re-running it changes
 * nothing. Written without activity log, like the import.
 */
class GolCoursesReclassificationSeeder extends Seeder
{
    /** Legacy ids (`work_orders.old_id`) of the 34 courses, read on 2026-12-10. */
    private const array LEGACY_WORK_ORDER_IDS = [
        17543, 17770, 17983, 18011, 18097, 18428, 18430, 18432, 18433, 18434, 18910, 18998,
        19001, 19002, 19046, 19080, 19081, 19082, 19083, 19084, 19085, 19086, 19087, 19276,
        19301, 19329, 19336, 19426, 19427, 19480, 19481, 19485, 19670, 20222,
    ];

    public const string LEGACY_PRODUCT_SOURCE = 'services';

    /** Legacy service id of the generic "FOR_" product. */
    public const int GENERIC_PRODUCT_LEGACY_ID = 1337;

    /** Unit price of a "FOR_" line => legacy service id of the GOL product with that tariff. */
    public const array GOL_PRODUCT_BY_UNIT_PRICE = [
        '131.63' => 1322, // FORMAZIONE INTERA CLASSE GOL
        '82.27' => 1494, // FORMAZIONE INTERA CLASSE GOL_STAGE
        '0.90' => 1326, // [OLD] RICAVO ORARIO DISCENTI GOL
    ];

    public function run(): void
    {
        $generic = $this->legacyProduct(self::GENERIC_PRODUCT_LEGACY_ID);
        $targets = collect(self::GOL_PRODUCT_BY_UNIT_PRICE)->map(fn (int $legacyId): Product => $this->legacyProduct($legacyId));
        $lines = $this->genericCourseLines($generic);

        $summary = DB::transaction(fn (): array => [
            // Step 1: each offer line on "FOR_" gets the GOL product of its tariff.
            'lines' => $this->replaceProducts($lines, $targets),
            // Step 2: the opportunities leave "[OLD] PROGETTI-" for the GOL category.
            'opportunities' => $this->moveOpportunityLines(
                $lines->pluck('quote.opportunity_id')->unique()->values(),
                $generic->category_id,
                $targets->first()->category_id,
            ),
        ]);

        $skipped = $lines->reject(fn (QuoteLine $line): bool => $targets->has($this->priceKey($line)));
        $this->command?->info(sprintf(
            'Righe offerta ricollegate ai prodotti GOL: %d. Opportunita\' spostate in FOR_Classi_GOL: %d. Righe lasciate su FOR_ (prezzo non previsto): %d%s.',
            $summary['lines'],
            $summary['opportunities'],
            $skipped->count(),
            $skipped->isEmpty() ? '' : ' (id '.implode(', ', $skipped->modelKeys()).')',
        ));
    }

    private function legacyProduct(int $legacyId): Product
    {
        return Product::query()
            ->where('old_source', self::LEGACY_PRODUCT_SOURCE)
            ->where('old_id', $legacyId)
            ->firstOrFail();
    }

    /**
     * @return Collection<int, QuoteLine>
     */
    private function genericCourseLines(Product $generic): Collection
    {
        return QuoteLine::query()
            ->with('quote:id,opportunity_id')
            ->where('line_type', QuoteLineType::Revenue->value)
            ->where('product_id', $generic->id)
            ->whereHas('workOrders', fn ($workOrders) => $workOrders->whereIn('work_orders.old_id', self::LEGACY_WORK_ORDER_IDS))
            ->get();
    }

    /**
     * @param  Collection<int, QuoteLine>  $lines
     * @param  Collection<string, Product>  $targets
     */
    private function replaceProducts(Collection $lines, Collection $targets): int
    {
        return $lines->sum(fn (QuoteLine $line): int => $targets->has($this->priceKey($line))
            ? DB::table('quote_lines')->where('id', $line->id)->update(['product_id' => $targets->get($this->priceKey($line))->id])
            : 0);
    }

    /**
     * The unique key is (opportunity_id, product_category_id): an opportunity that
     * already has the GOL category only loses its "[OLD] PROGETTI-" line.
     *
     * @param  Collection<int, int>  $opportunityIds
     */
    private function moveOpportunityLines(Collection $opportunityIds, int $fromCategoryId, int $toCategoryId): int
    {
        $lines = DB::table('opportunity_product_lines')
            ->whereIn('opportunity_id', $opportunityIds)
            ->where('product_category_id', $fromCategoryId)
            ->get(['id', 'opportunity_id']);
        $alreadyThere = DB::table('opportunity_product_lines')
            ->whereIn('opportunity_id', $lines->pluck('opportunity_id'))
            ->where('product_category_id', $toCategoryId)
            ->pluck('opportunity_id')
            ->all();

        foreach ($lines as $line) {
            $query = DB::table('opportunity_product_lines')->where('id', $line->id);
            in_array($line->opportunity_id, $alreadyThere, true)
                ? $query->delete()
                : $query->update(['product_category_id' => $toCategoryId, 'updated_at' => now()]);
        }

        return $lines->count();
    }

    private function priceKey(QuoteLine $line): string
    {
        return number_format((float) $line->unit_price, 2, '.', '');
    }
}
