<?php

use App\Models\City;
use App\Models\Country;
use App\Models\Province;
use App\Models\State;
use App\Models\User;
use App\Services\DocumentLayouts\Rendering\DocxToPdfConverter;
use App\Services\NavigationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Shared helpers (engineering.md §1.2)
|--------------------------------------------------------------------------
|
| Canonical, single-definition versions of global helpers that used to be
| declared behind a per-file `if (! function_exists(...))` guard in several
| Feature test files with DIVERGENT bodies — whichever file's copy loaded
| first silently decided the behaviour for every other file in the run.
| Loaded once, here, before any test file: the guard in each of those files
| now finds the function already defined and never redeclares it locally.
|
*/

require_once __DIR__.'/Helpers/MigrationHelpers.php';
require_once __DIR__.'/Helpers/MigrationStepHelpers.php';
require_once __DIR__.'/Helpers/QuoteMigrationHelpers.php';
require_once __DIR__.'/Helpers/WorkOrderMigrationHelpers.php';
require_once __DIR__.'/Helpers/TaskMigrationHelpers.php';
require_once __DIR__.'/Helpers/LegacyRealignHelpers.php';
require_once __DIR__.'/Helpers/PurchaseRequestMigrationHelpers.php';
require_once __DIR__.'/Helpers/PurchaseOrderMigrationHelpers.php';
require_once __DIR__.'/Helpers/AiMemoryHelpers.php';
require_once __DIR__.'/Helpers/AiSpendHelpers.php';
require_once __DIR__.'/Helpers/TaskHelpers.php';
require_once __DIR__.'/Helpers/TaskConfigHelpers.php';
require_once __DIR__.'/Helpers/ProductHelpers.php';
require_once __DIR__.'/Helpers/QuoteHelpers.php';
require_once __DIR__.'/Helpers/AgentSalesReportHelpers.php';
require_once __DIR__.'/Helpers/CommissionRecalculationHelpers.php';
require_once __DIR__.'/Helpers/ProjectHelpers.php';
require_once __DIR__.'/Helpers/RoleAbilityHelpers.php';
require_once __DIR__.'/Helpers/PaymentMethodHelpers.php';
require_once __DIR__.'/Helpers/DeletionHelpers.php';
require_once __DIR__.'/Helpers/RequestManagementHelpers.php';
require_once __DIR__.'/Helpers/CampaignHelpers.php';
require_once __DIR__.'/Helpers/CategoryTabHelpers.php';
require_once __DIR__.'/Helpers/CategoryTabAttributeHelpers.php';
require_once __DIR__.'/Helpers/SyncedAttributeHelpers.php';
require_once __DIR__.'/Helpers/RegistryHelpers.php';
require_once __DIR__.'/Helpers/ProformaRequestHelpers.php';
require_once __DIR__.'/Helpers/ProformaMultiQuoteHelpers.php';
require_once __DIR__.'/Helpers/InstitutionProformaHelpers.php';
require_once __DIR__.'/Helpers/PurchaseRequestHelpers.php';
require_once __DIR__.'/Helpers/CostTypeHelpers.php';
require_once __DIR__.'/Helpers/PurchaseOrderHelpers.php';
require_once __DIR__.'/Helpers/RewardedReferentHelpers.php';
require_once __DIR__.'/Helpers/OpportunityHelpers.php';
require_once __DIR__.'/Helpers/LeadHelpers.php';
require_once __DIR__.'/Helpers/ContractHelpers.php';
require_once __DIR__.'/Helpers/ContractRenewalHelpers.php';
require_once __DIR__.'/Helpers/ImportHelpers.php';
require_once __DIR__.'/Helpers/UserHelpers.php';
require_once __DIR__.'/Helpers/WorkOrderHelpers.php';
require_once __DIR__.'/Helpers/ProjectWorkOrderHelpers.php';
require_once __DIR__.'/Helpers/WorkOrderMultiQuoteHelpers.php';
require_once __DIR__.'/Helpers/StatsHelpers.php';
require_once __DIR__.'/Helpers/WorkOrderWorkflowHelpers.php';
require_once __DIR__.'/Helpers/PayrollCostHelpers.php';
require_once __DIR__.'/Helpers/PayslipHelpers.php';
require_once __DIR__.'/Helpers/CashFlowPersonnelHelpers.php';
require_once __DIR__.'/Helpers/WorkOrderStatusAdvanceHelpers.php';
require_once __DIR__.'/Helpers/EmailTemplateHelpers.php';
require_once __DIR__.'/Helpers/DocumentBundleHelpers.php';
require_once __DIR__.'/Helpers/RecurringEmailHelpers.php';
require_once __DIR__.'/Helpers/TableFieldHelpers.php';
require_once __DIR__.'/Helpers/FinancialAccountHelpers.php';
require_once __DIR__.'/Helpers/TreasuryMovementHelpers.php';
require_once __DIR__.'/Helpers/ReconciliationHelpers.php';
require_once __DIR__.'/Helpers/AgentFiscalProfileHelpers.php';
require_once __DIR__.'/Helpers/InvoiceHelpers.php';
require_once __DIR__.'/Helpers/InvoiceInstallmentHelpers.php';
require_once __DIR__.'/Helpers/CommissionAccrualHelpers.php';
require_once __DIR__.'/Helpers/CommissionSettlementHelpers.php';
require_once __DIR__.'/Helpers/CommissionSettlementTableHelpers.php';
require_once __DIR__.'/Helpers/PurchaseInvoiceInstallmentHelpers.php';
require_once __DIR__.'/Helpers/PurchaseInvoiceHelpers.php';
require_once __DIR__.'/Helpers/ApiClientAdminHelpers.php';
require_once __DIR__.'/Helpers/ApiDocsHelpers.php';
require_once __DIR__.'/Helpers/ProductCategoryHelpers.php';
require_once __DIR__.'/Helpers/ManagementControlHelpers.php';
require_once __DIR__.'/Helpers/AbsenceHelpers.php';
require_once __DIR__.'/Helpers/AbsenceBalanceHelpers.php';
require_once __DIR__.'/Helpers/AbsenceInsightHelpers.php';
require_once __DIR__.'/Helpers/StaffTrainingHelpers.php';
require_once __DIR__.'/Helpers/SkillHelpers.php';
require_once __DIR__.'/Helpers/StockHelpers.php';
require_once __DIR__.'/Helpers/PersonalDataHelpers.php';
require_once __DIR__.'/Helpers/OfferProjectionHelpers.php';
require_once __DIR__.'/Helpers/CompetenceVisibilityHelpers.php';
require_once __DIR__.'/Helpers/AiAssistantHelpers.php';
require_once __DIR__.'/Helpers/AiRestrictionHelpers.php';
require_once __DIR__.'/Helpers/AiAssistantSettingsHelpers.php';
require_once __DIR__.'/Helpers/ChartOfAccountsHelpers.php';
require_once __DIR__.'/Helpers/RevenueClassificationHelpers.php';
require_once __DIR__.'/Helpers/DilAssociationDateHelpers.php';
require_once __DIR__.'/Helpers/AttachmentHelpers.php';
require_once __DIR__.'/Helpers/ReportColumnStatusHelpers.php';
require_once __DIR__.'/Helpers/RecordMergeHelpers.php';
require_once __DIR__.'/Helpers/DocumentChecklistHelpers.php';
require_once __DIR__.'/Helpers/DocumentRequestHelpers.php';
require_once __DIR__.'/Helpers/AssignmentNotificationHelpers.php';
require_once __DIR__.'/Helpers/FormalabHelpers.php';
require_once __DIR__.'/Helpers/McpLinkHelpers.php';
require_once __DIR__.'/Helpers/TimeEntryTrackingHelpers.php';
require_once __DIR__.'/Helpers/WeaHelpers.php';
require_once __DIR__.'/Helpers/ExportHelpers.php';

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

// The Migrazioni API is off by default (MIGRATIONS_ENABLED, 2026-12-17): the engine's
// own tests run with it on; tests/Feature/Migration/MigrationsSwitchTest.php covers it off.
pest()->beforeEach(fn () => config(['migrations.enabled' => true]))
    ->in('Feature/Migration');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Every node key of the `/api/navigation` `data` payload, at any depth.
 *
 * Deliberately tree-wide instead of scoped to one top-level section: a section
 * whose children are all hidden is dropped entirely by NavigationService, so a
 * section-scoped lookup returns an empty collection for a user without the
 * permission and turns every `not->toContain()` gate assertion vacuous — it
 * would keep passing even if the node leaked. Collecting the whole tree also
 * survives the navigation being reorganised, which is what silently stranded
 * these assertions on the removed `management` section.
 *
 * @param  array<int, array<string, mixed>>  $data
 * @return Collection<int, string>
 */
function navigationNodeKeys(array $data): Collection
{
    return collect($data)->flatMap(fn (array $item): array => [
        $item['key'] ?? null,
        ...navigationNodeKeys($item['children'] ?? [])->all(),
    ])->filter()->values();
}

/**
 * The navigation node with this key at ANY depth, or null. Sections hold
 * groups (spec 0318), so a top-level-only lookup misses most nodes.
 *
 * @param  array<int, array<string, mixed>>  $data
 * @return array<string, mixed>|null
 */
function navigationNode(array $data, string $key): ?array
{
    foreach ($data as $item) {
        if (($item['key'] ?? null) === $key) {
            return $item;
        }

        $found = navigationNode($item['children'] ?? [], $key);
        if ($found !== null) {
            return $found;
        }
    }

    return null;
}

/**
 * A consistent 4-level geo chain (Country -> State -> Province -> City),
 * shared across every domain that validates BR-4 geo-hierarchy consistency
 * (spec 0027): projects, campaigns, operational sites, addresses. Extracted
 * here (engineering.md §1.2) instead of duplicating the local
 * `siteGeoChain()` pattern already used by OperationalSiteCrudTest.
 *
 * @return array{country: Country, state: State, province: Province, city: City}
 */
function geoChain(): array
{
    $country = Country::factory()->create(['name' => 'Italia']);
    $state = State::factory()->create(['name' => 'Lombardia', 'country_id' => $country->id]);
    $province = Province::factory()->create(['name' => 'Milano', 'state_id' => $state->id, 'country_id' => $country->id]);
    $city = City::factory()->create(['name' => 'Milano', 'province_id' => $province->id, 'state_id' => $state->id, 'country_id' => $country->id]);

    return compact('country', 'state', 'province', 'city');
}

/**
 * A PDF-shaped placeholder: enough of a header that a caller checking the
 * delivered format sees a PDF, small enough that no test mistakes it for a
 * rendered document.
 */
const FAKE_PDF_BINARY = "%PDF-1.7\n% converted by a test double\n";

/**
 * Swap the LibreOffice conversion (spec 0070: the document is rendered as
 * `.docx` and DELIVERED as `.pdf`) for a double that records what it was
 * given.
 *
 * Two reasons, both about keeping assertions honest. The rendering assertions
 * — variable substitution, header part, which quote the controller resolved —
 * are about the OOXML the generator produced, and PDF is a lossy place to look
 * for them; the returned getter hands that exact `.docx` back. And a real
 * LibreOffice run costs ~2s per call, which would buy nothing in a test that
 * only asserts a 200. The real binary is exercised end-to-end by
 * QuoteDocumentPdfTest.
 *
 * @return Closure(): string the last `.docx` handed to the converter
 */
function captureDocxToPdfConversion(): Closure
{
    $recorder = new class extends DocxToPdfConverter
    {
        public string $docx = '';

        public function convert(string $docx): string
        {
            $this->docx = $docx;

            return FAKE_PDF_BINARY;
        }
    };

    app()->instance(DocxToPdfConverter::class, $recorder);

    return static fn (): string => $recorder->docx;
}

/**
 * Grant the import module ability to $user. The dedicated `import-runs.*` set
 * was removed (2026-07-17): the whole module — reads, writes, delete, export —
 * is now gated by the lead module's single `leads.import` ability, so any
 * non-empty $abilities request maps to granting `leads.import` once. The
 * parameter is kept so existing call sites read unchanged; ownership (for
 * view/delete) is enforced separately by the run's `user_id`.
 *
 * @param  array<int, string>  $abilities
 */
function grantImportRunsPermissions(User $user, array $abilities): void
{
    Permission::findOrCreate('leads.import');

    if ($abilities !== []) {
        $user->givePermissionTo('leads.import');
    }
}

/**
 * The two things spec 0096 (D-1) made mandatory on every work order write:
 * `start_date` and at least one Responsabile (`supervisor_ids`). Spread into
 * a create payload (`...workOrderRequiredFields()`) so the ~30 existing call
 * sites state the new requirement once instead of each inventing its own.
 *
 * @return array{start_date: string, supervisor_ids: array<int, int>}
 */
function workOrderRequiredFields(): array
{
    return [
        'start_date' => '2026-09-10',
        'supervisor_ids' => [User::factory()->create()->id],
    ];
}

/**
 * Every route the real navigation config would render for $user, flattened —
 * the menu the frontend actually receives.
 *
 * @return array<int, string>
 */
function visibleRoutes(User $user): array
{
    $flatten = function (array $items) use (&$flatten): array {
        $routes = [];

        foreach ($items as $item) {
            if (! empty($item['route'])) {
                $routes[] = $item['route'];
            }

            $routes = array_merge($routes, $flatten($item['children'] ?? []));
        }

        return $routes;
    };

    return $flatten(app(NavigationService::class)->for($user));
}
