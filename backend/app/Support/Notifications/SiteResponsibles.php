<?php

declare(strict_types=1);

namespace App\Support\Notifications;

use App\Models\CompanySite;
use App\Models\Contract;
use Illuminate\Database\Eloquent\Model;

/**
 * The "Responsabili della sede" recipient (spec 0463 D-2): the chosen
 * responsibles of the record's company site. The site is the record's own
 * `company_site_id` (Offerta, Commessa), the offer's for a Contratto; a record
 * with no site adds nobody.
 */
final class SiteResponsibles
{
    /** @return list<string> the responsible columns a notification may name */
    public static function keys(): array
    {
        return array_keys(CompanySite::RESPONSIBLES);
    }

    /**
     * @param  array<int, mixed>  $columns  the chosen responsible columns
     * @return array<int, int>
     */
    public static function userIds(Model $record, array $columns): array
    {
        $columns = array_values(array_intersect(self::keys(), $columns));
        $siteId = self::siteId($record);

        if ($columns === [] || $siteId === null) {
            return [];
        }

        $site = CompanySite::query()->whereKey($siteId)->first($columns);

        return array_values(array_unique(array_filter(array_map('intval', $site?->only($columns) ?? []))));
    }

    private static function siteId(Model $record): ?int
    {
        $siteId = $record instanceof Contract
            ? $record->quote()->value('company_site_id')
            // Read off the loaded attributes: a record without the column must not trip strict mode.
            : ($record->getAttributes()['company_site_id'] ?? null);

        return $siteId === null ? null : (int) $siteId;
    }
}
