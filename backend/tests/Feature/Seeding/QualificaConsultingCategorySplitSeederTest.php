<?php

use App\Models\BusinessFunction;
use App\Models\Opportunity;
use App\Models\OpportunityProductLine;
use App\Models\ParentCategoryMenuEntry;
use App\Models\ProductCategory;
use App\Models\Quote;
use App\Models\QuoteWorkflow;
use App\Models\QuoteWorkflowCriterion;
use App\Models\User;
use App\Models\UserCategoryTabPreference;
use App\Support\QuoteWorkflows\QuoteCriterionFieldRegistry;
use Database\Seeders\QualificaConsultingCategorySplitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->function = BusinessFunction::factory()->create();
    $this->consulting = ProductCategory::factory()->create([
        'name' => QualificaConsultingCategorySplitSeeder::CATEGORY_NAME,
        'is_reportable' => true,
        'report_columns' => ['telefonate', 'richiami'],
        'manager_labels' => ['2' => 'Operatore Commerciale', '3' => 'Team Back Office'],
    ]);
    $this->appointments = ProductCategory::factory()->create([
        'name' => 'Presa Appuntamenti',
        'parent_id' => $this->consulting->id,
        'business_function_id' => $this->function->id,
        'is_reportable' => true,
        'report_columns' => ['presa_appuntamenti'],
        'manager_labels' => ['3' => 'Back Office Appuntamenti'],
    ]);
    $this->referrals = ProductCategory::factory()->create([
        'name' => 'Segnalazione Commerciale',
        'parent_id' => $this->consulting->id,
        'business_function_id' => $this->function->id,
    ]);
    $this->other = ProductCategory::factory()->create(['name' => 'GDPR']);

    $this->workflow = QuoteWorkflow::factory()->create(['criteria_signature' => QuoteCriterionFieldRegistry::BRANCH_FIELD.':'.$this->consulting->id]);
    QuoteWorkflowCriterion::factory()->create([
        'quote_workflow_id' => $this->workflow->id,
        'field' => QuoteCriterionFieldRegistry::BRANCH_FIELD,
        'value_id' => $this->consulting->id,
    ]);

    $this->boundQuote = function (ProductCategory ...$lineCategories): Quote {
        $opportunity = Opportunity::factory()->create();
        foreach ($lineCategories as $category) {
            OpportunityProductLine::factory()->for($opportunity)->create(['product_category_id' => $category->id]);
        }
        $quote = Quote::factory()->for($opportunity)->create();
        $quote->forceFill(['root_product_category_id' => $this->consulting->id])->save();

        return $quote;
    };
});

it('turns the children into parent categories and deletes Consulenza', function () {
    $this->seed(QualificaConsultingCategorySplitSeeder::class);

    expect(ProductCategory::query()->whereKey($this->consulting->id)->exists())->toBeFalse()
        ->and($this->appointments->fresh()->parent_id)->toBeNull()
        ->and($this->referrals->fresh()->parent_id)->toBeNull();
});

it('keeps the values the children inherited from Consulenza', function () {
    $this->seed(QualificaConsultingCategorySplitSeeder::class);

    $referrals = $this->referrals->fresh();
    $appointments = $this->appointments->fresh();
    expect($referrals->is_reportable)->toBeTrue()
        ->and($referrals->report_columns)->toBe(['telefonate', 'richiami'])
        ->and($referrals->manager_labels)->toEqual([2 => 'Operatore Commerciale', 3 => 'Team Back Office'])
        ->and($appointments->report_columns)->toBe(['presa_appuntamenti'])
        ->and($appointments->manager_labels)->toEqual([2 => 'Operatore Commerciale', 3 => 'Back Office Appuntamenti']);
});

it('binds the offers to the child holding their lines, unbinding the ambiguous ones', function () {
    $referral = ($this->boundQuote)($this->referrals, $this->other);
    $mixed = ($this->boundQuote)($this->referrals, $this->appointments);

    $this->seed(QualificaConsultingCategorySplitSeeder::class);

    expect($referral->fresh()->root_product_category_id)->toBe($this->referrals->id)
        ->and($mixed->fresh()->root_product_category_id)->toBeNull();
});

it('moves the Consulenza quote workflow onto the children business function, statuses untouched', function () {
    $statusIds = $this->workflow->statuses()->pluck('id')->all();

    $this->seed(QualificaConsultingCategorySplitSeeder::class);

    $workflow = $this->workflow->fresh('criteria');
    expect($workflow->criteria->map->only(['field', 'value_id'])->all())->toBe([['field' => 'business_function_id', 'value_id' => $this->function->id]])
        ->and($workflow->criteria_signature)->toBe('business_function_id:'.$this->function->id)
        ->and($workflow->statuses()->pluck('id')->all())->toBe($statusIds);
});

it('gives Consulenza place in the menus and in the favourite tabs to the children', function () {
    foreach ([$this->other, $this->consulting] as $position => $category) {
        ParentCategoryMenuEntry::query()->create(['module' => 'quotes', 'product_category_id' => $category->id, 'sort_order' => $position, 'is_enabled' => true]);
    }
    $preference = UserCategoryTabPreference::query()->create([
        'user_id' => User::factory()->create()->id,
        'module' => 'request-management:root',
        'favorite_category_ids' => [$this->consulting->id, $this->other->id],
        'show_only_favorites' => true,
    ]);

    $this->seed(QualificaConsultingCategorySplitSeeder::class);

    expect(ParentCategoryMenuEntry::query()->where('module', 'quotes')->orderBy('sort_order')->pluck('product_category_id')->all())
        ->toBe([$this->other->id, $this->appointments->id, $this->referrals->id])
        ->and($preference->fresh()->favorite_category_ids)->toBe([$this->appointments->id, $this->referrals->id, $this->other->id]);
});

it('changes nothing when the business function is shared with another category', function () {
    $this->other->update(['business_function_id' => $this->function->id]);
    $quote = ($this->boundQuote)($this->referrals);

    expect(fn () => $this->seed(QualificaConsultingCategorySplitSeeder::class))->toThrow(RuntimeException::class);

    expect(ProductCategory::query()->whereKey($this->consulting->id)->exists())->toBeTrue()
        ->and($this->referrals->fresh()->parent_id)->toBe($this->consulting->id)
        ->and($quote->fresh()->root_product_category_id)->toBe($this->consulting->id);
});

it('does nothing on a re-run', function () {
    $this->seed(QualificaConsultingCategorySplitSeeder::class);
    $this->seed(QualificaConsultingCategorySplitSeeder::class);

    expect($this->referrals->fresh()->parent_id)->toBeNull()
        ->and(ProductCategory::query()->count())->toBe(3);
});
