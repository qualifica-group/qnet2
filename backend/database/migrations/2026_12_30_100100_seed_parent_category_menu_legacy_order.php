<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Default of the parent category menu entries (spec 0440, user request
 * 2026-11-30): the order of the legacy QNet menus. Each menu gets, shown and
 * in the legacy order, the parent categories its legacy menu listed, matched
 * by name to the qnet-2 roots (Commesse: `layouts/admin.blade.php`
 * commesse_*; Opportunita': opportunities_*; Offerte: the sidebar
 * preventivi-*). PaL is APL, R&S and Progetti are the [OLD] roots still in
 * use, Formazione Gol is Formazione; an entry with no root of that name is
 * skipped. Every other parent category follows, as ParentCategoryMenuSettings
 * orders the never-saved ones. A menu that already has entries is left alone.
 */
return new class extends Migration
{
    private const string TABLE = 'parent_category_menu_entries';

    /** @var array<string, array<int, string>> */
    private const array LEGACY_ORDER = [
        'work-orders' => ['ISO', 'SOA', 'Sicurezza', 'Avvalimenti', 'GDPR', '[OLD] R&S', 'APL', '[OLD] INDUSTRIA 4.0', 'Finanza Agevolata', '[OLD] FONDI', 'Gare', '[OLD] PARTNERSHIP/SEDI-', 'Istruzione', 'Formazione', '[OLD] SVILUPPO SOFTWARE', '[OLD] ALTRO'],
        'opportunities' => ['ISO', 'SOA', 'Sicurezza', 'Avvalimenti', 'GDPR', '[OLD] R&S', 'APL', '[OLD] INDUSTRIA 4.0', '[OLD] FONDI', 'Gare', '[OLD] PARTNERSHIP/SEDI-', '[OLD] PROGETTI-', 'Istruzione', 'Formazione', '[OLD] ALTRO'],
        'quotes' => ['ISO', '[OLD] R&S', 'GDPR', 'Gare', 'Avvalimenti', 'SOA', 'Sicurezza', 'Formazione'],
    ];

    public function up(): void
    {
        $rootIds = DB::table('product_categories')->whereNull('parent_id')->orderBy('id')->pluck('id', 'name')->all();
        $now = Carbon::now();

        foreach (self::LEGACY_ORDER as $module => $names) {
            if (DB::table(self::TABLE)->where('module', $module)->exists()) {
                continue;
            }

            $ids = array_values(array_unique(array_filter(array_map(static fn (string $name): ?int => $rootIds[$name] ?? null, $names))));

            DB::table(self::TABLE)->insert(array_map(static fn (int $id, int $position): array => [
                'module' => $module,
                'product_category_id' => $id,
                'sort_order' => $position,
                'is_enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ], $ids, array_keys($ids)));
        }
    }

    public function down(): void
    {
        DB::table(self::TABLE)->whereIn('module', array_keys(self::LEGACY_ORDER))->delete();
    }
};
