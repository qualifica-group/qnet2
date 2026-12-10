<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

/**
 * Who a message of the neutral history is from. Tool results belong to the user side: each adapter
 * puts them where its service wants them.
 */
enum NeutralRole: string
{
    case User = 'user';
    case Assistant = 'assistant';
}
