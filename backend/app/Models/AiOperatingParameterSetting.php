<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Single-row document of the saved operating parameters (spec 0456): name => value, validated against
 * AiOperatingParameterCatalog; a missing name takes its default.
 */
#[Fillable(['values'])]
class AiOperatingParameterSetting extends Model
{
    use LogsModelActivity;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['values' => 'array'];
    }
}
