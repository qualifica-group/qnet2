<?php

namespace App\Models;

use App\Enums\AttributeContext;
use App\Enums\CategoryManagementMode;
use App\Enums\CategoryUsageArea;
use App\Enums\PersonalDataTypeEnum;
use App\Models\Abstracts\BaseModel;
use App\Models\Concerns\FlushesEffectiveBusinessFunctions;
use App\Models\Concerns\LogsModelActivity;
use App\Support\ManagerPositions;
use Database\Factories\ProductCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Product category tree node (spec 0017): unlimited-depth parent/child
 * hierarchy. A category's EFFECTIVE attributes are its own `attributes()`
 * assignments UNION every ancestor's (see ProductCategoryService).
 */
#[Fillable(['name', 'parent_id', 'inherits_product_attributes', 'inherits_quote_attributes', 'inherits_work_order_attributes', 'description', 'business_function_id', 'requires_quote', 'is_selectable', 'is_active', 'is_reportable', 'report_columns', 'management_mode', 'single_quote_per_opportunity', 'generates_contract', 'requires_contact_transfer_before_contract', 'multi_quote_work_order', 'usage_area', 'multiple_open_opportunities', 'request_registry_type', 'request_offer_hidden', 'simplified_offer_line', 'simplified_offer_line_override', 'manager_labels', 'inherits_manager_labels', 'revenue_type_id', 'current_category_id'])]
class ProductCategory extends BaseModel
{
    /** @use HasFactory<ProductCategoryFactory> */
    use FlushesEffectiveBusinessFunctions, HasFactory, LogsModelActivity;

    /**
     * Highest valid "Gestore Account" pivot position (spec 0080 amendment
     * A1): shared with the validation-layer cap on the number of managers a
     * record may have (App\Http\Requests\Concerns\ValidatesManagerSlots::
     * MAX_MANAGERS) via App\Support\ManagerPositions, the single source of
     * truth. `manager_labels` keys outside 1..this are rejected.
     */
    public const int MANAGER_LABEL_MAX_POSITION = ManagerPositions::MAX;

    /** Max length of a single manager label (spec 0080). */
    public const int MANAGER_LABEL_MAX_LENGTH = 60;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inherits_product_attributes' => 'boolean',
            // Spec 0084 — the second usage context's own inheritance barrier
            // (App\Enums\AttributeContext::Quote), independent of the one
            // above: a category may inherit its ancestors' Offerta attributes
            // while cutting itself off from the Prodotto ones.
            'inherits_quote_attributes' => 'boolean',
            // Spec 0098 — the third usage context's own inheritance barrier
            // (App\Enums\AttributeContext::WorkOrder), independent of the two
            // above: a category may inherit its ancestors' Commessa
            // attributes while cutting itself off from the Product/Offerta
            // ones.
            'inherits_work_order_attributes' => 'boolean',
            // Owned by the branch ROOT and mirrored on every descendant by
            // RequiresQuoteInheritance — a child's own column is never
            // authored directly, it only ever reflects its root's.
            'requires_quote' => 'boolean',
            // Spec 0074 — owned by THIS node and never inherited (unlike
            // requires_quote): a container category can be unselectable while
            // its children stay selectable, which is the whole point.
            'is_selectable' => 'boolean',
            // Spec 0208 — this node's OWN flag, never rewritten on children:
            // the EFFECTIVE activity (an inactive ancestor deactivates the
            // whole subtree, D-1) is resolved at read time by CategoryActivity.
            'is_active' => 'boolean',
            // Spec 0404 C-D1 — this node's OWN flag, never inherited
            // (ContactTransferBeforeContractRule reads it on the categories
            // the opportunity covers).
            'requires_contact_transfer_before_contract' => 'boolean',
            // Legacy catalogue marker (user directive 2026-11-07), set by the
            // migration writers only, never mass-assignable.
            'is_legacy' => 'boolean',
            // Spec 0131 — whether the category is a row of the Gestione
            // Richieste / Iscritti report. Nullable OWN override (user
            // directive 2026-09-18): null inherits the parent's effective
            // value, resolved by ReportableInheritance.
            'is_reportable' => 'boolean',
            // Spec 0141 — this node's OWN selection of Gestione Richieste /
            // Iscritti report indicator columns (keys of `config('request-
            // management-report.indicator_columns')`). Nullable: null =
            // inherit the nearest ancestor's (ReportColumnsInheritance,
            // structural walk, same shape as is_reportable above). Never an
            // empty array on read: ProductCategoryService normalizes [] to
            // null at write time.
            'report_columns' => 'array',
            // Spec 0077 — owned by the branch ROOT and mirrored on every
            // descendant by CategoryManagementModeInheritance, same shape as
            // requires_quote: a child's own column is never authored
            // directly, it only ever reflects its root's.
            'management_mode' => CategoryManagementMode::class,
            // User directive 2026-08-07 — owned by the branch ROOT and
            // mirrored on every descendant by
            // SingleQuotePerOpportunityInheritance, same shape as
            // management_mode: when true an opportunity covered by this
            // branch carries at most one quote.
            'single_quote_per_opportunity' => 'boolean',
            // Spec 0091 — owned by the branch ROOT and mirrored on every
            // descendant by ContractGenerationInheritance, same shape again:
            // when false an offer of this branch closing positively opens no
            // contract. Defaults to true, the pre-existing behaviour.
            'generates_contract' => 'boolean',
            // Spec 0267 — owned by the branch ROOT and mirrored on every
            // descendant by MultiQuoteWorkOrderInheritance, same shape again:
            // when true, revenue lines of this branch from different quotes
            // can share one work order. Defaults to false.
            'multi_quote_work_order' => 'boolean',
            // Spec 0389 — owned by the branch ROOT and mirrored on every
            // descendant by CategoryUsageAreaInheritance, same shape again:
            // the modules the branch is picked in. Defaults to `all`.
            'usage_area' => CategoryUsageArea::class,
            // User request 2026-11-11 — owned by the branch ROOT and mirrored
            // on every descendant by MultipleOpenOpportunitiesInheritance:
            // when true, an anagrafica may keep several open opportunities of
            // this branch. Defaults to false.
            'multiple_open_opportunities' => 'boolean',
            // Spec 0410 — owned by the branch ROOT and mirrored on every
            // descendant by RequestRegistryTypeInheritance: the kind of
            // anagrafica the Gestione Richieste create form starts the
            // new-client card on. Defaults to `individual`.
            'request_registry_type' => PersonalDataTypeEnum::class,
            // Spec 0414 — owned by the branch ROOT and mirrored on every
            // descendant by RequestOfferHiddenInheritance: when true, Gestione
            // Richieste hides the offer section for the branch. Defaults to false.
            'request_offer_hidden' => 'boolean',
            // Spec 0114 — owned by the branch ROOT and mirrored on every
            // descendant by SimplifiedOfferLineInheritance, same shape again:
            // when true, an offer line of this branch in Gestione Richieste
            // drops the quantity/unit-price/VAT controls and the server
            // freezes those values from the picked product. Defaults to
            // false, the pre-existing fully-manual offer line.
            'simplified_offer_line' => 'boolean',
            // Spec 0188 — a child's OWN declaration of the rule (null =
            // inherit the parent's effective value, always null on a root);
            // `simplified_offer_line` above holds the resulting effective value.
            'simplified_offer_line_override' => 'boolean',
            // Spec 0080 — sparse position("1".."4")->label map, own
            // assignments only; null/[] = no own labels. Read-side resolution
            // (own UNION inherited) lives in CategoryManagerLabelResolver,
            // never here.
            'manager_labels' => 'array',
            // Spec 0080 — per-context inheritance barrier for manager_labels,
            // same shape as inherits_product_attributes/
            // inherits_quote_attributes (spec 0061).
            'inherits_manager_labels' => 'boolean',
            // Spec 0013 — external data migration: the source system's id for a
            // migrated category, guarded (not in #[Fillable]) so it is only ever
            // set by property assignment post-create. Also the remap key for the
            // self-referential `parent_id` (child → parent via old_id).
            'old_id' => 'integer',
        ];
    }

    /**
     * Whether this category pulls its ancestors' attributes IN $context. The
     * two usage contexts (spec 0061) each carry their OWN barrier flag, so a
     * category can keep inheriting Offerta attributes while cutting itself
     * off from the Product ones — the barriers are fully independent.
     */
    public function inheritsAttributesIn(AttributeContext $context): bool
    {
        return (bool) $this->getAttribute($context->inheritanceColumn());
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * The current root a legacy root continues (spec 0374, D-9).
     *
     * @return BelongsTo<ProductCategory, $this>
     */
    public function currentCategory(): BelongsTo
    {
        return $this->belongsTo(self::class, 'current_category_id');
    }

    /**
     * The legacy roots that point at this one (spec 0374, D-9).
     *
     * @return HasMany<ProductCategory, $this>
     */
    public function legacyCategories(): HasMany
    {
        return $this->hasMany(self::class, 'current_category_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * The category's OWN business function assignment (spec 0023) — never
     * the EFFECTIVE (own-or-inherited) one, which is resolved read-side by
     * CategoryHierarchy::effectiveBusinessFunction().
     */
    public function businessFunction(): BelongsTo
    {
        return $this->belongsTo(BusinessFunction::class);
    }

    /**
     * Own default revenue sub-account (spec 0350); the effective one is
     * resolved by EffectiveRevenueType.
     *
     * @return BelongsTo<RevenueType, $this>
     */
    public function revenueType(): BelongsTo
    {
        return $this->belongsTo(RevenueType::class);
    }

    /**
     * Attributes assigned directly to THIS category (own assignments — not
     * including attributes only inherited from an ancestor).
     */
    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(Attribute::class, 'attribute_category', 'category_id', 'attribute_id')
            ->withPivot(['is_required', 'syncs_with_quote', 'sort_order', 'context'])
            ->withTimestamps();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    /**
     * The opportunities against this product category, via at least one
     * `opportunity_product_lines` row (spec 0040 amendment rev.3, BR-3:
     * restrict-on-delete — ProductCategoryService::delete() guards on this
     * before deleting). A BelongsToMany rather than a direct HasMany since
     * the FK now lives on the pivot row, not on `opportunities` itself.
     *
     * @return BelongsToMany<Opportunity, $this>
     */
    public function opportunities(): BelongsToMany
    {
        return $this->belongsToMany(Opportunity::class, 'opportunity_product_lines');
    }
}
