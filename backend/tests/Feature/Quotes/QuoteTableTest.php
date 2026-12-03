<?php

use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\QuoteSystemStatus;
use App\Models\QuoteWorkflowStatus;
use App\Models\Referent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

/**
 * Backend-driven table for the `quotes` domain (spec 0065, MT-05): the
 * declared columns (AC-069c), and per-row actions gated by QuotePolicy.
 */
uses(RefreshDatabase::class);

it('AC-069c: GET /api/tables/quotes/columns declares code as sortable, filterable and searchable', function () {
    $actor = quoteTableUserWith(['viewAny']);
    Sanctum::actingAs($actor);

    $data = $this->getJson('/api/tables/quotes/columns')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->json('data');

    expect($data['resource'])->toBe('quotes');

    $columns = collect($data['columns']);
    $code = $columns->firstWhere('id', 'code');

    expect($code)->not->toBeNull()
        ->and($code['sortable'])->toBeTrue()
        ->and($code['filterable'])->toBeTrue();

    // `searchable` is exposed at the top-level `data.searchable` allow-list
    // (the real DB columns the quick-search spans), not as a per-column key.
    expect($data['searchable'])->toContain('code');

    // The 2026-07-30 directive appends company/company_site/operational_site
    // LAST on purpose: inserting them mid-list would shift every user's
    // persisted column layout (spec 0001). `managers` (spec 0087) is the
    // deliberate exception — user directive 2026-08-31 puts it right after
    // `supervisor`, where the two read together as "chi segue questa offerta";
    // appended last it was buried off the right edge. Safe because the stored
    // preference delta is keyed by column ID, so only DEFAULT layouts move.
    // `next_callback_at` (user directive 2026-09-04) is appended after those
    // three for the same reason — it arrived last. `alert` (spec 0102,
    // AC-035) is appended after THAT, for the same reason again.
    $ids = $columns->pluck('id')->all();
    // REQUIREMENT CHANGED: spec 0332 — `source` joins the catalogue after `operational_site`.
    // REQUIREMENT CHANGED: spec 0349 — `follow_up_date` is appended after `next_callback_at`.
    // REQUIREMENT CHANGED: user request 2026-11-09 — `registry` sits right after `opportunity`.
    expect($ids)->toBe([
        // REQUIREMENT CHANGED (spec 0417): commercial_partner added right after commercial.
        'id', 'code', 'title', 'opportunity', 'registry', 'offer_lines', 'root_categories', 'quote_system_status', 'commercial', 'commercial_partner',
        'reporter', 'supervisor', 'managers', 'revenue_net', 'cost_net', 'margin_net',
        'created_at', 'company', 'company_site', 'operational_site', 'source', 'next_callback_at',
        // REQUIREMENT CHANGED (spec 0447): `business_function` appended last.
        'follow_up_date', 'alert', 'business_function',
    ]);
});

it('columns: the action catalogue leads with view/documents/notes, the three inline slots', function () {
    // L'ordine del catalogo DECIDE cosa e' inline: il frontend rende le prime
    // INLINE_ACTION_LIMIT (3) azioni permesse e manda le altre nell'overflow
    // (direttiva utente 2026-08-06). Un riordino accidentale sposterebbe le
    // icone sotto i tre puntini senza che nulla fallisca, da qui questo test.
    $actor = quoteTableUserWith(['viewAny', 'view', 'update', 'delete', 'viewActivity']);
    Permission::findOrCreate('request-management.view');
    $actor->givePermissionTo('request-management.view');
    Sanctum::actingAs($actor);

    $keys = collect($this->getJson('/api/tables/quotes/columns')->assertOk()->json('data.actions'))
        ->pluck('key')
        ->all();

    // REQUIREMENT CHANGED (spec 0363 D-1): the actions common to the four
    // commercial grids lead, delete last.
    expect($keys)->toBe(['view', 'documents', 'notes', 'generate_document', 'activity', 'delete']);
});

it('rows: view/delete/activity actions gated by QuotePolicy', function () {
    $fullActor = quoteTableUserWith(['viewAny', 'view', 'update', 'delete', 'viewActivity']);
    $opportunity = Opportunity::factory()->create();
    Quote::factory()->create(['opportunity_id' => $opportunity->id, 'title' => 'Riga completa']);
    Sanctum::actingAs($fullActor);

    $response = $this->postJson('/api/tables/quotes/rows', ['startRow' => 0, 'endRow' => 25])->assertOk();
    $row = collect($response->json('items'))->firstWhere('title', 'Riga completa');

    expect($row)->not->toBeNull()
        ->and($row['actions'])->toContain('view', 'delete', 'activity');

    $readOnlyActor = quoteTableUserWith(['viewAny', 'view']);
    Sanctum::actingAs($readOnlyActor);

    $response = $this->postJson('/api/tables/quotes/rows', ['startRow' => 0, 'endRow' => 25])->assertOk();
    $row = collect($response->json('items'))->firstWhere('title', 'Riga completa');

    expect($row['actions'])->toContain('view')
        ->and($row['actions'])->not->toContain('delete', 'activity');
});

// REQUIREMENT CHANGED (spec 0404 A-D7): the grid shows the linked system status.
it('rows: the quote_system_status column carries id/name/color for the badge', function () {
    $actor = quoteTableUserWith(['viewAny', 'view']);
    $systemStatus = QuoteSystemStatus::query()->create(['name' => 'In revisione', 'color' => 'amber', 'behavior' => 'pending', 'sort_order' => 15]);
    $status = QuoteWorkflowStatus::factory()->create(['quote_system_status_id' => $systemStatus->id]);
    Quote::factory()->create(['quote_workflow_status_id' => $status->id, 'title' => 'Badge test']);
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/quotes/rows', ['startRow' => 0, 'endRow' => 25])->assertOk();
    $row = collect($response->json('items'))->firstWhere('title', 'Badge test');

    expect($row['quote_system_status'])->toBe(['id' => $systemStatus->id, 'name' => 'In revisione', 'color' => 'amber'])
        ->and($row)->not->toHaveKey('quote_workflow_status');
});

/**
 * Bug repro (user report: "la tabella offerte esce ERR su ogni colonna"):
 * pins down the EXACT shape of every mapRow field the frontend renderers
 * consume, for a row with every nullable relation POPULATED. Guards against a
 * silent shape drift (e.g. a missing `avatar_url` on `supervisor`, the one key
 * `UserCell` shares with every other person column in the app) going
 * unnoticed because the cell defensively falls back on absence instead of
 * throwing.
 */
it('rows: a fully-populated quote projects the exact frontend-consumed shape (all relations set)', function () {
    $actor = quoteTableUserWith(['viewAny', 'view']);
    $opportunity = Opportunity::factory()->create(['name' => 'Rinnovo contratto']);
    $status = QuoteWorkflowStatus::factory()->create(['name' => 'In negoziazione', 'color' => 'green']);
    $commercial = Referent::factory()->create(['name' => 'Mario Rossi']);
    $reporter = Referent::factory()->create(['name' => 'Luca Bianchi']);
    $supervisor = User::factory()->create(['name' => 'Giulia Verdi']);
    $quote = Quote::factory()->create([
        'title' => 'Offerta completa',
        'opportunity_id' => $opportunity->id,
        'quote_workflow_status_id' => $status->id,
        'commercial_id' => $commercial->id,
        'reporter_id' => $reporter->id,
        'supervisor_id' => $supervisor->id,
    ]);
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/quotes/rows', ['startRow' => 0, 'endRow' => 25])->assertOk();
    $row = collect($response->json('items'))->firstWhere('id', $quote->id);

    expect($row)->not->toBeNull()
        ->and($row['opportunity'])->toBe(['id' => $opportunity->id, 'name' => 'Rinnovo contratto'])
        ->and($row['quote_system_status'])->toBe(['id' => $status->systemStatus->id, 'name' => $status->systemStatus->name, 'color' => $status->systemStatus->color])
        ->and($row['commercial'])->toBe(['id' => $commercial->id, 'name' => 'Mario Rossi'])
        ->and($row['reporter'])->toBe(['id' => $reporter->id, 'name' => 'Luca Bianchi'])
        // `supervisor` is rendered by the SAME shared `UserCell` component as
        // Opportunities' supervisor/managers — which always carries
        // `avatar_url` (via `userSummary()`). Quotes currently project it via
        // the generic `summarize()` helper, which OMITS the key entirely.
        ->and($row['supervisor'])->toHaveKeys(['id', 'name', 'avatar_url'])
        ->and($row['supervisor']['id'])->toBe($supervisor->id)
        ->and($row['supervisor']['name'])->toBe('Giulia Verdi')
        ->and($row['revenue_net'])->toBeString()
        ->and($row['cost_net'])->toBeString()
        ->and($row['margin_net'])->toBeString()
        ->and($row['created_at'])->toBeString();
});

/**
 * Bug repro, mirror case: every nullable relation ABSENT (the exact shape a
 * freshly-created quote or a demo-seeded row without commercial/reporter/
 * supervisor carries — confirmed present in the real dataset).
 */
it('rows: a quote with every nullable relation absent projects null summaries, not an error', function () {
    $actor = quoteTableUserWith(['viewAny', 'view']);
    $quote = Quote::factory()->create([
        'title' => 'Offerta senza referenti',
        'commercial_id' => null,
        'reporter_id' => null,
        'supervisor_id' => null,
    ]);
    Sanctum::actingAs($actor);

    $response = $this->postJson('/api/tables/quotes/rows', ['startRow' => 0, 'endRow' => 25])->assertOk();
    $row = collect($response->json('items'))->firstWhere('id', $quote->id);

    expect($row)->not->toBeNull()
        ->and($row['commercial'])->toBeNull()
        ->and($row['reporter'])->toBeNull()
        ->and($row['supervisor'])->toBeNull();
});

it('advanced filters: managers and supervisor pick people by id, each on its own role', function () {
    Sanctum::actingAs(quoteTableUserWith(['viewAny']));
    $person = User::factory()->create();
    $managed = Quote::factory()->create();
    $managed->managers()->attach($person->id, ['position' => 1]);
    $supervised = Quote::factory()->create(['supervisor_id' => $person->id]);
    Quote::factory()->create();

    $filters = collect($this->getJson('/api/tables/quotes/columns')->assertOk()->json('data.advancedFilters'))->keyBy('name');

    expect($filters['managers'])->toMatchArray(['type' => 'relation', 'multiple' => true, 'source' => ['resource' => 'users']]);

    $idsFor = fn (string $filter): array => collect($this->postJson('/api/tables/quotes/rows', [
        'startRow' => 0, 'endRow' => 25, 'advancedFilters' => [$filter => [$person->id]],
    ])->assertOk()->json('items'))->pluck('id')->all();

    expect($idsFor('managers'))->toBe([$managed->id])
        ->and($idsFor('supervisor'))->toBe([$supervised->id]);
});
