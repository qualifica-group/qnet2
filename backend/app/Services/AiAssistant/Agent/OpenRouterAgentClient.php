<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Enums\AiService;
use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterMessageTranslator;
use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterReasoningOptions;
use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterRoutingOptions;
use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterToolTranslator;
use App\Services\AiAssistant\Agent\OpenRouter\OpenRouterUsage;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Model\AiModelClient;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\ModelResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use JsonException;
use Throwable;

/**
 * The OpenRouter adapter of the model call (spec 0433, D-13; spec 0456): streaming chat completion with
 * tool calls. The request is translated by one collaborator per concern (messages, tools, routing,
 * reasoning); the key comes from the key source. HTTP status is not enough on OpenRouter: an error can
 * arrive in the middle of a 200 stream, so every chunk is checked for `error` and `finish_reason`.
 */
final class OpenRouterAgentClient implements AiModelClient
{
    /** Phrases of an error message that say the request does not fit the context: the next model may have a larger one. */
    private const array CONTEXT_TOO_LONG = ['context length', 'context_length', 'too long'];

    public function __construct(
        private readonly ApiKeySource $keys,
        private readonly OpenRouterMessageTranslator $messages,
        private readonly OpenRouterToolTranslator $tools,
        private readonly OpenRouterRoutingOptions $routing,
        private readonly OpenRouterReasoningOptions $reasoning,
    ) {}

    public function service(): AiService
    {
        return AiService::OpenRouter;
    }

    /**
     * @throws ModelCallException
     */
    public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse
    {
        try {
            $response = Http::withHeaders($this->headers())
                ->withOptions(['stream' => true])
                ->withoutRedirecting()
                ->timeout($request->timeoutSeconds)
                ->connectTimeout($request->connectTimeoutSeconds)
                ->acceptJson()
                ->post($this->url(), $this->payload($request));

            if (! $response->successful()) {
                $this->fail($this->kindOf($response->status(), (string) $response->json('error.message')), 'http_status', ['status' => $response->status()]);
            }

            return $this->assemble(SseLineReader::events($response->toPsrResponse()->getBody()), $onText);
        } catch (ModelCallException $exception) {
            throw $exception;
        } catch (ConnectionException) {
            $this->fail(ModelFailureKind::Outage, 'connection');
        } catch (Throwable $exception) {
            // Mid-stream read timeouts surface as plain runtime exceptions of the HTTP stream.
            $this->fail(ModelFailureKind::Outage, 'transport', ['exception' => $exception::class]);
        }
    }

    /**
     * @param  iterable<array{event: ?string, data: string}>  $events
     */
    private function assemble(iterable $events, ?callable $onText): ModelResponse
    {
        $stream = new AgentStream;

        try {
            foreach ($events as $event) {
                $stream->started = true;

                if ($event['data'] === '[DONE]') {
                    break;
                }

                $chunk = $this->decode($event['data']);
                $this->assertNoErrorChunk($chunk, $stream);
                $stream->absorb($chunk, $onText);
            }

            $this->assertFinished($stream);
        } catch (ModelCallException $exception) {
            // The reason was already logged; what matters here is whether the provider may have charged the call.
            throw new ModelCallException($exception->kind, '', $stream->started, OpenRouterUsage::normalize($stream->usage ?? []), $exception->brokenStream);
        } catch (Throwable $exception) {
            // Mid-stream read timeouts surface as plain runtime exceptions of the HTTP stream.
            $this->fail(ModelFailureKind::Outage, 'transport', ['exception' => $exception::class], $stream->started, $stream->usage ?? []);
        }

        return $stream->result();
    }

    /**
     * OpenRouter can fail in the middle of a 200 stream: the usage of the chunk still counts for the cost.
     *
     * @param  array<string, mixed>  $chunk
     */
    private function assertNoErrorChunk(array $chunk, AgentStream $stream): void
    {
        if (isset($chunk['error'])) {
            $stream->usage = is_array($chunk['usage'] ?? null) ? $chunk['usage'] : $stream->usage;
            $code = $chunk['error']['code'] ?? null;
            $kind = is_int($code) ? $this->kindOf($code, (string) ($chunk['error']['message'] ?? '')) : ModelFailureKind::Outage;
            $this->fail($kind, 'stream_error_chunk', ['code' => $code], brokenStream: true);
        }
    }

    private function assertFinished(AgentStream $stream): void
    {
        if ($stream->finish === null || $stream->finish === 'error') {
            $this->fail(ModelFailureKind::Outage, $stream->finish === null ? 'truncated_stream' : 'finish_reason_error', brokenStream: true);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $data): array
    {
        try {
            $decoded = json_decode($data, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->fail(ModelFailureKind::Outage, 'malformed_json', brokenStream: true);
        }

        return is_array($decoded) ? $decoded : [];
    }

    private function url(): string
    {
        return rtrim((string) config('ai-assistant.openrouter.base_url'), '/').'/chat/completions';
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return array_filter([
            'Authorization' => 'Bearer '.$this->keys->keyFor(AiService::OpenRouter),
            'HTTP-Referer' => (string) config('ai-assistant.openrouter.site_url'),
            'X-Title' => (string) config('ai-assistant.openrouter.app_name'),
        ], 'filled');
    }

    /**
     * Tools only when there are some: an empty `tools` array is rejected by some providers.
     * No `parallel_tool_calls`: almost no provider declares it, so with `require_parameters` it would exclude them all;
     * the calls of one round run in order anyway (`AiTurnRunner::runToolCalls`).
     *
     * @return array<string, mixed>
     */
    private function payload(ModelRequest $request): array
    {
        $payload = [
            'model' => $request->modelId,
            'stream' => true,
            'max_tokens' => $request->maxOutputTokens,
            'messages' => $this->messages->translate($request),
            'provider' => $this->routing->provider($request),
        ];

        if ($request->sessionId !== null) {
            $payload['session_id'] = $request->sessionId;
        }

        if (($reasoning = $this->reasoning->reasoning($request)) !== null) {
            $payload['reasoning'] = $reasoning;
        }

        if ($request->tools !== []) {
            $payload['tools'] = $this->tools->translate($request->tools);
        }

        return $payload;
    }

    /**
     * 401 and 403 are a key the service refuses; 408, 429, 5xx, anything unexpected and a context too long
     * (the next model may be larger) are an outage; any other 4xx is a request the service will not accept.
     * The message is only read, never kept.
     */
    private function kindOf(int $status, string $message = ''): ModelFailureKind
    {
        return match (true) {
            in_array($status, [401, 403], true) => ModelFailureKind::KeyRejected,
            $status >= 400 && $status < 500 && Str::contains(strtolower($message), self::CONTEXT_TOO_LONG) => ModelFailureKind::Outage,
            $status >= 400 && $status < 500 && $status !== 408 && $status !== 429 => ModelFailureKind::BadRequest,
            default => ModelFailureKind::Outage,
        };
    }

    /**
     * Logs a sanitized reason (never keys, URLs, bodies or user content) and throws.
     *
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $rawUsage
     *
     * @throws ModelCallException
     */
    private function fail(ModelFailureKind $kind, string $reason, array $context = [], bool $responseStarted = false, array $rawUsage = [], bool $brokenStream = false): never
    {
        Log::warning('AI agent model call failed', ['reason' => $reason] + $context);

        throw new ModelCallException($kind, '', $responseStarted, OpenRouterUsage::normalize($rawUsage), $brokenStream);
    }
}
