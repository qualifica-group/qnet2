<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use RuntimeException;

/**
 * A spend limit leaves no room for the call: the turn closes with `limit_reached`. `hit` says which limit
 * and when it resets; the text shown to the person is the one of the turn error code.
 */
final class AiSpendLimitReached extends RuntimeException
{
    public const string SCOPE_PERSON = 'person';

    public const string SCOPE_FUNCTION = 'function';

    public const string SCOPE_TOTAL = 'total';

    public function __construct(public readonly AiSpendLimitHit $hit)
    {
        parent::__construct('Spend limit reached: '.$hit->scope);
    }
}
