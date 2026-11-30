<?php

namespace App\Models;

use App\Enums\WorkOrderType;
use App\Enums\WorkOrderWorkPhase;
use App\Models\Abstracts\BaseModel;
use App\Models\Concerns\HasAttachments;
use App\Models\Concerns\HasNotes;
use App\Models\Concerns\LogsModelActivity;
use Database\Factories\WorkOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * WorkOrder entity (spec 0093, D-1): "Commessa", numbered `COM-0001...`,
 * belonging to one Quote (or, spec 0267, to several via its lines) and zero-or-more of that same Quote's
 * REVENUE lines (`quoteLines()`, via the dedicated `quote_line_work_order`
 * pivot, D-6). `code` is DELIBERATELY absent from #[Fillable] (D-1): the
 * service assigns it after mass-assignment, inside the create transaction,
 * exactly like `Quote::code`.
 *
 * `is_force_closed`/`force_close_reason` (D-4) are the only client-writable
 * "state": the status itself is the persisted `work_phase` (spec 0395), moved
 * only by WorkOrderWorkPhaseTracker; the completion percentage is computed at
 * read time by `App\Services\WorkOrders\WorkOrderStatusResolver`.
 *
 * `attribute_values` (spec 0098, D-5) is the dynamic "Informazioni
 * aggiuntive" map, twin of `Quote::attribute_values` (spec 0084): JSON,
 * DELIBERATELY absent from #[Fillable] — written exclusively by
 * `App\Services\WorkOrders\WorkOrderAttributeValueWriter::apply()` after
 * per-`code` validation, never by mass assignment.
 *
 * `title_is_manual` (spec 0215) is DELIBERATELY absent from #[Fillable]:
 * written only by `WorkOrderTitleWriter` via forceFill, like `Quote`.
 *
 * Spec 0134 adds the two collaborative concerns: `HasNotes` (the thread,
 * registered as the `work-orders` host in config/notes.php via
 * WorkOrderNotable) and `HasAttachments` (the documents, alias `work_order`
 * in config/attachments.php).
 *
 * Spec 0267 (D-4): `quote_id` is NULLABLE; a NULL one marks a MULTI-OFFER
 * commessa (isMultiQuote()), whose source offers are derived from the
 * `quote_line_work_order` pivot (sourceQuoteIds()), with no extra pivot.
 *
 * `work_order_workflow_status_id` (spec 0322, D-1 — the "Stato lavorazione",
 * distinct from the status above) is DELIBERATELY absent from
 * #[Fillable], mirroring `Quote::quote_workflow_status_id`: mandatory,
 * restrictOnDelete, written only by the services through
 * App\Services\WorkOrders\WorkOrderWorkflowResolver.
 *
 * `task_template_id` (spec 0124, D-5/D-7) IS fillable — unlike `code`, it is
 * genuine client input (`CreateWorkOrderData`), the same category as
 * `quote_id`: mass-assignable on the model, with its post-create
 * immutability enforced one layer up by `UpdateWorkOrderRequest`'s own
 * `prohibited` rule, not by omitting it here. Spec 0399: the one later
 * write is the dedicated reload (WorkOrderTaskTemplateReloader).
 *
 * `work_phase` / `work_phase_before_termination` (spec 0395, the legacy
 * `orders.status` / `last_status`) are absent from #[Fillable]: moved only
 * by WorkOrderWorkPhaseTracker and the legacy import.
 *
 * Spec 0431: `is_standalone` (absent from #[Fillable], set once by the
 * service) marks a project commessa born without any offer; only then are
 * `registry_id`/`company_id`/`company_site_id`/`operational_site_id` and
 * `productLines()`/`products()` filled. Read them through WorkOrderReferences, never here.
 */
#[Fillable([
    'quote_id',
    'registry_id',
    'company_id',
    'company_site_id',
    'operational_site_id',
    'title',
    'type',
    'start_date',
    'callback_date',
    'assignment_date',
    'description',
    'is_force_closed',
    'force_close_reason',
    'task_template_id',
])]
class WorkOrder extends BaseModel
{
    /** @use HasFactory<WorkOrderFactory> */
    use HasAttachments, HasFactory, HasNotes, LogsModelActivity;

    /** Relations whose rows block deleting the commessa (spec 0243, D-1). */
    private const array ACCOUNTING_RELATIONS = ['proformaRequests', 'invoices', 'purchaseOrders', 'purchaseOrderLines', 'purchaseInvoices'];

    /** "Latest" note: newest `created_at`, the highest id breaking a same-second tie. */
    private const array LATEST_NOTE_AGGREGATES = ['created_at' => 'max', 'id' => 'max'];

    /** A new commessa is still to be planned (legacy status 1), as the column default says. */
    protected $attributes = ['work_phase' => 'to_plan'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => WorkOrderType::class,
            'start_date' => 'date:Y-m-d',
            'callback_date' => 'date:Y-m-d',
            'assignment_date' => 'date:Y-m-d',
            'title_is_manual' => 'boolean',
            'is_standalone' => 'boolean',
            'is_force_closed' => 'boolean',
            'work_phase' => WorkOrderWorkPhase::class,
            'work_phase_before_termination' => WorkOrderWorkPhase::class,
            'attribute_values' => 'array',
        ];
    }

    /**
     * The offer this commessa is scoped to (D-5): restrictOnDelete,
     * IMMUTABLE after creation — enforced by UpdateWorkOrderRequest's own
     * `prohibited` rule, not here.
     */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /** Spec 0431: the own client of a commessa born without an offer. */
    public function registry(): BelongsTo
    {
        return $this->belongsTo(Registry::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function companySite(): BelongsTo
    {
        return $this->belongsTo(CompanySite::class);
    }

    public function operationalSite(): BelongsTo
    {
        return $this->belongsTo(OperationalSite::class);
    }

    /** @return HasMany<WorkOrderProductLine, $this> */
    public function productLines(): HasMany
    {
        return $this->hasMany(WorkOrderProductLine::class);
    }

    /** Spec 0431 (D-17): the products of a commessa born without an offer, in place of offer lines. */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'work_order_products')->withTimestamps();
    }

    /**
     * The shared notes page (spec 0420), created lazily.
     *
     * @return HasOne<WorkOrderPage, $this>
     */
    public function page(): HasOne
    {
        return $this->hasOne(WorkOrderPage::class);
    }

    /**
     * Polls of the page, so `{pagePoll}` route bindings resolve only inside
     * this commessa (scopeBindings, spec 0420).
     *
     * @return HasManyThrough<WorkOrderPagePoll, WorkOrderPage, $this>
     */
    public function pagePolls(): HasManyThrough
    {
        return $this->hasManyThrough(WorkOrderPagePoll::class, WorkOrderPage::class);
    }

    /**
     * Chat messages of this commessa (spec 0359), soft-deleted ones included.
     *
     * @return HasMany<WorkOrderChatMessage, $this>
     */
    public function chatMessages(): HasMany
    {
        return $this->hasMany(WorkOrderChatMessage::class);
    }

    /**
     * The commessa's "Stato lavorazione" (spec 0322), a row of the set
     * resolved for it (a workflow's own, or the global default).
     *
     * @return BelongsTo<WorkOrderWorkflowStatus, $this>
     */
    public function workOrderWorkflowStatus(): BelongsTo
    {
        return $this->belongsTo(WorkOrderWorkflowStatus::class);
    }

    /**
     * Multi-offer commessa (spec 0267, D-4): no offer of its own, but lines
     * of several. A commessa born without any offer (spec 0431) is not one.
     */
    public function isMultiQuote(): bool
    {
        return $this->quote_id === null && ! $this->is_standalone;
    }

    /**
     * Distinct ids of the offers this commessa draws from (spec 0267, D-4):
     * its own `quote_id` (mono-offer) merged with the offers of the pivot lines.
     *
     * @return list<int>
     */
    public function sourceQuoteIds(): array
    {
        $ids = DB::table('quote_line_work_order')
            ->join('quote_lines', 'quote_lines.id', '=', 'quote_line_work_order.quote_line_id')
            ->where('quote_line_work_order.work_order_id', $this->getKey())
            ->distinct()
            ->pluck('quote_lines.quote_id')
            ->map(static fn (mixed $id): int => (int) $id);

        if ($this->quote_id !== null) {
            $ids->push((int) $this->quote_id);
        }

        return $ids->unique()->sort()->values()->all();
    }

    /**
     * Work orders tied to the offer directly or through one of their lines.
     *
     * @param  Builder<WorkOrder>  $query
     */
    public function scopeWithQuoteLineOfQuote(Builder $query, int $quoteId): void
    {
        $query->where(function (Builder $query) use ($quoteId): void {
            $query->where('work_orders.quote_id', $quoteId)
                ->orWhereExists(self::pivotLinesQuery()->where('quote_lines.quote_id', $quoteId));
        });
    }

    /**
     * Work orders with at least one source offer (`quote_id`, or the offers of
     * its pivot lines, spec 0267) located in one of the given operational
     * sites, or born without an offer in one of them (spec 0431, D-10). A
     * NULL site never matches; an empty list matches nothing.
     *
     * @param  Builder<WorkOrder>  $query
     * @param  array<int, int>  $siteIds
     */
    public function scopeWithSourceQuoteInSites(Builder $query, array $siteIds): void
    {
        $query->where(function (Builder $query) use ($siteIds): void {
            $query->whereExists(
                DB::table('quotes')
                    ->whereColumn('quotes.id', 'work_orders.quote_id')
                    ->whereIn('quotes.operational_site_id', $siteIds)
                    ->select(DB::raw(1))
            )->orWhereExists(
                self::pivotLinesQuery()
                    ->join('quotes', 'quotes.id', '=', 'quote_lines.quote_id')
                    ->whereIn('quotes.operational_site_id', $siteIds)
            )->orWhereIn('work_orders.operational_site_id', $siteIds);
        });
    }

    /**
     * Work orders of a registry (customer), directly or through one of their
     * lines' offers (quotes.opportunity_id -> opportunities.registry_id), or
     * as the own client of one born without an offer (spec 0431).
     *
     * @param  Builder<WorkOrder>  $query
     * @param  int|array<int, int>  $registryIds
     */
    public function scopeWithQuoteLineOfRegistry(Builder $query, int|array $registryIds): void
    {
        $registryIds = (array) $registryIds;

        $query->where(function (Builder $query) use ($registryIds): void {
            $query->whereExists(
                DB::table('quotes')
                    ->join('opportunities', 'opportunities.id', '=', 'quotes.opportunity_id')
                    ->whereColumn('quotes.id', 'work_orders.quote_id')
                    ->whereIn('opportunities.registry_id', $registryIds)
                    ->select(DB::raw(1))
            )->orWhereExists(
                self::pivotLinesQuery()
                    ->join('quotes', 'quotes.id', '=', 'quote_lines.quote_id')
                    ->join('opportunities', 'opportunities.id', '=', 'quotes.opportunity_id')
                    ->whereIn('opportunities.registry_id', $registryIds)
            )->orWhereIn('work_orders.registry_id', $registryIds);
        });
    }

    private static function pivotLinesQuery(): QueryBuilder
    {
        return DB::table('quote_line_work_order')
            ->join('quote_lines', 'quote_lines.id', '=', 'quote_line_work_order.quote_line_id')
            ->whereColumn('quote_line_work_order.work_order_id', 'work_orders.id')
            ->select(DB::raw(1));
    }

    /**
     * The internal Users accountable for this commessa — "Responsabili" in
     * the UI (spec 0096, D-1). MANY, possibly none (user decision
     * 2026-10-20).
     *
     * An unordered set, deliberately unlike participants(): there is no
     * "n-th responsabile" ranking to preserve.
     *
     * @return BelongsToMany<User, $this>
     */
    public function supervisors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'work_order_supervisor')->orderBy('users.name');
    }

    /**
     * The commessa's team — "Partecipanti" in the UI (spec 0096, D-3): the
     * SAME ordered, gap-aware slot apparatus as `Quote::managers()`/
     * `Opportunity::managers()`, over its own `work_order_participant` pivot,
     * so ValidatesManagerSlots, ManagerPositions::syncMap() and the shared
     * ManagerSlotsField all apply unchanged.
     *
     * @return BelongsToMany<User, $this>
     */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'work_order_participant')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    /**
     * The most recent note of the thread, root or reply (legacy `OrdersTable`
     * "Ultima Nota"): the grid's "Ultima nota data" column.
     *
     * @return MorphOne<Note, $this>
     */
    public function latestNote(): MorphOne
    {
        return $this->morphOne(Note::class, 'notable')->ofMany(self::LATEST_NOTE_AGGREGATES);
    }

    /**
     * The most recent note written by one of the commessa's Responsabili
     * (legacy "U.N. Responsabile"): the grid's "Ultima nota responsabile".
     *
     * @return MorphOne<Note, $this>
     */
    public function latestSupervisorNote(): MorphOne
    {
        return $this->morphOne(Note::class, 'notable')->ofMany(
            self::LATEST_NOTE_AGGREGATES,
            static fn (Builder $notes) => $notes->whereExists(
                static fn (QueryBuilder $supervisor) => $supervisor->from('work_order_supervisor')
                    ->whereColumn('work_order_supervisor.work_order_id', 'notes.notable_id')
                    ->whereColumn('work_order_supervisor.user_id', 'notes.user_id'),
            ),
        );
    }

    /**
     * The proforma requests raised for this commessa (spec 0193).
     *
     * @return HasMany<ProformaRequest, $this>
     */
    public function proformaRequests(): HasMany
    {
        return $this->hasMany(ProformaRequest::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return HasMany<PurchaseOrder, $this>
     */
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    /**
     * @return HasMany<PurchaseOrderLine, $this>
     */
    public function purchaseOrderLines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class);
    }

    /**
     * @return HasMany<PurchaseInvoice, $this>
     */
    public function purchaseInvoices(): HasMany
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    /**
     * True when any proforma request, active invoice, purchase order (header
     * or line) or purchase invoice references this commessa (spec 0243, D-1).
     */
    public function hasAccountingDocuments(): bool
    {
        foreach (self::ACCOUNTING_RELATIONS as $relation) {
            if ($this->{$relation}()->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * The offer REVENUE lines this commessa covers (D-6/D-7): a dedicated
     * pivot with its own `id` (quote_line_work_order), never a bare default
     * pivot — the extension point for a future per-row column.
     *
     * @return BelongsToMany<QuoteLine, $this>
     */
    public function quoteLines(): BelongsToMany
    {
        return $this->belongsToMany(QuoteLine::class, 'quote_line_work_order')->withPivot('renewal_number')->orderBy('sort_order');
    }

    /**
     * The Modello di Task this commessa was generated from, if any (spec
     * 0124, D-5): null for a commessa created without one (AC-020).
     * `restrictOnDelete` at the schema — a template referenced here cannot
     * be removed, only deactivated (D-5, AC-011).
     *
     * @return BelongsTo<TaskTemplate, $this>
     */
    public function taskTemplate(): BelongsTo
    {
        return $this->belongsTo(TaskTemplate::class);
    }

    /**
     * The ordered "Fasi" of this commessa's task board (spec 0146, D-2):
     * copied from the `TaskTemplate` at generation time, then managed
     * independently (create/rename/reorder/close/reopen/delete).
     *
     * @return HasMany<WorkOrderStage, $this>
     */
    public function stages(): HasMany
    {
        return $this->hasMany(WorkOrderStage::class)->orderBy('sort_order');
    }

    /**
     * Every Task linked to this commessa, root and sub-task alike (spec
     * 0146) — the inverse of `Task::workOrder()`. The task board's own
     * ordering (fase, `stage_position`) is applied by its query, not here.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * The ACTUAL costs entered on this commessa (spec 0190), in grid order.
     *
     * @return HasMany<WorkOrderCost, $this>
     */
    public function costs(): HasMany
    {
        return $this->hasMany(WorkOrderCost::class)->orderBy('sort_order');
    }

    /**
     * The manual progress records of this commessa (spec 0321), in insertion
     * order. Each holds an INCREMENT; the current progress is their SUM.
     *
     * @return HasMany<WorkOrderProgressEntry, $this>
     */
    public function progressEntries(): HasMany
    {
        return $this->hasMany(WorkOrderProgressEntry::class)->orderBy('id');
    }

    /**
     * The per-line payment data of this commessa (spec 0201).
     *
     * @return HasMany<WorkOrderLinePayment, $this>
     */
    public function linePayments(): HasMany
    {
        return $this->hasMany(WorkOrderLinePayment::class);
    }

    /**
     * This commessa's email history and drafts (spec 0175, D-2/D-10): every
     * `OutboundEmail` sent or drafted from its "Email" tab, newest first is
     * the caller's own concern — no default ordering here.
     *
     * @return MorphMany<OutboundEmail, $this>
     */
    public function outboundEmails(): MorphMany
    {
        return $this->morphMany(OutboundEmail::class, 'emailable');
    }
}
