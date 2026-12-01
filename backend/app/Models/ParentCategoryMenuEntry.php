<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One parent category of a list menu as the system settings page set it
 * (spec 0440): its place and whether it shows. `module` is a
 * `ParentCategoryListModule` value.
 */
#[Fillable(['module', 'product_category_id', 'sort_order', 'is_enabled'])]
class ParentCategoryMenuEntry extends Model
{
    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function productCategory(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_enabled' => 'boolean'];
    }
}
