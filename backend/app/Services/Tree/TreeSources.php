<?php

declare(strict_types=1);

namespace App\Services\Tree;

use App\Services\Opportunities\Tree\OpportunityTreeSource;
use App\Services\Quotes\Tree\QuoteTreeSource;
use App\Services\WorkOrders\Tree\ProjectWorkOrderTreeSource;
use App\Services\WorkOrders\Tree\WorkOrderTreeSource;

/**
 * The modules with an "Albero" (spec 0447): the route default `module` names
 * one of them; only these fixed keys reach the container.
 */
final class TreeSources
{
    /** Route parameter carrying the module. */
    public const string ROUTE_PARAMETER = 'module';

    /** @var array<string, class-string<TreeSource>> */
    private const array SOURCES = [
        'work-orders' => WorkOrderTreeSource::class,
        'project-work-orders' => ProjectWorkOrderTreeSource::class,
        'opportunities' => OpportunityTreeSource::class,
        'quotes' => QuoteTreeSource::class,
    ];

    public static function resolve(string $module): TreeSource
    {
        return app(self::SOURCES[$module]);
    }
}
