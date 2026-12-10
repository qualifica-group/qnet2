<?php

// Configurazione > AI settings: the super-admin pages of the AI assistant. The chat page is the item of ../ai-assistant.php.
return [
    'key' => 'config-ai-assistant',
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
    ],
];
