<?php

use App\Services\AiAssistant\Settings\AiOperatingParameterRules;
use App\Services\AiAssistant\Settings\AiOperatingParameters;

// Defaults of today: turn 600 + model 120 + connector 90 = 810.
const RULES_RETRY_AFTER = 1900;
const RULES_PROCESS_TIMEOUT = 900;

it('accepts the defaults of today with a chain of five models', function () {
    expect(AiOperatingParameterRules::violations(new AiOperatingParameters, 5, RULES_PROCESS_TIMEOUT, RULES_RETRY_AFTER))->toBe([]);
});

it('refuses a turn that, with the model and connector timeouts, does not fit under the process timeout of the queue', function () {
    $parameters = new AiOperatingParameters(['agent.max_turn_seconds' => 700]);

    expect(AiOperatingParameterRules::violations($parameters, 1, RULES_PROCESS_TIMEOUT, RULES_RETRY_AFTER))
        ->toBe(['agent.max_turn_seconds' => 'The turn duration plus the model and connector timeouts must stay under the queue process timeout.']);
});

it('refuses a process timeout that is not under the retry_after of the queue', function () {
    expect(AiOperatingParameterRules::violations(new AiOperatingParameters, 1, 1900, 1900))
        ->toBe(['queue' => 'The queue process timeout must stay under the queue retry_after.']);
});

it('refuses a chain whose models, each at the model timeout, do not fit in the turn duration', function () {
    $parameters = new AiOperatingParameters(['agent.max_turn_seconds' => 500]);

    expect(AiOperatingParameterRules::violations($parameters, 5, RULES_PROCESS_TIMEOUT, RULES_RETRY_AFTER))
        ->toBe(['agent.max_turn_seconds' => 'The models of the chain, each at the model timeout, must fit in the turn duration.']);
});

it('accepts a chain that fills the turn duration exactly', function () {
    $parameters = new AiOperatingParameters(['agent.max_turn_seconds' => 600]);

    expect(AiOperatingParameterRules::violations($parameters, 5, RULES_PROCESS_TIMEOUT, RULES_RETRY_AFTER))->toBe([]);
});

it('checks only the sum against retry_after when the queue declares no process timeout', function () {
    $parameters = new AiOperatingParameters(['agent.max_turn_seconds' => 1500, 'timeout_seconds' => 400]);

    expect(AiOperatingParameterRules::violations($parameters, 1, null, RULES_RETRY_AFTER))
        ->toHaveKey('agent.max_turn_seconds');
    expect(AiOperatingParameterRules::violations(new AiOperatingParameters, 1, null, RULES_RETRY_AFTER))->toBe([]);
});

it('skips the queue checks when the queue connection has no retry_after (sync)', function () {
    expect(AiOperatingParameterRules::violations(new AiOperatingParameters, 1, null, null))->toBe([]);
});

it('refuses a preview margin that leaves the preview no life', function () {
    $parameters = new AiOperatingParameters(['agent.preview_ttl_seconds' => 60, 'agent.preview_margin_seconds' => 60]);

    expect(AiOperatingParameterRules::violations($parameters, 1, RULES_PROCESS_TIMEOUT, RULES_RETRY_AFTER))
        ->toBe(['agent.preview_margin_seconds' => 'The preview margin must be shorter than the preview lifetime.']);
});
