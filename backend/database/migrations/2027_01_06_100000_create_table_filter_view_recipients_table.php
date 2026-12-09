<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The people a saved table filter is shared with when its visibility is
 * `users` (spec 0455 D-3). Both sides cascade: a recipient disappears with
 * either the filter or the user.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_filter_view_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_filter_view_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['table_filter_view_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_filter_view_recipients');
    }
};
