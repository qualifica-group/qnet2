<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

use App\Services\AiAssistant\Catalog\ModelInput;
use InvalidArgumentException;

/**
 * A file the model reads: image, document (PDF) or audio. `data` is the content in base64. Sheets and CSV
 * never reach this part: QNET2 turns them into text first.
 */
final readonly class AttachmentPart implements NeutralPart
{
    public function __construct(
        public ModelInput $kind,
        public string $mime,
        public string $name,
        public string $data,
    ) {
        if ($kind === ModelInput::Text) {
            throw new InvalidArgumentException('Text is not an attachment type.');
        }
    }
}
