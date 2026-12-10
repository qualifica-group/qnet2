<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

/**
 * An input type a model accepts (spec 0456). Spreadsheets and CSV are converted to text by QNET2, so
 * they need no entry: the other three are the attachment types a model may or may not read.
 */
enum ModelInput: string
{
    case Text = 'text';
    case Document = 'document';
    case Image = 'image';
    case Audio = 'audio';
}
