<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What a spend is measured on (spec 0458): the whole company, one business function or one person.
 */
enum AiSpendSubjectKind: string
{
    case Company = 'company';
    case BusinessFunction = 'function';
    case Person = 'person';
}
