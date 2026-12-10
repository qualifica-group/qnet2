<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\OpenAi;

use App\Enums\AiService;
use App\Services\AiAssistant\Agent\SseLineReader;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Model\AiModelClient;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\ModelResponse;
use App\Services\AiAssistant\Model\ToolDefinition;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;
use Throwable;

/**
 * Streaming call to the OpenAI Responses API (ADR 0031 rule 5; the Chat Completions API does not serve tools
 * on the newest models). Stateless: `store` is off and reasoning items travel back encrypted. The key comes
 * from the saved credential, the base address from the caller (configuration), never from the model or user.
 */
final class OpenAiResponsesClient implements AiModelClient
{
    public const string DEFAULT_BASE_URL = 'https://api.openai.com/v1';

    private const array OUTAGE_STATUSES = [408, 409, 429];

    public function __construct(
        private readonly ApiKeySource $keys,
        #[Config('ai-assistant.openai.base_url')] private readonly string $baseUrl = self::DEFAULT_BASE_URL,
    ) {}

    public function service(): AiService
    {
        return AiService::OpenAi;
    }

    public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse
    {
        // Step 1: the key and the payload (an attachment the API cannot read fails before any request)
        $key = $this->keys->keyFor(AiService::OpenAi);
        if (blank($key)) {
            throw new ModelCallException(ModelFailureKind::KeyRejected, 'key_missing');
        }
        $payload = $this->payload($request);

        // Step 2: the streamed call
        try {
            $response = Http::withToken($key)
                ->withOptions(['stream' => true])
                ->withoutRedirecting()
                ->timeout($request->timeoutSeconds)
                ->connectTimeout($request->connectTimeoutSeconds)
                ->acceptJson()
                ->post(rtrim($this->baseUrl, '/').'/responses', $payload);

            // Step 3: refusals by status, then the events
            $this->assertSuccessful($response);

            return $this->assemble($response, $onText);
        } catch (ModelCallException $exception) {
            throw $exception;
        } catch (ConnectionException) {
            throw $this->fail(ModelFailureKind::Outage, 'connection');
        } catch (Throwable $exception) {
            // Mid-stream read timeouts surface as plain runtime exceptions of the HTTP stream.
            throw $this->fail(ModelFailureKind::Outage, 'transport', ['exception' => $exception::class]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ModelRequest $request): array
    {
        $payload = [
            'model' => $request->modelId,
            'instructions' => $request->system,
            'input' => OpenAiInputBuilder::build($request->messages),
            'stream' => true,
            'store' => false,
            'max_output_tokens' => $request->maxOutputTokens,
        ];

        if ($request->tools !== []) {
            $payload['tools'] = array_map(fn (ToolDefinition $tool): array => [
                'type' => 'function',
                'name' => $tool->name,
                'description' => $tool->description,
                'parameters' => $tool->parameters,
                'strict' => false,
            ], $request->tools);
            // One tool call per round: the connector runs one execution per user at a time.
            $payload['parallel_tool_calls'] = false;
        }

        if (filled($request->reasoningEffort)) {
            $payload['reasoning'] = ['effort' => $request->reasoningEffort];
            $payload['include'] = ['reasoning.encrypted_content'];
        }

        return $payload;
    }

    private function assertSuccessful(Response $response): void
    {
        $status = $response->status();
        if ($response->successful()) {
            return;
        }

        $code = $response->json('error.code');
        $kind = match (true) {
            $status === 401 || $status === 403 => ModelFailureKind::KeyRejected,
            $status >= 500 || in_array($status, self::OUTAGE_STATUSES, true) || $code === 'context_length_exceeded' => ModelFailureKind::Outage,
            default => ModelFailureKind::BadRequest,
        };

        throw $this->fail($kind, 'http_status', ['status' => $status]);
    }

    private function assemble(Response $response, ?callable $onText): ModelResponse
    {
        $stream = new OpenAiResponseStream;

        try {
            foreach (SseLineReader::events($response->toPsrResponse()->getBody()) as $event) {
                if ($event['data'] === '[DONE]') {
                    break;
                }
                $stream->absorb($this->decode($event['data']), $onText);
            }

            return $stream->result();
        } catch (ModelCallException $exception) {
            // The response began: the usage declared up to here may be charged. A stream cut short is broken.
            throw new ModelCallException($exception->kind, $exception->getMessage(), $stream->started, $stream->usage(), $stream->started);
        } catch (Throwable $exception) {
            // Read timeouts and cut connections in the middle of the stream.
            throw new ModelCallException(ModelFailureKind::Outage, 'transport', $stream->started, $stream->usage(), $stream->started);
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
            throw $this->fail(ModelFailureKind::Outage, 'malformed_json');
        }

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Logs a sanitized reason (never keys, bodies or user content) and returns the exception to throw.
     *
     * @param  array<string, mixed>  $context
     */
    private function fail(ModelFailureKind $kind, string $reason, array $context = []): ModelCallException
    {
        Log::warning('OpenAI model call failed', ['reason' => $reason, 'kind' => $kind->value] + $context);

        return new ModelCallException($kind, $reason);
    }
}
