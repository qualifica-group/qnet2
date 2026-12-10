<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

use RuntimeException;

/**
 * A model call failed. Carries the kind and a fixed code, never the key, the headers or the body.
 * `responseStarted` tells that part of the response had already arrived, so the service may have charged
 * the call: `usage` is what it declared up to then. `brokenStream` is a response that began and then was
 * cut, malformed or closed by an error, as opposed to a call that never got an answer.
 */
final class ModelCallException extends RuntimeException
{
    public function __construct(
        public readonly ModelFailureKind $kind,
        string $message = '',
        public readonly bool $responseStarted = false,
        public readonly NormalizedTokenUsage $usage = new NormalizedTokenUsage,
        public readonly bool $brokenStream = false,
    ) {
        parent::__construct($message !== '' ? $message : $kind->value);
    }
}
