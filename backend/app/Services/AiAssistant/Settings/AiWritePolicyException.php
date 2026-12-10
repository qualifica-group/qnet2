<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use RuntimeException;

/**
 * A write policy QNET2 does not save. The page shows a fixed text chosen by `reason`, never `getMessage()`:
 * `invalid` is a malformed object or a value out of its interval, `above_ceiling` a value above a
 * ceiling of the connector (`fields` lists the paths, e.g. `soglia.creazione`).
 */
final class AiWritePolicyException extends RuntimeException
{
    public const string INVALID = 'invalid';

    public const string ABOVE_CEILING = 'above_ceiling';

    /**
     * @param  list<string>  $fields
     */
    private function __construct(public readonly string $reason, public readonly array $fields = [])
    {
        parent::__construct($reason);
    }

    public static function invalid(): self
    {
        return new self(self::INVALID);
    }

    /**
     * @param  list<string>  $fields
     */
    public static function aboveCeiling(array $fields): self
    {
        return new self(self::ABOVE_CEILING, $fields);
    }
}
