<?php

declare(strict_types=1);

use App\Enums\AttributeContext;
use App\Models\Attribute;
use App\Models\ProductCategory;
use App\Services\ProductCategories\CategoryHierarchy;
use Database\Seeders\QualificaAppointmentDateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function appointmentDateIsEffectiveOn(ProductCategory $category): bool
{
    return app(CategoryHierarchy::class)->effectiveAttributes($category, AttributeContext::Quote)
        ->contains(fn (array $row): bool => $row['code'] === 'sales_appointment_date');
}

it('adds "Data appuntamento" to the commercial roots and to Formazione > Autofinanziato only', function (): void {
    $iso = ProductCategory::factory()->create(['name' => 'ISO']);
    $isoConsulting = ProductCategory::factory()->childOf($iso)->create(['name' => 'ISO - Consulenza']);
    $training = ProductCategory::factory()->create(['name' => 'Formazione']);
    $selfFunded = ProductCategory::factory()->childOf($training)->create(['name' => 'Autofinanziato']);
    $selfFundedRegion = ProductCategory::factory()->childOf($selfFunded)->create(['name' => 'Autofinanziato - Campania']);
    $dil = ProductCategory::factory()->childOf($training)->create(['name' => 'DIL']);
    $excluded = collect(['APL', 'Progettazione', 'Segnalazione Commerciale', 'Costi', '[OLD] ISO'])
        ->map(fn (string $name): ProductCategory => ProductCategory::factory()->create(['name' => $name]));
    $nestedIsoName = ProductCategory::factory()->childOf($excluded->first())->create(['name' => 'ISO']);

    $this->seed(QualificaAppointmentDateSeeder::class);
    $this->seed(QualificaAppointmentDateSeeder::class);

    $attribute = Attribute::query()->where('code', 'sales_appointment_date')->sole();

    expect($attribute->name)->toBe('Data appuntamento')
        ->and($attribute->type)->toBe('date')
        ->and($attribute->categories()->count())->toBe(2)
        ->and(appointmentDateIsEffectiveOn($isoConsulting))->toBeTrue()
        ->and(appointmentDateIsEffectiveOn($selfFundedRegion))->toBeTrue()
        ->and(appointmentDateIsEffectiveOn($training))->toBeFalse()
        ->and(appointmentDateIsEffectiveOn($dil))->toBeFalse()
        ->and(appointmentDateIsEffectiveOn($nestedIsoName))->toBeFalse()
        ->and($excluded->filter(fn (ProductCategory $category): bool => appointmentDateIsEffectiveOn($category)))->toBeEmpty();
});
