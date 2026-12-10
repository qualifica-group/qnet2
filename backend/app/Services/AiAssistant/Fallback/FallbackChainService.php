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
     * @return list<ChainPosition> the reserves with their own level and provider, position order
     */
    public function reserves(): array
    {
        return AiFallbackModel::query()->orderBy('position')->get()
            ->map(fn (AiFallbackModel $row): ChainPosition => new ChainPosition($row->model_id, $row->reasoning_effort, $row->preferred_provider))
            ->all();
    }

    /**
     * The reserves by model id only: a model already saved keeps its own level and provider.
     *
     * @param  list<string>  $reserveIds
     */
    public function replace(array $reserveIds, ?User $actor = null): void
    {
        $saved = [];
        foreach ($this->reserves() as $reserve) {
            $saved[$reserve->modelId] = $reserve;
        }

        $this->replacePositions(array_map(fn (string $id): ChainPosition => $saved[$id] ?? new ChainPosition($id), $reserveIds), $actor);
    }

    /**
     * Stores the list as it is and writes one activity row with the positions (model, level, provider) before and after (never one per
     * reserve row); nothing is written when the list did not change.
     *
     * @param  list<ChainPosition>  $reserves
     */
    public function replacePositions(array $reserves, ?User $actor = null): void
    {
        // The list and its activity row are one change: if the row cannot be written the list stays as it was
        DB::transaction(function () use ($reserves, $actor): void {
            $before = $this->reserves();
            if ($before == $reserves) {
                return;
            }

            activity()->withoutLogs(function () use ($reserves): void {
                AiFallbackModel::query()->delete();
                foreach ($reserves as $index => $reserve) {
                    AiFallbackModel::query()->create(['position' => $index + 1, ...$reserve->toArray()]);
                }
            });

            $rows = fn (array $list): array => array_map(fn (ChainPosition $position): array => $position->toArray(), $list);
            activity()->causedBy($actor)->event(self::ACTIVITY_EVENT)->useLog((new AiFallbackModel)->getTable())
                ->withProperties(['before' => $rows($before), 'after' => $rows($reserves)])->log(self::ACTIVITY_EVENT);
        });
    }
}
