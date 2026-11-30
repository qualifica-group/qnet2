<?php

namespace App\Services\ActivityLog;

use App\Models\Concerns\RecordsActivityOwner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOneOrMany;
use Spatie\Activitylog\Models\Activity;

/**
 * The ids of the children a parent HAD through one declared relation and that
 * were deleted since: the relation cannot load them any more, so they are
 * found through the owner their `deleted` entry recorded (RecordsActivityOwner).
 * Added to the aggregated subjects, they bring their whole history (creation,
 * changes, deletion) back into the parent's timeline.
 */
final class DeletedChildActivitySubjects
{
    /** Key of `properties` holding `{ type, id }` of the deleted record's owner. */
    public const string OWNER_PROPERTY = 'owner';

    private const string EVENT_DELETED = 'deleted';

    /**
     * @param  array<int, Model>  $parents  the already loaded models that own the relation, all of one class
     * @return array{0: string, 1: array<int, int>}|null [child morph alias, deleted child ids], null when the relation does not record owners
     */
    public function find(array $parents, string $relationName): ?array
    {
        if ($parents === []) {
            return null;
        }

        $relation = $parents[0]->{$relationName}();

        if (! $relation instanceof MorphOneOrMany || ! $this->recordsOwner($relation->getRelated())) {
            return null;
        }

        $childAlias = $relation->getRelated()->getMorphClass();
        $ids = Activity::query()
            ->where('subject_type', $childAlias)
            ->where('event', self::EVENT_DELETED)
            ->where('properties->'.self::OWNER_PROPERTY.'->type', $parents[0]->getMorphClass())
            ->whereIn('properties->'.self::OWNER_PROPERTY.'->id', array_map(fn (Model $parent): int => (int) $parent->getKey(), $parents))
            ->pluck('subject_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        return [$childAlias, $ids];
    }

    private function recordsOwner(Model $model): bool
    {
        return in_array(RecordsActivityOwner::class, class_uses_recursive($model), true);
    }
}
