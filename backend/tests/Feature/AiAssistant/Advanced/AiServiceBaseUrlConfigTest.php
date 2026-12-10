<?php

use App\Services\AiAssistant\Anthropic\AnthropicConnection;
use App\Services\AiAssistant\OpenAi\OpenAiResponsesClient;

// Ticket 08: the base addresses of the direct services are infrastructure, in the configuration.

function aisvc_config_with_env(array $values): array
{
    $saved = [];
    foreach ($values as $name => $value) {
        $saved[$name] = getenv($name);
        unset($_ENV[$name], $_SERVER[$name]);
        putenv($value === null ? $name : "{$name}={$value}");
    }

    try {
        return require config_path('ai-assistant.php');
    } finally {
        foreach ($saved as $name => $previous) {
            putenv($previous === false ? $name : "{$name}={$previous}");
        }
    }
}

it('defaults the base addresses to the constants of the clients, also when the variable is empty', function (?string $value) {
    $config = aisvc_config_with_env(['AI_ASSISTANT_ANTHROPIC_BASE_URL' => $value, 'AI_ASSISTANT_OPENAI_BASE_URL' => $value]);

    expect($config['anthropic']['base_url'])->toBe('https://api.anthropic.com')
        ->and($config['openai']['base_url'])->toBe('https://api.openai.com/v1');
})->with([null, '']);

it('takes the base addresses from the variables', function () {
    $config = aisvc_config_with_env(['AI_ASSISTANT_ANTHROPIC_BASE_URL' => 'https://proxy.test/a', 'AI_ASSISTANT_OPENAI_BASE_URL' => 'https://proxy.test/o']);

    expect($config['anthropic']['base_url'])->toBe('https://proxy.test/a')
        ->and($config['openai']['base_url'])->toBe('https://proxy.test/o');
});

it('keeps the default addresses in the configuration only, not in the service classes', function () {
    expect((new ReflectionClass(AnthropicConnection::class))->hasConstant('DEFAULT_BASE_URL'))->toBeFalse()
        ->and((new ReflectionClass(OpenAiResponsesClient::class))->hasConstant('DEFAULT_BASE_URL'))->toBeFalse()
        ->and(file_get_contents(config_path('ai-assistant.php')))->not->toContain('use App\\Services');
});
