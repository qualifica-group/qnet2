<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

/**
 * What a spend is measured on (spec 0458): the whole company, one business function or one person.
 */
final class AiSpendSubject
{
    public const string COMPANY = 'company';

    public const string BUSINESS_FUNCTION = 'function';

    public const string PERSON = 'person';

    private function __construct(public readonly string $kind, public readonly ?int $id) {}

    public static function company(): self
    {
        return new self(self::COMPANY, null);
    }

    public static function businessFunction(int $id): self
    {
        return new self(self::BUSINESS_FUNCTION, $id);
    }

    public static function person(int $userId): self
    {
        return new self(self::PERSON, $userId);
    }
}
