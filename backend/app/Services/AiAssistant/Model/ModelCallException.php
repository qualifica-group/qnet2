<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

use RuntimeException;

/**
 * A model call failed. Carries the kind and a fixed code, never the key, the headers or the body.
 */
final class ModelCallException extends RuntimeException
{
    public function __construct(public readonly ModelFailureKind $kind, string $message = '')
    {
        parent::__construct($message !== '' ? $message : $kind->value);
    }
}
