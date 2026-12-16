<?php

declare(strict_types=1);

use App\Models\CompanySite;
use App\Models\CompanySiteBank;
use App\Models\CustomFieldDefinition;
use App\Models\CustomFieldValue;
use App\Models\PaymentMethod;
use App\Models\ProductCategory;
use App\Models\User;
use App\Models\WorkOrderPaymentStatus;
use Database\Seeders\QualificaCompanySiteLegacyDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Spec 0462 AC-003..AC-005: the sites imported before spec 0462 get their
 * legacy data in the qnet-2 shape, once.
 */
uses(RefreshDatabase::class);

/** A 1x1 transparent PNG: the legacy logo the fake serves. */
const COMPANY_SITE_SEEDER_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

/**
 * The definitions as the template had them before spec 0462.
 */
function legacyShapedSiteDefinitions(): void
{
    $users = ['entity_type' => 'users', 'cardinality' => 'one', 'for_select_resource' => 'users'];

    foreach (['accounting_manager_id', 'responsible_rda', 'responsible_tickets', 'responsible_proforma'] as $key) {
        CustomFieldDefinition::factory()->forEntity('company-sites')->ofType('relation')->create(['key' => $key, 'relation_target' => $users]);
    }

    foreach (['default_payment_id', 'iso_category_id', 'payment_status_deposit', 'quotation_header', 'commissions', 'status', 'company_type', 'proforma_progressive'] as $key) {
        CustomFieldDefinition::factory()->forEntity('company-sites')->ofType('integer')->create(['key' => $key]);
    }
}

/** The model with its legacy id (`old_id` is not mass assignable). */
function withLegacyId(object $model, int $legacyId): object
{
    $model->forceFill(['old_id' => $legacyId])->save();

    return $model;
}

/**
 * @return array<string, mixed> what `migration/company-sites` answers for the HQ
 */
function legacyHeadquartersRecord(): array
{
    return [
        'id' => 1,
        'name' => 'Qualifica Group Srl - HQ',
        'accounting_manager_id' => 127,
        'responsible_rda' => 441,
        'responsible_tickets' => 19,
        'default_payment_id' => 19,
        'iso_category_id' => 1,
        'payment_status_deposit' => 5,
        'quotation_header' => 'Header 1',
        'commissions' => true,
        'is_default' => true,
        'proforma_progressive' => 13082,
        'banks' => [
            ['id' => 1, 'name' => 'BANCA GENERALI SPA', 'iban' => 'IT16M0307502200CC8501028956', 'notes' => null, 'is_primary' => true],
            ['id' => 4, 'name' => 'Fineco Bank', 'iban' => 'IT81J0301503200000003672947', 'notes' => null, 'is_primary' => false],
        ],
        'logo' => ['url' => 'https://legacy.test/fileticket/logo.png', 'original_name' => 'logo.png', 'mime_type' => 'image/png', 'size' => 68],
    ];
}

function runCompanySiteLegacyDataSeeder(): void
{
    config(['migrations.legacy_files_base_url' => 'https://legacy.test']);
    Http::fake(['legacy.test/*' => Http::response(base64_decode(COMPANY_SITE_SEEDER_PNG), 200)]);
    fakeLegacyRealign('company-sites', [], [], [legacyHeadquartersRecord()]);

    test()->seed(QualificaCompanySiteLegacyDataSeeder::class);
}

beforeEach(function (): void {
    Storage::fake(config('attachments.disk'));
    legacyShapedSiteDefinitions();

    $this->rda = withLegacyId(User::factory()->create(), 441);
    $this->ticketsChosenInQnet = User::factory()->create();
    $this->proforma = User::factory()->create();
    $this->payment = withLegacyId(PaymentMethod::factory()->create(), 19);
    $this->category = withLegacyId(ProductCategory::factory()->create(), 1);
    $this->status = withLegacyId(WorkOrderPaymentStatus::factory()->create(), 5);

    $this->site = withLegacyId(CompanySite::factory()->create(['name' => 'Qualifica Group Srl - HQ']), 1);
    CustomFieldValue::create(['entity_type' => 'company-sites', 'entity_id' => $this->site->id, 'values' => [
        'accounting_manager_id' => 127,
        'responsible_rda' => 441,
        'responsible_tickets' => $this->ticketsChosenInQnet->id,
        'responsible_proforma' => $this->proforma->id,
        'default_payment_id' => 19,
        'iso_category_id' => 1,
        'payment_status_deposit' => 5,
        'quotation_header' => 3,
        'commissions' => 1,
        'status' => 1,
        'company_type' => 0,
        'proforma_progressive' => 12818,
    ]]);
});

it('AC-003: writes the responsibles with the right qnet-2 user and keeps the one chosen in qnet-2', function () {
    runCompanySiteLegacyDataSeeder();

    $site = $this->site->fresh();

    expect($site->responsible_rda_id)->toBe($this->rda->id)
        ->and($site->responsible_tickets_id)->toBe($this->ticketsChosenInQnet->id)
        ->and($site->responsible_proforma_id)->toBe($this->proforma->id)
        // Legacy user 127 was never migrated: left empty (reported as a warning).
        ->and($site->accounting_manager_id)->toBeNull();
});

it('AC-004: gives the custom fields their qnet-2 shape and brings default site, banks and logo', function () {
    runCompanySiteLegacyDataSeeder();

    $site = $this->site->fresh();
    $values = CustomFieldValue::query()->where('entity_id', $site->id)->sole()->values;

    expect($values['default_payment_id'])->toBe($this->payment->id)
        ->and($values['iso_category_id'])->toBe($this->category->id)
        ->and($values['payment_status_deposit'])->toBe($this->status->id)
        ->and($values['quotation_header'])->toBe('Header 1')
        ->and($values['commissions'])->toBeTrue()
        ->and($values['proforma_progressive'])->toBe(13082)
        ->and(array_intersect_key($values, array_flip(['responsible_rda', 'responsible_tickets', 'responsible_proforma', 'accounting_manager_id', 'status', 'company_type'])))->toBe([])
        ->and($site->is_default)->toBeTrue()
        ->and($site->banks()->orderBy('name')->pluck('is_primary', 'name')->all())->toBe(['BANCA GENERALI SPA' => true, 'Fineco Bank' => false])
        ->and($site->logo()->exists())->toBeTrue();

    $definitions = CustomFieldDefinition::query()->where('entity_type', 'company-sites')->pluck('type', 'key');

    expect($definitions['default_payment_id'])->toBe('relation')
        ->and($definitions['quotation_header'])->toBe('text')
        ->and($definitions['commissions'])->toBe('boolean')
        ->and($definitions->has('responsible_rda'))->toBeFalse()
        ->and($definitions->has('status'))->toBeFalse();
});

it('AC-005: running it again changes nothing', function () {
    runCompanySiteLegacyDataSeeder();
    $site = $this->site->fresh();
    $values = CustomFieldValue::query()->where('entity_id', $site->id)->sole()->values;

    runCompanySiteLegacyDataSeeder();

    expect($this->site->fresh()->only(array_keys(CompanySite::RESPONSIBLES)))->toBe($site->only(array_keys(CompanySite::RESPONSIBLES)))
        ->and(CustomFieldValue::query()->where('entity_id', $site->id)->sole()->values)->toBe($values)
        ->and(CompanySiteBank::query()->count())->toBe(2)
        ->and($site->attachments()->where('collection', CompanySite::LOGO_COLLECTION)->count())->toBe(1);
});

it('leaves the default site alone when qnet-2 already has one', function () {
    $other = CompanySite::factory()->create(['is_default' => true]);

    runCompanySiteLegacyDataSeeder();

    expect($other->fresh()->is_default)->toBeTrue()
        ->and($this->site->fresh()->is_default)->toBeFalse();
});
