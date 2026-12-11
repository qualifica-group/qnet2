<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The instructions live in `ai_instruction_sections` (ADR 0029): the single text of the settings row, read
 * by the data migration `seed_ai_instruction_sections_from_settings_row`, is not used any more. Rolled back,
 * the text is rebuilt from the sections (each under its `## ` heading), so the rollback loses no instruction.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_assistant_settings', function (Blueprint $table): void {
            $table->dropColumn('instructions');
        });
    }

    /** Section key => heading of the composed text, in the order they are composed. */
    private const array HEADINGS = [
        'role' => 'Ruolo',
        'constraints' => 'Vincoli',
        'context' => 'Contesto',
        'format' => 'Formato',
        'examples' => 'Esempi',
        'avoid' => 'Risultati da evitare',
        'success_criteria' => 'Criteri di riuscita',
    ];

    /**
     * MySQL refuses a default on a text column: the column is added empty, filled, then made required as it was.
     * Medium, because the sections together can outgrow the 64 KB of a text column.
     */
    public function down(): void
    {
        Schema::table('ai_assistant_settings', function (Blueprint $table): void {
            $table->mediumText('instructions')->nullable();
        });

        DB::table('ai_assistant_settings')->update(['instructions' => $this->composedInstructions()]);

        Schema::table('ai_assistant_settings', function (Blueprint $table): void {
            $table->mediumText('instructions')->nullable(false)->change();
        });
    }

    private function composedInstructions(): string
    {
        if (! Schema::hasTable('ai_instruction_sections')) {
            return '';
        }

        $saved = DB::table('ai_instruction_sections')->pluck('content', 'section')->all();
        $parts = [];
        foreach (self::HEADINGS as $key => $heading) {
            if (isset($saved[$key])) {
                $parts[] = '## '.$heading."\n".$saved[$key];
            }
        }

        return implode("\n\n", $parts);
    }
};
