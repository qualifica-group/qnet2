<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes the Migrazioni API when MIGRATIONS_ENABLED is off (config/migrations.php):
 * the page does not exist for the installation, so 404 (project envelope) rather
 * than 403, like the chat switch (EnsureWorkOrderChatEnabled).
 */
class EnsureMigrationsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('migrations.enabled')) {
            return response()->json([
                'success' => false,
                'message' => __('Resource not found.'),
            ], Response::HTTP_NOT_FOUND);
        }

        return $next($request);
    }
}
