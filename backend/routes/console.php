<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Spec 0120, D-8: the FIRST scheduled command in this repo. Materializes the
// Task occurrences due for every recurrence series (App\Console\Commands\
// GenerateTaskRecurrences). `withoutOverlapping()` guards a slow run against
// a second one starting before it finishes; the command itself is idempotent
// regardless (D-9), so an overlap would be wasteful, never unsafe. Running
// this at all requires the system cron `php artisan schedule:run` every
// minute, which is infrastructure outside this repo (AC-030, a manual,
// operator-side verification).
Schedule::command('tasks:generate-recurrences')->dailyAt('01:00')->withoutOverlapping();

// Spec 0178, D-6: the `database` cache store never removes expired rows that
// are not read again; hourly, chunked, no-op on other stores.
Schedule::command('cache:prune-expired')->hourly()->withoutOverlapping();

// Spec 0212, D-7: realigns the commission accrual ledger (late changes to the
// commissions of an offer are picked up here). Idempotent; never schedule it
// with --settled-before.
Schedule::command('commissions:sync-accruals')->dailyAt('02:00')->withoutOverlapping()->onOneServer();

// Spec 0272, D-8: deactivates the users whose termination date arrived and
// realigns the contract condition in force on employment profiles. Idempotent.
Schedule::command('employment:daily-sync')->dailyAt('00:30')->withoutOverlapping()->onOneServer();

// Spec 0278, D-11: yearly carry-over of the absence balances, right after the
// daily employment sync. Idempotent.
Schedule::command('absences:carry-over')->yearlyOn(1, 1, '00:45')->withoutOverlapping()->onOneServer();

// Spec 0347, D-5: removes the AI assistant conversations (and their files)
// idle for more than the retention window.
Schedule::command('ai-assistant:prune')->dailyAt('03:30')->withoutOverlapping()->onOneServer();

// Spec 0433, state machine: closes the turns stuck in queued or running beyond the
// longest job plus a margin, so a killed worker never blocks a conversation.
Schedule::command('ai-assistant:close-stale-turns')->everyMinute()->withoutOverlapping()->onOneServer();

// Spec 0362, D-9: sends the occurrences due of the recurring work order emails
// (from outbound_emails.recurrence.send_at on). Idempotent per series and day.
Schedule::command('outbound-emails:send-recurrences')->hourly()->withoutOverlapping()->onOneServer();

// User decision 2026-11-13: the API documentation is never generated on page
// visit; it is regenerated every night (plus the deploy step and the Refresh
// button of the Documentation page).
Schedule::command('api-docs:warm')->dailyAt('00:00')->withoutOverlapping()->onOneServer();

// Spec 0465, D-6: export files past the retention window are deleted (the runs
// stay listed as expired); old failed runs are removed. Idempotent.
Schedule::command('exports:prune')->dailyAt('03:45')->withoutOverlapping()->onOneServer();
