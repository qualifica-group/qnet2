<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\NewAccessToken;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Token last use (TouchTokenLastUsedAt)
|--------------------------------------------------------------------------
|
| A token's last_used_at is written at most once per
| sanctum.last_used_at_interval_seconds (30 s by default), not on every request.
*/

beforeEach(function () {
    Carbon::setTestNow('2026-12-09 10:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

function tokenUsedSecondsAgo(?int $secondsAgo): NewAccessToken
{
    $token = User::factory()->create()->createToken('auth');
    $token->accessToken->forceFill(['last_used_at' => $secondsAgo === null ? null : now()->subSeconds($secondsAgo)])->save();

    return $token;
}

it('records the first use of a token', function () {
    $token = tokenUsedSecondsAgo(null);

    test()->withToken($token->plainTextToken)->postJson('/api/presence/heartbeat')->assertNoContent();

    expect($token->accessToken->fresh()->last_used_at->equalTo(now()))->toBeTrue();
});

it('leaves a token used within the interval untouched', function () {
    $token = tokenUsedSecondsAgo(10);

    test()->withToken($token->plainTextToken)->postJson('/api/presence/heartbeat')->assertNoContent();

    expect($token->accessToken->fresh()->last_used_at->equalTo(now()->subSeconds(10)))->toBeTrue();
});

it('refreshes a token used longer ago than the interval', function () {
    $token = tokenUsedSecondsAgo(31);

    test()->withToken($token->plainTextToken)->postJson('/api/presence/heartbeat')->assertNoContent();

    expect($token->accessToken->fresh()->last_used_at->equalTo(now()))->toBeTrue();
});

it('writes once for a burst of requests with the same token', function () {
    $token = tokenUsedSecondsAgo(120);
    $writes = 0;
    DB::listen(function ($query) use (&$writes): void {
        if (str_starts_with(strtolower($query->sql), 'update') && str_contains($query->sql, 'personal_access_tokens')) {
            $writes++;
        }
    });

    foreach (range(1, 3) as $request) {
        test()->withToken($token->plainTextToken)->postJson('/api/presence/heartbeat')->assertNoContent();
    }

    expect($writes)->toBe(1);
});
