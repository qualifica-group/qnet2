<?php

namespace Database\Seeders;

use App\Enums\AttributeContext;
use App\Enums\LayoutFormScope;
use App\Models\ProductCategory;
use App\Services\ProductCategories\AttributeLayoutService;
use Database\Seeders\Concerns\RetiresAttributes;
use Database\Seeders\Concerns\SeedsAttributeLayouts;
use Database\Seeders\Concerns\SeedsCategoryAttributes;
use Database\Seeders\QualificaCatalog\AplInternshipAttributeCatalogue;
use Database\Seeders\QualificaCatalog\ApprenticeshipAttributeCatalogue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-shot (user request 2026-11-30):
 * `php artisan db:seed --class=QualificaAplPracticeChecklistSeeder --force`.
 *
 * Replaces the offer fields ("Informazioni aggiuntive") of "Tirocinio" and
 * "Apprendistato" with the "Prima della lavorazione" checklists of the APL
 * sheet (AplInternshipAttributeCatalogue, ApprenticeshipAttributeCatalogue).
 * Per category: the old fields leave the category and its form
 * (RetiresAttributes, this category only: the fields shared with other
 * categories stay there), the new ones are created and assigned, the offer
 * form is rewritten whatever is stored.
 *
 * The old field rows and the values the offers carry are kept, only hidden:
 * the same code assigned again shows them back. One transaction; a second
 * run finds everything in place and changes nothing.
 */
class QualificaAplPracticeChecklistSeeder extends Seeder
{
    use RetiresAttributes;
    use SeedsAttributeLayouts;
    use SeedsCategoryAttributes;

    /**
     * Category name => [its new fields, the fields they replace, its offer form].
     *
     * @var array<string, array{0: list<array<string, mixed>>, 1: list<string>, 2: list<array{0: string, 1: string, 2: list<list<string>>, 3: array<string, mixed>}>}>
     */
    private const array PRACTICES = [
        AplInternshipAttributeCatalogue::CATEGORY => [
            AplInternshipAttributeCatalogue::ATTRIBUTES,
            AplInternshipAttributeCatalogue::RETIRED_ATTRIBUTES,
            AplInternshipAttributeCatalogue::SECTIONS,
        ],
        ApprenticeshipAttributeCatalogue::CATEGORY => [
            ApprenticeshipAttributeCatalogue::ATTRIBUTES,
            ApprenticeshipAttributeCatalogue::RETIRED_ATTRIBUTES,
            ApprenticeshipAttributeCatalogue::SECTIONS,
        ],
    ];

    public function __construct(private readonly AttributeLayoutService $layouts) {}

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::PRACTICES as $categoryName => [$attributes, $retired, $sections]) {
                $category = ProductCategory::query()->where('name', $categoryName)->first();

                if ($category === null) {
                    $this->command?->warn(sprintf('No "%s" category: skipped.', $categoryName));

                    continue;
                }

                // Step 1: the old fields out of the category and its form.
                $this->retireCategoryAttributeCodes($category, $retired, AttributeContext::Quote);

                // Step 2: the new fields, before the form validates its codes against them.
                $this->seedCategoryAttributes($category, $attributes, AttributeContext::Quote);

                // Step 3: the form, rewritten whatever is stored.
                $this->layouts->upsert($category, AttributeContext::Quote, LayoutFormScope::All, ['sections' => $this->sections($sections)]);

                $this->command?->info(sprintf('"%s": offer fields replaced by the "Prima della lavorazione" checklist.', $categoryName));
            }
        });
    }

    /**
     * @param  list<array{0: string, 1: string, 2: list<list<string>>, 3: array<string, mixed>}>  $definitions
     * @return list<array<string, mixed>>
     */
    private function sections(array $definitions): array
    {
        return array_map(
            fn (array $definition, int $index): array => $this->layoutSection($definition[0], $definition[1], $definition[2], $index, $definition[3]),
            $definitions,
            array_keys($definitions),
        );
    }
}
