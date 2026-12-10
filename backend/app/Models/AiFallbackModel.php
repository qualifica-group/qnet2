<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A fallback model of the chain (spec 0456): position 1 to 4, after the main model of the settings row,
 * all of the active service.
 */
#[Fillable(['position', 'model_id'])]
class AiFallbackModel extends Model
{
    use LogsModelActivity;

    public const int MAX = 4;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['position' => 'int'];
    }
}
