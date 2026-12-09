<?php

namespace App\Enums;

/**
 * Visibility of a saved filter (TableFilterView spec 0007, ReportFilterView
 * spec 0454): who besides the owner can see and apply it — nobody, everybody,
 * or only the chosen recipients (spec 0455). Single source of truth for the
 * allowed values, shared by the model casts and the FormRequests.
 */
enum FilterViewVisibility: string
{
    case Private = 'private';
    case Shared = 'shared';
    case Users = 'users';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Visible to someone besides the owner: needs `table-filter-views.publish`. */
    public function isPublished(): bool
    {
        return $this !== self::Private;
    }
}
