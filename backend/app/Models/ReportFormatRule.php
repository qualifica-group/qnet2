<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReportFormatColor;
use App\Enums\ReportFormatOperator;
use App\Models\Abstracts\BaseModel;

/**
 * One conditional formatting rule of "Statistiche Gestione Richieste" (spec
 * 0453 D-2). Written only by
 * App\Services\RequestManagement\Report\ReportFormatRuleSet::replace().
 *
 * @property int $position
 * @property string $column_key
 * @property ReportFormatOperator $operator
 * @property int $value
 * @property int|null $value_to
 * @property ReportFormatColor $color
 * @property array<int, string> $category_keys
 */
class ReportFormatRule extends BaseModel
{
    /** @var list<string> */
    protected $fillable = ['position', 'column_key', 'operator', 'value', 'value_to', 'color', 'category_keys'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'operator' => ReportFormatOperator::class,
            'value' => 'integer',
            'value_to' => 'integer',
            'color' => ReportFormatColor::class,
            'category_keys' => 'array',
        ];
    }
}
