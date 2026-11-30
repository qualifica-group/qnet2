<?php

use App\Enums\CommissionType;
use App\Enums\MigrationStatus;
use App\Enums\WorkOrderType;
use App\Enums\WorkOrderWorkPhase;
use App\Models\MigrationRun;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\QuoteLineCommission;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderStage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

// seedMigrationsConfig/fakeMigrationsBaseUrl/migrationsSuperAdminActor/
// runMigrationJobFor live in tests/Helpers/MigrationHelpers.php; the legacy
// work order fixtures in tests/Helpers/WorkOrderMigrationHelpers.php.

beforeEach(function () {
    seedMigrationsConfig();
    $this->quote = Quote::factory()->create(['old_id' => 42]);
    $this->line = QuoteLine::factory()->create(['quote_id' => $this->quote->id, 'old_id' => 900, 'sort_order' => 0]);
});

it('creates the work order with its lines, supervisors, participants and legacy anchors', function () {
    Notification::fake();
    $line = $this->line;
    $supervisor = User::factory()->create(['old_id' => 61]);
    $firstParticipant = User::factory()->create(['old_id' => 62]);
    $secondParticipant = User::factory()->create(['old_id' => 63]);
    $actor = migrationsSuperAdminActor();
    $activityBefore = DB::table('activity_log')->count();

    $run = runLegacyWorkOrdersImport([legacyWorkOrderRecord([
        // REQUIREMENT CHANGED (user decision 2026-11-27): the legacy sends notes, description and end date as one `description`.
        'description' => "Legacy notes\n\nData fine (legacy): 31/12/2024",
        'quote_line_ids' => [900],
        'supervisor_user_ids' => [61],
        'participant_user_ids' => [62, 63],
    ])], $actor);

    $workOrder = WorkOrder::query()->where('old_id', 17)->sole();
    $participants = $workOrder->participants()->get()->mapWithKeys(fn (User $user) => [$user->id => (int) $user->pivot->position])->all();

    expect($run->status)->toBe(MigrationStatus::Completed)
        ->and($run->created_rows)->toBe(1)
        ->and($run->report)->toBeNull()
        ->and($workOrder->code)->toBe('COM-0017')
        ->and($workOrder->quote_id)->toBe($this->quote->id)
        ->and($workOrder->title)->toBe('Legacy work order')
        ->and($workOrder->type)->toBe(WorkOrderType::Project)
        ->and($workOrder->start_date->toDateString())->toBe('2024-05-01')
        ->and($workOrder->callback_date->toDateString())->toBe('2024-06-01')
        // Spec 0438 AC-005: the legacy date, untouched by the muted Responsabile of the import.
        ->and($workOrder->assignment_date->toDateString())->toBe('2024-05-15')
        ->and($workOrder->description)->toBe("Legacy notes\n\nData fine (legacy): 31/12/2024")
        ->and($workOrder->is_force_closed)->toBeFalse()
        ->and($workOrder->task_template_id)->toBeNull()
        ->and($workOrder->created_at->toDateTimeString())->toBe('2024-04-20 09:00:00')
        ->and($workOrder->quoteLines()->pluck('quote_lines.id')->all())->toBe([$line->id])
        ->and($workOrder->supervisors()->pluck('users.id')->all())->toBe([$supervisor->id])
        ->and($participants)->toBe([$firstParticipant->id => 1, $secondParticipant->id => 2])
        ->and(Task::query()->count())->toBe(0)
        ->and(WorkOrderStage::query()->count())->toBe(0)
        ->and(DB::table('activity_log')->count())->toBe($activityBefore);

    Notification::assertNothingSent();
});

it('falls back to a sequential code with a warning when COM-{id} is taken', function () {
    WorkOrder::factory()->create(['quote_id' => $this->quote->id])->forceFill(['code' => 'COM-0017'])->save();

    $run = runLegacyWorkOrdersImport([legacyWorkOrderRecord()]);

    expect(WorkOrder::query()->where('old_id', 17)->value('code'))->not->toBe('COM-0017')
        ->and(legacyWorkOrderWarnings($run))->toContain('Code COM-0017 already taken; a sequential code was generated.');
});

it('force-closes a work order the legacy sends with a force-close reason', function () {
    runLegacyWorkOrdersImport([legacyWorkOrderRecord(['force_close_reason' => 'Annullata (legacy)'])]);

    $workOrder = WorkOrder::query()->where('old_id', 17)->sole();

    expect($workOrder->is_force_closed)->toBeTrue()
        ->and($workOrder->force_close_reason)->toBe('Annullata (legacy)');
});

it('spec 0395 AC-006: writes the legacy working phase, which wins over the qnet-2 rules', function () {
    User::factory()->create(['old_id' => 61]);

    runLegacyWorkOrdersImport([
        legacyWorkOrderRecord(['supervisor_user_ids' => [61]]),
        legacyWorkOrderRecord(['id' => 18, 'force_close_reason' => 'Disdetta (legacy)', 'work_phase' => 'terminated', 'work_phase_before_termination' => 'in_progress']),
    ]);

    $toPlan = WorkOrder::query()->where('old_id', 17)->sole();
    $terminated = WorkOrder::query()->where('old_id', 18)->sole();

    expect($toPlan->work_phase)->toBe(WorkOrderWorkPhase::ToPlan)
        ->and($terminated->work_phase)->toBe(WorkOrderWorkPhase::Terminated)
        ->and($terminated->work_phase_before_termination)->toBe(WorkOrderWorkPhase::InProgress);
});

it('spec 0395 AC-006: an unknown working phase is reported and left to the qnet-2 rules', function () {
    User::factory()->create(['old_id' => 61]);

    $run = runLegacyWorkOrdersImport([legacyWorkOrderRecord(['supervisor_user_ids' => [61], 'work_phase' => 'paused'])]);

    expect(WorkOrder::query()->where('old_id', 17)->sole()->work_phase)->toBe(WorkOrderWorkPhase::InProgress)
        ->and(legacyWorkOrderWarnings($run))->toContain("Unknown work phase 'paused'; phase left unchanged.");
});

it('links a copy of a line already programmed into another work order, with its commissions and the offer totals', function () {
    $taken = tap($this->line)->update([
        'quantity' => 1, 'unit_price' => 900, 'net_amount' => 900, 'vat_amount' => 198, 'total_amount' => 1098,
    ]);
    QuoteLineCommission::factory()->create([
        'quote_line_id' => $taken->id, 'commission_type' => CommissionType::Percentage, 'value' => '10',
    ]);
    $free = QuoteLine::factory()->create(['quote_id' => $this->quote->id, 'old_id' => 901, 'sort_order' => 1]);
    $other = WorkOrder::factory()->create(['quote_id' => $this->quote->id]);
    $other->quoteLines()->attach($taken->id);
    $revenueBefore = (float) QuoteLine::query()->where('quote_id', $this->quote->id)->sum('net_amount');

    $run = runLegacyWorkOrdersImport([legacyWorkOrderRecord(['quote_line_ids' => [900, 901]])]);

    $workOrder = WorkOrder::query()->where('old_id', 17)->sole();
    $copy = QuoteLine::query()->where('quote_id', $this->quote->id)->whereNotIn('id', [$taken->id, $free->id])->sole();

    expect($run->created_rows)->toBe(1)
        ->and($copy->old_id)->toBeNull()
        ->and($copy->product_id)->toBe($taken->product_id)
        ->and((float) $copy->net_amount)->toBe(900.0)
        ->and($copy->sort_order)->toBe(2)
        ->and($copy->commissions()->count())->toBe(1)
        ->and($workOrder->quoteLines()->pluck('quote_lines.id')->sort()->values()->all())->toBe(collect([$free->id, $copy->id])->sort()->values()->all())
        ->and($other->quoteLines()->pluck('quote_lines.id')->all())->toBe([$taken->id])
        ->and((float) $this->quote->fresh()->revenue_net)->toBe(round($revenueBefore + 900.0, 2))
        ->and(legacyWorkOrderWarnings($run))->toContain('Quote line (legacy id 900) already belongs to another work order; duplicated on the offer (+900.00 net).');
});

it('fails the row without a start date', function () {
    $run = runLegacyWorkOrdersImport([legacyWorkOrderRecord(['start_date' => null])]);

    expect($run->failed_rows)->toBe(1)
        ->and(WorkOrder::query()->count())->toBe(0)
        ->and(collect($run->report)->firstWhere('level', 'error')['message'])->toContain('Start date is required.');
});

it('skips an already imported work order on a second run', function () {
    runLegacyWorkOrdersImport([legacyWorkOrderRecord()]);
    $second = runLegacyWorkOrdersImport([legacyWorkOrderRecord()]);

    expect($second->skipped_rows)->toBe(1)
        ->and($second->created_rows)->toBe(0)
        ->and(WorkOrder::query()->where('old_id', 17)->count())->toBe(1);
});

it('fails the row when the parent quote is not migrated', function () {
    $run = runLegacyWorkOrdersImport([legacyWorkOrderRecord(['quote_id' => 999])]);

    expect($run->failed_rows)->toBe(1)
        ->and(WorkOrder::query()->count())->toBe(0)
        ->and(collect($run->report)->firstWhere('level', 'error')['message'])
        ->toContain('Unresolved quote_id (legacy id 999)');
});

it('imports a work order whose deleted legacy user the legacy sends as the "Utente legacy" stand-in', function () {
    // The legacy users endpoint ends with this record; deleted supervisors and
    // participants of a commessa arrive as its id (decision 2026-10-21, G-27).
    $actor = migrationsSuperAdminActor();
    Http::fake([fakeMigrationsBaseUrl().'/users*' => Http::response([
        'items' => [[
            'id' => 999999999,
            'email' => 'utente.legacy@qualificagroup.invalid',
            'password' => Hash::make('stand-in'),
            'first_name' => 'Utente',
            'last_name' => 'legacy',
            'is_active' => false,
            'roles' => [],
        ]],
        'pagination' => ['total' => 1],
    ])]);
    runMigrationJobFor(MigrationRun::factory()->create(['user_id' => $actor->id, 'source' => 'users']));
    $standIn = User::query()->where('old_id', 999999999)->sole();

    $run = runLegacyWorkOrdersImport([legacyWorkOrderRecord([
        'supervisor_user_ids' => [999999999],
        'participant_user_ids' => [999999999],
    ])], $actor);
    $workOrder = WorkOrder::query()->where('old_id', 17)->sole();

    expect($standIn->is_active)->toBeFalse()
        ->and($standIn->personalData?->first_name)->toBe('Utente')
        ->and($standIn->personalData?->last_name)->toBe('legacy')
        ->and($run->created_rows)->toBe(1)
        ->and($workOrder->supervisors()->pluck('users.id')->all())->toBe([$standIn->id])
        ->and($workOrder->participants()->pluck('users.id')->all())->toBe([$standIn->id]);
});
