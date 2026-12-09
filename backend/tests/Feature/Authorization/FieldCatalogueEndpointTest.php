<?php

use App\Authorization\RolesAuthorization;
use App\Authorization\UsersAuthorization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('401 without auth', function () {
    $this->getJson('/api/authorization/fields')->assertUnauthorized();
});

it('403 without roles.create or roles.update', function () {
    $actor = actorWithRoleAbilities([]);
    Sanctum::actingAs($actor);

    $this->getJson('/api/authorization/fields')->assertForbidden();
});

it('200 with roles.create only', function () {
    $actor = actorWithRoleAbilities(['create']);
    Sanctum::actingAs($actor);

    $this->getJson('/api/authorization/fields')->assertOk();
});

it('200 with roles.update only', function () {
    $actor = actorWithRoleAbilities(['update']);
    Sanctum::actingAs($actor);

    $this->getJson('/api/authorization/fields')->assertOk();
});

it('200 with the catalogue for users and roles, keys matching each resolver\'s fields()', function () {
    $actor = actorWithRoleAbilities(['create']);
    Sanctum::actingAs($actor);

    $response = $this->getJson('/api/authorization/fields')
        ->assertOk()
        ->assertJsonPath('success', true);

    $resources = collect($response->json('data.resources'))->keyBy('resource');

    // spec 0010 registered `business-functions` AND `companies`, spec 0011
    // `operational-sites`, spec 0016 `referent-types` AND `referents`, spec
    // 0017 `attributes`, `product-categories` AND `products`, spec 0018
    // `sources`, `sectors` AND `company-sites`, spec 0019 `tags`, spec 0020
    // `registries`, spec 0021 `custom-fields`, spec 0023 `pipeline-statuses`,
    // `projects` AND `campaigns`, spec 0024 `leads`, spec 0040
    // `opportunities`, spec 0047 registered the workflow configurator (since
    // renamed, spec 0083 D-6, see below),
    // `vat-rates` (VAT-rate lookup for products), all in the same generic
    // registry (config/authorization.php), so this registry-driven catalogue
    // legitimately grows to include them. `import-runs` is NOT here: its meta
    // definition was removed (2026-07-17) when the module collapsed onto
    // `leads.import` — an import run has no editable form. Spec 0083, D-6:
    // the workflow configurator's resource moved onto the Offerta and is
    // renamed `quote-workflows`; the former flat quote-status module is
    // dropped entirely.
    expect($resources->keys()->all())->toEqualCanonicalizing([
        // spec 0307 `stock` (StockAuthorization: no field, registered so its permissions are role-assignable).
        'stock',
        'users', 'roles', 'business-functions', 'companies', 'company-sites', 'operational-sites', 'referent-types',
        'referents', 'attributes', 'custom-fields', 'product-categories', 'products', 'sources', 'sectors', 'tags',
        'registries', 'pipeline-statuses', 'projects', 'campaigns', 'leads',
        'opportunities', 'quote-workflows', 'vat-rates',
        // spec 0322 `work-order-workflows` (WorkOrderWorkflowsAuthorization, twin of quote-workflows).
        'work-order-workflows',
        // spec 0404 part A (REQUIREMENT CHANGED): the quote system statuses configurator.
        'quote-system-statuses',
        // spec 0049 `request-management` (RequestManagementAuthorization registered in the generic
        // registry so GET /api/meta/request-management works; the module operates on Opportunity).
        'request-management',
        // spec 0209 `api-clients` (ApiClientsAuthorization: no field, registered so its permissions are role-assignable).
        'api-clients',
        // spec 0130 `enrollee-management` (EnrolleeManagementAuthorization extends
        // RequestManagementAuthorization, overriding only resource() — same field/action
        // catalogue, registered so GET /api/meta/enrollee-management resolves too).
        'enrollee-management',
        // spec 0189 `financial-accounts` (FinancialAccountsAuthorization, registered in the generic registry).
        'financial-accounts',
        // spec 0193 `proforma-requests` (ProformaRequestsAuthorization: the note is its only field).
        'proforma-requests',
        // spec 0194 `invoices` (InvoicesAuthorization: the active invoicing header fields).
        'invoices',
        // spec 0197 `invoice-installments` (InvoiceInstallmentsAuthorization: due date/payment method code editable,
        // amounts and collection state visible-readonly).
        'invoice-installments',
        // spec 0247 `invoice-tags` (InvoiceTagsAuthorization: the invoice tag lookup).
        'invoice-tags',
        // spec 0208 `purchase-requests` (PurchaseRequestsAuthorization: RDA header and footer fields).
        'purchase-requests',
        // spec 0210 `cost-types` (CostTypesAuthorization: the purchase order line cost type lookup).
        'cost-types',
        // spec 0348 (REQUIREMENT CHANGED): the managerial chart of accounts joins the generic registry.
        'chart-accounts', 'revenue-types',
        // spec 0360 (REQUIREMENT CHANGED): the financial sub-accounts and the treasury movements join the generic registry.
        'treasury-types', 'treasury-movements',
        // spec 0271 (REQUIREMENT CHANGED): the HR org structure catalogues are registered in the generic registry.
        'job-roles', 'job-activities',
        // spec 0247 `purchase-request-priorities` (PurchaseRequestPrioritiesAuthorization: the RDA priority lookup).
        'purchase-request-priorities',
        // spec 0248 `purchase-order-statuses` and `purchase-request-line-statuses` (presentation catalogues of the ODA and RDA line statuses).
        'purchase-order-statuses',
        'purchase-request-line-statuses',
        // spec 0210 `purchase-orders` (PurchaseOrdersAuthorization: the ODA header fields).
        'purchase-orders',
        // spec 0211 `purchase-invoice-installments` (PurchaseInvoiceInstallmentsAuthorization: due date/payment
        // method code editable, amounts, payment state and account visible-readonly).
        'purchase-invoice-installments',
        // spec 0250 `purchase-invoices` (PurchaseInvoicesAuthorization: the payable document header fields).
        'purchase-invoices',
        // spec 0212 `agent-fiscal-profiles` (AgentFiscalProfilesAuthorization: fiscal profile of the agents).
        'agent-fiscal-profiles',
        // spec 0212 `commission-accruals` (CommissionAccrualsAuthorization: read-only ledger, amounts hideable).
        'commission-accruals',
        // spec 0213 `commission-settlements` (CommissionSettlementsAuthorization: notes editable on a draft,
        // computed amounts visible-readonly) and `enasarco-parameters` (EnasarcoParametersAuthorization).
        'commission-settlements', 'enasarco-parameters',
        // REQUIREMENT CHANGED (spec 0365): `agent-sales-report` (AgentSalesReportAuthorization: a view-only
        // table, no field — registered so `agent-sales-report.view` is assignable from the Role form).
        'agent-sales-report',
        // spec 0185 `request-statistics` (RequestStatisticsAuthorization: a view-only module, no
        // field — registered only so its permission is assignable from the Role form).
        'request-statistics',
        // spec 0273 `org-chart` (OrgChartAuthorization: a view-only page, no field — registered only so
        // `org-chart.view` is assignable from the Role form).
        'org-chart',
        // spec 0278 (REQUIREMENT CHANGED): absence types and absence requests join the generic registry
        // (the latter has no field, registered so its permissions are role-assignable).
        'absence-types', 'absence-requests',
        // spec 0122 D-8 (REQUIREMENT CHANGED): the Segnatempo has no field, registered so its
        // permissions are role-assignable.
        'time-entries',
        // spec 0304 (REQUIREMENT CHANGED): the company closures catalogue joins the generic registry.
        'company-closures',
        // spec 0284 (REQUIREMENT CHANGED): staff courses join the generic registry; staff trainings has no
        // field and is registered so its permissions are role-assignable.
        'staff-courses', 'staff-trainings',
        // spec 0290 (REQUIREMENT CHANGED): the contract types catalogue joins the generic registry.
        'contract-types',
        // spec 0286 (REQUIREMENT CHANGED): skills join the generic registry; user-skills has no field and is
        // registered so its permissions are role-assignable.
        'skills', 'user-skills',
        // spec 0266 `ledger` (LedgerAuthorization: a view-only module, no field — registered only so
        // `ledger.view` is assignable from the Role form under the Accounting area).
        'ledger',
        'management-control',
        // spec 0058 `reward-types` (RewardTypesAuthorization: the "Buoni, Premi e Incentivi" lookup
        // — name/color, both mandatory, D-5).
        'reward-types',
        // spec 0059 `rewarded-referents` (RewardedReferentsAuthorization: the "Referenti con Buoni"
        // aggregated, READ-ONLY view, D-6 — registered so GET /api/meta/rewarded-referents resolves,
        // but `fields()` is empty: the module has no dedicated write surface).
        'rewarded-referents',
        // spec 0060 `reward-statuses` (RewardStatusesAuthorization: the "Stati Buoni Collegati"
        // lookup — name/color mandatory, description/is_active optional, D-4).
        'reward-statuses',
        // spec 0065 `quotes` (QuotesAuthorization: the Quotes module resource).
        'quotes',
        // spec 0066 `commission-configurations` (independent commission-rule
        // catalogue with field-level permissions).
        'commission-configurations',
        // spec 0068 `payment-methods` (PaymentMethodsAuthorization: the
        // consumer-agnostic payment-modality lookup — name/code mandatory,
        // `code` writable only on create, D-3).
        'payment-methods',
        // REQUIREMENT CHANGED spec 0430 `payroll-costs` (PayrollCostsAuthorization:
        // read-only grid + import, registered only to make the permissions assignable).
        'payroll-costs',
        // spec 0069 `document-layouts` (DocumentLayoutsAuthorization: the
        // block-based document layout catalogue — name/code/module/config
        // mandatory, `code`/`module` writable only on create, D-2).
        'document-layouts',
        // spec 0072 `contract-statuses` AND `contracts`
        // (ContractStatusesAuthorization: the "Stati Contratto" lookup —
        // name/color mandatory, description/group/is_active/is_default
        // optional, BR-5; ContractsAuthorization: the Contracts module
        // resource, editable-field surface only, D-6 — no create/delete).
        'contract-statuses', 'contracts',
        // spec 0088 `units-of-measure` (UnitsOfMeasureAuthorization: the
        // "Unita di Misura" lookup — name/symbol mandatory, `code` writable
        // only on create, D-1).
        'units-of-measure',
        // spec 0099 `product-typologies` (ProductTypologiesAuthorization: the
        // "Tipologie Prodotto" lookup — name mandatory, `code` writable only
        // on create, D-2).
        'product-typologies',
        // spec 0093 `work-orders` (WorkOrdersAuthorization: the Commesse
        // module resource — title/type mandatory, `code`/`quote_id` writable
        // only on create, D-1/D-5).
        'work-orders',
        // REQUIREMENT CHANGED (2026-11-25): `project-work-orders` (ProjectWorkOrdersAuthorization: no field,
        // registered so the "Commesse di Progetto" viewing permissions are role-assignable).
        'project-work-orders',
        // spec 0201 `work-order-payment-statuses` (WorkOrderPaymentStatusesAuthorization:
        // the commessa line payment-status lookup — name/color mandatory, REQUIREMENT CHANGED).
        'work-order-payment-statuses',
        // spec 0175 `email-templates` AND `document-bundles`
        // (EmailTemplatesAuthorization: name/module/subject/body mandatory,
        // `module` writable only on create, D-10; DocumentBundlesAuthorization:
        // name mandatory, description/is_active optional — both are the
        // Commessa email module's configurators, D-14).
        'email-templates', 'document-bundles',
        // spec 0403 `document-checklists` (DocumentChecklistsAuthorization: name/code
        // mandatory, `code` read-only once the checklist is synced; REQUIREMENT CHANGED).
        'document-checklists',
        // REQUIREMENT CHANGED (spec 0410): `document-checklist-categories` (DocumentChecklistCategoriesAuthorization:
        // name mandatory, description/sort_order optional; permissions are the document-checklists.* ones).
        'document-checklist-categories',
        // spec 0101 the Task module and its five configurators
        // (TasksAuthorization: title/task_status_id mandatory, `creator_id`
        // server-set and `completion_percentage` derived from the status, so
        // NEITHER is in the catalogue, D-6/D-10; the five lookups share one
        // shape — name/color mandatory, description/icon/is_active optional,
        // D-4 — with `task-statuses` adding completion_percentage, D-5).
        'tasks',
        'task-statuses', 'task-types', 'task-categories', 'task-priorities', 'task-importances',
        // spec 0124 `task-templates` (TaskTemplatesAuthorization: the "Modelli
        // di Task" resource — name mandatory, description/is_active/items
        // optional, D-1).
        'task-templates',
        // spec 0334 `support-topics` (SupportTopicsAuthorization: the IT
        // support "Tipi di problema" lookup — name/due_days/assignee_ids mandatory).
        'support-topics',
    ]);

    $userFieldKeys = collect($resources['users']['fields'])->pluck('key')->all();
    $expectedUserKeys = array_map(fn ($field) => $field->key, app(UsersAuthorization::class)->fields());
    expect($userFieldKeys)->toEqualCanonicalizing($expectedUserKeys);

    $roleFieldKeys = collect($resources['roles']['fields'])->pluck('key')->all();
    $expectedRoleKeys = array_map(fn ($field) => $field->key, app(RolesAuthorization::class)->fields());
    expect($roleFieldKeys)->toEqualCanonicalizing($expectedRoleKeys);

    // Spec 0008: `mandatory` is a new flag on every catalogue entry.
    foreach ($resources['users']['fields'] as $field) {
        expect($field)->toHaveKeys(['key', 'type', 'group', 'mandatory']);
    }
});

// ---------------------------------------------------------------------------
// AC-001 (spec 0008) — the catalogue's `users` entry carries the 4 existing
// keys AND the 13 personal_data.* keys, with the exact type/group contract.
// ---------------------------------------------------------------------------

it('spec 0008/0015/0111/0129: users.fields contains exactly the 4 existing + 13 personal_data.* + 14 employment.* keys, with the contracted type/group', function () {
    $actor = actorWithRoleAbilities(['create']);
    Sanctum::actingAs($actor);

    $response = $this->getJson('/api/authorization/fields')->assertOk();
    $usersFields = collect($response->json('data.resources'))->firstWhere('resource', 'users')['fields'];
    $byKey = collect($usersFields)->keyBy('key');

    expect($byKey->keys()->all())->toEqualCanonicalizing([
        'email', 'locale', 'is_active', 'roles', 'password',
        'personal_data.type', 'personal_data.first_name',
        'personal_data.last_name', 'personal_data.company_name', 'personal_data.tax_code',
        'personal_data.vat_number', 'personal_data.sdi_code', 'personal_data.birth_date',
        'personal_data.birth_city_id', 'personal_data.residence_city_id', 'personal_data.gender',
        'personal_data.contacts', 'personal_data.addresses',
        // spec 0015 — the employment.* keys; spec 0103 (D-9) split the single
        // employment.operational_site_id into primary/remote; spec 0166 (D-8)
        // renamed employment.reports_to_id to employment.reports_to_ids.
        // spec 0129 D-1 — the profile-wide wildcard flag.
        'employment.covers_all_product_categories',
        // spec 0194 — the "Assegnabile" switch.
        'employment.is_assignable',
        'employment.job_role_ids', 'employment.reports_to_ids',
        // spec 0111 — the assignment competence as {function, category} rows,
        // replacing the former business_function_id/product_category_ids pair.
        'employment.product_lines',
        // spec 0275 — business function membership.
        'employment.business_function_ids',
        // spec 0276 — the functions the person manages (REQUIREMENT CHANGED: replaces employment.is_manager).
        'employment.managed_business_function_ids',
        'employment.relationship_type', 'employment.company_id',
        // spec 0283 D-2 (REQUIREMENT CHANGED) — the contract history and the condition in force.
        'employment.contracts',
        'employment.primary_operational_site_id', 'employment.remote_operational_site_ids',
        'employment.hired_at',
        'employment.terminated_at', 'employment.standard_daily_minutes', 'employment.break_daily_minutes',
        // spec 0272 — payment data, gated by users.manageCompensation.
        'employment.iban', 'employment.iban_holder',
    ]);

    // Spec 0129/0194/0272/0277/0283: exactly 18 employment.* keys (13 + the wildcard flag +
    // the "Assegnabile" switch, - qualification_type + iban + iban_holder + business_function_ids,
    // - is_manager + managed_business_function_ids; spec 0277 drops hourly_cost again; spec 0283
    // adds contracts, REQUIREMENT CHANGED), and
    // neither of the two keys product_lines replaced survives anywhere in the
    // catalogue.
    $employmentKeys = $byKey->keys()->filter(static fn (string $key): bool => str_starts_with($key, 'employment.'));
    expect($employmentKeys)->toHaveCount(18)
        ->and($byKey)->not->toHaveKey('employment.business_function_id')
        ->and($byKey)->not->toHaveKey('employment.product_category_ids')
        ->and($byKey->get('employment.product_lines'))->toMatchArray(['type' => 'collection', 'group' => 'employment']);

    // Spec 0166 (AC-009/D-8): the single-select employment.reports_to_id is
    // gone, replaced by the multiselect employment.reports_to_ids.
    expect($byKey)->not->toHaveKey('employment.reports_to_id')
        ->and($byKey->get('employment.reports_to_ids'))->toMatchArray(['type' => 'multiselect', 'group' => 'employment']);

    $expectedTypes = [
        'personal_data.type' => 'select',
        'personal_data.first_name' => 'text',
        'personal_data.last_name' => 'text',
        'personal_data.company_name' => 'text',
        'personal_data.tax_code' => 'text',
        'personal_data.vat_number' => 'text',
        'personal_data.sdi_code' => 'text',
        'personal_data.birth_date' => 'date',
        'personal_data.birth_city_id' => 'select',
        'personal_data.gender' => 'select',
        'personal_data.contacts' => 'collection',
        'personal_data.addresses' => 'collection',
    ];

    foreach ($expectedTypes as $key => $type) {
        expect($byKey[$key]['type'])->toBe($type)
            ->and($byKey[$key]['group'])->toBe('personal_data');
    }
});

// ---------------------------------------------------------------------------
// Mandatory fields (spec 0008 follow-up) — the catalogue flags the fields
// vital to creating the resource; `email`/`personal_data.first_name`/`roles.name`
// are mandatory, `personal_data.tax_code` is not.
// ---------------------------------------------------------------------------

it('spec 0008: the catalogue flags mandatory fields — email/personal_data.first_name/roles.name true, personal_data.tax_code false', function () {
    $actor = actorWithRoleAbilities(['create']);
    Sanctum::actingAs($actor);

    $response = $this->getJson('/api/authorization/fields')->assertOk();
    $resources = collect($response->json('data.resources'))->keyBy('resource');

    $usersByKey = collect($resources['users']['fields'])->keyBy('key');
    expect($usersByKey['email']['mandatory'])->toBeTrue()
        ->and($usersByKey['personal_data.first_name']['mandatory'])->toBeTrue()
        ->and($usersByKey['personal_data.tax_code']['mandatory'])->toBeFalse();

    $rolesByKey = collect($resources['roles']['fields'])->keyBy('key');
    expect($rolesByKey['name']['mandatory'])->toBeTrue();
});
