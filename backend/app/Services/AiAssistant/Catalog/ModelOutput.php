<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

/**
 * An output type a model produces. The assistant uses only the text: the others are shown in the catalog
 * so the administrator knows what else the model can generate.
 */
enum ModelOutput: string
{
    case Text = 'text';
    case Image = 'image';
    case Audio = 'audio';
}
