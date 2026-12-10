<?php

declare(strict_types=1);

namespace App\Jobs\AiAssistant;

use App\Enums\AiTurnErrorCode;
use App\Services\AiAssistant\Agent\AiTurnRunner;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Runs one agent turn on the `ai-assistant` queue (spec 0433, D-8): one attempt, because a
 * repeated turn would double costs and previews. The job timeout is the queue process timeout of the
 * configuration, which the longest turn (see `timeoutSeconds()`) must stay under; it stays under the
 * `retry_after` of the queue connection (the "Avanzate" section refuses any combination that breaks this).
 */
final class RunAiTurn implements ShouldQueue
{
    use Queueable;

    public const string QUEUE = 'ai-assistant';

    public int $tries = 1;

    public bool $failOnTimeout = true;

    public function __construct(public readonly int $turnId)
    {
        $this->onQueue(self::QUEUE);
        $this->afterCommit();
        $this->timeout = (int) config('ai-assistant.queue.process_timeout_seconds');
    }

    /**
     * The longest a turn can last, from the saved parameters: turn duration cap plus the longest single
     * call that can overrun it (model, then connector).
     */
    public static function timeoutSeconds(): int
    {
        $parameters = app(AiOperatingParametersService::class)->current();

        return (int) $parameters->get('agent.max_turn_seconds')
            + (int) $parameters->get('timeout_seconds')
            + (int) $parameters->get('connector.timeout_seconds');
    }

    public function handle(AiTurnRunner $runner): void
    {
        $runner->run($this->turnId);
    }

    /**
     * The worker was killed or timed out: the runner never throws, so this is a crash.
     */
    public function failed(?Throwable $exception): void
    {
        app(AiTurnRunner::class)->fail($this->turnId, AiTurnErrorCode::Internal);
    }
}
