<?php

use App\Services\AiAssistant\Anthropic\AnthropicConnection;
use App\Services\AiAssistant\OpenAi\OpenAiResponsesClient;

// Types the drivers can forward; AI_ASSISTANT_ACCEPTED_MIMES can only narrow this list (a local
// model may read images but not PDFs), never widen it.
$supportedMimes = ['application/pdf', 'image/png', 'image/jpeg', 'image/webp'];

return [

    /*
    |--------------------------------------------------------------------------
    | Surfaces (spec 0347, D-16)
    |--------------------------------------------------------------------------
    |
    | The floating chat and the /ai-assistant page are switched on separately
    | on the settings page ("Avanzate"); these are the values until it saves them, both OFF. With both off every /api/ai-assistant
    | endpoint except /config answers 404; with the page off its menu item is
    | hidden. The `ai-assistant.use` permission is still required on top.
    |
    */

    'floating_enabled' => false,
    'page_enabled' => false,

    /*
    |--------------------------------------------------------------------------
    | OpenRouter (spec 0433, D-13)
    |--------------------------------------------------------------------------
    |
    | The only model provider of the assistant (the drivers for OpenAI and
    | Anthropic of spec 0347 are gone). site_url / app_name are the optional
    | attribution headers (HTTP-Referer / X-Title). The key lives only in .env,
    | never in responses or logs. Model and routing: see `agent` below.
    |
    */

    'openrouter' => [
        'base_url' => env('AI_ASSISTANT_OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'api_key' => env('AI_ASSISTANT_OPENROUTER_API_KEY'),
        'site_url' => env('AI_ASSISTANT_OPENROUTER_SITE_URL') ?: env('FRONTEND_URL'),
        'app_name' => env('AI_ASSISTANT_OPENROUTER_APP_NAME') ?: env('APP_NAME'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Direct services (spec 0456)
    |--------------------------------------------------------------------------
    |
    | Base address of the Anthropic and OpenAI APIs: infrastructure (a proxy, a local compatible
    | server), not a page setting. The keys are the ones saved on the settings page.
    |
    */

    'anthropic' => [
        'base_url' => env('AI_ASSISTANT_ANTHROPIC_BASE_URL') ?: AnthropicConnection::DEFAULT_BASE_URL,
    ],

    'openai' => [
        'base_url' => env('AI_ASSISTANT_OPENAI_BASE_URL') ?: OpenAiResponsesClient::DEFAULT_BASE_URL,
    ],

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    */

    // Read and connect timeouts of every call to the model.
    'timeout_seconds' => 120,
    'connect_timeout_seconds' => 10,

    'max_message_chars' => 8000,
    'guide_max_chars' => 40000,
    'max_mentions' => 5,

    'max_files' => 4,
    'max_file_size_kb' => 10240,
    'accepted_mimes' => array_values(array_intersect(
        $supportedMimes,
        array_map('trim', explode(',', (string) (env('AI_ASSISTANT_ACCEPTED_MIMES') ?: implode(',', $supportedMimes)))),
    )),

    'retention_days' => 30,

    // Memory of the conversation (spec 0433, D-5). The old part is summarised when the request passes
    // `summary_threshold_percent` of the model's context window; the last `keep_recent_turns` turns
    // always stay whole; after `max_summaries` summaries a new conversation is proposed.
    // `bytes_per_token` is the prudent divisor of the token estimate (2.0 overestimates on purpose).
    'memory' => [
        'summary_threshold_percent' => 70,
        'keep_recent_turns' => 2,
        'max_summaries' => 3,
        'summary_max_words' => 300,
        'bytes_per_token' => 2.0,
        // Window used when OpenRouter does not list the model or the list is unreachable: small on purpose.
        'fallback_context_tokens' => 32000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue process (infrastructure)
    |--------------------------------------------------------------------------
    |
    | Seconds the queue process of a turn lives before it is killed. The longest turn (turn duration
    | plus the model and connector timeouts, all set on the settings page) must stay under it, and it
    | must stay under the `retry_after` of the queue connection. Not a page setting: it is the worker's.
    |
    */

    'queue' => [
        'process_timeout_seconds' => (int) env('AI_ASSISTANT_QUEUE_PROCESS_TIMEOUT', 900),
    ],

    /*
    |--------------------------------------------------------------------------
    | Agent turn (spec 0433)
    |--------------------------------------------------------------------------
    |
    | The turn runs in a queued job on the `ai-assistant` queue, one attempt.
    | Model, routing and additional instructions come from the settings row
    | (`settings` below, AiAssistantSettingsService::effective()). The OpenRouter
    | key and base URL are the ones of the `openrouter` section above. The job
    | job runs under `queue.process_timeout_seconds` (above); the longest turn must fit under it.
    |
    */

    'agent' => [
        // Caps per turn: a cap reached closes the turn with a fixed text.
        'max_model_calls' => 8,
        'max_tool_calls' => 12,
        'max_turn_seconds' => 600,
        'max_output_tokens' => 4096,

        // `reasoning.max_tokens` for a model that reasons; the call always sends less than `max_output_tokens`.
        'reasoning_max_tokens' => (int) env('AI_ASSISTANT_AGENT_REASONING_MAX_TOKENS', 2048),

        // Turns not yet final one person may have at once, over all their conversations: one more is refused with 409.
        'max_active_turns_per_user' => 3,

        // A turn left queued or running longer than the longest job plus this margin is closed as failed.
        'stale_margin_seconds' => 120,

        // Life of a write preview: the one of the connector (10 minutes) minus a margin, so QNET2 always
        // expires first (the stricter side) and the delayed job of the expiry fires at that instant.
        'preview_ttl_seconds' => 600,
        'preview_margin_seconds' => 5,

        // How often the browser reads the turn state, reported by GET /config.
        'poll_interval_ms' => 1500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Connector entry of the assistant (spec 0433, internal_contract)
    |--------------------------------------------------------------------------
    |
    | Service-to-service MCP entry of the connector. `url` is where QNET2 reaches
    | it (127.0.0.1 in production); `host` is the public host the connector
    | accepts in the Host header. The secret is shared with the connector and
    | never written to logs, responses or the activity log.
    |
    */

    'connector' => [
        'url' => env('AI_ASSISTANT_CONNECTOR_URL', 'http://127.0.0.1:3000'),
        'host' => env('AI_ASSISTANT_CONNECTOR_HOST'),
        'secret' => env('AI_ASSISTANT_CONNECTOR_SECRET'),
        'protocol_version' => '2025-06-18',
        'timeout_seconds' => 90,
        'connect_timeout_seconds' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Super-admin settings (spec 0433)
    |--------------------------------------------------------------------------
    |
    | Initial values of the single settings row (model, routing) and the limits
    | of the settings page. The OpenRouter key stays in .env above.
    |
    */

    'settings' => [
        'default_model' => env('AI_ASSISTANT_DEFAULT_MODEL', 'deepseek/deepseek-v4-flash-0731'),
        'default_routing' => [
            'zdr' => true,
            'data_collection' => 'deny',
            'require_parameters' => true,
            'sort' => 'throughput',
        ],
        // Monthly caps in dollars the settings row is created with (company total, each person); the
        // super-admin changes them on the settings page. Empty: no cap.
        'default_spend_cap_total_usd' => env('AI_ASSISTANT_DEFAULT_SPEND_CAP_TOTAL_USD', 20) === '' ? null : env('AI_ASSISTANT_DEFAULT_SPEND_CAP_TOTAL_USD', 20),
        'default_spend_cap_person_usd' => env('AI_ASSISTANT_DEFAULT_SPEND_CAP_PERSON_USD', 5) === '' ? null : env('AI_ASSISTANT_DEFAULT_SPEND_CAP_PERSON_USD', 5),
        'instructions_max_chars' => 8000,
        'models_cache_seconds' => 300,
        'catalog_timeout_seconds' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Costs and spending caps (spec 0433, D-7)
    |--------------------------------------------------------------------------
    |
    | input_margin_tokens: fixed allowance for the tokens of the chat format, added to the UTF-8
    | bytes of the request when the cost of a call is reserved (a token is never shorter than one
    | byte). reservation_ttl_minutes: an open reservation older than this is closed at its reserved amount as a cost row, so a crashed
    | worker cannot hold the cap forever. report_max_days: longest period the costs page may ask for.
    |
    */

    'costs' => [
        'input_margin_tokens' => 1000,
        'reservation_ttl_minutes' => 30,
        'report_max_days' => 366,
    ],

];
