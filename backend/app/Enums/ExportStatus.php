<?php

namespace App\Enums;

/**
 * Lifecycle of an export run (spec 0014, 0465): single-phase, no
 * validation/confirm step (unlike ImportStatus). `failed` is reachable from
 * `processing` on any unhandled generation error, so a run never stays stuck
 * mid-flight; `expired` is a completed run whose file the retention removed.
 */
enum ExportStatus: string
{
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';
    case Expired = 'expired';
}
