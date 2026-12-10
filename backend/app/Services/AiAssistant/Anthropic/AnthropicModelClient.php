<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Anthropic;

use App\Enums\AiService;
use App\Services\AiAssistant\Agent\SseLineReader;
use App\Services\AiAssistant\Catalog\ApiKeySource;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Model\AiModelClient;
use App\Services\AiAssistant\Model\ModelCallException;
use App\Services\AiAssistant\Model\ModelFailureKind;
use App\Services\AiAssistant\Model\ModelRequest;
use App\Services\AiAssistant\Model\ModelResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The Messages API of Anthropic in streaming, behind the neutral contract (spec 0456, ADR 0029, 0031).
 * The key comes from `ApiKeySource` at every call. Failures carry only the class of the chain of
 * fallbacks; the log gets the status, the error type and the request id, never the key or a body.
 */
final class AnthropicModelClient implements AiModelClient
{
    public function __construct(
        private readonly ApiKeySource $keys,
        private readonly AnthropicConnection $connection,
        private readonly AnthropicModelCatalog $catalog,
        private readonly AnthropicRequestBuilder $builder = new AnthropicRequestBuilder,
    ) {}

    public function service(): AiService
    {
        return AiService::Anthropic;
    }

    public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse
    {
        $key = $this->keys->keyFor(AiService::Anthropic);
        if (blank($key)) {
            $this->fail(ModelFailureKind::KeyRejected, 'key_missing');
        }

        try {
            $response = $this->connection->request($key)
                ->withOptions(['stream' => true])
                ->timeout($request->timeoutSeconds)
                ->connectTimeout($request->connectTimeoutSeconds)
                ->post($this->connection->url('/v1/messages'), $this->payload($request));

            if (! $response->successful()) {
                $error = (array) $response->json('error');
                $this->fail(
                    AnthropicFailure::kind($response->status(), $error['type'] ?? null, (string) ($error['message'] ?? '')),
                    'http_status',
                    ['status' => $response->status(), 'type' => $error['type'] ?? null, 'request_id' => $response->json('request_id')],
                );
            }

            return (new AnthropicStreamAssembler)->assemble(SseLineReader::events($response->toPsrResponse()->getBody()), $onText);
        } catch (ModelCallException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            // Connection errors and read timeouts in the middle of the stream: the next model may answer.
            $this->fail(ModelFailureKind::Outage, 'transport', ['exception' => $exception::class]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ModelRequest $request): array
    {
        try {
            $model = $this->catalog->find($request->modelId);
            $adaptive = $this->catalog->adaptiveThinking($request->modelId);
        } catch (ModelCatalogUnavailableException $exception) {
            Log::warning('AI Anthropic call without the catalog', ['reason' => 'catalog_unavailable', 'catalog_reason' => $exception->getMessage()]);
            // Without the catalog the capabilities are unknown: no level and no thinking, the model's defaults.
            $model = null;
            $adaptive = false;
        }

        return $this->builder->build($request, $model->reasoningLevels ?? [], $adaptive);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function fail(ModelFailureKind $kind, string $reason, array $context = []): never
    {
        Log::warning('AI Anthropic call failed', ['reason' => $reason, 'kind' => $kind->value] + $context);

        throw new ModelCallException($kind);
    }
}
