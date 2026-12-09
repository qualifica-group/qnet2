<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The fixed palette of the statistics' conditional formatting (spec 0453
 * D-4): a light fill with a dark text, readable in both themes of the page
 * and in Excel. The single source of the color codes: the page reads them
 * from the format-rules endpoint.
 */
enum ReportFormatColor: string
{
    case Red = 'red';
    case Orange = 'orange';
    case Yellow = 'yellow';
    case Green = 'green';
    case Blue = 'blue';
    case Gray = 'gray';

    /** Background, `RRGGBB`. */
    public function fill(): string
    {
        return match ($this) {
            self::Red => 'F8A3A3',
            self::Orange => 'FCC48A',
            self::Yellow => 'FBE38A',
            self::Green => '9FE0B4',
            self::Blue => 'A8CBF5',
            self::Gray => 'D4D4D8',
        };
    }

    /** Text on the fill, `RRGGBB`. */
    public function text(): string
    {
        return match ($this) {
            self::Red => '7F1D1D',
            self::Orange => '7C2D12',
            self::Yellow => '713F12',
            self::Green => '14532D',
            self::Blue => '1E3A8A',
            self::Gray => '27272A',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
