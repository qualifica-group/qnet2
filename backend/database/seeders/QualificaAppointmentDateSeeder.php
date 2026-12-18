<?php

namespace Database\Seeders;

use App\Enums\AttributeContext;
use App\Models\ProductCategory;
use Database\Seeders\Concerns\SeedsCategoryAttributes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-shot (user request 2026-12-17, Gestione Richieste):
 * `php artisan db:seed --class=QualificaAppointmentDateSeeder --force`.
 *
 * Sales staff record the appointment date when a request moves to
 * "Appuntamento Fissato", as they did on Smartsheet: adds the "Data
 * appuntamento" date attribute in the Offerta context to every commercial root
 * except Progettazione, APL, Formazione and Segnalazione Commerciale; under
 * Formazione only "Autofinanziato" gets it. Sub-categories inherit it, so each
 * tab shows it as an editable column. Costi, FOR_ALUNNI- and the [OLD] roots
 * are not commercial tabs and are left out. Only adds (attribute looked up by
 * code, assignment skipped when present): re-running it changes nothing.
 */
class QualificaAppointmentDateSeeder extends Seeder
{
    use SeedsCategoryAttributes;

    public const array APPOINTMENT_DATE = ['code' => 'sales_appointment_date', 'name' => 'Data appuntamento', 'type' => 'date'];

    /** @var list<string> */
    public const array ROOT_CATEGORIES = [
        'Accreditamenti',
        'Avvalimenti',
        'Finanza Agevolata',
        'Gare',
        'GDPR',
        'ISO',
        'Istruzione',
        'No categoria',
        'Presa Appuntamenti',
        'Sicurezza',
        'SOA',
        'TRAVEL',
    ];

    public const string TRAINING_ROOT = 'Formazione';

    public const string SELF_FUNDED_CATEGORY = 'Autofinanziato';

    public function run(): void
    {
        DB::transaction(function (): void {
            $categories = [...$this->rootCategories(), ...$this->selfFundedCategory()];

            foreach ($categories as $category) {
                $this->seedCategoryAttributes($category, [self::APPOINTMENT_DATE], AttributeContext::Quote);
            }

            $this->command?->info(sprintf('"Data appuntamento" assegnata a %d categorie.', count($categories)));
        });
    }

    /**
     * @return list<ProductCategory>
     */
    private function rootCategories(): array
    {
        $found = ProductCategory::query()->whereNull('parent_id')->whereIn('name', self::ROOT_CATEGORIES)->get();

        foreach (array_diff(self::ROOT_CATEGORIES, $found->pluck('name')->all()) as $missing) {
            $this->command?->warn("{$missing}: categoria radice non trovata, saltata.");
        }

        return $found->values()->all();
    }

    /**
     * @return list<ProductCategory>
     */
    private function selfFundedCategory(): array
    {
        $category = ProductCategory::query()
            ->where('name', self::SELF_FUNDED_CATEGORY)
            ->whereHas('parent', fn ($parent) => $parent->whereNull('parent_id')->where('name', self::TRAINING_ROOT))
            ->first();

        if ($category === null) {
            $this->command?->warn(self::TRAINING_ROOT.' > '.self::SELF_FUNDED_CATEGORY.': categoria non trovata, saltata.');

            return [];
        }

        return [$category];
    }
}
