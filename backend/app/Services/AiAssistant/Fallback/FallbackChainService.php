<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

use App\Models\AiFallbackModel;
use App\Models\User;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use Illuminate\Support\Facades\DB;

/**
 * Reads and saves the reserve list of the settings page (positions 1 to 4, the table `ai_fallback_models`).
 */
final class FallbackChainService
{
    public const string ACTIVITY_EVENT = 'fallbacks_changed';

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
    public function check(ModelDescriptor $main, array $reserveIds, array $catalog): void
    {
        $rejections = $this->validator->validate($main, $reserveIds, $catalog);
        if ($rejections !== []) {
            throw new InvalidFallbackChainException($rejections);
        }
    }

    /**
     * @param  list<string>  $reserveIds
     * @param  list<ModelDescriptor>  $catalog  the models of the active service
     *
     * @throws InvalidFallbackChainException
     */
    public function save(ModelDescriptor $main, array $reserveIds, array $catalog, ?User $actor = null): void
    {
        $this->check($main, $reserveIds, $catalog);
        $this->replace($reserveIds, $actor);
    }

    /**
     * Stores the list as it is and writes one activity row with the ids before and after (never one per
     * reserve row); nothing is written when the list did not change.
     *
     * @param  list<string>  $reserveIds
     */
    public function replace(array $reserveIds, ?User $actor = null): void
    {
        // The list and its activity row are one change: if the row cannot be written the list stays as it was
        DB::transaction(function () use ($reserveIds, $actor): void {
            $before = $this->reserveIds();
            if ($before === $reserveIds) {
                return;
            }

            activity()->withoutLogs(function () use ($reserveIds): void {
                AiFallbackModel::query()->delete();
                foreach ($reserveIds as $index => $modelId) {
                    AiFallbackModel::query()->create(['position' => $index + 1, 'model_id' => $modelId]);
                }
            });

            activity()->causedBy($actor)->event(self::ACTIVITY_EVENT)->useLog((new AiFallbackModel)->getTable())
                ->withProperties(['before' => $before, 'after' => $reserveIds])->log(self::ACTIVITY_EVENT);
        });
    }
}
