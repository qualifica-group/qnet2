<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data migration of the assistant instructions (ADR 0029): the sections come from the starting text, a copy of
 * it kept in `data/` so that no class of the application is needed: a fresh `migrate` gives the same result
 * whatever the application becomes.
 * The additional text the settings row held before goes at the end of "contesto", unless it was the
 * default of that time (recognised by its hash: the class that held it is going away).
 */
return new class extends Migration
{
    private const string STARTING_TEXT = __DIR__.'/data/2027_01_07_ai_instruction_sections.it.txt';

    /** Heading of the starting text => section key, in the order the sections are composed. */
    private const array HEADINGS = [
        'Ruolo' => 'role',
        'Vincoli' => 'constraints',
        'Contesto' => 'context',
        'Formato' => 'format',
        'Esempi' => 'examples',
        'Risultati da evitare' => 'avoid',
        'Criteri di riuscita' => 'success_criteria',
    ];

    private const string PREVIOUS_DEFAULT_SHA256 = '170ff24fdb4f08622b21d4aa47cf699116e43d36a765d4cb0df7ccab8e4b26be';

    public function up(): void
    {
        $row = DB::table('ai_assistant_settings')->orderBy('id')->first();
        if ($row === null || DB::table('ai_instruction_sections')->exists()) {
            return;
        }

        $sections = $this->startingSections();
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

    /**
     * The sections of the starting text: a line `## <heading>` of the seven starts one; text before the first
     * heading goes in front of the first section. Blank sections are dropped.
     *
     * @return array<string, string>
     */
    private function startingSections(): array
    {
        $sections = [];
        $current = '';
        foreach (preg_split('/\R/', trim((string) file_get_contents(self::STARTING_TEXT))) ?: [] as $line) {
            $key = str_starts_with($line, '## ') ? (self::HEADINGS[substr($line, 3)] ?? null) : null;
            if ($key !== null && ! isset($sections[$key])) {
                $current = $key;
                $sections[$key] = '';

                continue;
            }
            $sections[$current] = ($sections[$current] ?? '').$line."\n";
        }

        $leading = trim($sections[''] ?? '');
        unset($sections['']);
        if ($leading !== '') {
            $first = array_key_first($sections) ?? 'role';
            $sections[$first] = $leading."\n\n".ltrim($sections[$first] ?? '');
        }

        return array_filter(array_map('trim', $sections), fn (string $text): bool => $text !== '');
    }

    /**
     * Nothing to undo: the rows are the data of the sections table, which the migration that created it drops
     * on its own `down()`. Rolling this one back alone leaves them, and `up()` skips a table that already has rows.
     */
    public function down(): void
    {
        // Intentionally empty
    }
};
