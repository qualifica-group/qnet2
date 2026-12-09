<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\BusinessFunction;
use App\Services\ProductLines\EffectiveBusinessFunctions;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * The business function of a "funzione aziendale + categoria" row, computed on
 * the fly from its category (spec 0446): `$line->businessFunction` keeps the
 * shape of the former stored relation (a BusinessFunction, or null when the
 * category has none) but is never read from the row. Not a relation: it cannot
 * be eager loaded or queried with whereHas; filter through the category
 * (EffectiveBusinessFunctions::categoryIdsOf()).
 *
 * @property-read BusinessFunction|null $businessFunction
 */
trait HasEffectiveBusinessFunction
{
    /**
     * @return Attribute<BusinessFunction|null, never>
     */
    protected function businessFunction(): Attribute
    {
        return Attribute::get(fn (): ?BusinessFunction => app(EffectiveBusinessFunctions::class)
            ->modelForCategory($this->product_category_id === null ? null : (int) $this->product_category_id));
    }
}
