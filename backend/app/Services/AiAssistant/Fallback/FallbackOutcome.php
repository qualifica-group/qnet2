<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

use App\Services\AiAssistant\Model\ModelFailureKind;

/**
 * How one attempt of the chain ended; the value is what the costs ledger stores.
 */
enum FallbackOutcome: string
{
    case Answered = 'answered';
    case Outage = 'outage';
    case KeyRejected = 'key_rejected';
    case BadRequest = 'bad_request';
    case PriceMissing = 'price_missing';

    public static function fromFailure(ModelFailureKind $kind): self
    {
        return self::from($kind->value);
    }
}
