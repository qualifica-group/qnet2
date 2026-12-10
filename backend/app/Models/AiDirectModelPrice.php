<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiService;
use App\Models\Concerns\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The prices of one model of Anthropic or OpenAI, in dollars per million tokens (spec 0456). Cost of a
 * call on a direct service = tokens times these prices.
 */
#[Fillable([
    'service', 'model_id', 'input_usd_per_million', 'output_usd_per_million',
    'cache_read_usd_per_million', 'cache_write_usd_per_million', 'reasoning_usd_per_million',
])]
class AiDirectModelPrice extends Model
{
    use LogsModelActivity;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'service' => AiService::class,
            'input_usd_per_million' => 'decimal:6',
            'output_usd_per_million' => 'decimal:6',
            'cache_read_usd_per_million' => 'decimal:6',
            'cache_write_usd_per_million' => 'decimal:6',
            'reasoning_usd_per_million' => 'decimal:6',
        ];
    }
}
