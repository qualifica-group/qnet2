<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Quote;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * One-shot (user request 2026-12-17, file commesse-2026-12-09_tutte_2026-12-09.xlsx,
 * taken as the truth): company, company site and operational site of the offers
 * behind 1.220 commesse, 1.160 offers. A commessa reads all three from its offer,
 * so only the offer is written. Source columns: "Societa'" (company), "Filiale"
 * (operational site; the file's "Sede operativa" is Qnet's own text); the company
 * site is the only one of the right company, the HQ for Formazione e Lavoro
 * (user decision 2026-12-17). Proformas and invoices are left as they are.
 *
 * assets/work-order-company-sites-2026-12-09.json holds one entry per offer: its
 * code, the commesse (legacy id) behind it, the changed fields as read on the
 * production copy (`from`) and as they must be (`to`). An offer is written only
 * when its fields are still `from`; already `to` counts as done, anything else is
 * left alone and listed. Written through the model, so every change is in the
 * offer's history. A second run changes nothing.
 * `php artisan db:seed --class=QualificaWorkOrderCompanySitesSeeder --force`
 */
final class QualificaWorkOrderCompanySitesSeeder extends Seeder
{
    public const string DATA_FILE = __DIR__.'/assets/work-order-company-sites-2026-12-09.json';

    /** The targets of the file, checked by name: on a database where an id names something else the seeder stops. */
    public const array COMPANIES = [
        10 => 'Qualifica Group Academy srl',
        15 => 'Qualifica Group Formazione e Lavoro Impresa sociale srl',
        16 => 'Qualifica Group proj srl',
        18 => 'QUALIFICA GROUP srl',
    ];

    /** Company site id => [name, company id]. */
    public const array COMPANY_SITES = [
        12 => ['Qualifica Group Academy Srl - Sede Mondragone', 10],
        17 => ['QUALIFICA GROUP FORMAZIONE E LAVORO IMPRESA SOCIALE SRL - HQ', 15],
        40 => ['Qualifica Group proj Srl - HQ', 16],
        43 => ['Qualifica Group Srl - HQ', 18],
    ];

    public const array OPERATIONAL_SITES = [
        1 => 'FRATTAMAGGIORE 1 (HQ)',
        7 => 'Benevento 1',
        12 => 'Caltanissetta',
        27 => 'Frattamaggiore 2',
        29 => 'Giugliano in Campania',
        60 => 'Roma',
    ];

    /** @var array<string, int> */
    private array $totals = ['updated' => 0, 'done' => 0, 'changed' => 0, 'missing' => 0];

    /** @var list<string> */
    private array $skipped = [];

    public function run(): void
    {
        // Step 1: the targets are the ones the file was built on
        $this->assertTargets();

        // Step 2: each offer still as read moves to the file's values
        DB::transaction(function (): void {
            foreach ($this->entries() as $entry) {
                $this->apply($entry);
            }
        });

        // Step 3: what was written and what was left alone
        $this->report();
    }

    /**
     * @param  array{quote: string, work_orders: list<int>, from: array<string, int|null>, to: array<string, int>}  $entry
     */
    private function apply(array $entry): void
    {
        $quote = $this->quote($entry);

        if ($quote === null) {
            return;
        }

        $current = $quote->only(array_keys($entry['to']));

        if ($current == $entry['to']) {
            $this->totals['done']++;

            return;
        }

        if ($current != $entry['from']) {
            $this->skip('changed', $entry['quote'], 'modificata dopo il report, lasciata com\'e\'');

            return;
        }

        $quote->update($entry['to']);
        $this->totals['updated']++;
    }

    /**
     * The offer of the entry's commesse, only when it is the one the file names.
     *
     * @param  array{quote: string, work_orders: list<int>}  $entry
     */
    private function quote(array $entry): ?Quote
    {
        $quoteIds = DB::table('work_orders')->whereIn('old_id', $entry['work_orders'])->distinct()->pluck('quote_id');
        $quote = $quoteIds->count() === 1 ? Quote::query()->find($quoteIds->first()) : null;

        if ($quote?->code !== $entry['quote']) {
            $this->skip('missing', $entry['quote'], 'commessa o offerta non trovata');

            return null;
        }

        return $quote;
    }

    /**
     * @return list<array{quote: string, work_orders: list<int>, from: array<string, int|null>, to: array<string, int>}>
     */
    private function entries(): array
    {
        return json_decode((string) file_get_contents(self::DATA_FILE), true, flags: JSON_THROW_ON_ERROR);
    }

    private function assertTargets(): void
    {
        $companies = DB::table('companies')->whereIn('id', array_keys(self::COMPANIES))->pluck('denomination', 'id')->all();
        $sites = DB::table('company_sites')->whereIn('id', array_keys(self::COMPANY_SITES))->get(['id', 'name', 'company_id'])->keyBy('id');
        $operational = DB::table('operational_sites')->whereIn('id', array_keys(self::OPERATIONAL_SITES))->pluck('alias', 'id')->all();

        foreach (self::COMPANIES as $id => $name) {
            $this->assertName("societa' {$id}", $companies[$id] ?? null, $name);
        }

        foreach (self::COMPANY_SITES as $id => [$name, $companyId]) {
            $this->assertName("sede {$id}", $sites[$id]->name ?? null, $name);
            $this->assertName("societa' della sede {$id}", (string) ($sites[$id]->company_id ?? ''), (string) $companyId);
        }

        foreach (self::OPERATIONAL_SITES as $id => $alias) {
            $this->assertName("sede operativa {$id}", $operational[$id] ?? null, $alias);
        }
    }

    private function assertName(string $subject, ?string $actual, string $expected): void
    {
        if ($actual !== $expected) {
            throw new RuntimeException(sprintf('La %s non e\' "%s": seeder interrotto, nulla e\' stato modificato.', $subject, $expected));
        }
    }

    private function skip(string $total, string $quoteCode, string $reason): void
    {
        $this->totals[$total]++;
        $this->skipped[] = "{$quoteCode}: {$reason}";
    }

    private function report(): void
    {
        $this->command?->info(sprintf(
            'Offerte corrette: %d. Gia\' corrette: %d. Modificate dopo il report (non toccate): %d. Non trovate: %d.',
            ...array_values($this->totals),
        ));

        foreach ($this->skipped as $line) {
            $this->command?->warn($line);
        }
    }
}
