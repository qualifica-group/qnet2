<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A grouping level of the Commesse "Albero" (spec 0445, D-1; sites and the
 * offer's referents added at the user's request 2026-12-01). The label of
 * each value lives in the frontend i18n (`workOrders.tree.dimensions`).
 */
enum WorkOrderTreeDimension: string
{
    case BusinessFunction = 'business_function';
    case Company = 'company';
    case CompanySite = 'company_site';
    case OperationalSite = 'operational_site';
    case WorkPhase = 'work_phase';
    case WorkflowStatus = 'workflow_status';
    case Supervisor = 'supervisor';
    case Commercial = 'commercial';
    case CommercialPartner = 'commercial_partner';
    case Reporter = 'reporter';
    case ParentCategory = 'parent_category';
    case SubCategory = 'sub_category';
    case Registry = 'registry';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
