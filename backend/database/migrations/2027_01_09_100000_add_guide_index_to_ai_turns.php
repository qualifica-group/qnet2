<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The guide index sent with the message (spec 0456): the guides the person could see, kept on the turn so
 * that the tool `read_guide` answers only for those keys, also when the turn resumes after a confirmation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_turns', function (Blueprint $table) {
            $table->json('guide_index')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ai_turns', function (Blueprint $table) {
            $table->dropColumn('guide_index');
        });
    }
};
