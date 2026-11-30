<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The parent category entries of the list menus, as the system settings page
 * sets them (spec 0440): per menu module, which parent categories show and in
 * which order. No row = the default (shown, after the saved ones, by name), so
 * the table starts empty and the menus stay as they are until a save.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_category_menu_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('module', 40);
            $table->foreignId('product_category_id')->constrained('product_categories')->cascadeOnDelete();
            $table->unsignedInteger('sort_order');
            $table->boolean('is_enabled');
            $table->timestamps();

            $table->unique(['module', 'product_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_category_menu_entries');
    }
};
