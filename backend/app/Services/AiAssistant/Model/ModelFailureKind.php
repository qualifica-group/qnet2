<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

/**
 * How a failed call is told apart (spec 0456, chain of fallbacks).
 * Outage: network error, timeout, 408, 429, 5xx, service unavailable, context too long: the turn moves to
 * the next model. KeyRejected: 401 or 403: the turn ends with a fixed text and the settings page shows it.
 * BadRequest: any other 4xx: no move. A wrong answer is not a failure.
 */
enum ModelFailureKind: string
{
    case Outage = 'outage';
    case KeyRejected = 'key_rejected';
    case BadRequest = 'bad_request';
    /** A direct service with no saved price for the model: nothing was sent, the turn ends. */
    case PriceMissing = 'price_missing';

    public function movesToNextModel(): bool
    {
        return $this === self::Outage;
    }
}
