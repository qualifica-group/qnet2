<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

use RuntimeException;

/**
 * The reserve list was refused; nothing was saved.
 */
final class InvalidFallbackChainException extends RuntimeException
{
    /**
     * @param  non-empty-list<FallbackRejection>  $rejections
     */
    public function __construct(public readonly array $rejections)
    {
        parent::__construct($rejections[0]->message);
    }
}
