<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

use App\Models\AiFallbackModel;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use Illuminate\Support\Facades\DB;

/**
 * Reads and saves the reserve list of the settings page (positions 1 to 4, the table `ai_fallback_models`).
 */
final class FallbackChainService
{
    public function __construct(private readonly FallbackChainValidator $validator) {}

    /**
     * @return list<string> model ids, position order
     */
    public function reserveIds(): array
    {
        return AiFallbackModel::query()->orderBy('position')->pluck('model_id')->all();
    }

    /**
     * @param  list<string>  $reserveIds
     * @param  list<ModelDescriptor>  $catalog  the models of the active service
     *
     * @throws InvalidFallbackChainException
     */
    public function save(ModelDescriptor $main, array $reserveIds, array $catalog): void
    {
        $rejections = $this->validator->validate($main, $reserveIds, $catalog);
        if ($rejections !== []) {
            throw new InvalidFallbackChainException($rejections);
        }

        DB::transaction(function () use ($reserveIds): void {
            AiFallbackModel::query()->delete();
            foreach ($reserveIds as $index => $modelId) {
                AiFallbackModel::query()->create(['position' => $index + 1, 'model_id' => $modelId]);
            }
        });
    }
}
