<?php

namespace App\Http\Controllers\Quotes;

use App\Authorization\AuthorizationRegistry;
use App\Authorization\ResourcePermissionsBuilder;
use App\Enums\FormMode;
use App\Enums\HttpStatusEnum;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Quotes\QuoteFormContextRequest;
use App\Http\Requests\Quotes\StoreQuoteRequest;
use App\Http\Requests\Quotes\UpdateQuoteRequest;
use App\Http\Resources\QuoteFormContextResource;
use App\Http\Resources\QuoteResource;
use App\Models\Quote;
use App\Models\User;
use App\Quotes\QuoteAttributeResolver;
use App\Services\Quotes\ContractedQuoteGuard;
use App\Services\Quotes\QuoteCreationPerRoot;
use App\Services\Quotes\QuoteRootGroups;
use App\Services\QuoteService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * CRUD endpoints for the `quotes` resource (spec 0065, MT-05), backing the
 * backend-driven table row-actions (view/edit/delete) plus create.
 *
 * Thin controller: validation (FormRequest), server-side authorization
 * (QuotePolicy), Service call, response. No business logic, no queries.
 *
 * show/store/update also attach the `permissions` metadata block (spec 0004)
 * via ResourcePermissionsBuilder, contextual to the returned quote.
 *
 * @see QuoteService
 */
class QuoteController extends BaseApiController
{
    use AuthorizesRequests;

    public function __construct(
        private readonly QuoteService $service,
        private readonly AuthorizationRegistry $authorization,
        private readonly ResourcePermissionsBuilder $permissionsBuilder,
        private readonly QuoteAttributeResolver $attributeResolver,
        private readonly ContractedQuoteGuard $contractedGuard,
        private readonly QuoteCreationPerRoot $creationPerRoot,
        private readonly QuoteRootGroups $rootGroups,
    ) {}

    /**
     * POST /api/quotes/form-context (spec 0084, D-5): the applicable dynamic
     * attributes and their layout for the opportunity and offer lines composed
     * so far; `quote_id`, on edit, scopes the opportunity lines to the offer's
     * root (spec 0411, D-3). Read-
     * only (nothing is persisted), gated by the SAME `quotes.create` that
     * gates the form itself.
     */
    public function formContext(QuoteFormContextRequest $request): JsonResponse
    {
        try {
            $this->authorize('create', Quote::class);
            $quote = $request->quoteId() === null ? null : Quote::query()->findOrFail($request->quoteId());

            if ($quote !== null) {
                $this->authorize('view', $quote);
            }

            // Spec 0437 D-6: a creation reads only the opportunity lines of the roots it splits into.
            $splitRoots = $quote === null ? $this->rootGroups->namedRootIds($request->productIds(), $request->productCategoryIds()) : [];
            $context = $this->attributeResolver->formContext(
                $request->opportunityId(),
                $request->productIds(),
                FormMode::Create,
                $request->productCategoryIds(),
                $quote === null ? array_column($splitRoots, 'id') : [$quote->root_product_category_id],
            );

            return $this->ok(new QuoteFormContextResource([...$context, 'split_roots' => $splitRoots]));
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * GET /api/quotes/{quote} — single quote (view row-action).
     */
    public function show(Request $request, Quote $quote): JsonResponse
    {
        try {
            $this->authorize('view', $quote);

            return $this->okWithPermissions(
                new QuoteResource($this->service->loadDetail($quote)),
                $this->buildPermissions($request->user(), $quote),
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['quote' => $quote->id]);
        }
    }

    /**
     * GET /api/quotes/next-code — the next sequential code (QUO-0001...) as a
     * non-binding suggestion for the create form's auto-fill (D-13). Gated by
     * quotes.create: only an actor who may create needs it.
     */
    public function nextCode(): JsonResponse
    {
        try {
            $this->authorize('create', Quote::class);

            return $this->ok(['code' => $this->service->previewNextCode()]);
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * POST /api/quotes — create a new quote, one per root category (spec 0437):
     * the first in `data`, every id in `data.created_quote_ids`.
     */
    public function store(StoreQuoteRequest $request): JsonResponse
    {
        try {
            $this->authorize('create', Quote::class);

            // Spec 0437 D-1: one offer per root category of the offer rows.
            $created = $this->creationPerRoot->create($request->toData(), $request->user());

            return $this->okWithPermissions(
                [...(new QuoteResource($created['quote']))->resolve($request), 'created_quote_ids' => $created['created_quote_ids']],
                $this->buildPermissions($request->user(), $created['quote']),
                'Created',
                HttpStatusEnum::CREATED,
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * PUT/PATCH /api/quotes/{quote} — update an existing quote.
     */
    public function update(UpdateQuoteRequest $request, Quote $quote): JsonResponse
    {
        try {
            $this->authorize('update', $quote);

            // Spec 0404 part E: an offer under contract needs the permission and a confirmation.
            $quote = $this->contractedGuard->run(
                $quote,
                $request->user(),
                $request->validated(),
                fn (): Quote => $this->service->update($quote, $request->toData(), $request->user()),
            );

            return $this->okWithPermissions(
                new QuoteResource($quote),
                $this->buildPermissions($request->user(), $quote),
            );
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['quote' => $quote->id]);
        }
    }

    /**
     * DELETE /api/quotes/{quote} — delete a quote (its lines cascade, AC-026).
     */
    public function destroy(Quote $quote): JsonResponse
    {
        try {
            $this->authorize('delete', $quote);

            $this->service->delete($quote);

            return $this->noContent();
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__, ['quote' => $quote->id]);
        }
    }

    /**
     * The `permissions` block for $model, contextual to $actor (spec 0004).
     *
     * @return array<string, mixed>
     */
    private function buildPermissions(User $actor, ?Quote $model): array
    {
        return $this->permissionsBuilder->build($this->authorization->resolve('quotes'), $actor, $model);
    }
}
