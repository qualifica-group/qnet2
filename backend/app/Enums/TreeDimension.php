<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A grouping level of the "Albero" of Commesse, Opportunita' and Offerte
 * (specs 0445, 0447); each module accepts its own subset (TreeSource::dimensions).
 * The label of each value lives in the frontend i18n (`tree.dimensions`).
 */
enum TreeDimension: string
{
    case BusinessFunction = 'business_function';
    case ParentCategory = 'parent_category';
    case SubCategory = 'sub_category';
    case Status = 'status';
    case Company = 'company';
    case CompanySite = 'company_site';
    case OperationalSite = 'operational_site';
    case WorkPhase = 'work_phase';
    case WorkflowStatus = 'workflow_status';
    case Supervisor = 'supervisor';
    case Commercial = 'commercial';
    case CommercialPartner = 'commercial_partner';
    case Reporter = 'reporter';
    case Registry = 'registry';
}
