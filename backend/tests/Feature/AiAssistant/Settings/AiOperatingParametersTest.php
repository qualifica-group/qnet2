<?php

use App\Services\AiAssistant\Settings\AiOperatingParameterCatalog;
use App\Services\AiAssistant\Settings\AiOperatingParameters;

// Defaults equal to today's behaviour: the values written in config/ai-assistant.php before this change.
it('gives every parameter the value it has today when nothing is saved', function () {
    $values = (new AiOperatingParameters)->all();

    expect($values['agent.max_model_calls'])->toBe(8)
        ->and($values['agent.max_tool_calls'])->toBe(12)
        ->and($values['agent.max_turn_seconds'])->toBe(600)
        ->and($values['agent.max_output_tokens'])->toBe(4096)
        ->and($values['timeout_seconds'])->toBe(120)
        ->and($values['connector.timeout_seconds'])->toBe(90)
        ->and($values['memory.bytes_per_token'])->toBe(2.0)
        ->and($values['max_files'])->toBe(4)
        ->and($values['costs.report_max_days'])->toBe(366);
});

it('declares every parameter with a default inside its own range', function () {
    foreach (AiOperatingParameterCatalog::definitions() as $definition) {
        expect($definition->accepts($definition->default()))->toBeTrue("{$definition->name} default is out of range");
    }
});

it('uses the saved value over the default and lists only the saved ones as overrides', function () {
    $parameters = new AiOperatingParameters(['agent.max_model_calls' => 5]);

    expect($parameters->get('agent.max_model_calls'))->toBe(5)
        ->and($parameters->get('agent.max_tool_calls'))->toBe(12)
        ->and($parameters->overrides())->toBe(['agent.max_model_calls' => 5]);
});

it('rejects a value that does not fit its definition', function (string $name, mixed $value) {
    new AiOperatingParameters([$name => $value]);
})->with([
    'unknown name' => ['agent.nope', 1],
    'below minimum' => ['agent.max_model_calls', 0],
    'above maximum' => ['agent.max_model_calls', 51],
    'text' => ['agent.max_model_calls', '5'],
    'float for an integer' => ['agent.max_model_calls', 5.5],
])->throws(InvalidArgumentException::class);

it('takes an integer for a decimal parameter', function () {
    expect((new AiOperatingParameters(['memory.bytes_per_token' => 3]))->get('memory.bytes_per_token'))->toBe(3);
});

it('exposes the definition as the form needs it', function () {
    expect(AiOperatingParameterCatalog::find('agent.max_turn_seconds')->toArray())->toBe([
        'name' => 'agent.max_turn_seconds', 'type' => 'int', 'default' => 600, 'min' => 30, 'max' => 1500, 'unit' => 'seconds', 'group' => 'turn',
    ]);
});
