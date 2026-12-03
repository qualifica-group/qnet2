<?php

use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Integrations\Formalab\Models\FormalabWorkOrderLink;
use Integrations\Formalab\Seeders\LegacyClassAndBalanceSeeder;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

/** A commessa as the import leaves it: legacy id, no activity log. */
function legacyGolWorkOrder(int $oldId, array $values = []): WorkOrder
{
    $workOrder = formalabGolWorkOrder($values);
    $workOrder->forceFill(['old_id' => $oldId])->saveQuietly();
    Activity::query()->delete();

    return $workOrder->refresh();
}

it('writes the legacy class and balance, links the class and fills its course fields, quietly and once', function () {
    formalabEnable();
    formalabFakeApi([formalabClassPayload(1262, ['stato_corso' => ['name' => 'Concluso']]), formalabClassPayload(2175), formalabClassPayload(2210)]);
    formalabSync();
    $empty = legacyGolWorkOrder(14343);
    $other = legacyGolWorkOrder(19545, ['gol_corso' => 2175]);
    $balance = legacyGolWorkOrder(12502);
    $updatedAt = $empty->updated_at;
    $this->travel(1)->day();

    test()->seed(LegacyClassAndBalanceSeeder::class);

    expect($empty->refresh()->attribute_values['gol_corso'])->toBe(1262)
        ->and($empty->attribute_values['gol_stato_corso'])->toBe('Concluso')
        ->and($empty->updated_at)->toEqual($updatedAt)
        ->and(FormalabWorkOrderLink::query()->where('work_order_id', $empty->id)->value('edition_id'))->toBe(1262)
        ->and($other->refresh()->attribute_values['gol_corso'])->toBe(2210)
        ->and(FormalabWorkOrderLink::query()->where('work_order_id', $other->id)->value('edition_id'))->toBe(2210)
        ->and($balance->refresh()->attribute_values['gol_importo_saldo'])->toBe(52745.96)
        ->and(Activity::query()->count())->toBe(0);

    $snapshot = WorkOrder::query()->orderBy('id')->get(['id', 'attribute_values', 'updated_at'])->toArray();
    test()->seed(LegacyClassAndBalanceSeeder::class);
    expect(WorkOrder::query()->orderBy('id')->get(['id', 'attribute_values', 'updated_at'])->toArray())->toBe($snapshot);
});

it('keeps a value changed in qnet-2 after the import', function () {
    formalabEnable();
    formalabFakeApi([formalabClassPayload(1262), formalabClassPayload(2175), formalabClassPayload(2210)]);
    formalabSync();
    $changed = legacyGolWorkOrder(19545, ['gol_corso' => 2175]);
    $changed->forceFill(['attribute_values' => [...$changed->attribute_values, 'gol_importo_saldo' => 10]])->save();
    $balanceChanged = legacyGolWorkOrder(14586);
    $balanceChanged->forceFill(['attribute_values' => [...($balanceChanged->attribute_values ?? []), 'gol_importo_saldo' => 100]])->save();
    activity()->performedOn($changed)->withProperties(['attributes' => ['attribute_values' => ['gol_corso' => 2175]]])->log('updated');
    activity()->performedOn($balanceChanged)->withProperties(['attributes' => ['attribute_values' => ['gol_importo_saldo' => 100]]])->log('updated');

    test()->seed(LegacyClassAndBalanceSeeder::class);

    expect($changed->refresh()->attribute_values['gol_corso'])->toBe(2175)
        ->and($balanceChanged->refresh()->attribute_values['gol_importo_saldo'])->toBe(100);
});

it('leaves the class empty when it is not in the catalogue', function () {
    formalabEnable();
    formalabFakeApi([formalabClassPayload(5)]);
    formalabSync();
    $workOrder = legacyGolWorkOrder(15054);

    test()->seed(LegacyClassAndBalanceSeeder::class);

    expect($workOrder->refresh()->attribute_values['gol_corso'] ?? null)->toBeNull()
        ->and(FormalabWorkOrderLink::query()->count())->toBe(0);
});
