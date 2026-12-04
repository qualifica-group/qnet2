<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The people a saved report filter is shared with when its visibility is
 * `users` (spec 0455 D-3). Both sides cascade: a recipient disappears with
 * either the filter or the user.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_filter_view_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_filter_view_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // Explicit name: the generated one is 66 characters, over MySQL's 64.
            $table->unique(['report_filter_view_id', 'user_id'], 'report_filter_view_recipients_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_filter_view_recipients');
    }
};
