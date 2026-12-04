<?php

use App\Enums\WorkflowStatusGroup;
use App\Models\BusinessFunction;
use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteWorkflowStatus;
use App\Models\ReportFilterView;
use App\Models\User;
use App\Policies\ReportFilterViewPolicy;
use App\RequestManagement\RequestModule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

// Spec 0454 — saved filters of "Statistiche Gestione Richieste".

uses(RefreshDatabase::class);

const STATISTICS_FILTER_VIEWS_URL = '/api/request-management/report/filter-views';

if (! function_exists('statisticsFilterViewsActor')) {
    /**
     * Statistics user who sees every request (so "Non assegnato" and the
     * fixture's operator are in the report's operator allow-list).
     *
     * @param  array<int, string>  $extra
     */
    function statisticsFilterViewsActor(array $extra = [], string $name = 'Ada Rossi'): User
    {
        $user = User::factory()->create(['name' => $name]);
        foreach ([RequestModule::STATISTICS_PERMISSION, 'request-management.viewAll', ...$extra] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission));
        }

        return $user;
    }
}

if (! function_exists('statisticsFilterViewsQuote')) {
    function statisticsFilterViewsQuote(ProductCategory $category, ?int $operatorId): void
    {
        $opportunity = Opportunity::factory()->create();
        OpportunityProductLine::factory()->create([
            'opportunity_id' => $opportunity->id,
            'business_function_id' => BusinessFunction::factory()->create()->id,
            'product_category_id' => $category->id,
        ]);
        $status = QuoteWorkflowStatus::factory()->global()->create(['system_key' => null, 'group' => WorkflowStatusGroup::Open]);
        $quote = Quote::factory()->create(['opportunity_id' => $opportunity->id, 'quote_workflow_status_id' => $status->id]);
        $quote->forceFill(['operator_id' => $operatorId])->save();
    }
}

if (! function_exists('statisticsFilterViewsPayload')) {
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    function statisticsFilterViewsPayload(ProductCategory $category, array $filters = [], string $name = 'Mario', string $visibility = 'private'): array
    {
        return [
            'name' => $name,
            'visibility' => $visibility,
            'filters' => array_merge(['category_keys' => [(string) $category->id], 'row_mode' => 'all'], $filters),
        ];
    }
}

beforeEach(function () {
    $this->category = ProductCategory::factory()->reportable()->create(['name' => 'APL']);
    $this->operator = User::factory()->create(['name' => 'Mario Verdi']);
    statisticsFilterViewsQuote($this->category, $this->operator->id);
    statisticsFilterViewsQuote($this->category, null);
});

it('lists my filters and the shared ones of others, never their private ones (AC-001)', function () {
    $actor = statisticsFilterViewsActor();
    $other = User::factory()->create(['name' => 'Bruno Neri']);
    $filters = ['category_keys' => [(string) $this->category->id], 'row_mode' => 'all', 'operator_keys' => null, 'site_keys' => null];
    ReportFilterView::query()->create(['user_id' => $other->id, 'name' => 'Aaa condiviso', 'filters' => $filters, 'visibility' => 'shared']);
    ReportFilterView::query()->create(['user_id' => $other->id, 'name' => 'Privato altrui', 'filters' => $filters, 'visibility' => 'private']);
    ReportFilterView::query()->create(['user_id' => $actor->id, 'name' => 'Zeta mio', 'filters' => $filters, 'visibility' => 'private']);
    Sanctum::actingAs($actor);

    $this->getJson(STATISTICS_FILTER_VIEWS_URL)
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Zeta mio')
        ->assertJsonPath('data.0.owned', true)
        ->assertJsonPath('data.0.owner_name', null)
        ->assertJsonPath('data.1.name', 'Aaa condiviso')
        ->assertJsonPath('data.1.owned', false)
        ->assertJsonPath('data.1.owner_name', 'Bruno Neri');
});

it('denies the list without the statistics permission, and to guests (AC-001)', function () {
    $this->getJson(STATISTICS_FILTER_VIEWS_URL)->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());
    $this->getJson(STATISTICS_FILTER_VIEWS_URL)->assertForbidden();
});

it('saves the selection with null meaning every operator and site (AC-002)', function () {
    $actor = statisticsFilterViewsActor();
    Sanctum::actingAs($actor);

    $this->postJson(STATISTICS_FILTER_VIEWS_URL, statisticsFilterViewsPayload($this->category, ['operator_keys' => null]))
        ->assertCreated()
        ->assertJsonPath('data.name', 'Mario')
        ->assertJsonPath('data.visibility', 'private')
        ->assertJsonPath('data.owned', true)
        ->assertJsonPath('data.filters.category_keys', [(string) $this->category->id])
        ->assertJsonPath('data.filters.row_mode', 'all')
        ->assertJsonPath('data.filters.operator_keys', null)
        ->assertJsonPath('data.filters.site_keys', null);

    expect(ReportFilterView::query()->where('user_id', $actor->id)->count())->toBe(1);
});

it('saves a narrowed operator selection (AC-002)', function () {
    Sanctum::actingAs(statisticsFilterViewsActor());

    $keys = [(string) $this->operator->id, 'unassigned'];

    $this->postJson(STATISTICS_FILTER_VIEWS_URL, statisticsFilterViewsPayload($this->category, ['operator_keys' => $keys]))
        ->assertCreated()
        ->assertJsonPath('data.filters.operator_keys', $keys);
});

it('needs the publish permission to share a filter (AC-003)', function () {
    // Both actors before the first actingAs: Spatie resolves the default guard at creation.
    $actor = statisticsFilterViewsActor();
    $publisher = statisticsFilterViewsActor([ReportFilterViewPolicy::PUBLISH_PERMISSION], 'Publisher');

    Sanctum::actingAs($actor);
    $this->postJson(STATISTICS_FILTER_VIEWS_URL, statisticsFilterViewsPayload($this->category, [], 'Condiviso', 'shared'))
        ->assertForbidden();
    expect(ReportFilterView::query()->count())->toBe(0);

    Sanctum::actingAs($publisher);
    $this->postJson(STATISTICS_FILTER_VIEWS_URL, statisticsFilterViewsPayload($this->category, [], 'Condiviso', 'shared'))
        ->assertCreated()
        ->assertJsonPath('data.visibility', 'shared');
});

it('rejects invalid selections and duplicate names (AC-004)', function (Closure $payload, string $field) {
    $actor = statisticsFilterViewsActor();
    ReportFilterView::query()->create([
        'user_id' => $actor->id,
        'name' => 'Esistente',
        'filters' => ['category_keys' => [(string) $this->category->id], 'row_mode' => 'all', 'operator_keys' => null, 'site_keys' => null],
        'visibility' => 'private',
    ]);
    Sanctum::actingAs($actor);

    $this->postJson(STATISTICS_FILTER_VIEWS_URL, $payload($this->category))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'duplicate name' => [fn (ProductCategory $category) => statisticsFilterViewsPayload($category, [], 'Esistente'), 'name'],
    'empty name' => [fn (ProductCategory $category) => statisticsFilterViewsPayload($category, [], ''), 'name'],
    'name too long' => [fn (ProductCategory $category) => statisticsFilterViewsPayload($category, [], str_repeat('a', 81)), 'name'],
    'no categories' => [fn (ProductCategory $category) => statisticsFilterViewsPayload($category, ['category_keys' => []]), 'filters.category_keys'],
    'unknown category' => [fn (ProductCategory $category) => statisticsFilterViewsPayload($category, ['category_keys' => ['999999']]), 'filters.category_keys.0'],
    'unknown row mode' => [fn (ProductCategory $category) => statisticsFilterViewsPayload($category, ['row_mode' => 'everything']), 'filters.row_mode'],
    'unknown operator' => [fn (ProductCategory $category) => statisticsFilterViewsPayload($category, ['operator_keys' => ['999999']]), 'filters.operator_keys.0'],
    'unknown site' => [fn (ProductCategory $category) => statisticsFilterViewsPayload($category, ['site_keys' => ['999999']]), 'filters.site_keys.0'],
    'unknown visibility' => [fn (ProductCategory $category) => statisticsFilterViewsPayload($category, [], 'Mario', 'public'), 'visibility'],
]);

it('lets only the owner delete a filter (AC-005)', function () {
    $owner = statisticsFilterViewsActor([], 'Owner');
    $view = ReportFilterView::query()->create([
        'user_id' => $owner->id,
        'name' => 'Mario',
        'filters' => ['category_keys' => [(string) $this->category->id], 'row_mode' => 'all', 'operator_keys' => null, 'site_keys' => null],
        'visibility' => 'shared',
    ]);
    $url = STATISTICS_FILTER_VIEWS_URL.'/'.$view->id;

    $intruder = statisticsFilterViewsActor([ReportFilterViewPolicy::PUBLISH_PERMISSION], 'Intruder');

    Sanctum::actingAs($intruder);
    $this->deleteJson($url)->assertForbidden();
    $this->deleteJson(STATISTICS_FILTER_VIEWS_URL.'/999999')->assertNotFound();
    expect($view->fresh())->not->toBeNull();

    Sanctum::actingAs($owner);
    $this->deleteJson($url)->assertNoContent();
    expect(ReportFilterView::query()->count())->toBe(0);
});

it('shows a filter shared with people to the owner and its recipients only (spec 0455 AC-005)', function () {
    $owner = statisticsFilterViewsActor([ReportFilterViewPolicy::PUBLISH_PERMISSION], 'Owner');
    $recipient = statisticsFilterViewsActor([], 'Recipient');
    $outsider = statisticsFilterViewsActor([], 'Outsider');

    Sanctum::actingAs($owner);
    $this->postJson(STATISTICS_FILTER_VIEWS_URL, [
        ...statisticsFilterViewsPayload($this->category, [], 'Per Mario', 'users'),
        'recipient_ids' => [$recipient->id],
    ])
        ->assertCreated()
        ->assertJsonPath('data.visibility', 'users')
        ->assertJsonPath('data.recipients', [['id' => $recipient->id, 'name' => 'Recipient']]);

    Sanctum::actingAs($recipient);
    $this->getJson(STATISTICS_FILTER_VIEWS_URL)->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.owner_name', 'Owner')
        ->assertJsonPath('data.0.recipients', []);

    Sanctum::actingAs($outsider);
    $this->getJson(STATISTICS_FILTER_VIEWS_URL)->assertOk()->assertJsonCount(0, 'data');
});

it('gates sharing with people on the publish permission and validates the recipients (spec 0455 AC-004)', function () {
    $actor = statisticsFilterViewsActor();
    $publisher = statisticsFilterViewsActor([ReportFilterViewPolicy::PUBLISH_PERMISSION], 'Publisher');
    $payload = statisticsFilterViewsPayload($this->category, [], 'Per Mario', 'users');

    Sanctum::actingAs($actor);
    $this->postJson(STATISTICS_FILTER_VIEWS_URL, [...$payload, 'recipient_ids' => [$publisher->id]])->assertForbidden();

    Sanctum::actingAs($publisher);
    $this->postJson(STATISTICS_FILTER_VIEWS_URL, $payload)->assertJsonValidationErrors('recipient_ids');
    $this->postJson(STATISTICS_FILTER_VIEWS_URL, [...$payload, 'recipient_ids' => [$publisher->id]])->assertJsonValidationErrors('recipient_ids.0');
    $this->postJson(STATISTICS_FILTER_VIEWS_URL, [...$payload, 'recipient_ids' => [999_999]])->assertJsonValidationErrors('recipient_ids.0');
    expect(ReportFilterView::query()->count())->toBe(0);
});

it('drops the recipients of a filter shared with everybody (spec 0455 D-6)', function () {
    $publisher = statisticsFilterViewsActor([ReportFilterViewPolicy::PUBLISH_PERMISSION], 'Publisher');
    $other = statisticsFilterViewsActor([], 'Other');
    Sanctum::actingAs($publisher);

    $this->postJson(STATISTICS_FILTER_VIEWS_URL, [
        ...statisticsFilterViewsPayload($this->category, [], 'Tutti', 'shared'),
        'recipient_ids' => [$other->id],
    ])->assertCreated()->assertJsonPath('data.recipients', []);

    expect(ReportFilterView::query()->sole()->recipients()->count())->toBe(0);
});
