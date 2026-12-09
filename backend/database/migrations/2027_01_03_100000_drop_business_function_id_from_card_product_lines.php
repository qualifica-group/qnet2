<?php

use App\Services\ProductCategories\CategoryHierarchy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0446 (D-8): the business function of a "funzione aziendale + categoria"
 * row of opportunities, projects, campaigns and commesse is computed on the fly
 * from its category, so the stored copy goes. The pair key becomes
 * (owner, category). The user's competence rows (`employment_product_lines`)
 * keep theirs: there the function is a choice, not a derived value.
 *
 * The new unique key is added BEFORE the old one is dropped: on MySQL the owner
 * foreign key needs an index starting with the owner column at every moment.
 * `down` restores the column (nullable: a category may have no function today)
 * filled with the function derived from the category, and the old pair key.
 */
return new class extends Migration
{
    /** Table => owner column. */
    private const array TABLES = [
        'opportunity_product_lines' => 'opportunity_id',
        'project_product_lines' => 'project_id',
        'campaign_product_lines' => 'campaign_id',
        'work_order_product_lines' => 'work_order_id',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table => $owner) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $owner): void {
                $blueprint->unique([$owner, 'product_category_id'], "{$table}_unique_category");
            });

            // The foreign key first: MySQL keeps the column's index while a key uses it.
            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                $blueprint->dropForeign(['business_function_id']);
                $blueprint->dropIndex("{$table}_business_function_id_index");
                $blueprint->dropUnique("{$table}_unique_pair");
                $blueprint->dropColumn('business_function_id');
            });
        }
    }

    public function down(): void
    {
        $functionByCategory = array_map(
            static fn (?array $summary): ?int => $summary['id'] ?? null,
            app(CategoryHierarchy::class)->effectiveBusinessFunctionSummaries(),
        );

        foreach (self::TABLES as $table => $owner) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->foreignId('business_function_id')->nullable()->after('id')->constrained('business_functions')->restrictOnDelete();
            });

            foreach (DB::table($table)->distinct()->pluck('product_category_id') as $categoryId) {
                DB::table($table)->where('product_category_id', $categoryId)
                    ->update(['business_function_id' => $functionByCategory[(int) $categoryId] ?? null]);
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $owner): void {
                $blueprint->index('business_function_id');
                $blueprint->unique([$owner, 'business_function_id', 'product_category_id'], "{$table}_unique_pair");
            });

            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                $blueprint->dropUnique("{$table}_unique_category");
            });
        }
    }
};
