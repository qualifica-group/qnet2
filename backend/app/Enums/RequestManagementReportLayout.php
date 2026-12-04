<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The shape of the request-management report file (user request 2026-12-04):
 * `Category` is the original one (a block of rows per category, spec 0106),
 * `Person` mirrors the statistics page's "Per persona" view — ONE row per
 * operator and one column per category x indicator. Frozen in
 * `ExportRun.state` only when it is `Person`: a run without the key is the
 * original layout, the very shape every earlier run already has.
 */
enum RequestManagementReportLayout: string
{
    case Category = 'category';
    case Person = 'person';
}
