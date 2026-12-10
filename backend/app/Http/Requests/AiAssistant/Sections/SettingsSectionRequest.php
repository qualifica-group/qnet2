<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant\Sections;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base of the request of one settings section (`PUT /api/ai-assistant/settings/{section}`). Authorization is
 * the `super-admin` route middleware; each section declares the rules of its own fields only.
 */
abstract class SettingsSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
}
