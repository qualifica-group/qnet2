<?php

use App\Services\AiAssistant\Settings\AiSurfacesService;

// Spec 0347: AI assistant page; the same permission gates every /api/ai-assistant endpoint.
// Shown only while the page switch of the settings page ("Avanzate") is on (D-16, spec 0456).
return [
    'key' => 'ai-assistant',
    'label' => 'navigation.aiAssistant',
    'icon' => 'sparkles',
    'route' => '/ai-assistant',
    'permission' => 'ai-assistant.use',
    'feature' => [AiSurfacesService::class, 'pageEnabled'],
];
