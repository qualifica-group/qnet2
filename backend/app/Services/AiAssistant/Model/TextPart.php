<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

final readonly class TextPart implements NeutralPart
{
    public function __construct(public string $text) {}
}
