<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * A spend limit leaves no room for the call: the turn closes with `limit_reached`. It says which limit
 * and when it resets; the text shown to the person is the one of the turn error code.
 */
final class AiSpendLimitReached extends RuntimeException
{
    public const string SCOPE_PERSON = 'person';

    public const string SCOPE_FUNCTION = 'function';

    public const string SCOPE_TOTAL = 'total';

    public readonly string $scope;

    public readonly CarbonImmutable $resetsAt;

    public readonly ?string $functionName;

    public readonly bool $zero;

    public function __construct(AiSpendLimitHit $hit)
    {
        parent::__construct('Spend limit reached: '.$hit->scope);
        $this->scope = $hit->scope;
        $this->resetsAt = $hit->resetsAt;
        $this->functionName = $hit->functionName;
        $this->zero = $hit->zero;
    }
}
