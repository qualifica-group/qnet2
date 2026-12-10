<?php

namespace App\Http\Middleware;

use App\Services\AiAssistant\Settings\AiSurfacesService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes the AI assistant API when neither surface (floating chat, page) is
 * switched on, on the settings page or by the configuration it falls back to
 * (spec 0347, D-16; spec 0456): the feature does not exist for the installation,
 * so 404 (project envelope) rather than 403.
 */
class EnsureAiAssistantEnabled
{
    public function __construct(private readonly AiSurfacesService $surfaces) {}

    public function handle(Request $request, Closure $next): Response
    {
        $surfaces = $this->surfaces->current();

        if (! $surfaces->floatingEnabled && ! $surfaces->pageEnabled) {
            return response()->json([
                'success' => false,
                'message' => __('Resource not found.'),
            ], Response::HTTP_NOT_FOUND);
        }

        return $next($request);
    }
}
