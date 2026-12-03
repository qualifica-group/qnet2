<?php

declare(strict_types=1);

namespace App\Services\Quotes;

use App\DataObjects\Quotes\CreateQuoteData;
use App\DataObjects\Quotes\QuoteLineData;
use App\Enums\FormMode;
use App\Models\Opportunity;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\User;
use App\Quotes\QuoteAttributeResolver;
use App\Services\QuoteService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Spec 0437: the Offerte creation channels create one offer per root product
 * category ("categoria madre"), as Gestione Richieste does (spec 0411): the
 * groups come from QuoteRootGroups, every offer goes through the unchanged
 * QuoteService::create(), bound to its root. What each offer receives is D-3;
 * a refusal of one offer is reported on the submitted row indexes (D-4).
 */
final class QuoteCreationPerRoot
{
    private const string ROW_ERROR_PATTERN = '/^(offer_lines|cost_lines)\.(\d+)(.*)$/';

    public function __construct(
        private readonly QuoteService $quoteService,
        private readonly QuoteRootGroups $rootGroups,
        private readonly QuoteAttributeResolver $attributeResolver,
        private readonly QuoteWorkflowResolver $workflowResolver,
        private readonly UnboundSiblingQuoteBinder $siblingBinder,
    ) {}

    /**
     * @param  array<int, int>  $opportunityCategoryIds  the new opportunity's lines (D-2), [] on an existing one (D-1)
     * @return array{quote: Quote, created_quote_ids: array<int, int>}
     */
    public function create(CreateQuoteData $data, User $actor, array $opportunityCategoryIds = []): array
    {
        return DB::transaction(function () use ($data, $actor, $opportunityCategoryIds): array {
            // Step 1: the groups, one per root, with the submitted rows of each.
            $offerLines = $data->offerLines ?? [];
            $groups = $this->rootGroups->plan(
                array_map(static fn (QuoteLineData $line): int => $line->productId, $offerLines),
                $opportunityCategoryIds,
            );

            // Step 2: the extra-field codes each offer takes (D-3), before any insert.
            $attributeValues = $this->attributeValuesByGroup($data, $groups, $offerLines);
            $costRows = $this->costRowsByGroup($data->costLines, $groups);
            $quotes = [];

            // Step 3: one QuoteService::create() per group, errors on the submitted indexes.
            foreach ($groups as $position => $group) {
                $groupData = $this->groupData($data, $group, $position, $offerLines, $costRows[$position] ?? [], $attributeValues[$position], count($groups));
                $quotes[] = $this->withSubmittedIndexes(
                    $group['rows'],
                    array_keys($costRows[$position] ?? []),
                    fn (): Quote => $this->quoteService->create($groupData, $actor),
                );
            }

            // Step 4 (bug 2026-12-02): an unbound offer already on the
            // opportunity stops sharing the new offers' product lines.
            $this->siblingBinder->bind($quotes[0]->opportunity()->firstOrFail(), $actor);

            return [
                'quote' => $quotes[0],
                'created_quote_ids' => array_map(static fn (Quote $quote): int => $quote->id, $quotes),
            ];
        });
    }

    /**
     * @param  array{root: int|null, rows: array<int, int>}  $group
     * @param  array<int, QuoteLineData>  $offerLines
     * @param  array<int, QuoteLineData>  $costLines  this group's cost rows, keyed by submitted index
     * @param  array<string, mixed>|null  $attributeValues
     */
    private function groupData(CreateQuoteData $data, array $group, int $position, array $offerLines, array $costLines, ?array $attributeValues, int $groupCount): CreateQuoteData
    {
        $first = $position === 0;
        $rows = array_map(static fn (int $index): QuoteLineData => $offerLines[$index], $group['rows']);
        $keepsStatus = $groupCount === 1 || $this->statusFits($data, $group['root'], $rows);

        return new CreateQuoteData(...[
            ...get_object_vars($data),
            'code' => $first ? $data->code : null,
            'title' => $first ? $data->title : null,
            'workflowStatusId' => $keepsStatus ? $data->workflowStatusId : null,
            'note' => $keepsStatus ? $data->note : null,
            'offerLines' => $data->offerLines === null ? null : $rows,
            'costLines' => $data->costLines === null ? null : array_values($costLines),
            'attributeValues' => $attributeValues,
            'rewards' => $first ? $data->rewards : null,
            'rootProductCategoryId' => $group['root'],
        ]);
    }

    /**
     * D-3: a cost row linked to an offer row (`offer_line_index`) follows it,
     * re-indexed inside its group; a generic one stays on the first offer.
     *
     * @param  array<int, QuoteLineData>|null  $costLines
     * @param  array<int, array{root: int|null, rows: array<int, int>}>  $groups
     * @return array<int, array<int, QuoteLineData>> group position => submitted index => row
     */
    private function costRowsByGroup(?array $costLines, array $groups): array
    {
        $target = [];

        foreach ($groups as $position => $group) {
            foreach ($group['rows'] as $local => $index) {
                $target[$index] = [$position, $local];
            }
        }

        $byGroup = [];

        foreach ($costLines ?? [] as $index => $line) {
            [$position, $local] = $line->offerLineIndex !== null && isset($target[$line->offerLineIndex])
                ? $target[$line->offerLineIndex]
                : [0, null];
            $byGroup[$position][$index] = $local === null ? $line : new QuoteLineData(...[...get_object_vars($line), 'offerLineIndex' => $local]);
        }

        return $byGroup;
    }

    /**
     * D-3: each offer takes the submitted codes its own root resolves; a code
     * no offer resolves rides on the first, whose writer reports it (422).
     * A single offer keeps the map as submitted.
     *
     * @param  array<int, array{root: int|null, rows: array<int, int>}>  $groups
     * @param  array<int, QuoteLineData>  $offerLines
     * @return array<int, array<string, mixed>|null>
     */
    private function attributeValuesByGroup(CreateQuoteData $data, array $groups, array $offerLines): array
    {
        if ($data->attributeValues === null || count($groups) === 1) {
            return array_fill(0, count($groups), $data->attributeValues);
        }

        $codesByGroup = array_map(fn (array $group): array => $this->attributeResolver->formContext(
            $data->opportunityId,
            array_map(static fn (int $index): int => $offerLines[$index]->productId, $group['rows']),
            FormMode::Create,
            rootIds: [$group['root']],
        )['applicable_attributes']->pluck('code')->all(), $groups);

        $leftovers = array_diff_key($data->attributeValues, array_flip(array_merge(...$codesByGroup)));

        return array_map(function (array $codes, int $position) use ($data, $leftovers): ?array {
            $values = array_intersect_key($data->attributeValues, array_flip($codes));
            $values += $position === 0 ? $leftovers : [];

            return $values === [] && $position > 0 ? null : $values;
        }, $codesByGroup, array_keys($groups));
    }

    /**
     * D-3: whether the working status picked in the form belongs to the
     * workflow of the offer this group becomes — probed on a transient offer
     * (the ValidatesQuoteWorkflowStatus technique), never written.
     *
     * @param  array<int, QuoteLineData>  $rows
     */
    private function statusFits(CreateQuoteData $data, ?int $rootId, array $rows): bool
    {
        if ($data->workflowStatusId === null) {
            return false;
        }

        $products = Product::query()->with('category')
            ->whereIn('id', array_map(static fn (QuoteLineData $line): int => $line->productId, $rows))
            ->get()
            ->keyBy('id');

        $probe = new Quote;
        $probe->root_product_category_id = $rootId;
        $probe->setRelation('opportunity', Opportunity::query()->with('productLines')->find($data->opportunityId));
        $probe->setRelation('offerLines', new Collection(array_map(static function (QuoteLineData $line) use ($products): QuoteLine {
            $row = new QuoteLine;
            $row->setRelation('product', $products->get($line->productId));

            return $row;
        }, $rows)));

        return $this->workflowResolver->statusesFor($this->workflowResolver->resolve($probe))
            ->pluck('id')
            ->contains($data->workflowStatusId);
    }

    /**
     * D-4: runs $create and re-keys `offer_lines.N` / `cost_lines.N` of a
     * refusal from the group's own rows back to the submitted ones.
     *
     * @param  array<int, int>  $offerIndexes  group row => submitted index
     * @param  array<int, int>  $costIndexes  group row => submitted index
     * @param  callable(): Quote  $create
     */
    private function withSubmittedIndexes(array $offerIndexes, array $costIndexes, callable $create): Quote
    {
        try {
            return $create();
        } catch (ValidationException $exception) {
            $indexes = ['offer_lines' => $offerIndexes, 'cost_lines' => $costIndexes];
            $errors = [];

            foreach ($exception->errors() as $field => $messages) {
                $key = preg_match(self::ROW_ERROR_PATTERN, $field, $match) === 1 && isset($indexes[$match[1]][(int) $match[2]])
                    ? $match[1].'.'.$indexes[$match[1]][(int) $match[2]].$match[3]
                    : $field;
                $errors[$key] = $messages;
            }

            throw ValidationException::withMessages($errors);
        }
    }
}
