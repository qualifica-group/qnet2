<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent\OpenRouter;

use App\Services\AiAssistant\Model\NeutralPart;
use App\Services\AiAssistant\Model\TextPart;
use LogicException;

/**
 * The content of a person message for OpenRouter: the text parts joined into one string. Files (image,
 * PDF, audio) are the job of the ticket that lets them reach the model; until then one is refused here,
 * so it can never be silently dropped.
 */
final class OpenRouterContentPartTranslator
{
    /**
     * @param  list<NeutralPart>  $parts  text and attachment parts of one message
     */
    public function content(array $parts): string
    {
        $texts = [];
        foreach ($parts as $part) {
            $part instanceof TextPart || throw new LogicException('The OpenRouter adapter does not send attachments yet.');
            $texts[] = $part->text;
        }

        return implode("\n\n", $texts);
    }
}
