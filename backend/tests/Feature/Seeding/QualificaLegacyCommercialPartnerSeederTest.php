<?php

use App\Enums\ReferentContactScopeEnum;
use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\Referent;
use App\Models\ReferentType;
use App\Models\Registry;
use App\Models\User;
use Database\Seeders\QualificaLegacyCommercialPartnerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Integrations\Formalab\Models\FormalabLearnerCommission;
use Spatie\Activitylog\Models\Activity;

// Spec 0427 D-8 revised: the legacy names the partner first (G.A.3 = hand-written
// partner), the collaborators' file covers the rest; the commissions are copied as
// the legacy has them.
uses(RefreshDatabase::class);

/**
 * The legacy endpoint, paged: the first item on the first page, the rest on the
 * second. It serves the items legacyPartnerFeed() set, none by default.
 */
beforeEach(function () {
    migrationsSuperAdminActor();
    seedMigrationsConfig();
    $this->legacyItems = [];

    Http::fake(function (Request $request) {
        $items = $this->legacyItems;
        $total = $items === [] ? 0 : QualificaLegacyCommercialPartnerSeeder::PAGE_SIZE + count($items) - 1;
        $firstPage = (int) ($request->data()['offset'] ?? 0) === 0;

        return Http::response(['items' => $firstPage ? array_slice($items, 0, 1) : array_slice($items, 1), 'pagination' => ['total' => $total]]);
    });
});

/**
 * @param  list<array<string, mixed>>  $items
 */
function legacyPartnerFeed(array $items): void
{
    test()->legacyItems = $items;
}

/**
 * @return array<string, mixed>
 */
function legacyPartnerItem(int $opportunityOldId, ?int $userOldId, ?array $commission = null, string $taxCode = 'RSSMRA80A01H703X'): array
{
    return ['id' => $opportunityOldId, 'opportunity_id' => $opportunityOldId, 'tax_code' => $taxCode,
        'commercial_partner_user_id' => $userOldId, 'commission' => $commission, 'warnings' => []];
}

/** The offer codes the file lists for a legacy partner name. */
function legacyPartnerCodes(string $name): array
{
    $offers = json_decode((string) file_get_contents(QualificaLegacyCommercialPartnerSeeder::DATA_FILE), true);

    return $offers[$name];
}

function legacyPartnerQuote(?string $code = null, ?int $partnerId = null, ?int $opportunityOldId = null): Quote
{
    $opportunity = Opportunity::factory()->create();
    if ($opportunityOldId !== null) {
        $opportunity->forceFill(['old_id' => $opportunityOldId])->saveQuietly();
    }

    $quote = Quote::factory()->create(['opportunity_id' => $opportunity->id, 'commercial_partner_id' => $partnerId]);
    if ($code !== null) {
        $quote->forceFill(['code' => $code])->saveQuietly();
    }

    return $quote->refresh();
}

function legacyPartnerUser(int $id, int $oldId, string $firstName, string $lastName): User
{
    $user = User::factory()->create(['id' => $id]);
    $user->forceFill(['old_id' => $oldId])->saveQuietly();
    $user->personalData()->create(['type' => 'individual', 'first_name' => $firstName, 'last_name' => $lastName]);

    return $user;
}

it('writes the partner of the file on the offers without one, keeps one set in qnet-2, quietly and once', function () {
    $annunziata = Referent::factory()->create(['id' => 1418]);
    $other = Referent::factory()->create();
    [$emptyCode, $setCode] = legacyPartnerCodes('Fernando Annunziata');
    $empty = legacyPartnerQuote($emptyCode);
    $set = legacyPartnerQuote($setCode, $other->id);
    Activity::query()->delete();
    $updatedAt = $empty->updated_at;
    $this->travel(1)->day();

    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);

    expect($empty->refresh()->commercial_partner_id)->toBe($annunziata->id)
        ->and($empty->updated_at)->toEqual($updatedAt)
        ->and($set->refresh()->commercial_partner_id)->toBe($other->id)
        ->and(Activity::query()->where('subject_type', $empty->getMorphClass())->count())->toBe(0);

    $snapshot = Quote::query()->orderBy('id')->get(['id', 'commercial_partner_id', 'updated_at'])->toArray();
    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);
    expect(Quote::query()->orderBy('id')->get(['id', 'commercial_partner_id', 'updated_at'])->toArray())->toBe($snapshot);
});

it('creates once the internal referent linked to a colleague without one', function () {
    $user = User::factory()->create(['id' => 79]);
    $user->personalData()->create(['type' => 'individual', 'first_name' => 'Laura', 'last_name' => 'Allegretta']);
    $quote = legacyPartnerQuote(legacyPartnerCodes('Laura')[0]);

    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);
    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);

    $referent = Referent::query()->where('user_id', 79)->sole();
    expect($referent->name)->toBe('Laura Allegretta')
        ->and($referent->contact_scope)->toBe(ReferentContactScopeEnum::Internal)
        ->and($quote->refresh()->commercial_partner_id)->toBe($referent->id);
});

it('uses the referent already linked to the colleague', function () {
    $user = User::factory()->create(['id' => 56]);
    $linked = Referent::factory()->create(['user_id' => $user->id]);
    $quote = legacyPartnerQuote(legacyPartnerCodes('Chiara Centracchio')[0]);

    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);

    expect($quote->refresh()->commercial_partner_id)->toBe($linked->id)
        ->and(Referent::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('leaves the offer empty when the referent or the user it names does not exist', function () {
    $unassigned = legacyPartnerQuote(legacyPartnerCodes('Anna Vitale')[0]);
    $missingReferent = legacyPartnerQuote(legacyPartnerCodes('Marco Fedele')[0]);

    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);

    expect($unassigned->refresh()->commercial_partner_id)->toBeNull()
        ->and($missingReferent->refresh()->commercial_partner_id)->toBeNull();
});

it('creates once the internal Commerciale referent of a name nobody has yet', function () {
    ReferentType::factory()->create(['name' => 'Commerciale']);
    $quote = legacyPartnerQuote(legacyPartnerCodes('CAF Gianluca Casoria')[0]);

    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);
    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);

    $referent = Referent::query()->where('name', 'CAF Gianluca Casoria')->sole();
    expect($referent->contact_scope)->toBe(ReferentContactScopeEnum::Internal)
        ->and($referent->referentType->name)->toBe('Commerciale')
        ->and($quote->refresh()->commercial_partner_id)->toBe($referent->id);
});

it('takes the partner the legacy names: the referent of the G.A.3 user, the catalogue one, a new one, the aliased account', function () {
    $linkedUser = legacyPartnerUser(29, 35, 'Fernando', 'Annunziata');
    $linked = Referent::factory()->create(['user_id' => $linkedUser->id]);
    legacyPartnerUser(342, 372, 'Angelo', 'Ferraro');
    $catalogue = Referent::factory()->create(['id' => 6403]);
    legacyPartnerUser(424, 500, 'Anna', 'Vitale');
    legacyPartnerUser(46, 140, 'Alessandra', 'Mentella');
    legacyPartnerUser(363, 401, 'Alessandra', 'Mentella');
    $byLinked = legacyPartnerQuote(opportunityOldId: 1);
    $byCatalogue = legacyPartnerQuote(opportunityOldId: 2);
    $byNew = legacyPartnerQuote(opportunityOldId: 3);
    $byAlias = legacyPartnerQuote(opportunityOldId: 4);
    $withoutUser = legacyPartnerQuote(opportunityOldId: 5);
    legacyPartnerFeed([
        legacyPartnerItem(1, 35), legacyPartnerItem(2, 372), legacyPartnerItem(3, 500),
        legacyPartnerItem(4, 401), legacyPartnerItem(5, null), legacyPartnerItem(6, 35),
    ]);

    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);
    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);

    $vitale = Referent::query()->where('user_id', 424)->sole();
    expect($byLinked->refresh()->commercial_partner_id)->toBe($linked->id)
        ->and($byCatalogue->refresh()->commercial_partner_id)->toBe($catalogue->id)
        ->and($vitale->name)->toBe('Anna Vitale')
        ->and($byNew->refresh()->commercial_partner_id)->toBe($vitale->id)
        ->and($byAlias->refresh()->commercial_partner_id)->toBe(Referent::query()->where('user_id', 46)->sole()->id)
        ->and(Referent::query()->where('user_id', 363)->exists())->toBeFalse()
        ->and($withoutUser->refresh()->commercial_partner_id)->toBeNull();
});

it('copies the commissions exactly as the legacy has them and keeps a row already in qnet-2', function () {
    $supplier = Registry::factory()->create();
    $supplier->forceFill(['old_id' => 19839])->saveQuietly();
    FormalabLearnerCommission::query()->create(['tax_code' => 'KEPTKEPT80A01H703X', 'percentage' => 10, 'amount' => null]);
    legacyPartnerFeed([
        legacyPartnerItem(1, null, ['percentage' => 50.0, 'amount' => 1478.82, 'supplier_registry_id' => 19839], ' ttndnl82m54f839g '),
        legacyPartnerItem(2, null, ['percentage' => null, 'amount' => 300.5, 'supplier_registry_id' => 777], 'MANUAL80A01H703X'),
        legacyPartnerItem(3, null, ['percentage' => 40.0, 'amount' => 1.0, 'supplier_registry_id' => null], 'KEPTKEPT80A01H703X'),
        legacyPartnerItem(4, null, ['percentage' => 50.0, 'amount' => -156.21, 'supplier_registry_id' => null], 'LOSSLOSS80A01H703X'),
    ]);

    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);
    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);

    $rows = FormalabLearnerCommission::query()->get()->keyBy('tax_code');
    expect($rows)->toHaveCount(4)
        ->and($rows['LOSSLOSS80A01H703X']->amount)->toBe(-156.21)
        ->and($rows['TTNDNL82M54F839G']->only(['percentage', 'amount', 'supplier_registry_id']))
        ->toBe(['percentage' => 50.0, 'amount' => 1478.82, 'supplier_registry_id' => $supplier->id])
        ->and($rows['MANUAL80A01H703X']->only(['percentage', 'amount', 'supplier_registry_id']))
        ->toBe(['percentage' => null, 'amount' => 300.5, 'supplier_registry_id' => null])
        ->and($rows['KEPTKEPT80A01H703X']->only(['percentage', 'amount']))->toBe(['percentage' => 10.0, 'amount' => null]);
});

it('puts the legacy tax code on the learner registry card without one, also an invalid or duplicated code', function () {
    $cards = [];
    foreach (['empty' => null, 'set' => 'BNCMRA80A41F839G', 'invalid' => null, 'taken' => null] as $key => $taxCode) {
        $registry = Registry::factory()->create();
        $registry->personalData()->create(['type' => 'individual', 'first_name' => 'Anna', 'last_name' => ucfirst($key), 'tax_code' => $taxCode]);
        $opportunity = Opportunity::factory()->create(['registry_id' => $registry->id]);
        $opportunity->forceFill(['old_id' => count($cards) + 1])->saveQuietly();
        $cards[$key] = $registry->personalData;
    }
    $other = Registry::factory()->create();
    $other->personalData()->create(['type' => 'individual', 'first_name' => 'Altra', 'last_name' => 'Persona', 'tax_code' => 'VRDLGU75C12F205G']);
    legacyPartnerFeed([
        legacyPartnerItem(1, null, taxCode: ' scngpp86r65l259w '),
        legacyPartnerItem(2, null, taxCode: 'RSSMRA80A01H703X'),
        legacyPartnerItem(3, null, taxCode: 'SCHNTN72M57F839V'),
        legacyPartnerItem(4, null, taxCode: 'VRDLGU75C12F205G'),
    ]);

    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);
    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);

    expect($cards['empty']->refresh()->tax_code)->toBe('SCNGPP86R65L259W')
        ->and($cards['set']->refresh()->tax_code)->toBe('BNCMRA80A41F839G')
        ->and($cards['invalid']->refresh()->tax_code)->toBe('SCHNTN72M57F839V')
        ->and($cards['taken']->refresh()->tax_code)->toBe('VRDLGU75C12F205G');
});

it('gives the offers left out of the file the partner name the legacy wrote, matched or created once', function () {
    ReferentType::factory()->create(['name' => 'Commerciale']);
    $names = json_decode((string) file_get_contents(QualificaLegacyCommercialPartnerSeeder::LEGACY_NAMES_FILE), true);
    $marilisa = Referent::factory()->create(['id' => 496]);
    $typo = legacyPartnerQuote(opportunityOldId: $names['TAGLIALATELA SCAFAT MARILISA'][0]);
    $place = legacyPartnerQuote(opportunityOldId: $names['Benevento'][0]);
    $set = legacyPartnerQuote(partnerId: $marilisa->id, opportunityOldId: $names['Anna Formisano'][0]);

    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);
    $this->seed(QualificaLegacyCommercialPartnerSeeder::class);

    $benevento = Referent::query()->where('name', 'Benevento')->sole();
    expect($typo->refresh()->commercial_partner_id)->toBe($marilisa->id)
        ->and($benevento->referentType->name)->toBe('Commerciale')
        ->and($place->refresh()->commercial_partner_id)->toBe($benevento->id)
        ->and($set->refresh()->commercial_partner_id)->toBe($marilisa->id);
});
