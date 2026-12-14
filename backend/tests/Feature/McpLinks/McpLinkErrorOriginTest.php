<?php

use App\Models\User;
use App\Services\TeamsWebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

beforeEach(fn () => config(['mcp-link.release_commit' => 'abc1234']));

/**
 * The backend error log and its Teams alert say where the failing request came from:
 * the caller's IP and, for a request made through an MCP link, the link and its client,
 * so a 403 raised by an AI tool acting for the user is traceable to that link.
 */
const ERROR_ORIGIN_DENIED_URI = '/api/tables/projects/columns';

it('logs the IP and the MCP link of a failing request made with a link token', function () {
    [$key, $credential, , $link] = openLinkFor();
    $linkToken = callWithToken('POST', '/api/mcp/links/exchange', $key, ['credential' => $credential])->assertOk()->json('data.token');
    Log::spy();

    callWithToken('GET', ERROR_ORIGIN_DENIED_URI, $linkToken)->assertForbidden();

    Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context) => $message === '[BACKEND] API internal error'
        && $context['ip'] === '127.0.0.1'
        && $context['mcp_link_id'] === $link->id
        && $context['mcp_client'] === 'test-mcp-client');
});

it('logs the IP and no MCP link for a failing request made from the app', function () {
    $token = User::factory()->create()->createToken('app')->plainTextToken;
    Log::spy();

    callWithToken('GET', ERROR_ORIGIN_DENIED_URI, $token)->assertForbidden();

    Log::shouldHaveReceived('error')->withArgs(fn (string $message, array $context) => $context['ip'] === '127.0.0.1'
        && $context['mcp_link_id'] === null
        && $context['mcp_client'] === null);
});

it('adds the IP and the MCP link to the Teams alert', function () {
    config(['services.teams.enabled' => true]);
    [$key, $credential, , $link] = openLinkFor();
    $linkToken = callWithToken('POST', '/api/mcp/links/exchange', $key, ['credential' => $credential])->assertOk()->json('data.token');

    $this->mock(TeamsWebhookService::class)
        ->shouldReceive('sendError')
        ->once()
        ->withArgs(fn (string $title, string $message, array $facts) => $facts['IP'] === '127.0.0.1'
            && $facts['MCP link'] === "{$link->id} (test-mcp-client)")
        ->andReturnTrue();

    callWithToken('GET', ERROR_ORIGIN_DENIED_URI, $linkToken)->assertForbidden();
});

it('leaves the MCP line out of the Teams alert for an app request', function () {
    config(['services.teams.enabled' => true]);
    $token = User::factory()->create()->createToken('app')->plainTextToken;

    $this->mock(TeamsWebhookService::class)
        ->shouldReceive('sendError')
        ->once()
        ->withArgs(fn (string $title, string $message, array $facts) => $facts['IP'] === '127.0.0.1'
            && ! array_key_exists('MCP link', $facts))
        ->andReturnTrue();

    callWithToken('GET', ERROR_ORIGIN_DENIED_URI, $token)->assertForbidden();
});
