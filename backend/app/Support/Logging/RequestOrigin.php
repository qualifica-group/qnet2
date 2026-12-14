<?php

declare(strict_types=1);

namespace App\Support\Logging;

use App\Models\McpLink;
use Illuminate\Http\Request;

/**
 * Where a request came from, for the backend error log and its Teams alert.
 *
 * The IP is the caller as seen by QNET: a person's browser for the app, the
 * connector's server for a call made through an MCP link (the AI client calls
 * the connector, not QNET). The link and its client name the AI tool that
 * acted for the user, so an error raised by ChatGPT is not read as the user's
 * own click.
 */
final class RequestOrigin
{
    /**
     * @return array{ip: string|null, mcp_link_id: int|null, mcp_client: string|null}
     */
    public static function of(Request $request): array
    {
        $linkId = $request->attributes->get(McpLink::REQUEST_ATTRIBUTE);

        return [
            'ip' => $request->ip(),
            'mcp_link_id' => $linkId,
            // One read by primary key, only on the error path and only for a link request.
            'mcp_client' => $linkId === null ? null : McpLink::query()->whereKey($linkId)->value('mcp_client'),
        ];
    }

    /**
     * The same origin as labelled facts of the Teams alert; the MCP line only for a link request.
     *
     * @param  array{ip: string|null, mcp_link_id: int|null, mcp_client: string|null}  $origin
     * @return array<string, string>
     */
    public static function facts(array $origin): array
    {
        $facts = ['IP' => $origin['ip'] ?? 'unknown'];

        if ($origin['mcp_link_id'] !== null) {
            $facts['MCP link'] = "{$origin['mcp_link_id']} ({$origin['mcp_client']})";
        }

        return $facts;
    }
}
