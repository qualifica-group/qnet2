<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders;

use App\Services\Wea\Support\LegacyFormat;
use Illuminate\Support\Carbon;

/**
 * The migration stores the legacy `orders.dateend` as the last line of `work_orders.description`
 * ("Data fine (legacy): d/m/Y", after a blank line; legacy WorkOrderMigrationController::description).
 * This reads that exact trailing line back: it is the form qnet-2 saved the date in, not a guess.
 */
final class LegacyEndDateNote
{
    /** Marker of the trailing line, as the migration writes it. */
    public const string MARKER = 'Data fine (legacy): ';

    private const string DATE_FORMAT = 'd/m/Y';

    /**
     * @return array{note: string|null, dateend: string|null} the description without the line, and the date as d-m-Y
     */
    public static function split(?string $description): array
    {
        $pattern = '/(?:\n\n|\A)'.preg_quote(self::MARKER, '/').'(\d{2}\/\d{2}\/\d{4})\z/';

        if ($description === null || preg_match($pattern, $description, $match) !== 1) {
            return ['note' => $description, 'dateend' => null];
        }

        $note = trim((string) preg_replace($pattern, '', $description));
        $date = Carbon::createFromFormat('!'.self::DATE_FORMAT, $match[1]);

        return [
            'note' => $note === '' ? null : $note,
            'dateend' => $date === false ? null : $date->format(LegacyFormat::DATE_DMY),
        ];
    }
}
