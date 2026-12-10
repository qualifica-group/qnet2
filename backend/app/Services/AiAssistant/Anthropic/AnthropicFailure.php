<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Anthropic;

use App\Services\AiAssistant\Model\ModelFailureKind;

/**
 * Which class of the chain of fallbacks an Anthropic error belongs to (spec 0456, ADR 0031): from the error
 * `type` of the body or the stream event, with the HTTP status as the fallback. Only the type and the
 * status are read; the message is looked at for one phrase and never kept.
 */
final class AnthropicFailure
{
    public static function kind(int $status, ?string $type, string $message = ''): ModelFailureKind
    {
        return match (true) {
            in_array($type, ['authentication_error', 'permission_error'], true), in_array($status, [401, 403], true) => ModelFailureKind::KeyRejected,
            $type === 'request_too_large', $status === 413 => ModelFailureKind::Outage,
            // The next model may have a larger context. Phrase not verified at the source (ticket 15, comments).
            $type === 'invalid_request_error' && str_contains(strtolower($message), 'too long') => ModelFailureKind::Outage,
            in_array($type, ['invalid_request_error', 'not_found_error', 'billing_error'], true) => ModelFailureKind::BadRequest,
            $status >= 400 && $status < 500 && ! in_array($status, [408, 429], true) => ModelFailureKind::BadRequest,
            default => ModelFailureKind::Outage,
        };
    }
}
