<?php

use App\Jobs\AiAssistant\ExpireAiPreview;
use App\Models\AiWritePolicySetting;
use App\Services\AiAssistant\Settings\AiWritePolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    aiapi_configure();
    Queue::fake([ExpireAiPreview::class]);
});

/** Requests of QNET2 to the connector, in order. */
function policy_connector_requests(): array
{
    return Http::recorded()->map(fn (array $pair): Request => $pair[0])
        ->filter(fn (Request $request): bool => str_starts_with($request->url(), AIAPI_CONNECTOR_URL))->values()->all();
}

function save_policy_row(AiWritePolicy $policy): void
{
    $row = new AiWritePolicySetting;
    $row->forceFill(['threshold_create' => $policy->threshold['create'], 'threshold_modify' => $policy->threshold['modify'], 'threshold_delete' => $policy->threshold['delete'],
        'hour_limit_create' => $policy->hourLimit['create'], 'hour_limit_modify' => $policy->hourLimit['modify'], 'hour_limit_delete' => $policy->hourLimit['delete'],
        'day_limit_create' => $policy->dayLimit['create'], 'day_limit_modify' => $policy->dayLimit['modify'], 'day_limit_delete' => $policy->dayLimit['delete'],
        'window_ms' => $policy->windowMs, 'max_group' => $policy->maxGroup])->save();
}

it('sends the policy of the turn snapshot with every request of the entry, the confirmation included', function () {
    $policy = new AiWritePolicy(threshold: ['create' => 3, 'modify' => 2, 'delete' => 1], windowMs: 120_000, maxGroup: 20);
    save_policy_row($policy);
    [$turn] = aiapi_waiting_turn();

    // Saved after the turn began: the confirmation still sends the policy the turn started with.
    save_policy_row(new AiWritePolicy(maxGroup: 7));
    aiapi_decide($turn, 'confirm')->assertStatus(202);

    $requests = policy_connector_requests();
    expect($requests)->not->toBeEmpty()
        ->and(array_values(array_filter($requests, fn (Request $r): bool => str_ends_with($r->url(), '/assistant/confirm'))))->toHaveCount(1);
    foreach ($requests as $request) {
        expect($request->header(AiWritePolicy::HEADER))->toBe([$policy->toHeader()]);
    }
});
