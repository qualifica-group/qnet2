<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\RoutingSectionRequest;
use App\Http\Resources\AiAssistant\Sections\RoutingSectionResource;

/** Routing on the OpenRouter data-collection criteria. */
class RoutingSettingsSection extends RowSettingsSection
{
    public function key(): string
    {
        return 'routing';
    }

    public function requestClass(): string
    {
        return RoutingSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return RoutingSectionResource::class;
    }

    protected function columns(array $validated): array
    {
        $columns = [];
        foreach ($validated as $key => $value) {
            $columns['routing_'.$key] = $value;
        }

        return $columns;
    }
}
