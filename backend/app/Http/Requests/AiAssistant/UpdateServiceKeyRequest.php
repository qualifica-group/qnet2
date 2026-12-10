<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant;

use App\Models\AiServiceCredential;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The key of one service, applied on its own. Authorization is the `super-admin` route middleware.
 */
class UpdateServiceKeyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'api_key' => ['required', 'string', 'min:'.AiServiceCredential::MIN_KEY_LENGTH, 'max:'.AiServiceCredential::MAX_KEY_LENGTH],
        ];
    }
}
