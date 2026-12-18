<?php

namespace App\Http\Resources;

use App\DataObjects\TimeEntries\DayAbsenceData;
use App\DataObjects\TimeEntries\TimeEntryDaySummaryData;
use App\Models\TimeEntry;
use App\Services\TimeEntries\TimeEntryCostCalculator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `DaySummary` shape (spec 0122, data_contract GET /api/time-entries),
 * wrapping `TimeEntryDaySummaryData`. `entries` reuses `TimeEntryResource`
 * verbatim — the SAME `TimeEntry` shape as store/show/update — so the two
 * never drift.
 *
 * @mixin TimeEntryDaySummaryData
 */
class TimeEntryDaySummaryResource extends JsonResource
{
    /** @var array<int, int|null>|null by entry id; null = the actor may not see costs (spec 0460 D-4) */
    private ?array $costs = null;

    /**
     * @param  array<int, int|null>|null  $costs
     */
    public function withCosts(?array $costs): static
    {
        $this->costs = $costs;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TimeEntryDaySummaryData $day */
        $day = $this->resource;

        return [
            'date' => $day->date,
            'weekday' => $day->weekday,
            'is_holiday' => $day->isHoliday,
            'is_non_working_day' => $day->isNonWorkingDay,
            'is_active' => $day->isActive,
            'target_minutes' => $day->targetMinutes,
            'total_minutes' => $day->totalMinutes,
            'utilization_percentage' => $day->utilizationPercentage,
            'status' => $day->status->value,
            'day_note' => $day->dayNote,
            'closure' => $day->closure,
            'entries' => $day->entries->map(fn (TimeEntry $entry): TimeEntryResource => $this->costs === null
                ? new TimeEntryResource($entry)
                : (new TimeEntryResource($entry))->withCost($this->costs[$entry->id] ?? null))->values()->all(),
            'cost' => $this->when($this->costs !== null, fn (): array => TimeEntryCostCalculator::summarize($day->entries, $this->costs ?? [])),
            'absences' => array_map(static fn (DayAbsenceData $absence): array => [
                'id' => $absence->id,
                'absence_type_name' => $absence->absenceTypeName,
                'is_full_day' => $absence->isFullDay,
                'minutes' => $absence->minutes,
            ], $day->absences),
        ];
    }
}
