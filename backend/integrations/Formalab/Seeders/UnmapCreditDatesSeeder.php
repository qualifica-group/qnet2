<?php

declare(strict_types=1);

namespace Integrations\Formalab\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Integrations\Formalab\Models\FormalabCategorySetting;
use Integrations\Formalab\Support\FormalabField;

/**
 * One-shot of 2026-12-10 (user request): the advance and balance credit dates
 * stop coming from Formalab and become editable by hand on the commesse.
 * `php artisan db:seed --class="Integrations\Formalab\Seeders\UnmapCreditDatesSeeder" --force`
 *
 * Removes the two fields from every saved category map: an unmapped attribute
 * is neither written by the sync nor locked on the work order. The values
 * already on the commesse stay. A second run changes nothing.
 */
final class UnmapCreditDatesSeeder extends Seeder
{
    /** @var list<string> */
    public const array UNMAPPED_FIELDS = [
        FormalabField::AdvanceCreditedAt->value,
        FormalabField::BalanceCreditedAt->value,
    ];

    public function run(): void
    {
        // Step 1: the maps still holding one of the two fields
        $settings = $this->settingsToUnmap();

        if ($settings->isEmpty()) {
            $this->command?->info('Nessuna mappatura con le date di accredito: nulla da fare.');

            return;
        }

        // Step 2: drop the two pairs from each map, all or none
        DB::transaction(static fn () => $settings->each(static function (FormalabCategorySetting $setting): void {
            $setting->field_map = array_values(array_filter(
                $setting->field_map,
                static fn (array $pair): bool => ! in_array($pair['formalab_field'], self::UNMAPPED_FIELDS, true),
            ));
            $setting->save();
        }));

        // Step 3: report the categories touched
        $this->command?->table(
            ['Categoria', 'Id'],
            $settings->map(static fn (FormalabCategorySetting $setting): array => [$setting->productCategory?->name, $setting->product_category_id])->all(),
        );
        $this->command?->info("Date di accredito scollegate da {$settings->count()} mappature.");
    }

    /**
     * @return Collection<int, FormalabCategorySetting>
     */
    private function settingsToUnmap(): Collection
    {
        return FormalabCategorySetting::query()
            ->whereNotNull('field_map')
            ->with('productCategory:id,name')
            ->orderBy('product_category_id')
            ->get()
            ->filter(static fn (FormalabCategorySetting $setting): bool => collect($setting->field_map)
                ->contains(static fn (array $pair): bool => in_array($pair['formalab_field'], self::UNMAPPED_FIELDS, true)))
            ->values();
    }
}
