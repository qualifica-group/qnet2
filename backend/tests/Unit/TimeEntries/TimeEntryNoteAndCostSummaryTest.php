<?php

use App\Models\TimeEntry;
use App\Rules\TimeEntryNote;
use App\Services\TimeEntries\TimeEntryCostCalculator;

// Spec 0460: the note rule (D-5) and the cost totals (D-3).

it('counts a note as complete from 10 characters once trimmed', function (?string $note, bool $complete) {
    expect(TimeEntryNote::isComplete($note))->toBe($complete);
})->with([
    'null' => [null, false],
    'empty' => ['', false],
    'nine' => ['123456789', false],
    'nine padded' => ['  123456789  ', false],
    'ten' => ['1234567890', true],
    'ten padded' => ['  1234567890  ', true],
    'ten multibyte' => ['àèìòùàèìòù', true],
]);

it('sums the priced voci and reports the minutes of the unpriced ones apart', function () {
    $entries = collect([
        (new TimeEntry)->forceFill(['id' => 1, 'minutes' => 60]),
        (new TimeEntry)->forceFill(['id' => 2, 'minutes' => 30]),
        (new TimeEntry)->forceFill(['id' => 3, 'minutes' => 45]),
    ]);

    expect(TimeEntryCostCalculator::summarize($entries, [1 => 2000, 2 => 1000, 3 => null]))
        ->toBe(['total_cents' => 3000, 'unpriced_minutes' => 45])
        ->and(TimeEntryCostCalculator::summarize(collect(), []))->toBe(['total_cents' => 0, 'unpriced_minutes' => 0]);
});
