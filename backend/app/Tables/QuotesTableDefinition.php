<?php

namespace App\Tables;

use App\Enums\CategoryUsageArea;
use App\Models\Company;
use App\Models\Quote;
use App\Models\User;
use App\Policies\QuotePolicy;
use App\Services\ProductCategories\UsageAreaRowFilter;
use App\Services\Quotes\QuoteSystemStatusMap;
use App\Services\Quotes\QuoteVisibilityScope;
use App\Services\QuoteService;
use App\Tables\CategoryTabs\RevenueCategoryQuoteIds;
use App\Tables\Concerns\SearchesByIdNotLegacyId;
use App\Tables\Quotes\Concerns\HasQuoteSystemStatusTabs;
use App\Tables\Quotes\Concerns\WritesQuoteCells;
use App\Tables\Quotes\QuoteAdvancedFilterCatalog;
use App\Tables\Quotes\QuoteCellWriter;
use App\Tables\Quotes\QuoteColumnCatalog;
use App\Tables\Quotes\QuoteRelationColumns;
use App\Tables\Quotes\QuoteRowActions;
use App\Tables\Quotes\QuoteSystemStatusColumn;
use App\Tables\Shared\CommercialListFilterApplier;
use App\Tables\Shared\DocumentsCountColumn;
use App\Tables\Shared\NotesCountColumn;
use App\Tables\Shared\OfferLinesColumn;
use App\Tables\Shared\OperationalSiteColumn;
use App\Tables\Shared\ParentCategoryListModule;
use App\Tables\Shared\QuoteBusinessFunctionColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Table definition for the `quotes` domain (spec 0065, MT-05).
 *
 * `code`/`title`/`created_at` and the 3 persisted header aggregates
 * (`revenue_net`/`cost_net`/`margin_net`, D-9) are real DB columns handled
 * entirely by the generic engine. `opportunity`/`quote_system_status`/
 * `commercial`/`reporter`/`supervisor` are relation-derived columns delegated to
 * QuoteRelationColumns (file-size split, engineering.md §6): own-FK simple
 * relations, mirroring OpportunitiesTableDefinition.
 *
 * User directive 2026-07-30 adds three more: `company`/`company_site` join
 * the QuoteRelationColumns set, while `operational_site` is SPECIALLY derived
 * (the site has no label column — its identity is its primary address) and is
 * handled here against the shared OperationalSiteColumn, exactly as
 * OpportunitiesTableDefinition does.
 *
 * `alert` (spec 0102, D-4) is specially derived here too, mirroring
 * ContractsTableDefinition's own `alert`: computed per-row from
 * `offer_lines_count` (a `withCount` sibling of `notes_count`, no N+1,
 * AC-034) and `set`-filterable via `whereDoesntHave('offerLines')` — a
 * static one-value enumeration, never raw SQL (backend.md §8). Deliberately
 * not sortable (a two-state badge has no ordering worth a subquery).
 *
 * Spec 0412, D-2: `cost_net`/`margin_net` exist only for the holders of
 * `quotes.viewCosts` — columns, rows, filters, sort and export alike, as
 * AgentFiscalProfilesTableDefinition hides its columns.
 */
class QuotesTableDefinition extends AbstractTableDefinition
{
    use HasQuoteSystemStatusTabs;
    use SearchesByIdNotLegacyId;
    use WritesQuoteCells;

    /** The specially-derived site column (no label column of its own). */
    private const string OPERATIONAL_SITE_COLUMN = 'operational_site';

    private const string OPERATIONAL_SITE_RELATION = 'operationalSite';

    private const string OPERATIONAL_SITE_FK = 'operational_site_id';

    private const string QUOTES_TABLE = 'quotes';

    /** The specially-derived alert column (spec 0102, D-4). */
    private const string ALERT_COLUMN = 'alert';

    /** Mirrors QuoteColumnCatalog's own single `alert` option (AC-030/AC-033). */
    private const string ALERT_MISSING_OFFER_LINES = 'missing_offer_lines';

    public function __construct(
        private readonly QuoteRelationColumns $relationColumns,
        private readonly OperationalSiteColumn $operationalSiteColumn,
        private readonly QuoteService $service,
        private readonly QuoteCellWriter $cellWriter,
        private readonly QuoteSystemStatusMap $systemStatusMap,
        private readonly QuoteSystemStatusColumn $systemStatusColumn,
        private readonly QuoteRowActions $rowActions,
        private readonly CommercialListFilterApplier $listFilters,
    ) {}

    public function domain(): string
    {
        return 'quotes';
    }

    /**
     * @return class-string<Quote>
     */
    public function modelClass(): string
    {
        return Quote::class;
    }

    // authorizeViewAny() is intentionally NOT overridden: the fail-safe
    // default in AbstractTableDefinition derives QuotePolicy::viewAny from
    // modelClass() (quotes.viewAny).

    /**
     * @return Builder<Quote>
     */
    public function baseQuery(): Builder
    {
        // Eager-load every relation mapRow touches to avoid N+1 across the page.
        // supervisor/managers pull their avatar relation too, so the row can
        // project the inline avatar (data URI) without a per-row query —
        // mirrors OpportunitiesTableDefinition's own supervisor.avatar/
        // managers.avatar eager-loads. Spec 0087, D-10: the `notes` action
        // gate now reads the OFFERTA's own `operator_id` column directly (no
        // relation to eager-load for it any more — was `opportunity.managers`
        // before this migration).
        // Spec 0340: the competence verdict is projected per row, so the Gate's
        // isVisibleTo() never queries for a row visible by competence only.
        // Spec 0389 rev.2: offers whose categories are all reserved to Gestione Richieste are not listed.
        $query = UsageAreaRowFilter::apply(QuoteVisibilityScope::withCompetenceVerdict(Quote::query(), Auth::user()), 'quotes.opportunity_id', CategoryUsageArea::Opportunities);

        return QuoteVisibilityScope::scopeToActor($query, Auth::user())->with([
            // `opportunity.managers`: the `documents` gate (Opportunity view) stays query-free.
            'opportunity.managers', 'opportunity.registry', QuoteSystemStatusColumn::RELATION, 'commercial', 'commercialPartner', 'reporter', 'supervisor.avatar',
            // "Gestori Account" (spec 0087, D-1/T-10): the Offerta's own team,
            // rendered as an avatar stack by the `managers` column.
            'managers.avatar',
            'company', 'companySite', 'source',
            // The site has no own name: the composed label needs its primary
            // address + city (mirrors OpportunitiesTableDefinition).
            'operationalSite.addresses.city',
            // Spec 0206, D-6: read by QuoteWorkflowResolver (per-row status set).
            'offerLines.product.category', QuoteBusinessFunctionColumn::RELATION, 'opportunity.customFieldValueRow',
            // Spec 0315: `contract_id` and the `contract` row action.
            'contract',
        ])
            // Per-row count for the `notes` action badge: the notes SCOPED to
            // this Offerta (`notes.quote_id`), not the parent Opportunity's
            // whole thread — the dialog this action opens shows exactly these.
            // `offer_lines_count` (spec 0102, AC-034) drives the `alert`
            // column the same way, with zero extra queries per page.
            ->withCount([...NotesCountColumn::of('scopedNotes'), 'offerLines as offer_lines_count'])
            // Spec 0363: the `documents` badge counts the parent opportunity's files.
            ->addSelect(DocumentsCountColumn::ofOpportunity('quotes.opportunity_id'));
    }

    /**
     * Minus the cost columns the auth user (request or export job) may not
     * see: the sort/filter allow-lists read this, so they cannot be probed.
     *
     * @return array<int, array<string, mixed>>
     */
    public function columns(): array
    {
        $actor = Auth::user();
        $hidden = $actor instanceof User ? $this->hiddenColumnIds($actor) : [];

        return array_values(array_filter(
            QuoteColumnCatalog::columns(),
            static fn (array $column): bool => ! in_array($column['id'], $hidden, true),
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function filters(): array
    {
        return QuoteColumnCatalog::filters($this->columns());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function actions(): array
    {
        return QuoteColumnCatalog::actions();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function advancedFilters(): array
    {
        return [...$this->listFilters->presetFilters('quotes', ParentCategoryListModule::Quotes, CategoryUsageArea::Opportunities), ...QuoteAdvancedFilterCatalog::advancedFilters()];
    }

    /**
     * @return array<int, array{columnId: string, direction: string}>
     */
    public function defaultSort(): array
    {
        return [
            ['columnId' => 'created_at', 'direction' => 'desc'],
        ];
    }

    /**
     * @return array{limit: int}
     */
    public function defaultPagination(): array
    {
        return ['limit' => 25];
    }

    /**
     * Map a Quote to the row payload. `actions` is attached by the generic
     * TableService via actionsFor().
     *
     * @return array<string, mixed>
     */
    public function mapRow(User $actor, Model $row): array
    {
        /** @var Quote $row */
        $payload = [
            'id' => $row->id,
            'code' => $row->code,
            'title' => $row->title,
            'opportunity' => $this->summarize($row->opportunity),
            'registry' => $this->summarize($row->opportunity?->registry),
            ...OfferLinesColumn::project($row),
            ...$this->relationColumns->projectRootCategories($row),
            // Spec 0404 A-D7: Offerte shows the system status; the editor
            // offers the ones linked in the offer's set (`_options`) and asks
            // for a note where the destination demands one (`_notes`).
            ...$this->systemStatusCell($row),
            'commercial' => $this->summarize($row->commercial),
            'commercial_partner' => $this->summarize($row->commercialPartner),
            'reporter' => $this->summarize($row->reporter),
            'supervisor' => $this->userSummary($row->supervisor),
            'revenue_net' => $row->revenue_net,
            'cost_net' => $row->cost_net,
            'margin_net' => $row->margin_net,
            'created_at' => $row->created_at,
            'company' => $this->summarizeCompany($row->company),
            'company_site' => $this->summarize($row->companySite),
            'source' => $this->summarize($row->source),
            'operational_site' => $this->operationalSiteColumn->summarize($row->operationalSite),
            // "Prossimo richiamo" (user directive 2026-09-04): the Offerta's
            // own column, projected in the SAME wire format Gestione Richieste
            // uses so both grids parse the value identically.
            'next_callback_at' => $row->next_callback_at?->format('Y-m-d\TH:i'),
            'follow_up_date' => $row->follow_up_date,
            'notes_count' => (int) ($row->notes_count ?? 0),
            DocumentsCountColumn::FIELD => DocumentsCountColumn::project($row),
            // "Gestori Account" (spec 0087, D-1/T-10): avatar stack by pivot position; [] when no team.
            'managers' => $row->managers->map(fn (User $user): array => $this->userSummary($user))->all(),
            'alert' => $this->resolveAlert($row),
            // Spec 0315: the Contract born from this Offerta, opened by the `contract` action.
            'contract_id' => $row->contract?->id,
            QuoteBusinessFunctionColumn::COLUMN_ID => QuoteBusinessFunctionColumn::project($row),
        ];

        return array_diff_key($payload, array_flip($this->hiddenColumnIds($actor)));
    }

    /**
     * Spec 0412, D-2: the cost columns, without `quotes.viewCosts`.
     *
     * @return array<int, string>
     */
    private function hiddenColumnIds(User $actor): array
    {
        return $actor->can(QuotePolicy::VIEW_COSTS_PERMISSION) ? [] : QuoteColumnCatalog::COST_COLUMN_IDS;
    }

    /**
     * `missing_offer_lines` when the Offerta has zero REVENUE lines, else
     * `null` (spec 0102, D-4, AC-030..032) — from `offer_lines_count`
     * (`baseQuery()`'s `withCount`), never a per-row query.
     */
    private function resolveAlert(Quote $quote): ?string
    {
        return ((int) ($quote->offer_lines_count ?? 0)) === 0 ? self::ALERT_MISSING_OFFER_LINES : null;
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private function summarize(?Model $related): ?array
    {
        return $related === null ? null : ['id' => $related->id, 'name' => $related->name];
    }

    /**
     * `companies` has no `name` column — its display name is `denomination`
     * (spec 0010), projected under `name` so the grid's generic RelationCell
     * reads it like any other `{id, name}` ref.
     *
     * @return array{id: int, name: string}|null
     */
    private function summarizeCompany(?Company $company): ?array
    {
        return $company === null ? null : ['id' => $company->id, 'name' => $company->denomination];
    }

    /**
     * A person summary carrying the inline avatar (data URI) so the supervisor
     * column renders a real avatar, not just initials — mirrors
     * OpportunitiesTableDefinition::userSummary(). Null when unset.
     *
     * @return array{id: int, name: string, avatar_url: string|null}|null
     */
    private function userSummary(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'avatar_url' => $user->avatarDataUri(),
        ];
    }

    /**
     * Allowed action keys for a single row (QuoteRowActions).
     *
     * @return array<int, string>
     */
    public function actionsFor(User $actor, Model $row): array
    {
        /** @var Quote $row */
        return $this->rowActions->for($actor, $row);
    }

    /**
     * @param  Builder<Quote>  $query
     * @param  array<string, mixed>  $filter
     */
    public function applyDerivedFilter(Builder $query, string $columnId, array $columnConfig, array $filter): bool
    {
        if ($columnId === self::OPERATIONAL_SITE_COLUMN) {
            $this->operationalSiteColumn->applyFilter(
                $query,
                self::OPERATIONAL_SITE_RELATION,
                $this->filterValues($filter),
                $this->matchesBlankEntry($filter),
            );

            return true;
        }

        if ($columnId === self::ALERT_COLUMN) {
            $this->applyAlertFilter($query, $filter);

            return true;
        }

        return $this->relationColumns->applyFilter($query, $columnId, $filter);
    }

    /**
     * `alert`'s `set` filter (AC-033): the sole allow-listed value narrows to
     * Offerte with zero REVENUE lines, via `whereDoesntHave` — the exact same
     * predicate `resolveAlert()` uses to badge the row, so filter and badge
     * can never disagree. Any other value in the request is ignored (static
     * allow-list, backend.md §8), never raw SQL.
     *
     * @param  Builder<Quote>  $query
     * @param  array<string, mixed>  $filter
     */
    private function applyAlertFilter(Builder $query, array $filter): void
    {
        $values = $this->filterValues($filter);

        if (in_array(self::ALERT_MISSING_OFFER_LINES, $values, true)) {
            $query->whereDoesntHave('offerLines');
        }
    }

    /**
     * `quote_system_status`'s advanced filter (QuoteAdvancedFilterCatalog)
     * is a SET filter matched by the system status `name` — the generic default (a plain `whereHas`-by-id
     * for `type: relation`/`async_search`) cannot express it.
     *
     * @param  Builder<Quote>  $query
     * @param  array<string, mixed>  $descriptor
     */
    public function applyAdvancedFilter(Builder $query, string $name, array $descriptor, mixed $value): bool
    {
        $applyCategories = static function (Builder $quotes, array $categoryIds): void {
            $quotes->whereIn('quotes.id', RevenueCategoryQuoteIds::subquery($categoryIds));
        };

        if ($this->listFilters->apply($query, $name, $value, Auth::user(), ParentCategoryListModule::Quotes, $applyCategories, QuoteVisibilityScope::whereMember(...))) {
            return true;
        }

        if ($name === QuoteSystemStatusColumn::COLUMN_ID) {
            $values = array_values(array_filter(
                is_array($value) ? $value : [$value],
                static fn (mixed $item): bool => is_string($item) && $item !== '',
            ));

            $this->systemStatusColumn->applyNames($query, $values);

            return true;
        }

        return parent::applyAdvancedFilter($query, $name, $descriptor, $value);
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<int, string>
     */
    private function filterValues(array $filter): array
    {
        $values = $filter['values'] ?? null;

        return is_array($values) ? array_values(array_filter(
            $values,
            static fn ($value): bool => is_string($value) && $value !== '',
        )) : [];
    }

    /**
     * @param  Builder<Quote>  $query
     */
    public function applyDerivedSearch(Builder $query, string $columnId, string $pattern): bool
    {
        return $this->relationColumns->applySearch($query, $columnId, $pattern);
    }

    /**
     * @param  Builder<Quote>  $query
     */
    public function applyDerivedSort(Builder $query, string $columnId, string $direction): bool
    {
        if ($columnId === self::OPERATIONAL_SITE_COLUMN) {
            $this->operationalSiteColumn->applySort($query, self::QUOTES_TABLE, self::OPERATIONAL_SITE_FK, $direction);

            return true;
        }

        return $this->relationColumns->applySort($query, $columnId, $direction);
    }

    /**
     * Excel-like distinct values (spec 0004/0005).
     *
     * @param  Builder<Quote>  $query
     * @param  array<string, mixed>  $columnConfig
     * @return array<int, string>|null
     */
    public function distinctValues(User $actor, string $columnId, array $columnConfig, ?string $search, Builder $query, int $limit): ?array
    {
        if (in_array($columnId, $this->hiddenColumnIds($actor), true)) {
            return [];
        }

        if ($columnId === self::OPERATIONAL_SITE_COLUMN) {
            return $this->operationalSiteColumn->distinctValues($query, self::OPERATIONAL_SITE_FK, self::OPERATIONAL_SITE_RELATION, $search, $limit);
        }

        if ($columnId === self::ALERT_COLUMN) {
            return $this->alertDistinctValues($search);
        }

        return $this->relationColumns->distinctValues($columnId, $search, $query, $limit);
    }

    /**
     * `alert`'s Excel-like distinct values (spec 0004/0005): a static
     * one-value enumeration, no query needed — mirrors
     * ContractsTableDefinition::alertDistinctValues().
     *
     * @return array<int, string>
     */
    private function alertDistinctValues(?string $search): array
    {
        $options = [self::ALERT_MISSING_OFFER_LINES];

        if ($search === null || $search === '') {
            return $options;
        }

        return array_values(array_filter($options, static fn (string $option): bool => stripos($option, $search) !== false));
    }

    /**
     * Delegate to QuoteService::delete() so the generic bulk-delete endpoint
     * cascades the quote's lines (AC-026) exactly like the single DELETE
     * /quotes/{quote} endpoint.
     */
    public function deleteModel(Model $model): void
    {
        /** @var Quote $model */
        $this->service->delete($model);
    }
}
