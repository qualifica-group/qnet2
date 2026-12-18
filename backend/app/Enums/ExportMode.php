<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How an export run was generated (spec 0465, D-2): inside the request (small file, downloaded at once) or on the
 * exports queue (large file, announced by a notification when it is ready).
 */
enum ExportMode: string
{
    case Sync = 'sync';
    case Async = 'async';
}
