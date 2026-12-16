<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0462, D-1: the six responsibles of a company site drive automations, so
 * they are native columns instead of custom fields. Their values are carried
 * over by QualificaCompanySiteLegacyDataSeeder.
 */
return new class extends Migration
{
    private const array COLUMNS = [
        'accounting_manager_id',
        'responsible_rda_id',
        'responsible_tickets_id',
        'responsible_validation_contracts_id',
        'responsible_validation_contracts_two_id',
        'responsible_proforma_id',
    ];

    public function up(): void
    {
        Schema::table('company_sites', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                $table->foreignId($column)->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('company_sites', function (Blueprint $table) {
            // By column, not by name: SQLite (the test database) drops a foreign key only that way.
            foreach (self::COLUMNS as $column) {
                $table->dropForeign([$column]);
            }

            $table->dropColumn(self::COLUMNS);
        });
    }
};
