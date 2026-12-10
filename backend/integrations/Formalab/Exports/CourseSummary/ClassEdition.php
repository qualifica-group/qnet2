<?php

declare(strict_types=1);

namespace Integrations\Formalab\Exports\CourseSummary;

/**
 * The "Edizione" of a Formalab class code (spec 0456 D-4, legacy rule): the
 * code up to its "_ED n" marker included, e.g. "1753_1_ED 1_OPERATORE..." ->
 * "1753_1_ED 1", "11351_3_ED_3_X" -> "11351_3_ED_3". Without the marker, the
 * whole code.
 */
final class ClassEdition
{
    private const string EDITION_PATTERN = '/^(.*?_ED[\s_]?\d+)/i';

    public static function fromCode(string $code): string
    {
        return preg_match(self::EDITION_PATTERN, $code, $matches) === 1 ? $matches[1] : $code;
    }
}
