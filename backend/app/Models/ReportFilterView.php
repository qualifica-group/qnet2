<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FilterViewVisibility;
use App\Models\Abstracts\BaseModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A saved filter of "Statistiche Gestione Richieste" (spec 0454): the report
 * selection under a name, private (owner only) or shared (every statistics
 * user). Backed by ReportFilterViewPolicy, like its table sibling
 * TableFilterView.
 *
 * @property int $user_id
 * @property string $name
 * @property array{category_keys: array<int, string>, row_mode: string, operator_keys: array<int, string>|null, site_keys: array<int, string>|null} $filters
 * @property FilterViewVisibility $visibility
 */
class ReportFilterView extends BaseModel
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'name', 'filters', 'visibility'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The actor's own filters plus the other users' shared ones (D-4).
     *
     * @param  Builder<ReportFilterView>  $query
     */
    public function scopeVisibleTo(Builder $query, User $actor): void
    {
        $query->where(function (Builder $query) use ($actor): void {
            $query->where('user_id', $actor->id)
                ->orWhere('visibility', FilterViewVisibility::Shared->value);
        });
    }

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'visibility' => FilterViewVisibility::class,
        ];
    }
}
