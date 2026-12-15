<?php

use App\Enums\MigrationStatus;
use App\Models\MigrationRun;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\Referent;
use App\Models\ReferentType;
use App\Models\Registry;
use Database\Seeders\QualificaLegacyLearnerOpportunitySeeder;
use Database\Seeders\QualificaLegacyReporterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

// The learner cards the legacy created after the last import: read by `only_ids`,
// imported by the migration sources, then given partner and reporter.
uses(RefreshDatabase::class);

beforeEach(function (): void {
    migrationsSuperAdminActor();
    seedMigrationsConfig();
    legacyQuoteServiceProduct(10);
    ReferentType::factory()->create(['name' => QualificaLegacyReporterSeeder::REFERENT_TYPE]);

    // Legacy opportunity 173939 (customer 30627, offer 105570): partner "Marco Fedele",
    // reporter "PATRONATO ENAC QUALIANO (Fabiana)/FEDELE" in the seeders' assets.
    $items = [
        'registries' => [['id' => 30627, 'is_private' => true, 'company_name' => null, 'first_name' => 'Mario', 'last_name' => 'Rossi', 'tax_code' => 'RSSMRA80A01H501U', 'vat_number' => null]],
        'opportunities' => [['id' => 173939, 'registry_id' => 30627, 'title' => 'Richiesta corso di formazione per Mario Rossi']],
        'quotes' => [legacyQuoteRecord(['id' => 105570, 'opportunity_id' => 173939])],
    ];

    Http::fake(function (Request $request) use ($items) {
        $endpoint = basename((string) parse_url($request->url(), PHP_URL_PATH));

        return Http::response(['items' => $items[$endpoint] ?? [], 'pagination' => ['total' => count($items[$endpoint] ?? [])]]);
    });
});

it('imports the listed legacy records by only_ids, then gives the offer its partner and reporter', function (): void {
    $partner = Referent::factory()->create(['id' => 6315, 'name' => 'Marco Fedele']);

    $this->seed(QualificaLegacyLearnerOpportunitySeeder::class);

    $quote = Quote::query()->where('old_id', 105570)->sole();
    expect(Registry::query()->where('old_id', 30627)->sole()->personalData->tax_code)->toBe('RSSMRA80A01H501U')
        ->and($quote->opportunity->old_id)->toBe(173939)
        ->and($quote->commercial_partner_id)->toBe($partner->id)
        ->and($quote->reporter->name)->toBe('PATRONATO ENAC QUALIANO (Fabiana)/FEDELE')
        ->and(MigrationRun::query()->pluck('status', 'source')->all())->toBe(array_fill_keys(QualificaLegacyLearnerOpportunitySeeder::SOURCES, MigrationStatus::Completed));

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/opportunities') && str_contains((string) ($request->data()['only_ids'] ?? ''), '173939'));
});

it('creates nothing on a second run', function (): void {
    $this->seed(QualificaLegacyLearnerOpportunitySeeder::class);
    $counts = [Registry::query()->count(), Opportunity::query()->count(), Quote::query()->count(), Referent::query()->count()];

    $this->seed(QualificaLegacyLearnerOpportunitySeeder::class);

    expect([Registry::query()->count(), Opportunity::query()->count(), Quote::query()->count(), Referent::query()->count()])->toBe($counts)
        ->and(MigrationRun::query()->latest('id')->first()->skipped_rows)->toBe(1);
});
