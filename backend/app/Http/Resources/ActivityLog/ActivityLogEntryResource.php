<?php

namespace App\Http\Resources\ActivityLog;

use App\Models\McpLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * Wire shape for one aggregated activity-log entry (spec 0034, FK-label
 * extension). Wraps the stock Spatie `Activity` model — never exposed raw.
 * `subject_type` already IS the module alias (Relation::enforceMorphMap), so
 * `module` is a straight passthrough.
 *
 * @mixin Activity
 */
class ActivityLogEntryResource extends JsonResource
{
    /** Same placeholder the frontend shows for a null value. */
    private const string EMPTY_DISPLAY = '—';

    private const string LIST_SEPARATOR = ', ';

    private const string EVENT_DELETED = 'deleted';

    /** Org chart move (spec 0273 D-8): `{ kind, from: {id,name}|null, to: {id,name}|null }`. */
    private const string EVENT_MOVED = 'moved';

    /** Same `{ kind, from, to }` shape (spec 0404 B-D5, QuoteRegistryTransferService). */
    private const string EVENT_REGISTRY_TRANSFERRED = 'registry_transferred';

    /** `via` of a change made with an MCP link token (spec 0434), shown as "made with MCP AI". */
    private const string VIA_MCP = 'mcp';

    /** `via` of a change made through the AI assistant of QNET (a link opened for it), shown as "made with QNET AI". */
    private const string VIA_ASSISTANT = 'assistant';

    /**
     * @param  Activity  $resource
     * @param  array<string, array<string, array<int, string>>>  $labels  [subject_type alias][field][id] => label, resolved for the whole page (see ForeignKeyLabelResolver)
     */
    public function __construct(
        $resource,
        private readonly array $labels = [],
        /** @var array<string, array<int, string>> */
        private readonly array $hiddenFields = [],
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Activity $activity */
        $activity = $this->resource;

        return [
            'id' => $activity->id,
            'logged_at' => $activity->created_at?->toIso8601String(),
            'event' => $activity->event,
            'module' => $activity->subject_type,
            'subject_id' => $activity->subject_id,
            'causer' => [
                'id' => $activity->causer?->id,
                'name' => $activity->causer?->name,
            ],
            'via' => $this->via($activity),
            'changes' => $this->changes($activity),
        ];
    }

    private function via(Activity $activity): ?string
    {
        $properties = $activity->properties ?? new Collection;

        return match (true) {
            $properties->has(McpLink::ASSISTANT_ACTIVITY_PROPERTY) => self::VIA_ASSISTANT,
            $properties->has(McpLink::ACTIVITY_PROPERTY) => self::VIA_MCP,
            default => null,
        };
    }

    /**
     * Derive changes[] from Spatie's `properties` payload: `created`/
     * `restored` carry only `attributes` (old_value=null, mirrors the
     * "nothing existed before" semantics — AC-008); `updated` pairs
     * `attributes` with `old` (AC-007); `deleted` carries only `old` (Spatie 4
     * moves the final state there), exposed as old_value with new_value=null
     * (the field no longer exists after the row is gone), so a record removed
     * by mistake can be read back in full. A change where BOTH
     * sides are null is noise, not a change (a field left null at creation,
     * or already null on a deleted row), so it is dropped rather than emitted
     * (spec 0034 FK-label extension); the entry itself still stands even if
     * that empties changes[] entirely.
     *
     * @return array<int, array{field: string, old_value: mixed, new_value: mixed, old_display: string|null, new_display: string|null}>
     */
    private function changes(Activity $activity): array
    {
        $properties = $activity->properties ?? new Collection;

        if (in_array($activity->event, [self::EVENT_MOVED, self::EVENT_REGISTRY_TRANSFERRED], true)) {
            return $this->moveChanges($properties);
        }

        $attributes = collect($properties->get('attributes', []));
        $old = collect($properties->get('old', []));
        $fields = $activity->event === self::EVENT_DELETED ? $old->keys() : $attributes->keys();

        return $fields
            ->map(fn (string $field): array => match ($activity->event) {
                self::EVENT_DELETED => ['field' => $field, 'old_value' => $old->get($field), 'new_value' => null],
                'updated' => ['field' => $field, 'old_value' => $old->get($field), 'new_value' => $attributes->get($field)],
                default => ['field' => $field, 'old_value' => null, 'new_value' => $attributes->get($field)],
            })
            ->reject(fn (array $change): bool => $change['old_value'] === null && $change['new_value'] === null)
            ->reject(fn (array $change): bool => in_array(
                $change['field'],
                $this->hiddenFields[$activity->subject_type] ?? [],
                true,
            ))
            ->map(fn (array $change): array => [...$change, ...$this->display($activity->subject_type, $change)])
            ->values()
            ->all();
    }

    /**
     * A `moved` entry carries no attributes/old pair: it is shown as ONE
     * change on the move `kind`, its ids as values and the names (stored at
     * move time, so a later rename or delete cannot rewrite history) as the
     * display labels.
     *
     * @return array<int, array{field: string, old_value: mixed, new_value: mixed, old_display: string|null, new_display: string|null}>
     */
    private function moveChanges(Collection $properties): array
    {
        $from = $properties->get('from');
        $to = $properties->get('to');

        return [[
            'field' => (string) $properties->get('kind'),
            'old_value' => $from['id'] ?? null,
            'new_value' => $to['id'] ?? null,
            'old_display' => $from['name'] ?? null,
            'new_display' => $to['name'] ?? null,
        ]];
    }

    /**
     * FK display labels for one change, resolved from the page-level label
     * map (see ForeignKeyLabelResolver): both null when `field` isn't a
     * resolved FK, or when the referenced id has no match (e.g. a record
     * deleted since — the frontend falls back to the raw id).
     *
     * @param  array{field: string, old_value: mixed, new_value: mixed}  $change
     * @return array{old_display: string|null, new_display: string|null}
     */
    private function display(string $subjectType, array $change): array
    {
        $labels = $this->labels[$subjectType][$change['field']] ?? null;

        if ($labels === null) {
            return ['old_display' => null, 'new_display' => null];
        }

        return [
            'old_display' => $this->labelFor($labels, $change['old_value']),
            'new_display' => $this->labelFor($labels, $change['new_value']),
        ];
    }

    /**
     * A list of ids (`config/activity-log-foreign-keys.php`, e.g. `manager_slots`) joins
     * each element's label, keeping the raw id of an unresolved one and the
     * placeholder for an empty slot/list, so the row never shows raw JSON.
     *
     * @param  array<int, string>  $labels
     */
    private function labelFor(array $labels, mixed $value): ?string
    {
        if (! is_array($value)) {
            return $value === null ? null : ($labels[(int) $value] ?? null);
        }

        if ($value === []) {
            return self::EMPTY_DISPLAY;
        }

        return collect($value)
            ->map(fn (mixed $id): string => $id === null ? self::EMPTY_DISPLAY : ($labels[(int) $id] ?? (string) $id))
            ->implode(self::LIST_SEPARATOR);
    }
}
