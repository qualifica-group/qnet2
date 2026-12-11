<?php

namespace Database\Seeders;

use App\DataObjects\QuoteWorkflows\UpdateQuoteWorkflowData;
use App\Models\ParentCategoryMenuEntry;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteWorkflow;
use App\Models\QuoteWorkflowCriterion;
use App\Models\UserCategoryTabPreference;
use App\Services\Navigation\ParentCategoryMenuSettings;
use App\Services\ProductCategories\BulkMoveCategories;
use App\Services\ProductCategories\CategoryHierarchy;
use App\Services\ProductCategories\CategoryManagerLabelResolver;
use App\Services\ProductCategories\ReportableInheritance;
use App\Services\ProductCategories\ReportColumnsInheritance;
use App\Services\ProductCategoryService;
use App\Services\QuoteWorkflowService;
use App\Support\QuoteWorkflows\QuoteCriterionFieldRegistry;
use App\Tables\Shared\ParentCategoryListModule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * One-shot removing the "Consulenza" parent category and turning its children
 * (Presa Appuntamenti, Segnalazione Commerciale) into parent categories of
 * their own (customer request 2026-12-09):
 * `php artisan db:seed --class=QualificaConsultingCategorySplitSeeder --force`.
 *
 * What the plain "Sposta sotto…" + "Elimina" of the UI would lose is carried
 * over in the same transaction:
 * - the values the children inherited from Consulenza ("Visibile nei report",
 *   "Colonne report", the Gestore Account labels) become their own;
 * - the offers bound to Consulenza are bound to the child holding their lines;
 * - the "Consulenza" quote workflow matches by the children's business
 *   function instead of the Consulenza branch, so the offers keep its statuses
 *   (and the statistics columns their status ids);
 * - Consulenza's place in the parent-category menus and in the favourite tabs
 *   goes to the children.
 *
 * Any situation the rules above do not cover aborts the whole run. A re-run
 * finds no Consulenza and changes nothing.
 */
class QualificaConsultingCategorySplitSeeder extends Seeder
{
    public const string CATEGORY_NAME = 'Consulenza';

    private const array CATEGORY_CRITERIA = ['product_category_id', QuoteCriterionFieldRegistry::BRANCH_FIELD];

    private const string FUNCTION_CRITERION = 'business_function_id';

    private const string QUOTE_LOG_DESCRIPTION = 'Quote bound to the product category of its lines';

    public function __construct(
        private readonly BulkMoveCategories $bulkMove,
        private readonly CategoryHierarchy $hierarchy,
        private readonly CategoryManagerLabelResolver $managerLabels,
        private readonly ReportableInheritance $reportable,
        private readonly ReportColumnsInheritance $reportColumns,
        private readonly ProductCategoryService $categories,
        private readonly ParentCategoryMenuSettings $menuSettings,
        private readonly QuoteWorkflowService $workflows,
    ) {}

    public function run(): void
    {
        $parent = ProductCategory::query()
            ->whereNull('parent_id')
            ->where('name', self::CATEGORY_NAME)
            ->where('is_legacy', false)
            ->first();
        $children = $parent?->children()->orderBy('name')->get() ?? new Collection;

        if ($parent === null || $children->isEmpty()) {
            $this->command?->warn('Categoria "'.self::CATEGORY_NAME.'" assente o senza sottocategorie: nulla da fare.');

            return;
        }

        $summary = DB::transaction(function () use ($parent, $children): array {
            // Step 1: refuse what this one-shot cannot carry over.
            $this->assertNoOwnAttributes($parent);
            $rootOf = $this->childRootMap($children);

            // Step 2: the values inherited from Consulenza become the children's own.
            $this->freezeInheritedValues($children);

            // Step 3: offers and quote workflows stop pointing at Consulenza.
            $unbound = $this->rebindQuotes($parent, $rootOf);
            $workflows = $this->rewriteWorkflowCriteria($parent, $children, array_keys($rootOf));

            // Step 4: the children become parent categories, in Consulenza's menu place and favourites.
            $this->bulkMove->handle($children->modelKeys(), null);
            $this->replaceInMenus($parent, $children);
            $this->replaceInFavourites($parent, $children);

            // Step 5: Consulenza goes, through the same in-use guard as the UI.
            $this->categories->delete($parent->refresh());

            return ['unbound' => $unbound, 'workflows' => $workflows];
        });

        $this->command?->info(sprintf(
            '"%s" eliminata; categorie madri: %s. Workflow aggiornati: %s.',
            self::CATEGORY_NAME,
            $children->pluck('name')->implode(', '),
            implode(', ', $summary['workflows']) ?: 'nessuno',
        ));

        if ($summary['unbound'] !== []) {
            $this->command?->warn('Offerte lasciate senza categoria madre (righe su piu\' sottocategorie o nessuna): '.implode(', ', $summary['unbound']));
        }
    }

    private function assertNoOwnAttributes(ProductCategory $parent): void
    {
        if ($parent->attributes()->exists()) {
            throw new RuntimeException('"'.self::CATEGORY_NAME.'" has its own attributes, which its children inherit: split it by hand.');
        }
    }

    /**
     * Every category of the children's branches => the child heading it.
     *
     * @param  Collection<int, ProductCategory>  $children
     * @return array<int, int>
     */
    private function childRootMap(Collection $children): array
    {
        $map = [];

        foreach ($children as $child) {
            foreach ([$child->id, ...$this->hierarchy->descendantIds($child->id)] as $id) {
                $map[(int) $id] = $child->id;
            }
        }

        return $map;
    }

    /**
     * @param  Collection<int, ProductCategory>  $children
     */
    private function freezeInheritedValues(Collection $children): void
    {
        foreach ($children as $child) {
            $labels = $this->managerLabels->effectiveManagerLabels($child);
            $columns = $this->reportColumns->resolve($child)['value'];

            $child->fill([
                'is_reportable' => $child->is_reportable ?? $this->reportable->resolve($child)['value'],
                'report_columns' => $child->report_columns ?? ($columns === [] ? null : $columns),
                'manager_labels' => $labels === [] ? null : $labels,
            ])->save();
        }
    }

    /**
     * Binds every offer bound to Consulenza to the child its opportunity's
     * lines sit under; one with lines under several children, or none, is
     * left unbound (it then reads all of its lines) and reported.
     *
     * @param  array<int, int>  $rootOf
     * @return array<int, string> codes of the offers left unbound
     */
    private function rebindQuotes(ProductCategory $parent, array $rootOf): array
    {
        $unbound = [];
        $quotes = Quote::query()
            ->where('root_product_category_id', $parent->id)
            ->with('opportunity.productLines')
            ->orderBy('id')
            ->get();

        foreach ($quotes as $quote) {
            $roots = $quote->opportunity->productLines
                ->map(static fn ($line): ?int => $rootOf[$line->product_category_id] ?? null)
                ->filter()
                ->unique();
            $rootId = $roots->count() === 1 ? $roots->first() : null;

            $quote->root_product_category_id = $rootId;
            $quote->save();

            activity($quote->getTable())
                ->performedOn($quote)
                ->event('updated')
                ->withProperties([
                    'attributes' => ['root_product_category_id' => $rootId],
                    'old' => ['root_product_category_id' => $parent->id],
                ])
                ->log(self::QUOTE_LOG_DESCRIPTION);

            if ($rootId === null) {
                $unbound[] = $quote->code;
            }
        }

        return $unbound;
    }

    /**
     * A workflow matching the Consulenza branch matches the children's
     * business function instead: the same offers, as long as the children
     * share one function that no other category has. The workflow, its
     * statuses and the offers' status ids stay as they are.
     *
     * @param  Collection<int, ProductCategory>  $children
     * @param  array<int, int>  $branchIds  every category of the children's branches
     * @return array<int, string> names of the rewritten workflows
     */
    private function rewriteWorkflowCriteria(ProductCategory $parent, Collection $children, array $branchIds): array
    {
        $workflowIds = QuoteWorkflowCriterion::query()
            ->whereIn('field', self::CATEGORY_CRITERIA)
            ->where('value_id', $parent->id)
            ->pluck('quote_workflow_id')
            ->unique();

        if ($workflowIds->isEmpty()) {
            return [];
        }

        $functionId = $this->sharedExclusiveFunction($children, $branchIds);
        $names = [];

        foreach (QuoteWorkflow::query()->with('criteria')->whereKey($workflowIds)->get() as $workflow) {
            $criteria = $workflow->criteria
                ->map(fn (QuoteWorkflowCriterion $criterion): array => $this->rewrittenCriterion($criterion, $parent, $functionId, $workflow))
                ->all();

            $this->workflows->update($workflow, new UpdateQuoteWorkflowData(criteria: $criteria));
            $names[] = $workflow->name;
        }

        return $names;
    }

    /**
     * @return array{field: string, value_id: int}
     */
    private function rewrittenCriterion(QuoteWorkflowCriterion $criterion, ProductCategory $parent, int $functionId, QuoteWorkflow $workflow): array
    {
        if ($criterion->value_id !== $parent->id || ! in_array($criterion->field, self::CATEGORY_CRITERIA, true)) {
            return ['field' => $criterion->field, 'value_id' => $criterion->value_id];
        }

        if ($criterion->field !== QuoteCriterionFieldRegistry::BRANCH_FIELD || $workflow->criteria->contains('field', self::FUNCTION_CRITERION)) {
            throw new RuntimeException("Quote workflow \"{$workflow->name}\" cannot be moved off \"".self::CATEGORY_NAME.'": update it by hand.');
        }

        return ['field' => self::FUNCTION_CRITERION, 'value_id' => $functionId];
    }

    /**
     * @param  Collection<int, ProductCategory>  $children
     * @param  array<int, int>  $branchIds
     */
    private function sharedExclusiveFunction(Collection $children, array $branchIds): int
    {
        $functionIds = $children->pluck('business_function_id')->unique();
        $functionId = $functionIds->count() === 1 ? $functionIds->first() : null;

        $usedElsewhere = $functionId !== null && ProductCategory::query()
            ->where('business_function_id', $functionId)
            ->whereKeyNot($branchIds)
            ->exists();

        if ($functionId === null || $usedElsewhere) {
            throw new RuntimeException('The children of "'.self::CATEGORY_NAME.'" do not share a business function of their own: update its quote workflows by hand.');
        }

        return (int) $functionId;
    }

    /**
     * @param  Collection<int, ProductCategory>  $children
     */
    private function replaceInMenus(ProductCategory $parent, Collection $children): void
    {
        $modules = ParentCategoryMenuEntry::query()->where('product_category_id', $parent->id)->pluck('module');

        foreach ($modules as $module) {
            $entries = ParentCategoryMenuEntry::query()->where('module', $module)->orderBy('sort_order')->get()
                ->flatMap(static fn (ParentCategoryMenuEntry $entry): array => $entry->product_category_id === $parent->id
                    ? $children->map(static fn (ProductCategory $child): array => ['product_category_id' => $child->id, 'is_enabled' => $entry->is_enabled])->all()
                    : [['product_category_id' => $entry->product_category_id, 'is_enabled' => $entry->is_enabled]])
                ->unique('product_category_id')
                ->values()
                ->all();

            $this->menuSettings->save(ParentCategoryListModule::from($module), $entries);
        }
    }

    /**
     * @param  Collection<int, ProductCategory>  $children
     */
    private function replaceInFavourites(ProductCategory $parent, Collection $children): void
    {
        foreach (UserCategoryTabPreference::query()->get() as $preference) {
            $favourites = array_map(intval(...), $preference->favorite_category_ids ?? []);
            $position = array_search($parent->id, $favourites, true);

            if ($position === false) {
                continue;
            }

            array_splice($favourites, $position, 1, array_diff($children->modelKeys(), $favourites));
            $preference->update(['favorite_category_ids' => array_values($favourites)]);
        }
    }
}
