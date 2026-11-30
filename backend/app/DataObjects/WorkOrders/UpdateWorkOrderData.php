<?php

declare(strict_types=1);

namespace App\DataObjects\WorkOrders;

use App\Enums\WorkOrderType;

/**
 * Validated payload for a partial (PATCH) work order update
 * (PUT/PATCH /api/work-orders/{workOrder}, spec 0093). `code`/`quote_id` are
 * GONE — immutable after create (D-1/D-5, rejected at the FormRequest layer
 * via `prohibited`, never reach this DTO).
 *
 * Nullable columns (`callback_date`/`assignment_date`/`description`/
 * `force_close_reason`) each carry a `*Submitted` flag so "not submitted"
 * (leave as-is) is distinguishable from "submitted as null" (clear it) —
 * mirrors UpdateUnitOfMeasureData. `quoteLineIds` is null when the key was
 * not submitted at all (leave the pivot untouched, AC-026) or an array
 * (possibly empty) when it was — a full-replace sync (AC-025).
 *
 * `attributeValues` (spec 0098, D-1/D-5) follows the SAME sparse convention
 * as `App\DataObjects\Quotes\UpdateQuoteData`'s own field: `null` when the
 * key was absent — and sparse WITHIN itself too, a code the map leaves out
 * keeps its persisted value (WorkOrderAttributeValueWriter owns that merge).
 *
 * `workOrderWorkflowStatusId` (spec 0322): the explicit "Stato lavorazione";
 * null (absent, or sent as null) leaves the resolver's baseline untouched.
 *
 * `referenceAttributes` / `productLines` / `productIds` (spec 0431): the
 * submitted own client, company and sites (joining submittedAttributes()),
 * the business-function lines and the products (null = untouched) of a
 * commessa born without an offer; the request prohibits them on any other.
 */
final readonly class UpdateWorkOrderData
{
    private const array REFERENCE_KEYS = ['registry_id', 'company_id', 'company_site_id', 'operational_site_id'];

    /**
     * @param  array<string, mixed>|null  $attributeValues
     */
    public function __construct(
        public ?string $title = null,
        public bool $titleSubmitted = false,
        public ?WorkOrderType $type = null,
        public ?string $startDate = null,
        public ?string $callbackDate = null,
        public bool $callbackDateSubmitted = false,
        public ?string $assignmentDate = null,
        public bool $assignmentDateSubmitted = false,
        public ?string $description = null,
        public bool $descriptionSubmitted = false,
        public ?bool $isForceClosed = null,
        public ?string $forceCloseReason = null,
        public bool $forceCloseReasonSubmitted = false,
        /** @var array<int, int>|null */
        public ?array $quoteLineIds = null,
        /** @var array<int, int>|null */
        public ?array $supervisorIds = null,
        /** @var array<int, int|null>|null */
        public ?array $participantSlots = null,
        public ?array $attributeValues = null,
        public ?int $workOrderWorkflowStatusId = null,
        public ?int $forceCloseStatusId = null,
        /** @var array<string, int|null> */
        public array $referenceAttributes = [],
        /** @var array<int, array{product_category_id: int}>|null */
        public ?array $productLines = null,
        /** @var array<int, int>|null spec 0431 D-17, null = untouched */
        public ?array $productIds = null,
    ) {}

    /**
     * Build from the validated UpdateWorkOrderRequest payload.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            title: self::normalizeTitle($data['title'] ?? null),
            titleSubmitted: array_key_exists('title', $data),
            type: array_key_exists('type', $data) ? WorkOrderType::from((string) $data['type']) : null,
            startDate: array_key_exists('start_date', $data) ? (string) $data['start_date'] : null,
            callbackDate: array_key_exists('callback_date', $data) ? $data['callback_date'] : null,
            callbackDateSubmitted: array_key_exists('callback_date', $data),
            assignmentDate: array_key_exists('assignment_date', $data) ? $data['assignment_date'] : null,
            assignmentDateSubmitted: array_key_exists('assignment_date', $data),
            description: array_key_exists('description', $data) ? $data['description'] : null,
            descriptionSubmitted: array_key_exists('description', $data),
            isForceClosed: array_key_exists('is_force_closed', $data) ? (bool) $data['is_force_closed'] : null,
            forceCloseReason: array_key_exists('force_close_reason', $data) ? $data['force_close_reason'] : null,
            forceCloseReasonSubmitted: array_key_exists('force_close_reason', $data),
            quoteLineIds: array_key_exists('quote_line_ids', $data) ? self::normalizeIds($data['quote_line_ids']) : null,
            supervisorIds: array_key_exists('supervisor_ids', $data) ? self::normalizeIds($data['supervisor_ids']) : null,
            participantSlots: array_key_exists('participant_slots', $data) ? self::normalizeSlots($data['participant_slots']) : null,
            attributeValues: array_key_exists('attribute_values', $data)
                ? (array) $data['attribute_values']
                : null,
            workOrderWorkflowStatusId: isset($data['work_order_workflow_status_id'])
                ? (int) $data['work_order_workflow_status_id']
                : null,
            forceCloseStatusId: isset($data['force_close_status_id']) ? (int) $data['force_close_status_id'] : null,
            referenceAttributes: array_intersect_key($data, array_flip(self::REFERENCE_KEYS)),
            productLines: array_key_exists('product_lines', $data)
                ? array_values(array_map(static fn (array $line): array => ['product_category_id' => (int) $line['product_category_id']], (array) $data['product_lines']))
                : null,
            productIds: array_key_exists('product_ids', $data) ? self::normalizeIds($data['product_ids']) : null,
        );
    }

    /**
     * Only the attributes the client actually submitted, ready for a partial
     * mass-assignment update. `is_force_closed`/`force_close_reason`'s D-4
     * pairing (a false transition zeroes the reason) is enforced by
     * WorkOrderService AFTER fill(), against the model's final state — not
     * here, since a partial PATCH may submit only one of the two.
     *
     * @return array<string, mixed>
     */
    public function submittedAttributes(): array
    {
        $attributes = [];

        if ($this->type !== null) {
            $attributes['type'] = $this->type;
        }

        // start_date is a NOT NULL column validated `sometimes|required`
        // (spec 0096 D-6): a null here can only mean "key absent", never
        // "submitted as null", so no *Submitted flag is needed. `title` is
        // written by WorkOrderTitleWriter instead (spec 0215).
        if ($this->startDate !== null) {
            $attributes['start_date'] = $this->startDate;
        }

        if ($this->callbackDateSubmitted) {
            $attributes['callback_date'] = $this->callbackDate;
        }

        if ($this->assignmentDateSubmitted) {
            $attributes['assignment_date'] = $this->assignmentDate;
        }

        if ($this->descriptionSubmitted) {
            $attributes['description'] = $this->description;
        }

        if ($this->isForceClosed !== null) {
            $attributes['is_force_closed'] = $this->isForceClosed;
        }

        if ($this->forceCloseReasonSubmitted) {
            $attributes['force_close_reason'] = $this->forceCloseReason;
        }

        return [...$attributes, ...$this->referenceAttributes];
    }

    /** `title` was in the payload, even as null (= back to automatic). */
    public function hasTitle(): bool
    {
        return $this->titleSubmitted;
    }

    public function hasQuoteLineIds(): bool
    {
        return $this->quoteLineIds !== null;
    }

    public function hasSupervisorIds(): bool
    {
        return $this->supervisorIds !== null;
    }

    public function hasParticipantSlots(): bool
    {
        return $this->participantSlots !== null;
    }

    private static function normalizeTitle(mixed $title): ?string
    {
        $title = $title === null ? null : trim((string) $title);

        return $title === '' ? null : $title;
    }

    /**
     * @return array<int, int>
     */
    private static function normalizeIds(mixed $ids): array
    {
        return array_values(array_unique(array_map(static fn (mixed $id): int => (int) $id, (array) $ids)));
    }

    /**
     * The ordered, gap-aware `participant_slots` payload (spec 0096 D-3), kept
     * POSITIONAL: nulls are empty slots and must survive, so this normalizes
     * element types WITHOUT compacting — the exact opposite of normalizeIds().
     *
     * @return array<int, int|null>
     */
    private static function normalizeSlots(mixed $slots): array
    {
        return array_values(array_map(
            static fn (mixed $id): ?int => $id === null ? null : (int) $id,
            (array) $slots,
        ));
    }
}
