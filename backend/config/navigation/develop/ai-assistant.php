<?php

// Develop > AI settings: the super-admin pages of the AI assistant, for developers only. The chat page is the item of ../ai-assistant.php.
return [
    'key' => 'develop-ai-assistant',
    'label' => 'navigation.aiSettings',
    'icon' => 'sparkles',
    'route' => null,
    'permission' => null,
    'children' => [
        [
            // AI assistant settings (spec 0433): model, routing, instructions, general switch.
            'key' => 'ai-assistant-settings',
            'label' => 'navigation.aiAssistantSettings',
            'icon' => 'sparkles',
            'route' => '/dev/ai-assistant-settings',
            'permission' => null,
            'role' => 'super-admin',
        ],
        [
            // AI assistant costs (spec 0433): spend per period, function, person and model.
            'key' => 'ai-assistant-costs',
            'label' => 'navigation.aiAssistantCosts',
            'icon' => 'wallet',
            'route' => '/dev/ai-assistant-costs',
            'permission' => null,
            'role' => 'super-admin',
        ],
        [
            // AI permissions (spec 0457): what the AI may not do for a role or a person.
            'key' => 'ai-assistant-restrictions',
            'label' => 'navigation.aiAssistantRestrictions',
            'icon' => 'shield-check',
            'route' => '/dev/ai-assistant-restrictions',
            'permission' => null,
            'role' => 'super-admin',
        ],
        [
            // AI spend limits (spec 0458): spend limits of the company, the functions and the people.
            'key' => 'ai-assistant-spend-limits',
            'label' => 'navigation.aiAssistantSpendLimits',
            'icon' => 'sliders-horizontal',
            'route' => '/dev/ai-assistant-spend-limits',
            'permission' => null,
            'role' => 'super-admin',
        ],
    ],
];
