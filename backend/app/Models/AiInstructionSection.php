<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One saved section of the instructions (spec 0456): `section` is a key of AiInstructionSections.
 */
#[Fillable(['section', 'content'])]
class AiInstructionSection extends Model
{
    use LogsModelActivity;
}
