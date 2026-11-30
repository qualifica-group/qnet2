<?php

return [
    'GET /system-settings/parent-category-menus' => [
        'summary' => 'List the parent category entries of the list menus',
        'description' => 'Returns each list menu that shows parent category entries (module work-orders, opportunities or quotes, with its i18n label) and its entries: product_category_id, name and is_enabled, in display order. The candidates are the active parent categories of the menu\'s area, legacy [OLD] ones included; saved ones come first in their saved order, then the never-saved ones: current ones shown, then legacy ones hidden, each by name. Super-admin only.',
    ],
    'PUT /system-settings/parent-category-menus/{module}' => [
        'summary' => 'Save the parent category entries of a list menu',
        'description' => 'Replaces the entries of one list menu (module work-orders, opportunities or quotes; unknown 404): entries is the list in display order, each with product_category_id (one of the menu\'s candidates, else 422) and is_enabled. Answers the menu as saved. Super-admin only.',
    ],
];
