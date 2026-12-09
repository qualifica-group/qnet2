<?php

declare(strict_types=1);

namespace App\Http\Requests\Tree;

use App\Services\Tree\TreeSource;
use App\Services\Tree\TreeSources;

/**
 * The module of an "Albero" request (spec 0447): the route default `module`,
 * fixed by the route file, never request input; and the menu page's parent category.
 */
trait ResolvesTreeSource
{
    private ?TreeSource $treeSource = null;

    public function source(): TreeSource
    {
        return $this->treeSource ??= TreeSources::resolve((string) $this->route(TreeSources::ROUTE_PARAMETER));
    }

    /**
     * @return array<int, string>
     */
    private function dimensionValues(): array
    {
        return array_map(static fn ($dimension): string => $dimension->value, $this->source()->dimensions());
    }

    public function parentCategoryId(): ?int
    {
        $value = $this->validated('parent_category');

        return $value === null ? null : (int) $value;
    }
}
