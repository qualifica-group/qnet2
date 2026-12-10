<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Attachments;

use App\Services\AiAssistant\Catalog\ModelCatalogs;
use App\Services\AiAssistant\Catalog\ModelCatalogUnavailableException;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\AiEffectiveSettings;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;

/**
 * The attachment types in force now: the inputs of the main model of the active service, plus the saved
 * operating parameters. A catalog that cannot answer leaves only sheets, which never need the model.
 */
final class AllowedAttachmentTypesResolver
{
    public function __construct(
        private readonly AiAssistantSettingsService $settings,
        private readonly ModelCatalogs $catalogs,
        private readonly AiOperatingParametersService $parameters,
    ) {}

    /**
     * @param  ?AiEffectiveSettings  $effective  the settings the caller already read, so one answer is built from one reading
     */
    public function current(?AiEffectiveSettings $effective = null): AllowedAttachmentTypes
    {
        $effective ??= $this->settings->effective();

        try {
            $inputs = $this->catalogs->for($effective->service)->find($effective->modelId)?->inputs ?? [];
        } catch (ModelCatalogUnavailableException) {
            $inputs = [];
        }

        return AllowedAttachmentTypes::for($inputs, $this->parameters->current());
    }
}
