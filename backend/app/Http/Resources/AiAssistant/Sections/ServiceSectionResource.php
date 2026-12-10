<?php

declare(strict_types=1);

namespace App\Http\Resources\AiAssistant\Sections;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Service section: the active service, what is known about each key (presence, last four characters, date
 * and author; never the key), the error of the active key and the prices of the direct services.
 */
class ServiceSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'service' => $this['service'],
            'credentials' => $this['credentials'],
            'key_error' => $this['key_error'],
            'direct_prices' => $this['direct_prices'],
        ];
    }
}
