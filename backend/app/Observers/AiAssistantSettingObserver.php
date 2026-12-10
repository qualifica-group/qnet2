<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\AiAssistantSetting;

class AiAssistantSettingObserver
{
    /**
     * A provider preference belongs to the main model it was chosen for: another model goes back to
     * "the fastest at the moment", whichever section changed the model (spec 0456, "Fornitori del modello").
     */
    public function saving(AiAssistantSetting $setting): void
    {
        if ($setting->exists && $setting->isDirty('model_id') && ! $setting->isDirty('preferred_providers')) {
            $setting->preferred_providers = [];
        }
    }
}
