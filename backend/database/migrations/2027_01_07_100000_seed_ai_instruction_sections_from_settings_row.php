<?php

use App\Services\AiAssistant\Instructions\AiStartingInstructions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data migration of the assistant instructions (ADR 0029): the sections come from the starting text.
 * The additional text the settings row held before goes at the end of "contesto", unless it was the
 * default of that time (recognised by its hash: the class that held it is going away).
 */
return new class extends Migration
{
    private const string PREVIOUS_DEFAULT_SHA256 = '170ff24fdb4f08622b21d4aa47cf699116e43d36a765d4cb0df7ccab8e4b26be';

    public function up(): void
    {
        $row = DB::table('ai_assistant_settings')->orderBy('id')->first();
        if ($row === null || DB::table('ai_instruction_sections')->exists()) {
            return;
        }

        $sections = AiStartingInstructions::sections()->all();
        $previous = trim(str_replace("\r\n", "\n", (string) $row->instructions));
        if ($previous !== '' && hash('sha256', $previous) !== self::PREVIOUS_DEFAULT_SHA256) {
            // A "## " line inside a section would be read as the start of another one
            $sections['context'] .= "\n\n".preg_replace('/^## /m', '### ', $previous);
        }

        $now = now();
        DB::table('ai_instruction_sections')->insert(array_map(
            fn (string $key): array => ['section' => $key, 'content' => $sections[$key], 'created_at' => $now, 'updated_at' => $now],
            array_keys($sections),
        ));
    }

    public function down(): void
    {
        // The sections table is dropped by the migration that created it
    }
};
