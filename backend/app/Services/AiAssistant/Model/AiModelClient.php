<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Model;

use App\Enums\AiService;

/**
 * The call to the model, the same for the three services (spec 0456, ADR 0029): each adapter translates
 * the neutral request to its API, streams, and returns the assembled answer with normalised usage.
 * The turn does not know which service it talks to.
 */
interface AiModelClient
{
    public function service(): AiService;

    /**
     * @param  (callable(string): void)|null  $onText  receives each text fragment as it streams
     *
     * @throws ModelCallException
     */
    public function complete(ModelRequest $request, ?callable $onText = null): ModelResponse;
}
