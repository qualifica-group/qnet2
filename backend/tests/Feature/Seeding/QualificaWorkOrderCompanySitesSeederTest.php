<?php

use App\Models\Company;
use App\Models\CompanySite;
use App\Models\OperationalSite;
use App\Models\Quote;
use App\Models\WorkOrder;
use Database\Seeders\QualificaWorkOrderCompanySitesSeeder as CompanySitesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

/**
 * The offers behind the commesse of the 2026-12-09 file take its company,
 * company site and operational site, only where the offer is still as read.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    // The targets of the file, plus the "from" ids the chosen entries read
    foreach (CompanySitesSeeder::COMPANIES as $id => $name) {
        Company::factory()->create(['id' => $id, 'denomination' => $name]);
    }
    foreach (CompanySitesSeeder::COMPANY_SITES as $id => [$name, $companyId]) {
        CompanySite::factory()->create(['id' => $id, 'name' => $name, 'company_id' => $companyId]);
    }
    foreach (CompanySitesSeeder::OPERATIONAL_SITES as $id => $alias) {
        OperationalSite::factory()->create(['id' => $id, 'alias' => $alias]);
    }
});

/** An offer with its code and fields, behind a commessa with the given legacy id. */
function companySitesQuote(string $code, int $workOrderOldId, array $fields): Quote
{
    $quote = Quote::factory()->create($fields);
    $quote->forceFill(['code' => $code])->saveQuietly();
    WorkOrder::factory()->create(['quote_id' => $quote->id])->forceFill(['old_id' => $workOrderOldId])->saveQuietly();

    return $quote;
}

function companySitesReferences(Quote $quote): array
{
    return $quote->fresh()->only(['company_id', 'company_site_id', 'operational_site_id']);
}

it('gives the offer of a listed commessa the company, site and operational site of the file', function (): void {
    $companyChange = companySitesQuote('QUO-1663', 2353, ['company_id' => 18, 'company_site_id' => 43, 'operational_site_id' => 1]);
    $siteChange = companySitesQuote('QUO-23275', 12327, ['company_id' => 18, 'company_site_id' => 43, 'operational_site_id' => 1]);

    $this->seed(CompanySitesSeeder::class);

    expect(companySitesReferences($companyChange))->toBe(['company_id' => 16, 'company_site_id' => 40, 'operational_site_id' => 1])
        ->and(companySitesReferences($siteChange))->toBe(['company_id' => 18, 'company_site_id' => 43, 'operational_site_id' => 27])
        ->and(Activity::query()->where('subject_id', $companyChange->id)->where('subject_type', $companyChange->getMorphClass())->where('event', 'updated')->exists())->toBeTrue();
});

it('leaves alone an offer changed after the report', function (): void {
    $changed = companySitesQuote('QUO-1691', 8514, ['company_id' => 10, 'company_site_id' => 12]);

    $this->seed(CompanySitesSeeder::class);

    expect(companySitesReferences($changed))->toMatchArray(['company_id' => 10, 'company_site_id' => 12]);
});

it('changes nothing on a second run', function (): void {
    $quote = companySitesQuote('QUO-1663', 2353, ['company_id' => 18, 'company_site_id' => 43]);
    $this->seed(CompanySitesSeeder::class);
    $activities = Activity::query()->count();

    $this->seed(CompanySitesSeeder::class);

    expect(companySitesReferences($quote))->toMatchArray(['company_id' => 16, 'company_site_id' => 40])
        ->and(Activity::query()->count())->toBe($activities);
});

it('stops before any write when a target id names something else', function (): void {
    $quote = companySitesQuote('QUO-1663', 2353, ['company_id' => 18, 'company_site_id' => 43]);
    Company::query()->whereKey(16)->update(['denomination' => 'Another company']);

    expect(fn () => $this->seed(CompanySitesSeeder::class))->toThrow(RuntimeException::class);
    expect(companySitesReferences($quote))->toMatchArray(['company_id' => 18, 'company_site_id' => 43]);
});
