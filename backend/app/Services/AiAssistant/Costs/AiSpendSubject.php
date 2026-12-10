<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Enums\AiSpendSubjectKind;

/**
 * What a spend is measured on (spec 0458): the whole company, one business function or one person.
 */
final class AiSpendSubject
{
    private function __construct(public readonly AiSpendSubjectKind $kind, public readonly ?int $id) {}

    public static function company(): self
    {
        return new self(AiSpendSubjectKind::Company, null);
    }

    public static function businessFunction(int $id): self
    {
        return new self(AiSpendSubjectKind::BusinessFunction, $id);
    }

    public static function person(int $userId): self
    {
        return new self(AiSpendSubjectKind::Person, $userId);
    }
}
