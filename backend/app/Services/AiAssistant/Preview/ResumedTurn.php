<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Preview;

use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;

/**
 * What a turn that waited for a confirmation takes up again: the settings it started with, the system
 * text it sent, and the history up to and including the outcome of the write.
 */
final readonly class ResumedTurn
{
    /**
     * @param  list<NeutralMessage>  $messages
     */
    public function __construct(
        public AiEffectiveSettings $settings,
        public string $system,
        public array $messages,
    ) {}
}
