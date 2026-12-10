<?php

namespace App\DataObjects\QuoteWorkflows;

use App\Enums\WorkflowStatusSystemKey;
use Illuminate\Support\Collection;

/**
 * Validated payload for creating a quote workflow (POST
 * /api/quote-workflows, spec 0047, moved onto the Offerta by spec 0083 D-6).
 * Declared DTO (no "magic flying array") so the StoreQuoteWorkflowRequest ->
 * QuoteWorkflowService contract is explicit.
 *
 * `criteria` is REQUIRED, min:1 (AC-008): a list of {field, value_id} pairs,
 * one per allow-listed field (App\Support\QuoteWorkflows\
 * QuoteCriterionFieldRegistry). `statuses` is OPTIONAL. The mandatory system
 * rows (open/closed_won/closed_lost, AC-004) are always created by the
 * Service via WorkflowStatusWriter; when the client tags a submitted row
 * with a `system_key`, its descriptive fields SEED that system row (the user
 * can fill the pinned rows up front) — otherwise the writer's defaults
 * apply. Untagged rows are the intermediate CUSTOM rows, "Validato" ones
 * included: that is a plain `group`, not a system key (user directive
 * 2026-08-07).
 */
final readonly class CreateQuoteWorkflowData
{
    /**
     * @param  array<int, array{field: string, value_id: int}>  $criteria
     * @param  array<int, array{name: string, description: ?string, color: ?string, group: ?string, quote_system_status_id: ?int, requires_note: bool, creates_contract?: bool, notify: ?array<string, mixed>}>  $statuses  custom rows only
     * @param  array{name: string, description: ?string, color: ?string, requires_note: bool, creates_contract?: bool, notify: ?array<string, mixed>}|null  $openStatus  descriptive seed for the pinned 'open' row (null = writer default)
     * @param  array{name: string, description: ?string, color: ?string, requires_note: bool, creates_contract?: bool, notify: ?array<string, mixed>}|null  $closedWonStatus  descriptive seed for the pinned 'closed_won' row (null = writer default)
     * @param  array{name: string, description: ?string, color: ?string, requires_note: bool, creates_contract?: bool, notify: ?array<string, mixed>}|null  $closedLostStatus  descriptive seed for the pinned 'closed_lost' row (null = writer default)
     */
    public function __construct(
        public string $name,
        public bool $isActive,
        public array $criteria,
        public array $statuses,
        public ?array $openStatus = null,
        public ?array $closedWonStatus = null,
        public ?array $closedLostStatus = null,
    ) {}

    /**
     * Build from the validated StoreQuoteWorkflowRequest payload.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromValidated(array $data): self
    {
        /** @var array<int, array<string, mixed>> $statuses */
        $statuses = $data['statuses'] ?? [];

        return new self(
            name: (string) $data['name'],
            isActive: array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            criteria: self::normalizeCriteria($data['criteria']),
            statuses: self::normalizeStatuses($statuses),
            openStatus: self::extractSystemStatus($statuses, WorkflowStatusSystemKey::Open),
            closedWonStatus: self::extractSystemStatus($statuses, WorkflowStatusSystemKey::ClosedWon),
            closedLostStatus: self::extractSystemStatus($statuses, WorkflowStatusSystemKey::ClosedLost),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function attributes(): array
    {
        return [
            'name' => $this->name,
            'is_active' => $this->isActive,
        ];
    }

    /**
     * @param  array<int, array{field: mixed, value_id: mixed}>  $criteria
     * @return array<int, array{field: string, value_id: int}>
     */
    public static function normalizeCriteria(array $criteria): array
    {
        return array_map(
            static fn (array $criterion): array => [
                'field' => (string) $criterion['field'],
                'value_id' => (int) $criterion['value_id'],
            ],
            $criteria,
        );
    }

    /**
     * The CUSTOM (intermediate) rows only — a submitted row tagged with a
     * `system_key` seeds a pinned row instead (see extractSystemStatus()).
     *
     * @param  array<int, array{name: mixed, description?: mixed, color?: mixed, group: mixed, requires_note?: mixed, creates_contract?: mixed, system_key?: mixed}>  $statuses
     * @return array<int, array{name: string, description: ?string, color: ?string, group: ?string, quote_system_status_id: ?int, requires_note: bool, creates_contract?: bool, notify: ?array<string, mixed>}>
     */
    public static function normalizeStatuses(array $statuses): array
    {
        return array_values(array_map(
            static fn (array $status): array => [
                'name' => (string) $status['name'],
                'description' => array_key_exists('description', $status) ? $status['description'] : null,
                'color' => array_key_exists('color', $status) ? $status['color'] : null,
                ...WorkflowStatusLink::fromPayload($status),
                'requires_note' => (bool) ($status['requires_note'] ?? false),
                'creates_contract' => (bool) ($status['creates_contract'] ?? true),
                'notify' => WorkflowStatusNotify::fromPayload($status),
            ],
            array_filter($statuses, static fn (array $status): bool => ($status['system_key'] ?? null) === null),
        ));
    }

    /**
     * The descriptive seed (name/description/color/requires_note) the client
     * submitted for a pinned system row, or null when it left that row
     * untagged (the writer then uses its default).
     *
     * @param  array<int, array{name: mixed, description?: mixed, color?: mixed, requires_note?: mixed, creates_contract?: mixed, system_key?: mixed}>  $statuses
     * @return array{name: string, description: ?string, color: ?string, requires_note: bool, creates_contract?: bool, notify: ?array<string, mixed>}|null
     */
    private static function extractSystemStatus(array $statuses, WorkflowStatusSystemKey $key): ?array
    {
        foreach ($statuses as $status) {
            if (($status['system_key'] ?? null) === $key->value) {
                return [
                    'name' => (string) $status['name'],
                    'description' => array_key_exists('description', $status) ? $status['description'] : null,
                    'color' => array_key_exists('color', $status) ? $status['color'] : null,
                    'requires_note' => (bool) ($status['requires_note'] ?? false),
                    'creates_contract' => (bool) ($status['creates_contract'] ?? true),
                    'notify' => WorkflowStatusNotify::fromPayload($status),
                ];
            }
        }

        return null;
    }

    /**
     * The deterministic "field:value_id|..." string enforcing criteria-
     * combination uniqueness (AC-009): criteria sorted by `field` (each field
     * appears at most once per workflow, so this is equivalent to sorting the
     * full pair) before joining — the payload's submission ORDER never
     * affects the resulting signature.
     *
     * @param  array<int, array{field: mixed, value_id: mixed}>  $criteria
     */
    public static function computeSignature(array $criteria): string
    {
        return Collection::make($criteria)
            ->map(static fn (array $criterion): array => [
                'field' => (string) $criterion['field'],
                'value_id' => (int) $criterion['value_id'],
            ])
            ->sortBy('field')
            ->values()
            ->map(static fn (array $pair): string => "{$pair['field']}:{$pair['value_id']}")
            ->implode('|');
    }
}
