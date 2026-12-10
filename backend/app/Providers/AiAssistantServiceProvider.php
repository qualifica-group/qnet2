<?php

namespace App\Providers;

use App\Models\AiAssistantSetting;
use App\Models\AiEmptyScreenSetting;
use App\Models\AiFallbackModel;
use App\Models\AiInstructionSection;
use App\Models\AiMessage;
use App\Models\AiOperatingParameterSetting;
use App\Models\AiRestriction;
use App\Models\AiServiceCredential;
use App\Models\AiSpendLimit;
use App\Models\AiWritePolicySetting;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Wiring of the assistant (specs 0347, 0433, 0456, 0457): the morph aliases of its models, which are owners of
 * attachments or subjects of the activity log. The alias map is enforced in `AppServiceProvider`; this adds to it.
 */
class AiAssistantServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::enforceMorphMap([
            'ai_message' => AiMessage::class,
            'ai_assistant_setting' => AiAssistantSetting::class,
            'ai_service_credential' => AiServiceCredential::class,
            'ai_fallback_model' => AiFallbackModel::class,
            'ai_operating_parameter_setting' => AiOperatingParameterSetting::class,
            'ai_instruction_section' => AiInstructionSection::class,
            'ai_empty_screen_setting' => AiEmptyScreenSetting::class,
            'ai_write_policy_setting' => AiWritePolicySetting::class,
            'ai_restriction' => AiRestriction::class,
            'ai_spend_limit' => AiSpendLimit::class,
        ]);
    }
}
