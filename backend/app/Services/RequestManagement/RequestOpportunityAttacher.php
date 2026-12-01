<?php

declare(strict_types=1);

namespace App\Services\RequestManagement;

use App\DataObjects\RequestManagement\CreateRequestData;
use App\Enums\CategoryManagementMode;
use App\Models\Opportunity;
use App\Models\ProductCategory;
use App\Services\Opportunities\OpportunityQuoteLimit;
use App\Services\Opportunities\RegistryOpenOpportunityGuard;
use App\Services\ProductCategories\CategoryHierarchy;
use App\Services\ProductLines\BusinessFunctionResolver;

/**
 * User request 2026-12-01: a request created for an anagrafica that already
 * has a blocking open opportunity (RegistryOpenOpportunityGuard) is no longer
 * refused — its offers are added to that opportunity. The refusal asked the
 * operator to do exactly that, and they could not when the opportunity sat
 * outside their visibility (OpportunityVisibilityScope); the operator then
 * joins its team through the usual GA2 promotion of RequestCreationService.
 *
 * The opportunity keeps what it has: the request's categories it lacks are
 * appended (an offer needs its root among the product lines), and the
 * request's opportunity fields fill only the ones still empty. When it cannot
 * take the offers — a branch allowing a single quote that already has one, or
 * lines that would break the `single` management mode — the guard's own
 * refusal stands.
 */
final class RequestOpportunityAttacher
{
    public function __construct(
        private readonly RegistryOpenOpportunityGuard $guard,
        private readonly OpportunityQuoteLimit $quoteLimit,
        private readonly CategoryHierarchy $hierarchy,
        private readonly BusinessFunctionResolver $businessFunctionResolver,
    ) {}

    /**
     * The open opportunity of $registryId the request's offers go on, or null
     * when none blocks a new one (the caller then creates it).
     */
    public function attach(int $registryId, CreateRequestData $data): ?Opportunity
    {
        $categoryIds = array_values(array_unique(array_map(
            static fn (array $line): int => (int) $line['product_category_id'],
            $data->productLines,
        )));
        $opportunity = $this->guard->blockingOpportunityFor($registryId, $categoryIds);

        if ($opportunity === null) {
            return null;
        }

        $missingCategoryIds = array_values(array_diff(
            $categoryIds,
            $opportunity->productLines->pluck('product_category_id')->map(intval(...))->all(),
        ));

        // Step 1: an opportunity that cannot take the offers keeps blocking.
        if (! $this->canTakeOffers($opportunity, $missingCategoryIds)) {
            $this->guard->assertNoOpenOpportunity($registryId, $categoryIds);
        }

        // Step 2: the request's categories the opportunity lacks.
        $this->appendProductLines($opportunity, $missingCategoryIds);

        // Step 3: the request's opportunity fields, never over a filled one.
        $this->fillEmptyFields($opportunity, $data);

        return $opportunity;
    }

    /**
     * @param  array<int, int>  $missingCategoryIds
     */
    private function canTakeOffers(Opportunity $opportunity, array $missingCategoryIds): bool
    {
        if (! $this->quoteLimit->allowsAdditionalQuote($opportunity)) {
            return false;
        }

        if ($missingCategoryIds === []) {
            return true;
        }

        // A missing category on a single-quote branch would cap an opportunity that already has offers.
        $capsQuotes = ProductCategory::query()
            ->whereKey($missingCategoryIds)
            ->where('single_quote_per_opportunity', true)
            ->where('is_legacy', false)
            ->exists();

        if ($capsQuotes && $opportunity->quotes()->exists()) {
            return false;
        }

        // Spec 0077 INV-3: a row on a `single` root caps the card at that row.
        $mergedCategoryIds = [...$opportunity->productLines->pluck('product_category_id')->map(intval(...))->all(), ...$missingCategoryIds];

        return ! array_any(
            array_filter($this->hierarchy->rootManagementModesFor($mergedCategoryIds)),
            static fn (array $resolution): bool => $resolution['management_mode'] === CategoryManagementMode::Single,
        );
    }

    /**
     * Appended, never a full-replace sync: the opportunity's own rows (legacy
     * ones included) stay exactly as they are.
     *
     * @param  array<int, int>  $categoryIds
     */
    private function appendProductLines(Opportunity $opportunity, array $categoryIds): void
    {
        if ($categoryIds === []) {
            return;
        }

        $businessFunctionByCategoryId = $this->businessFunctionResolver->resolveMany($categoryIds);

        foreach ($categoryIds as $categoryId) {
            $opportunity->productLines()->create([
                'business_function_id' => $businessFunctionByCategoryId[$categoryId] ?? null,
                'product_category_id' => $categoryId,
            ]);
        }

        // The workflow and the applicable attributes resolve from these rows.
        $opportunity->unsetRelation('productLines');
    }

    /**
     * The opportunity columns the request carries, each written only while
     * still empty on the opportunity.
     */
    private function fillEmptyFields(Opportunity $opportunity, CreateRequestData $data): void
    {
        $submitted = [
            'commercial_id' => $data->commercialId,
            'commercial_partner_id' => $data->commercialPartnerId,
            'reporter_id' => $data->reporterId,
            'estimated_value' => $data->estimatedValue,
            'expected_close_date' => $data->expectedCloseDate,
            'success_probability' => $data->successProbability,
            'general_notes' => $data->generalNotes,
        ];

        foreach ($submitted as $column => $value) {
            if (blank($opportunity->getAttribute($column)) && ! blank($value)) {
                $opportunity->setAttribute($column, $value);
            }
        }

        if ($opportunity->isDirty()) {
            $opportunity->save();
        }
    }
}
