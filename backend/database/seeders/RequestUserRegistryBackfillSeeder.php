<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Quote;
use App\Models\Registry;
use App\Services\Quotes\QuoteAttributeValueWriter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

/**
 * One-shot (user request 2026-12-16):
 * `php artisan db:seed --class=RequestUserRegistryBackfillSeeder --force`.
 *
 * Fills the "Anagrafica Utente" flexible field (`user_registry`) of 15
 * Orientamento specialistico requests whose client was moved from the
 * person's own registry to "Regione Campania_APL_PAL" and the field left
 * empty (export request-management-export-58):
 *  - 13 from the activity log: the `from` registry of the request's latest
 *    client transfer (`registry_transferred`). 33116 is among them: it stays
 *    on the Regione with its commessa (proforma issued), only the field is
 *    filled (user decision 2026-12-16);
 *  - 2 born with the Regione as client (no transfer in the log): the one
 *    registry carrying the person's name the opportunity is named after,
 *    confirmed by the user.
 * Request 32977 (Pagano Vincenzo) has no registry of its own and is left out.
 *
 * Written through the app's attribute writer (validation, normalization, the
 * fields shared with the work orders), quietly, with a `user_registry.backfilled`
 * entry on the request. A field already filled is never overwritten, so
 * re-running it changes nothing.
 */
class RequestUserRegistryBackfillSeeder extends Seeder
{
    private const string FIELD = 'user_registry';

    private const string TRANSFER_EVENT = 'registry_transferred';

    private const string BACKFILLED_EVENT = 'user_registry.backfilled';

    private const string SOURCE_LOG = 'activity_log';

    private const string SOURCE_NAME = 'name_match';

    /** @var list<int> */
    private const array FROM_LOG_QUOTE_IDS = [33126, 33116, 33113, 33109, 32954, 32952, 32926, 32897, 32888, 32885, 32789, 32737, 32133];

    /** @var array<int, int> quote id => registry id */
    private const array NAME_MATCHED = [32913 => 21768, 29514 => 30374];

    public function __construct(private readonly QuoteAttributeValueWriter $attributeWriter) {}

    public function run(): void
    {
        // Step 1: the registry each request had, from the log or from the name.
        $targets = [];

        foreach (self::FROM_LOG_QUOTE_IDS as $quoteId) {
            $targets[$quoteId] = [$this->transferredFrom($quoteId), self::SOURCE_LOG];
        }

        foreach (self::NAME_MATCHED as $quoteId => $registryId) {
            $targets[$quoteId] = [$registryId, self::SOURCE_NAME];
        }

        // Step 2: write the field where it is still empty.
        $filled = 0;

        foreach ($targets as $quoteId => [$registryId, $source]) {
            $outcome = $this->fill($quoteId, $registryId, $source);
            $filled += $outcome === 'filled' ? 1 : 0;
            $this->command?->line(sprintf('Q%d -> %s: %s', $quoteId, $registryId ?? '-', $outcome));
        }

        $this->command?->info(sprintf('%d of %d request(s) filled.', $filled, count($targets)));
    }

    /** The registry the request's client was moved away from, last transfer first. */
    private function transferredFrom(int $quoteId): ?int
    {
        $transfer = Activity::query()
            ->where('subject_type', (new Quote)->getMorphClass())
            ->where('subject_id', $quoteId)
            ->where('event', self::TRANSFER_EVENT)
            ->orderByDesc('id')
            ->first();

        $registryId = $transfer?->properties['from']['id'] ?? null;

        return is_numeric($registryId) ? (int) $registryId : null;
    }

    private function fill(int $quoteId, ?int $registryId, string $source): string
    {
        $quote = Quote::query()->find($quoteId);

        if ($quote === null) {
            return 'skipped, request not found';
        }

        if (($quote->attribute_values[self::FIELD] ?? null) !== null) {
            return 'skipped, already filled';
        }

        if ($registryId === null || ! Registry::query()->whereKey($registryId)->exists()) {
            return 'skipped, no registry';
        }

        try {
            DB::transaction(fn () => $this->write($quote, $registryId, $source));
        } catch (ValidationException $exception) {
            return 'skipped, '.$exception->getMessage();
        }

        return 'filled';
    }

    private function write(Quote $quote, int $registryId, string $source): void
    {
        $changed = [];
        $old = [];
        $this->attributeWriter->apply($quote, [self::FIELD => $registryId], $changed, $old);
        $quote->saveQuietly();

        activity($quote->getTable())
            ->performedOn($quote)
            ->event(self::BACKFILLED_EVENT)
            ->withProperties(['registry_id' => $registryId, 'source' => $source])
            ->log('Anagrafica Utente filled from the registry the request had');
    }
}
