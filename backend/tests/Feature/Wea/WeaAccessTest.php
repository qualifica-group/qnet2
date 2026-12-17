<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Spec 0464, D-5 and D-6: the WeA adapter answers only an API client key and
 * stays out of the integrator API documentation.
 */
dataset('wea routes', [
    'customers' => ['/api/wea/customers'],
    'offers' => ['/api/wea/offers'],
    'training opportunities' => ['/api/wea/opportunities/formazione'],
    'order students' => ['/api/wea/orders/1/students'],
    'order students by qnet-2 id' => ['/api/wea/orders/by-qnet2/1/students'],
]);

// AC-001
it('answers 401 without a token', function (string $uri) {
    $this->getJson($uri)->assertUnauthorized();
})->with('wea routes');

// AC-001
it('answers 403 to an app user token', function (string $uri) {
    $token = User::factory()->create()->createToken('app')->plainTextToken;

    callWithToken('GET', $uri, $token)
        ->assertForbidden()
        ->assertJsonPath('success', false);
})->with('wea routes');

// AC-001
it('answers 403 to a user token issued through client-login', function (string $uri) {
    [$client] = createApiClientWithKey();

    callWithToken('GET', $uri, createClientLoginToken(User::factory()->create(), $client))
        ->assertForbidden();
})->with('wea routes');

// AC-001
it('lets an API client key through', function () {
    [, $key] = createApiClientWithKey();

    callWithToken('GET', '/api/wea/customers', $key)->assertOk();
});

// AC-006
it('keeps the wea routes out of the generated api document', function () {
    $paths = array_keys(generatedApiDocument()['paths'] ?? []);

    expect(collect($paths)->filter(fn (string $path) => str_contains($path, '/wea/'))->all())->toBeEmpty();
});
