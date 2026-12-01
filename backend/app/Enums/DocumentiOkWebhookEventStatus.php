<?php

namespace App\Enums;

/**
 * Processing state of an inbound DocumentiOk webhook event (spec 0428, D-6).
 */
enum DocumentiOkWebhookEventStatus: string
{
    case Received = 'received';
    case Processed = 'processed';
    case Ignored = 'ignored';
}
