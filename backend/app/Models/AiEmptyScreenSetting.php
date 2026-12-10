<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Text and three suggestions of the empty chat screen, one row per language (spec 0456, ticket 10).
 */
#[Fillable(['locale', 'text', 'suggestions'])]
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
