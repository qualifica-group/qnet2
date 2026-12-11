<?php

namespace Database\Seeders;

use App\Enums\AttributeContext;
use App\Models\ProductCategory;
use App\Services\ProductCategories\AttributeLayoutPruner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-shot (user directive 2026-12-11): "[OLD] STANDARD MULTIPLI" goes back to
 * the fields of the other "[OLD] ISO" categories. The legacy import gave it
 * the SOA card too, because one legacy service of the category (484, UKCA
 * consulting) carried `spec_service = 3`: its Commessa showed the SOA
 * "Pianificazione (da commesse precedenti)" section plus six SOA fields in
 * "Altre informazioni", its Offerta the "Informazioni Preliminari SOA" block.
 *
 * Commessa: the SOA fields leave and the form becomes a copy of the "[OLD] ISO"
 * one, as on every other ISO subcategory. Offerta: only the SOA fields and
 * their places leave; the per-standard groups stay (the category covers
 * several standards). Stored values stay in `attribute_values`.
 *
 * Writes through the query builder: no activity log, no notification.
 * Idempotent: a second run finds nothing to change.
 * Run with `php artisan db:seed --class=QualificaStandardMultipliIsoAlignmentSeeder --force`.
 */
class QualificaStandardMultipliIsoAlignmentSeeder extends Seeder
{
    public const string ROOT = QualificaOldIsoWorkOrderFieldsRemovalSeeder::ROOT;

    public const string CATEGORY = '[OLD] STANDARD MULTIPLI';

    /** The SOA card's Commessa fields (legacy `workOrderAttributes()[3]`, `note_consulente` is ISO too). */
    public const array WORK_ORDER_CODES = [
        'soa_ultima_chiamata',
        'soa_inizio_lavorazione',
        'soa_fine_lavorazione',
        'soa_invio_contratto',
        'soa_aggiorna_settimanale',
        'soa_data_firma',
        'soa_emissioni',
        'soa_verifica_triennale',
        'soa_scadenza',
        'soa_appartenenza_consorzio',
        'soa_nome_consorzio',
        'soa_attestante',
        'soa_ente_certificazione_nome',
        'soa_ente_certificazione_scadenza',
    ];

    /** The SOA card's Offerta fields (legacy `quoteAttributes()[3]`). */
    public const array QUOTE_CODES = [
        'servizio_soa',
        'categoria_soa',
        'classificazione',
        'note_lavorazione',
        'accordi_pagamento',
    ];

    public function run(): void
    {
        $root = ProductCategory::query()->where('name', self::ROOT)->whereNull('parent_id')->firstOrFail();
        $category = ProductCategory::query()->where('name', self::CATEGORY)->where('parent_id', $root->id)->firstOrFail();

        DB::transaction(function () use ($root, $category): void {
            // Step 1: the SOA fields out of the Commessa and the Offerta, values kept
            $detached = $this->detach($category->id, AttributeContext::WorkOrder, self::WORK_ORDER_CODES)
                + $this->detach($category->id, AttributeContext::Quote, self::QUOTE_CODES);

            // Step 2: the Commessa form copied from "[OLD] ISO"
            $copied = $this->copyWorkOrderForms($root->id, $category->id);

            // Step 3: the SOA places out of the Offerta form
            $pruned = $this->pruneQuoteForms($category->id);

            $this->command?->info(self::CATEGORY.": {$detached} assegnazioni tolte, {$copied} form Commessa allineati, {$pruned} form Offerta ripuliti.");
        });
    }

    /**
     * @param  list<string>  $codes
     */
    private function detach(int $categoryId, AttributeContext $context, array $codes): int
    {
        return DB::table('attribute_category')
            ->where('category_id', $categoryId)
            ->where('context', $context->value)
            ->whereIn('attribute_id', DB::table('attributes')->whereIn('code', $codes)->select('id'))
            ->delete();
    }

    private function copyWorkOrderForms(int $rootId, int $categoryId): int
    {
        $copied = 0;
        $rootForms = DB::table('attribute_layouts')
            ->where('product_category_id', $rootId)
            ->where('context', AttributeContext::WorkOrder->value)
            ->get(['form_mode', 'layout']);

        foreach ($rootForms as $form) {
            $current = DB::table('attribute_layouts')
                ->where('product_category_id', $categoryId)
                ->where('context', AttributeContext::WorkOrder->value)
                ->where('form_mode', $form->form_mode)
                ->value('layout');

            if ($current !== null && json_decode((string) $current, true) === json_decode((string) $form->layout, true)) {
                continue;
            }

            DB::table('attribute_layouts')->updateOrInsert(
                ['product_category_id' => $categoryId, 'context' => AttributeContext::WorkOrder->value, 'form_mode' => $form->form_mode],
                ['layout' => $form->layout, 'updated_at' => now(), ...($current === null ? ['created_at' => now()] : [])],
            );
            $copied++;
        }

        return $copied;
    }

    private function pruneQuoteForms(int $categoryId): int
    {
        $pruned = 0;
        $keep = static fn (?string $code): bool => ! in_array($code, self::QUOTE_CODES, true);

        $layouts = DB::table('attribute_layouts')
            ->where('product_category_id', $categoryId)
            ->where('context', AttributeContext::Quote->value)
            ->get(['id', 'layout']);

        foreach ($layouts as $row) {
            $layout = json_decode((string) $row->layout, true);
            $layout = is_array($layout) ? $layout : [];
            // Keys beside `sections` (canonical_order) stay as they are.
            $kept = [...$layout, ...AttributeLayoutPruner::prune($layout, $keep)];

            if ($kept === $layout) {
                continue;
            }

            DB::table('attribute_layouts')->where('id', $row->id)->update(['layout' => json_encode($kept, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            $pruned++;
        }

        return $pruned;
    }
}
