<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FilterViewVisibility;
use App\Models\Abstracts\BaseModel;
use App\Models\Concerns\SharesWithRecipients;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A saved filter of "Statistiche Gestione Richieste" (spec 0454): the report
 * selection under a name, private (owner only), shared (every statistics
 * user) or shared with chosen recipients (spec 0455). Backed by
 * ReportFilterViewPolicy, like its table sibling TableFilterView.
 *
 * @property int $user_id
 * @property string $name
 * @property array{category_keys: array<int, string>, row_mode: string, operator_keys: array<int, string>|null, site_keys: array<int, string>|null} $filters
 * @property FilterViewVisibility $visibility
 */
class ReportFilterView extends BaseModel
{
    use SharesWithRecipients;

    /** @var list<string> */
    protected $fillable = ['user_id', 'name', 'filters', 'visibility'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'visibility' => FilterViewVisibility::class,
        ];
    }
}
