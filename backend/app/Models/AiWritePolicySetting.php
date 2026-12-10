<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use App\Services\AiAssistant\Settings\AiWritePolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Single-row write policy of the assistant (spec 0456): what QNET2 sends to the connector in the
 * `x-assistant-write-policy` header. The connector applies the minimum with its own ceilings.
 */
#[Fillable([
    'threshold_create', 'threshold_modify', 'threshold_delete',
    'hour_limit_create', 'hour_limit_modify', 'hour_limit_delete',
    'day_limit_create', 'day_limit_modify', 'day_limit_delete',
    'window_ms', 'max_group',
])]
class AiWritePolicySetting extends Model
{
    use LogsModelActivity;

    public function toPolicy(): AiWritePolicy
    {
        $perClass = fn (string $prefix): array => [
            'create' => (int) $this->{$prefix.'_create'},
            'modify' => (int) $this->{$prefix.'_modify'},
            'delete' => (int) $this->{$prefix.'_delete'},
        ];

        return new AiWritePolicy(
            threshold: $perClass('threshold'),
            windowMs: (int) $this->window_ms,
            maxGroup: (int) $this->max_group,
            hourLimit: $perClass('hour_limit'),
            dayLimit: $perClass('day_limit'),
        );
    }
}
