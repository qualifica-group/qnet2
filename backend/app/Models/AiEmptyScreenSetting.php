<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Single-row text and three suggestions of the empty chat screen (spec 0456).
 */
#[Fillable(['text', 'suggestions'])]
class AiEmptyScreenSetting extends Model
{
    use LogsModelActivity;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['suggestions' => 'array'];
    }
}
