<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

/**
 * The two switches of the assistant surfaces: the floating window and the page (spec 0456).
 */
final readonly class AiSurfaces
{
    public function __construct(
        public bool $floatingEnabled = false,
        public bool $pageEnabled = false,
    ) {}
}
