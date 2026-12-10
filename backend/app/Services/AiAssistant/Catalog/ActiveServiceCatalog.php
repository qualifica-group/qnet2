<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

use App\Enums\AiService;
use App\Models\AiAssistantSetting;

/**
 * The catalog of the service in force on the settings row and the main model in it: what the sections that
 * depend on the main model (reserves, reasoning level) check their values against.
 */
final class ActiveServiceCatalog
{
    public function __construct(private readonly ModelCatalogs $catalogs) {}

    /**
     * @return list<ModelDescriptor>
     *
     * @throws ModelCatalogUnavailableException
     */
    public function models(AiAssistantSetting $row): array
    {
        return $this->catalogs->for(AiService::from($row->service ?? AiService::OpenRouter->value))->models();
    }

    /**
     * @param  list<ModelDescriptor>  $models  the models of the service, from `models()`
     */
    public function main(AiAssistantSetting $row, array $models): ?ModelDescriptor
    {
        foreach ($models as $model) {
            if ($model->id === $row->model_id) {
                return $model;
            }
        }

        return null;
    }
}
