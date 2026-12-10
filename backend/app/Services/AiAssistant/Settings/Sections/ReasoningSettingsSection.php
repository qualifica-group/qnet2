<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\ReasoningSectionRequest;
use App\Http\Resources\AiAssistant\Sections\ReasoningSectionResource;
use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Catalog\ActiveServiceCatalog;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Settings\AiReasoningLevel;
use Illuminate\Validation\ValidationException;

/**
 * The reasoning level of the main model, among the levels its descriptor allows. A level the model does not
 * allow is refused at the save; one left behind by a change of the main model is ignored by the request.
 */
class ReasoningSettingsSection extends RowSettingsSection
{
    public function __construct(private readonly ActiveServiceCatalog $catalog) {}

    public function key(): string
    {
        return 'reasoning';
    }

    public function requestClass(): string
    {
        return ReasoningSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return ReasoningSectionResource::class;
    }

    /** The saved level as it is: a level the main model no longer allows is ignored when the request is built, and shown as the default. */
    public function read(AiAssistantSetting $row): mixed
    {
        return $row->reasoning_effort;
    }

    /**
     * @throws ValidationException when the level is not one the main model allows
     * @throws ModelCatalogUnavailableException when the service cannot confirm the main model
     */
    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        $level = $validated['reasoning_effort'];
        // Restoring the default needs no catalog
        $main = $level === null ? null : $this->main($row);

        if ($level !== null && ($main === null || AiReasoningLevel::sanitize($main, $level) === null)) {
            throw ValidationException::withMessages(['reasoning_effort' => __('The main model does not allow this reasoning level.')]);
        }

        parent::save($row, $validated, $actor);
    }

    protected function columns(array $validated): array
    {
        return ['reasoning_effort' => $validated['reasoning_effort']];
    }

    /** @throws ModelCatalogUnavailableException the service does not answer: the save is not refused as a wrong level */
    private function main(AiAssistantSetting $row): ?ModelDescriptor
    {
        return $this->catalog->main($row, $this->catalog->models($row));
    }
}
