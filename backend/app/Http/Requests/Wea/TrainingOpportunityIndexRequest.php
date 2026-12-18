<?php

declare(strict_types=1);

namespace App\Http\Requests\Wea;

use App\Services\Wea\TrainingOpportunities\TrainingOpportunityCatalogue;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Input of GET /api/wea/opportunities/formazione: parameters, defaults and limits of the legacy
 * `OpportunityController::formazione`. Access is gated by the route middleware (client key).
 */
class TrainingOpportunityIndexRequest extends FormRequest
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
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'customer_id' => ['sometimes', 'nullable', 'integer'],
            'assigned_to' => ['sometimes', 'nullable', 'integer'],
            'business_unit' => ['sometimes', 'nullable', 'integer'],
            'sede_id' => ['sometimes', 'nullable', 'integer'],
            'status' => ['sometimes', 'nullable', 'integer'],
            'workflow_status' => ['sometimes', 'nullable', 'string', 'in:all,pending,closed'],
            'tipo_corso' => ['sometimes', 'nullable', 'string', 'in:gol,sfl,adi'],
            'annualita' => ['sometimes', 'nullable', 'string', 'in:1anno,2anno,3anno'],
            'provincia_residenza' => ['sometimes', 'nullable', 'string', 'max:10'],
            'cpi' => ['sometimes', 'nullable', 'string', 'max:191'],
            'id_operatore' => ['sometimes', 'nullable', 'integer'],
            'id_stato' => ['sometimes', 'nullable', 'integer'],
            'stato_corso_formazione' => ['sometimes', 'nullable', 'string', 'in:in_attesa,in_esecuzione,concluso'],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:'.TrainingOpportunityCatalogue::MAX_PER_PAGE],
        ];
    }
}
