<?php

use App\Enums\ReferentContactScopeEnum;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\Referent;
use App\Models\ReferentType;
use Database\Seeders\QualificaCatalog\LegacyCommercialPartnerCatalogue;
use Database\Seeders\QualificaLegacyReporterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

// The reporter the legacy wrote on the GOL learner: the referent indicated in the
// collaborators' file, else the one with the same name, else a new "Segnalatore".
uses(RefreshDatabase::class);

beforeEach(function (): void {
    migrationsSuperAdminActor();
    $this->reporterType = ReferentType::factory()->create(['name' => QualificaLegacyReporterSeeder::REFERENT_TYPE]);
});

/** The n-th legacy opportunity the asset lists for a name. */
function legacyReporterOpportunity(string $name, int $nth = 0): int
{
    $entries = json_decode((string) file_get_contents(QualificaLegacyReporterSeeder::DATA_FILE), true);

    return $entries[$name]['opportunities'][$nth];
}

function legacyReporterQuote(int $opportunityOldId, ?int $reporterId = null): Quote
{
    $opportunity = Opportunity::factory()->create();
    $opportunity->forceFill(['old_id' => $opportunityOldId])->saveQuietly();

    return Quote::factory()->create(['opportunity_id' => $opportunity->id, 'reporter_id' => $reporterId])->refresh();
}

it('creates one external Segnalatore referent per name, shared by its spellings', function (): void {
    $first = legacyReporterQuote(legacyReporterOpportunity('Social'));
    $lowercase = legacyReporterQuote(legacyReporterOpportunity('social'));

    $this->seed(QualificaLegacyReporterSeeder::class);

    $reporter = Referent::query()->where('name', 'Social')->sole();

    expect($first->fresh()->reporter_id)->toBe($reporter->id)
        ->and($lowercase->fresh()->reporter_id)->toBe($reporter->id)
        ->and($reporter->referent_type_id)->toBe($this->reporterType->id)
        ->and($reporter->contact_scope)->toBe(ReferentContactScopeEnum::External);
});

it('links the referent the file indicates, then an existing one with the same name', function (): void {
    $indicated = Referent::factory()->create(['id' => 12503, 'name' => 'D001 segnalatore partner casalnuovo']);
    $sameName = Referent::factory()->create(['name' => 'GAETANO - diretto']);
    $fromFile = legacyReporterQuote(legacyReporterOpportunity('D001'));
    $byName = legacyReporterQuote(legacyReporterOpportunity('Diretto Gaetano'));
    $referents = Referent::query()->count();

    $this->seed(QualificaLegacyReporterSeeder::class);

    expect($fromFile->fresh()->reporter_id)->toBe($indicated->id)
        ->and($byName->fresh()->reporter_id)->toBe($sameName->id)
        ->and(Referent::query()->count())->toBe($referents);
});

// REQUIREMENT CHANGED 2026-12-15 (user: "non deve essere abbinato al primo, crealo nuovo"):
// namesakes are no longer resolved to the one most used as reporter.
it('creates a new Segnalatore when several referents share the name, and fixes the earlier pick', function (): void {
    [$first, $second] = Referent::factory()->count(2)->create(['name' => 'ROSARIO']);
    Quote::factory()->create(['reporter_id' => $second->id]);
    $empty = legacyReporterQuote(legacyReporterOpportunity('ROSARIO'));
    $picked = legacyReporterQuote(legacyReporterOpportunity('ROSARIO', 1), $first->id);

    $this->seed(QualificaLegacyReporterSeeder::class);
    $referents = Referent::query()->count();
    $this->seed(QualificaLegacyReporterSeeder::class);

    $created = Referent::query()->where('name', 'ROSARIO')->where('referent_type_id', $this->reporterType->id)->sole();
    expect($empty->fresh()->reporter_id)->toBe($created->id)
        ->and($picked->fresh()->reporter_id)->toBe($created->id)
        ->and(Referent::query()->count())->toBe($referents);
});

it('takes the referent chosen as commercial partner when namesakes share the name', function (): void {
    $other = Referent::factory()->create(['name' => 'Angelo Ferraro']);
    $partner = Referent::factory()->create(['id' => LegacyCommercialPartnerCatalogue::REFERENTS['Angelo Ferraro'], 'name' => 'Angelo Ferraro']);
    $quote = legacyReporterQuote(legacyReporterOpportunity('Angelo Ferraro'), $other->id);

    $this->seed(QualificaLegacyReporterSeeder::class);

    expect($quote->fresh()->reporter_id)->toBe($partner->id);
});

it('keeps a reporter already set, writes no activity, and changes nothing on a second run', function (): void {
    $existing = Referent::factory()->create();
    $kept = legacyReporterQuote(legacyReporterOpportunity('Social'), $existing->id);
    $filled = legacyReporterQuote(legacyReporterOpportunity('Social', 1));
    $updatedAt = $filled->updated_at;
    $activities = Activity::query()->where('subject_type', (new Quote)->getMorphClass())->count();

    $this->seed(QualificaLegacyReporterSeeder::class);
    $referents = Referent::query()->count();
    $this->seed(QualificaLegacyReporterSeeder::class);

    expect($kept->fresh()->reporter_id)->toBe($existing->id)
        ->and($filled->fresh()->reporter_id)->not->toBeNull()
        ->and($filled->fresh()->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and(Activity::query()->where('subject_type', (new Quote)->getMorphClass())->count())->toBe($activities)
        ->and(Referent::query()->count())->toBe($referents);
});
