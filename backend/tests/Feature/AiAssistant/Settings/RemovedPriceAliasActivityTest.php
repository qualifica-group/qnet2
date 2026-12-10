<?php

use App\Http\Resources\ActivityLog\ActivityLogEntryResource;
use App\Models\Sector;
use App\Models\User;
use App\Services\ActivityLog\ForeignKeyLabelResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

// The hand-typed price table was removed together with the morph alias `ai_direct_model_price`; rows already saved with it must stay readable.

function strayPriceActivity(int $subjectId): Activity
{
    return Activity::query()->create([
        'log_name' => 'ai_direct_model_prices',
        'description' => 'updated',
        'event' => 'updated',
        'subject_type' => 'ai_direct_model_price',
        'subject_id' => $subjectId,
        'properties' => ['attributes' => ['input_usd_per_million' => '1.00', 'service_id' => 3], 'old' => ['input_usd_per_million' => '0.50']],
    ]);
}

it('keeps the activity log page working with a row of the removed alias', function () {
    $sector = Sector::factory()->create();
    strayPriceActivity($sector->getKey());
    foreach (['viewAny', 'view', 'viewActivity'] as $ability) {
        Permission::findOrCreate("sectors.{$ability}");
    }
    $actor = User::factory()->create();
    $actor->givePermissionTo('sectors.view', 'sectors.viewActivity');
    Sanctum::actingAs($actor);

    $response = $this->getJson("/api/activity-log/sectors/{$sector->getKey()}")->assertOk();

    expect(collect($response->json('data.items'))->pluck('module')->all())->not->toContain('ai_direct_model_price');
});

it('reads a row of the removed alias without an exception from the label resolver and the entry resource', function () {
    $activity = strayPriceActivity(1);

    expect(app(ForeignKeyLabelResolver::class)->resolve(collect([$activity])))->toBe([])
        ->and((new ActivityLogEntryResource($activity->load('causer')))->toArray(Request::create('/'))['module'])->toBe('ai_direct_model_price');
});
