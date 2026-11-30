<?php

namespace App\Models\Concerns;

use App\Services\ActivityLog\DeletedChildActivitySubjects;
use Spatie\Activitylog\Contracts\Activity;

/**
 * Writes the record's owner (the parent of its morph relation) on its
 * `deleted` activity entry, under `properties.owner`. Once the row is gone the
 * aggregated history can no longer reach it through the parent's relation:
 * this is what lets DeletedChildActivitySubjects bring its whole history back
 * into the parent's timeline, so data deleted by mistake can be read again.
 *
 * Spatie calls `tapActivity` on the subject before saving every entry.
 */
trait RecordsActivityOwner
{
    /**
     * Name of the morph relation whose parent owns this record (e.g.
     * `contactable`), or null when this record must not be linked back.
     */
    abstract protected function activityOwnerMorph(): ?string;

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $morph = $this->activityOwnerMorph();

        if ($eventName !== 'deleted' || $morph === null) {
            return;
        }

        $ownerType = $this->getAttribute("{$morph}_type");
        $ownerId = $this->getAttribute("{$morph}_id");

        if ($ownerType === null || $ownerId === null) {
            return;
        }

        $activity->properties = $activity->properties->put(DeletedChildActivitySubjects::OWNER_PROPERTY, [
            'type' => $ownerType,
            'id' => (int) $ownerId,
        ]);
    }
}
