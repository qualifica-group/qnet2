<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

/**
 * One limit that applies to a turn (spec 0458): the subject it is measured on, its amount (null: none) and, for a function, the name.
 */
final readonly class AiApplicableLimit
{
    public function __construct(
        public string $scope,
        public AiSpendSubject $subject,
        public ?string $amount,
        public ?string $functionName = null,
    ) {}
}
