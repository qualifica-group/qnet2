<?php

// Spec 0318 (menu on the legacy QNet macro-areas). "Lavorazioni", as in the legacy: what is delivered
// once an offer is won.
return [
    'key' => 'operations',
    'label' => 'navigation.operations',
    'icon' => null,
    'route' => null,
    'permission' => null,
    'type' => 'section',
    'children' => [
        [
            'key' => 'contracts',
            'label' => 'navigation.contracts',
            'icon' => 'files',
            'route' => '/contracts',
            'permission' => 'contracts.view',
        ],
        [
            'key' => 'work-orders',
            'label' => 'navigation.workOrders',
            'icon' => 'clipboard-list',
            'route' => '/work-orders',
            'permission' => 'work-orders.view',
            // Spec 0439: one sub-entry per parent category (ParentCategoryMenuItems).
            'parent_category_menu' => ['module' => 'work-orders'],
        ],
        [
            'key' => 'project-work-orders',
            'label' => 'navigation.projectWorkOrders',
            'icon' => 'clipboard-list',
            'route' => '/project-work-orders',
            // Its own viewing permission (user decision 2026-11-25), apart from "Commesse".
            'permission' => 'project-work-orders.view',
            // The same parent category sub-entries as Commesse, from its menu settings (user request 2026-12-09).
            'parent_category_menu' => ['module' => 'work-orders'],
        ],
    ],
];
