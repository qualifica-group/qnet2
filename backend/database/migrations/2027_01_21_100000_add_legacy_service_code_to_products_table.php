<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 0464, D-10: the legacy `services.spec_service` of an imported product, the
 * service code WeA filters the commesse by (`/api/wea/orders?filter_service=`).
 * Null for a product born in qnet-2 (its code comes from its category, D-11) and
 * for a legacy product the legacy left without one. Written by the import only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedTinyInteger('legacy_service_code')->nullable()->after('old_source')->index();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['legacy_service_code']);
            $table->dropColumn('legacy_service_code');
        });
    }
};
