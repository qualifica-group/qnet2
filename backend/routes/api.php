<?php

use App\Http\Controllers\ActivityLog\ActivityLogController;
use App\Http\Controllers\Addresses\AddressController;
use App\Http\Controllers\Attachments\AttachmentController;
use App\Http\Controllers\Attributes\AttributeController;
use App\Http\Controllers\Attributes\AttributeForSelectController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ImpersonationController;
use App\Http\Controllers\Companies\CompanyController;
use App\Http\Controllers\Companies\CompanyForSelectController;
use App\Http\Controllers\CompanySites\CompanySiteController;
use App\Http\Controllers\CompanySites\CompanySiteForSelectController;
use App\Http\Controllers\Config\ConfigController;
use App\Http\Controllers\Contacts\ContactController;
use App\Http\Controllers\Export\ExportController;
use App\Http\Controllers\Export\ExportRunController;
use App\Http\Controllers\Integrations\IntegrationController;
use App\Http\Controllers\Meta\MetaController;
use App\Http\Controllers\Migration\MassMigrationController;
use App\Http\Controllers\Migration\MigrationController;
use App\Http\Controllers\Migration\MigrationPlanController;
use App\Http\Controllers\Navigation\NavigationController;
use App\Http\Controllers\OperationalSites\OperationalSiteController;
use App\Http\Controllers\OperationalSites\OperationalSiteForSelectController;
use App\Http\Controllers\PersonalData\PersonalDataController;
use App\Http\Controllers\ProductCategories\AttributeLayoutController;
use App\Http\Controllers\ProductCategories\ProductCategoryController;
use App\Http\Controllers\ReferentTypes\ReferentTypeController;
use App\Http\Controllers\ReferentTypes\ReferentTypeForSelectController;
use App\Http\Controllers\Roles\RoleController;
use App\Http\Controllers\Roles\RoleForSelectController;
use App\Http\Controllers\Stats\StatsController;
use App\Http\Controllers\System\AvailabilityController;
use App\Http\Controllers\System\PresenceHeartbeatController;
use App\Http\Controllers\System\SystemHealthController;
use App\Http\Controllers\Table\TableController;
use App\Http\Controllers\Users\UserBulkActivationController;
use App\Http\Controllers\Users\UserController;
use App\Http\Controllers\Users\UserForSelectController;
use App\Http\Controllers\Users\UserTaxCodeImportController;
use App\Http\Middleware\EnsureMigrationsEnabled;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Backend API-only. Tutte le rotte sono prefissate con /api.
| Health check disponibile su GET /up (configurato in bootstrap/app.php).
|
*/

// PUBLIC application bootstrap (unauthenticated). Serves non-sensitive
// presentation metadata (domain enum options) the frontend needs before login.
// The exposed surface is a fixed server-side allowlist (config/config.php),
// never request input, so no arbitrary class can be reflected. See ADR 0008.
Route::get('config', [ConfigController::class, 'index']);
Route::get('availability', AvailabilityController::class); // Spec 0376.

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);

    // Public password reset flow, rate-limited against abuse.
    Route::middleware('throttle:6,1')->group(function () {
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me', [AuthController::class, 'me']);
        Route::get('me/abilities', [AuthController::class, 'abilities']);
        Route::get('me/ai-restrictions', [AuthController::class, 'aiRestrictions']);

        // Self-service profile write (settings page).
        Route::patch('me', [AuthController::class, 'updateProfile']);

        // Password change is a sensitive credential operation: a stricter limit
        // (throttle:6,1) matches the public password-reset flow above.
        Route::middleware('throttle:6,1')->put('me/password', [AuthController::class, 'updatePassword']);

        // Optional first-access password choice (spec 0177 rev. 2): no current
        // password asked, accepted only while `must_set_password` is true.
        Route::middleware('throttle:6,1')->put('me/first-password', [AuthController::class, 'setFirstPassword']);

        // Welcome tour seen (spec 0368). No throttle: not a credential endpoint.
        Route::put('me/onboarding', [AuthController::class, 'updateOnboarding']);

        // Self-service avatar (settings page): any authenticated user manages
        // their own avatar; no extra permission required.
        Route::post('me/avatar', [AuthController::class, 'uploadAvatar']);
        Route::delete('me/avatar', [AuthController::class, 'deleteAvatar']);

        // "Login as customer" impersonation (spec 0050): stop the current
        // impersonation session (D-4, 403 if the current token is not one)
        // and the banner state (D-5). Starting a session is gated per-target
        // by UserPolicy::impersonate (see the users/{user}/impersonate route
        // below), so it is NOT declared here.
        Route::post('stop-impersonation', [ImpersonationController::class, 'destroy']);
        Route::get('impersonation', [ImpersonationController::class, 'show']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    // Level 0 — backend-driven navigation.
    Route::get('navigation', [NavigationController::class, 'index']);
    require __DIR__.'/api/workspaces.php'; // Workspaces / "App" (spec 0317)
    require __DIR__.'/api/system-settings.php'; // System settings (spec 0440)

    // Generic, domain-driven DataTable framework (AG Grid SSRM). One pair of
    // endpoints serves every domain; {domain} selects the TableDefinition from
    // the TableRegistry (config/tables.php), unknown domain → 404. See
    // docs/api/0002-generic-tables.md. Authorization (the definition's viewAny)
    // is enforced server-side in TableController on both endpoints.
    Route::get('tables/{domain}/columns', [TableController::class, 'columns']);
    Route::post('tables/{domain}/rows', [TableController::class, 'rows']);
    Route::patch('tables/{domain}/rows/{row}', [TableController::class, 'updateRow']);

    // Distinct values for a single column (Excel-like set filter, spec
    // 0004): allow-list columnId + filterModel keys, cap N, cross-column
    // filters applied. See TableValuesRequest / TableService::distinctValues.
    Route::post('tables/{domain}/values', [TableController::class, 'values']);

    // Generic bulk-delete: best-effort delete of many rows by id. Baseline
    // authorization is the same definition viewAny as every other
    // tables/{domain}/* endpoint; the per-row 'delete' ability and domain
    // delete guards (e.g. last-super-admin) are enforced PER ID by
    // TableBulkDeleteService, never fatal to the rest of the batch.
    Route::post('tables/{domain}/bulk-delete', [TableController::class, 'bulkDelete']);

    // Per-user column preferences (order/width/visibility): self-scoped to the
    // authenticated user, gated by the same definition viewAny. Save upserts a
    // sparse delta; delete resets to the PHP default. See ADR-0004 /
    // docs/api/0003-table-preferences.md.
    Route::post('tables/{domain}/preferences', [TableController::class, 'savePreferences']);
    Route::delete('tables/{domain}/preferences', [TableController::class, 'resetPreferences']);

    // Per-user filter state (the applied AG Grid filterModel): self-scoped,
    // gated by the same definition viewAny, keys restricted to filterable
    // columns. Save upserts the applied model; delete resets it. Mirrors the
    // preferences pair so filters survive a page reload.
    Route::post('tables/{domain}/filters', [TableController::class, 'saveFilters']);
    Route::delete('tables/{domain}/filters', [TableController::class, 'resetFilters']);

    // Saved filter views (spec 0007, extended by spec 0158 with custom
    // filter rules + favorites): extracted to routes/api/filter-views.php
    // (engineering.md §6, 500-line hard limit) — required from WITHIN this
    // group so every route there still inherits `auth:sanctum`.
    require __DIR__.'/api/filter-views.php';

    // Import domain routes (spec 0012/0033/0045): routes/api/imports.php
    // (file-size split), required from WITHIN this group to inherit `auth:sanctum`.
    require __DIR__.'/api/imports.php';
    require __DIR__.'/api/assignment.php'; // spec 0110, same context (see file header)

    // Generic, domain-driven export engine (spec 0014), mirroring
    // Spec 0465: the user's own export runs, whatever started them (status,
    // download, delete, the counters of "I miei export"). Literal segments
    // before {exportRun}; another user's run 404s.
    Route::get('exports/runs/summary', [ExportRunController::class, 'summary']);
    Route::delete('exports/runs/downloaded', [ExportRunController::class, 'destroyDownloaded']);
    Route::get('exports/runs/{exportRun}', [ExportRunController::class, 'show']);
    Route::get('exports/runs/{exportRun}/download', [ExportRunController::class, 'download']);
    Route::delete('exports/runs/{exportRun}', [ExportRunController::class, 'destroy']);

    // Start of the generic table export (spec 0014): one controller for every
    // domain of config/tables.php, `{domain}.export` enforced server-side.
    Route::post('exports/{domain}', [ExportController::class, 'store']);

    // System health (spec 0187): super-admin only; heartbeat open to any
    // authenticated user (the guard refreshes last_used_at, nothing else).
    Route::post('presence/heartbeat', PresenceHeartbeatController::class);
    Route::get('system-health', SystemHealthController::class)->middleware('super-admin');

    // Optional integrations switched on for this installation.
    Route::get('integrations', IntegrationController::class);

    // Generic, registry-driven external-data migration engine (spec 0013),
    // mirroring tables/{domain} / imports/{domain}: one controller serves
    // every source; {source} resolves the MigrationSource (config/
    // migrations.php), unknown → 404. Authorization is a SINGLE hard gate for
    // the whole group — the `super-admin` middleware alias (EnsureSuperAdmin,
    // fail-closed via UserService::PRIVILEGED_ROLE): 401 anonymous, 403
    // non-super-admin. A bound {migrationRun} that does not belong to the
    // actor OR whose source != {source} 404s (never 403). MIGRATIONS_ENABLED
    // off -> 404 on the whole group (EnsureMigrationsEnabled).
    Route::middleware(['super-admin', EnsureMigrationsEnabled::class])->group(function () {
        Route::get('migrations', [MigrationController::class, 'index']);

        // Mass-import plan (spec 0046): the app-wide singleton ordering which
        // sources the "Import all" run executes. Declared before the {source}
        // routes — `plan` is a fixed segment, never a source key.
        Route::get('migrations/plan', [MigrationPlanController::class, 'show']);
        Route::put('migrations/plan', [MigrationPlanController::class, 'update']);

        // "Import all" (spec 0046): run the plan's enabled sources in order,
        // stopping at the first failure. `mass-runs` is a fixed segment, so it
        // never collides with the {source} routes below.
        Route::post('migrations/mass-runs', [MassMigrationController::class, 'store']);
        Route::get('migrations/mass-runs/{massMigrationRun}', [MassMigrationController::class, 'show']);

        Route::get('migrations/{source}/columns', [MigrationController::class, 'columns']);
        Route::get('migrations/{source}/runs/{migrationRun}', [MigrationController::class, 'run']);

        Route::get('migrations/{source}/preview', [MigrationController::class, 'preview']);

        Route::post('migrations/{source}/import', [MigrationController::class, 'import']);
    });

    // Centralized, resource-driven authorization metadata (spec 0004): one
    // generic endpoint per resource, registry-driven (config/authorization.php),
    // mirroring the tables/{domain} pattern. Authorization ({resource}.viewAny)
    // is enforced server-side in MetaController; unknown {resource} → 404.
    Route::get('meta/{resource}', [MetaController::class, 'show']);

    // Generic, domain-driven module statistics panel (spec 0026), same
    // registry pattern: {domain} resolves the StatsDefinition
    // (config/stats.php), unknown → 404. Authorization (the definition's
    // `{domain}.viewAny`) is enforced server-side in StatsController.
    Route::get('stats/{domain}', StatsController::class);

    // Role form authorization catalogues (specs 0006, 0076): fields() matrix
    // + the Area > Module permission-explorer tree.
    require __DIR__.'/api/authorization.php';

    // Generic, resource-driven aggregated Activity Log (spec 0034): one route
    // serves every resource registered in config/activity-log.php (v1:
    // `users`). Unknown {resource} or missing {id} → 404 (ActivityLogRegistry
    // / findOrFail); authorization ({resource}.viewActivity AND the model's
    // own Policy `view`) is enforced server-side in ActivityLogController. No
    // throttle (decision 2026-07-15: only auth endpoints are rate-limited).
    Route::get('activity-log/{resource}/{id}', [ActivityLogController::class, 'index']);

    // Users CRUD backing the table row-actions (view/edit/delete) + create.
    // Authorization (users.view/create/update/delete) is enforced server-side
    // in UserController via the UserPolicy on every endpoint.
    // Minimal searchable/paginated user list for entity-backed selects
    // (for-select standard, ADR 0011). Declared ABOVE users/{user} so the
    // literal `for-select` segment wins over the bound {user} wildcard.
    // The only gate is auth:sanctum (ADR 0011, amended 2026-07-31).
    Route::get('users/for-select', UserForSelectController::class);

    // Activate/deactivate many users from the grid (spec 0310): users.update
    // plus, per user, the policy and the `is_active` field permission.
    Route::post('users/bulk-activation', UserBulkActivationController::class);

    // Load the users' tax codes from a file (spec 0468): users.update plus, per
    // user, the policy and the `personal_data.tax_code` field permission.
    Route::post('users/tax-codes/import', UserTaxCodeImportController::class);

    Route::get('users/{user}', [UserController::class, 'show']);
    Route::post('users', [UserController::class, 'store']);
    Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update']);
    Route::delete('users/{user}', [UserController::class, 'destroy']);

    // Admin avatar management on the user form. Gated by `users.update`
    // server-side (see UserController), same as editing the user.
    Route::post('users/{user}/resend-welcome', [UserController::class, 'resendWelcome']);
    Route::post('users/{user}/avatar', [UserController::class, 'uploadAvatar']);
    Route::delete('users/{user}/avatar', [UserController::class, 'deleteAvatar']);

    // "Login as customer" impersonation (spec 0050): issues a NEW Sanctum
    // token for the TARGET user (D-1). Gated by UserPolicy::impersonate
    // (users.impersonate + no escalation on a super-admin target, 403);
    // self/inactive/nesting are enforced service-side (422) — see
    // ImpersonationService.
    Route::post('users/{user}/impersonate', [ImpersonationController::class, 'store']);

    // Roles CRUD backing the table row-actions (view/edit/delete) + create.
    // Authorization (roles.view/create/update/delete) is enforced server-side
    // in RoleController via the RolePolicy on every endpoint. The permission
    // catalogue shown in the role form is served by the generic table config
    // (GET /api/tables/roles/columns → the `permissions` set options), so no
    // dedicated permissions endpoint is needed.
    // Minimal searchable/paginated role list for entity-backed selects
    // (for-select standard, ADR 0011) — feeds the user-form role multi-select.
    // Declared ABOVE roles/{role} so the literal `for-select` segment wins
    // over the bound {role} wildcard. Gated by roles.viewAny server-side in
    // RoleForSelectController; options are actor-scoped to assignable roles.
    Route::get('roles/for-select', RoleForSelectController::class);

    Route::get('roles/{role}', [RoleController::class, 'show']);
    Route::post('roles', [RoleController::class, 'store']);
    Route::match(['put', 'patch'], 'roles/{role}', [RoleController::class, 'update']);
    Route::delete('roles/{role}', [RoleController::class, 'destroy']);

    // Companies CRUD backing the table row-actions (view/edit/delete) + create
    // (spec 0010). Authorization (companies.view/create/update/delete) is
    // enforced server-side in CompanyController via CompanyPolicy on every
    // endpoint.
    // Minimal searchable/paginated company list for entity-backed selects
    // (for-select standard, ADR 0011), feeding the spec 0015 user-form
    // "company" select. Declared ABOVE companies/{company} so the literal
    // `for-select` segment wins over the bound wildcard. The only gate is
    // auth:sanctum (ADR 0011, amended 2026-07-31).
    Route::get('companies/for-select', CompanyForSelectController::class);

    Route::get('companies/{company}', [CompanyController::class, 'show']);
    Route::post('companies', [CompanyController::class, 'store']);
    Route::match(['put', 'patch'], 'companies/{company}', [CompanyController::class, 'update']);
    Route::delete('companies/{company}', [CompanyController::class, 'destroy']);

    // Operational sites CRUD backing the table row-actions (view/edit/delete)
    // + create (spec 0011). Authorization (operational-sites.view/create/
    // update/delete) is enforced server-side in OperationalSiteController via
    // OperationalSitePolicy on every endpoint.
    // Minimal searchable/paginated operational-site list for entity-backed
    // selects (for-select standard, ADR 0011), feeding the spec 0015 user-
    // form "site" select. Declared ABOVE operational-sites/{operationalSite}
    // so the literal `for-select` segment wins over the bound wildcard.
    // The only gate is auth:sanctum (ADR 0011, amended 2026-07-31).
    Route::get('operational-sites/for-select', OperationalSiteForSelectController::class);

    Route::get('operational-sites/{operationalSite}', [OperationalSiteController::class, 'show']);
    Route::post('operational-sites', [OperationalSiteController::class, 'store']);
    Route::match(['put', 'patch'], 'operational-sites/{operationalSite}', [OperationalSiteController::class, 'update']);
    Route::delete('operational-sites/{operationalSite}', [OperationalSiteController::class, 'destroy']);

    // Referent types CRUD (spec 0016): full-managed lookup feeding the
    // `referents` module's "Referent type" select. Authorization
    // (referent-types.view/create/update/delete) is enforced server-side in
    // ReferentTypeController via ReferentTypePolicy on every endpoint.
    // Minimal searchable/paginated referent-type list for entity-backed
    // selects (for-select standard, ADR 0011), feeding the referent-form
    // "Referent type" select. Declared ABOVE referent-types/{referentType}
    // so the literal `for-select` segment wins over the bound wildcard.
    // The only gate is auth:sanctum (ADR 0011, amended 2026-07-31).
    Route::get('referent-types/for-select', ReferentTypeForSelectController::class);

    Route::get('referent-types/{referentType}', [ReferentTypeController::class, 'show']);
    Route::post('referent-types', [ReferentTypeController::class, 'store']);
    Route::match(['put', 'patch'], 'referent-types/{referentType}', [ReferentTypeController::class, 'update']);
    Route::delete('referent-types/{referentType}', [ReferentTypeController::class, 'destroy']);

    // Sources / Tags / Sectors: standalone lookup-table CRUD, extracted
    // into routes/api/lookups.php (file-size split, engineering.md §6) so
    // this file stays within the 500-line hard limit. Required INSIDE this
    // auth:sanctum group so every route there inherits the same context.
    require __DIR__.'/api/lookups.php';

    // Referents CRUD (spec 0016) + rewards lazy detail (spec 0059), extracted
    // (file-size split, engineering.md §6) and required INSIDE this auth group.
    require __DIR__.'/api/referents.php';
    require __DIR__.'/api/accounting.php'; // Accounting: financial accounts, proforma requests, invoices
    require __DIR__.'/api/treasury-types.php'; // Financial sub-accounts (spec 0360)
    require __DIR__.'/api/treasury-movements.php'; // Manual treasury movements (spec 0360)
    require __DIR__.'/api/account-statements.php'; // Account statements and balances (spec 0360)
    require __DIR__.'/api/purchasing.php'; // Purchasing: RDA (spec 0208), cost types and ODA (spec 0210)
    require __DIR__.'/api/hr.php'; // HR: business functions, job roles, job activities (spec 0271)
    require __DIR__.'/api/rewards.php'; // Reward inline status edit (spec 0060 §4, file-size split engineering.md §6)

    // Registries CRUD (spec 0020, "Anagrafiche"): extracted into
    // routes/api/registries.php (file-size split, engineering.md §6) so this
    // file stays within the 500-line hard limit. Required INSIDE this
    // auth:sanctum group so every route there inherits the same context.
    require __DIR__.'/api/registries.php';
    require __DIR__.'/api/management-control.php'; // Controllo di gestione (spec 0268)
    require __DIR__.'/api/identity.php'; // Live identity duplicate check, shared by the anagrafica/referente create forms
    require __DIR__.'/api/projects.php'; // Project statuses / Projects / Campaigns CRUD (spec 0023)
    require __DIR__.'/api/leads.php'; // Leads CRUD (spec 0024) + opportunity-defaults (spec 0040)
    require __DIR__.'/api/opportunities.php'; // Opportunities CRUD (spec 0040)
    require __DIR__.'/api/quotes.php'; // Quotes CRUD (spec 0065, MT-05)
    require __DIR__.'/api/work-orders.php'; // Work orders / "Commesse" CRUD (spec 0093)
    require __DIR__.'/api/email-templates.php'; // "Modelli email" CRUD (spec 0175)
    require __DIR__.'/api/document-bundles.php'; // "Modelli documenti" CRUD (spec 0175)
    require __DIR__.'/api/document-checklists.php'; // "Checklist documentali" CRUD + sync DocumentiOk (spec 0403)
    require __DIR__.'/api/documenti-ok.php'; // DocumentiOk connection settings (spec 0403)
    require __DIR__.'/api/tasks.php'; // Tasks CRUD + for-select (spec 0101)
    require __DIR__.'/api/time-entries.php'; // Segnatempo CRUD + day notes (spec 0122)
    require __DIR__.'/api/dashboard.php'; // Home dashboard Task counters (spec 0151)
    require __DIR__.'/api/support-topics.php'; // "Tipi di problema" CRUD + richieste di assistenza (spec 0334)
    require __DIR__.'/api/ai-assistant.php'; // AI assistant chat (spec 0347)
    require __DIR__.'/api/task-templates.php'; // "Modelli di Task" CRUD + for-select (spec 0124)
    require __DIR__.'/api/contracts.php'; // Contracts show/update + domain actions (spec 0072)
    require __DIR__.'/api/commission-configurations.php';
    require __DIR__.'/api/request-management.php'; // Work-panel show/update (spec 0049)
    require __DIR__.'/api/agent-sales-report.php'; // Report Vendite Agenti sync exports (spec 0365)
    require __DIR__.'/api/notes.php'; // Agnostic collaborative notes (spec 0052)
    require __DIR__.'/api/field-change-requests.php'; // Generic field-change-request lifecycle (spec 0078)
    // Attributes CRUD (spec 0017): the global, reusable dynamic-attribute
    // catalogue assignable to product categories. Authorization
    // (attributes.view/create/update/delete) is enforced server-side in
    // AttributeController via AttributePolicy on every endpoint.
    // "Campo attuale" picker (spec 0429, ADR 0011): ABOVE attributes/{attribute}
    // so the literal segment wins over the bound wildcard.
    Route::get('attributes/for-select', AttributeForSelectController::class);
    Route::get('attributes/{attribute}', [AttributeController::class, 'show']);
    Route::post('attributes', [AttributeController::class, 'store']);
    Route::match(['put', 'patch'], 'attributes/{attribute}', [AttributeController::class, 'update']);
    Route::delete('attributes/{attribute}', [AttributeController::class, 'destroy']);

    // Custom field definitions CRUD (spec 0021): routes/api/custom-fields.php
    // (file-size split, engineering.md §6), required for the same context.
    require __DIR__.'/api/custom-fields.php';

    // Product categories: CRUD + the dedicated tree view + the product form's
    // effective-attributes lookup (spec 0017). `tree` and
    // `{productCategory}/effective-attributes` are declared ABOVE the plain
    // `{productCategory}` show route so their literal segments win over the
    // bound wildcard. Authorization (product-categories.view/create/update/
    // delete, plus the effective-attributes cross-resource rule) is enforced
    // server-side in ProductCategoryController via ProductCategoryPolicy.
    Route::get('product-categories/tree', [ProductCategoryController::class, 'tree']);
    Route::get('product-categories/report-columns', [ProductCategoryController::class, 'reportColumns']); // spec 0141: catalog lookup, same literal-segment-wins reasoning
    Route::get('product-categories/{productCategory}/effective-attributes', [ProductCategoryController::class, 'effectiveAttributes']);

    // "Gestore Account" label preview (spec 0080): same literal-segment-wins
    // reasoning as effective-attributes above, declared ABOVE the plain
    // `{productCategory}` show route.
    Route::get('product-categories/{productCategory}/effective-manager-labels', [ProductCategoryController::class, 'effectiveManagerLabels']);

    // Attribute layout configurator (spec 0062): GET/PUT the category's
    // configured (context, form_mode) layout blob. Declared ABOVE the plain
    // `{productCategory}` show route, same literal-segment-wins-over-wildcard
    // reasoning as `effective-attributes` above. Authorization (product-
    // categories.view/update, no new permission) is enforced server-side in
    // AttributeLayoutController via ProductCategoryPolicy.
    Route::get('product-categories/{productCategory}/attribute-layouts', [AttributeLayoutController::class, 'show']);
    Route::put('product-categories/{productCategory}/attribute-layouts', [AttributeLayoutController::class, 'update']);

    // Bulk reparenting (spec 0063): move many categories under one parent, or
    // to the root. Literal segment declared ABOVE the bound wildcard, same
    // reasoning as the routes above. Authorization is per targeted category
    // (product-categories.update) inside the controller.
    Route::post('product-categories/bulk-move', [ProductCategoryController::class, 'bulkMove']);

    Route::get('product-categories/{productCategory}', [ProductCategoryController::class, 'show']);
    Route::post('product-categories', [ProductCategoryController::class, 'store']);
    Route::match(['put', 'patch'], 'product-categories/{productCategory}', [ProductCategoryController::class, 'update']);
    Route::delete('product-categories/{productCategory}', [ProductCategoryController::class, 'destroy']);

    // Products CRUD + for-select (spec 0017): routes/api/products.php
    // (file-size split, engineering.md §6), required for the same context.
    require __DIR__.'/api/products.php';

    // Company sites CRUD + logo/set-default (spec 0020). Authorization
    // (company-sites.view/create/update/delete) is enforced server-side in
    // CompanySiteController via CompanySitePolicy on every endpoint.
    // Minimal searchable/paginated company-site list for entity-backed
    // selects (for-select standard, ADR 0011, spec 0040 — feeds the
    // Opportunity form's "company site" select, optionally filtered by
    // `company_id`). Declared ABOVE company-sites/{companySite} so the
    // literal `for-select` segment wins over the bound wildcard, mirroring
    // every other for-select precedent. The only gate is auth:sanctum (ADR
    // 0011, amended 2026-07-31).
    Route::get('company-sites/for-select', CompanySiteForSelectController::class);

    // The `set-default`/`logo` literal segments are declared ABOVE the plain
    // show/update/destroy routes, mirroring the for-select precedent, so a
    // literal segment never risks losing to the bound {companySite} wildcard.
    Route::post('company-sites/{companySite}/set-default', [CompanySiteController::class, 'setDefault']);
    Route::post('company-sites/{companySite}/logo', [CompanySiteController::class, 'uploadLogo']);
    Route::delete('company-sites/{companySite}/logo', [CompanySiteController::class, 'deleteLogo']);

    Route::get('company-sites/{companySite}', [CompanySiteController::class, 'show']);
    Route::post('company-sites', [CompanySiteController::class, 'store']);
    Route::match(['put', 'patch'], 'company-sites/{companySite}', [CompanySiteController::class, 'update']);
    Route::delete('company-sites/{companySite}', [CompanySiteController::class, 'destroy']);

    // Notifications (spec 0150): browse table + read/unread endpoints
    // (file-size split, engineering.md §6).
    require __DIR__.'/api/notifications.php';

    // Polymorphic file attachments: list + upload + metadata + authenticated
    // download/inline view + delete. Any model can own attachments
    // (HasAttachments trait); the attachable target is restricted to
    // config('attachments.attachable_types'). Authorization
    // (attachments.viewAny/create/view/delete) is enforced server-side in
    // AttachmentController via the AttachmentPolicy on every endpoint. The
    // binary is never served statically — download/view stream through the
    // authorized endpoints only.
    Route::get('attachments', [AttachmentController::class, 'index']);
    Route::post('attachments', [AttachmentController::class, 'store']);
    Route::post('attachments/read', [AttachmentController::class, 'markRead']);
    Route::post('attachments/archive', [AttachmentController::class, 'archive']);
    Route::get('attachments/{attachment}', [AttachmentController::class, 'show']);
    Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download']);
    Route::get('attachments/{attachment}/view', [AttachmentController::class, 'view']);
    Route::get('attachments/{attachment}/preview', [AttachmentController::class, 'preview']);
    Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy']);

    // PersonalData / Contact / Address — the reusable, polymorphic personal-data
    // module (ADR 0006). Each entity is attached to a polymorphic owner resolved
    // through a config allowlist (config/personal_data.php): the alias is the
    // security boundary, so a request can never target an arbitrary class.
    // Authorization ({resource}.view/create/update/delete) is enforced
    // server-side in each controller via its Policy on every endpoint.
    //
    // PRIVACY: these endpoints expose personal data (fiscal identifiers, birth
    // date, geolocation) and MUST NOT be released before Legal sign-off
    // (purpose, lawful basis, retention, erasure) — see ADR 0006 and the backend
    // handoff. They are wired but pending that gate.
    Route::get('personal-data', [PersonalDataController::class, 'index']);
    Route::get('personal-data/{personalData}', [PersonalDataController::class, 'show']);
    Route::post('personal-data', [PersonalDataController::class, 'store']);
    Route::match(['put', 'patch'], 'personal-data/{personalData}', [PersonalDataController::class, 'update']);
    Route::delete('personal-data/{personalData}', [PersonalDataController::class, 'destroy']);

    Route::get('contacts/{contact}', [ContactController::class, 'show']);
    Route::post('contacts', [ContactController::class, 'store']);
    Route::match(['put', 'patch'], 'contacts/{contact}', [ContactController::class, 'update']);
    Route::delete('contacts/{contact}', [ContactController::class, 'destroy']);

    Route::get('addresses/{address}', [AddressController::class, 'show']);
    Route::post('addresses', [AddressController::class, 'store']);
    Route::match(['put', 'patch'], 'addresses/{address}', [AddressController::class, 'update']);
    Route::delete('addresses/{address}', [AddressController::class, 'destroy']);

    // Geo reference lookups (ADR 0010): routes/api/geo.php (file-size split,
    // engineering.md §6), required for the same context.
    require __DIR__.'/api/geo.php';

    // Document layouts CRUD + for-select + variable catalogue (spec 0069):
    // routes/api/document-layouts.php (file-size split, engineering.md §6),
    // required for the same context.
    require __DIR__.'/api/document-layouts.php';
});
