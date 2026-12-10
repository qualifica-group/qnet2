<?php

use App\Models\AiAssistantSetting;
use App\Models\AiInstructionSection;
use App\Models\AiOperatingParameterSetting;
use App\Services\AiAssistant\Instructions\AiInstructionSectionService;
use App\Services\AiAssistant\Instructions\AiStartingInstructions;
use App\Services\AiAssistant\Settings\AiAssistantSettingsService;
use App\Services\AiAssistant\Settings\AiInstructionSections;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function instructionMigration(): Migration
{
    return require database_path('migrations/2027_01_07_100000_seed_ai_instruction_sections_from_settings_row.php');
}

/** The row as it was before the column was dropped: the data migration reads the old text from it. */
function rowWithOldInstructions(string $text): void
{
    Schema::table('ai_assistant_settings', fn (Blueprint $table) => $table->text('instructions')->default(''));
    AiAssistantSetting::query()->create(['enabled' => true, 'model_id' => 'x/y', 'routing_zdr' => true, 'routing_data_collection' => 'deny', 'routing_require_parameters' => true]);
    DB::table('ai_assistant_settings')->update(['instructions' => $text]);
}

it('has a starting text with the seven sections, each inside the configured limit', function () {
    $sections = AiStartingInstructions::sections();

    expect(array_keys($sections->all()))->toBe(AiInstructionSections::KEYS)
        ->and(AiInstructionSections::fromText($sections->compose())->all())->toBe($sections->all());
    foreach ($sections->all() as $text) {
        expect(mb_strlen($text))->toBeLessThanOrEqual((int) config('ai-assistant.settings.instructions_max_chars'));
    }
});

it('keeps in the starting text the rules of the old core and the new ones', function (string $needle) {
    expect(AiStartingInstructions::text())->toContain($needle);
})->with([
    '<page_guide>', 'Non inventare mai', 'prepare_write', 'list_records', 'search_operations', 'run_read_code',
    'Domanda di guida', 'Azione sui dati', 'Messaggio misto', 'ELI5', 'ASD-STE100', 'al massimo 20 parole',
    'forma attiva', 'imperativo', 'Un termine per concetto', 'soglia', 'pulsante «Conferma»', 'read_guide',
    'Criteri di riuscita', 'troncato', 'mascherato', 'tabella Markdown',
    'non chiamare `prepare_write` finché la persona non ha risposto', 'Per una domanda di guida non leggerlo', 'quando c\'è un\'anteprima',
]);

it('composes the saved sections after the starting text is seeded, the same text on every call', function () {
    $service = app(AiInstructionSectionService::class);
    $service->restoreAll();

    $first = $service->effective()->compose();
    expect($first)->toBe(AiStartingInstructions::text())
        ->and($service->effective()->compose())->toBe($first);
});

it('saves one section and leaves the others untouched', function () {
    $service = app(AiInstructionSectionService::class);
    $service->restoreAll();

    $service->save('role', "  Sei l'assistente di prova.  ");

    $sections = $service->effective();
    expect($sections->get('role'))->toBe("Sei l'assistente di prova.")
        ->and($sections->get('constraints'))->toBe(AiStartingInstructions::sections()->get('constraints'))
        ->and(AiInstructionSection::query()->count())->toBe(7);
});

it('rejects a section over the limit from the operating parameters, and keeps the saved text', function () {
    $service = app(AiInstructionSectionService::class);
    $service->restoreAll();
    AiOperatingParameterSetting::query()->create(['values' => ['settings.instructions_max_chars' => 1000]]);

    expect(fn () => $service->save('role', str_repeat('a', 1001)))->toThrow(ValidationException::class);
    $service->save('role', str_repeat('a', 1000));

    expect(mb_strlen($service->effective()->get('role')))->toBe(1000);
});

it('refuses to restore a starting text longer than the limit, so a later save is not blocked', function () {
    $service = app(AiInstructionSectionService::class);
    $service->restoreAll();
    $service->save('context', 'Corto');
    AiOperatingParameterSetting::query()->create(['values' => ['settings.instructions_max_chars' => 1000]]);

    expect(fn () => $service->restore('context'))->toThrow(ValidationException::class)
        ->and($service->effective()->get('context'))->toBe('Corto');
});

it('rejects a section key it does not know', function () {
    app(AiInstructionSectionService::class)->save('nope', 'x');
})->throws(ValidationException::class);

it('restores one section to the starting text and then all of them', function () {
    $service = app(AiInstructionSectionService::class);
    $service->restoreAll();
    $service->save('role', 'Uno');
    $service->save('format', 'Due');

    $service->restore('role');
    expect($service->effective()->get('role'))->toBe(AiStartingInstructions::sections()->get('role'))
        ->and($service->effective()->get('format'))->toBe('Due');

    $service->restoreAll();
    expect($service->effective()->compose())->toBe(AiStartingInstructions::text());
});

it('reads the starting text while no section is saved', function () {
    expect(app(AiInstructionSectionService::class)->effective()->compose())->toBe(AiStartingInstructions::text());
});

it('seeds the seven sections from the starting text when the settings row is created, once', function () {
    $settings = app(AiAssistantSettingsService::class);

    $settings->current();
    AiInstructionSection::query()->where('section', 'role')->update(['content' => 'Modificato']);
    $settings->current();

    expect(AiAssistantSetting::query()->count())->toBe(1)
        ->and(AiInstructionSection::query()->pluck('section')->all())->toEqualCanonicalizing(AiInstructionSections::KEYS)
        ->and(AiInstructionSection::query()->where('section', 'context')->value('content'))->toBe(AiStartingInstructions::sections()->get('context'))
        ->and(AiInstructionSection::query()->where('section', 'role')->value('content'))->toBe('Modificato');
});

it('migrates the row: sections from the frozen copy of the starting text, a customised old text goes at the end of the context', function () {
    rowWithOldInstructions("## Ruolo\nSei un altro.\n\nRegola nostra.");

    instructionMigration()->up();

    $saved = AiInstructionSection::query()->pluck('content', 'section')->all();
    $starting = frozenMigrationSections();
    expect(array_keys($saved))->toEqualCanonicalizing(AiInstructionSections::KEYS)
        ->and($saved['role'])->toBe($starting->get('role'))
        ->and($saved['context'])->toStartWith($starting->get('context'))
        ->and($saved['context'])->toEndWith("### Ruolo\nSei un altro.\n\nRegola nostra.");
});

it('migrates the row without adding the old text when it was the old default, and is idempotent', function () {
    rowWithOldInstructions(trim(file_get_contents(base_path('tests/Fixtures/AiAssistant/previous-default-instructions.txt'))));

    instructionMigration()->up();
    AiInstructionSection::query()->where('section', 'role')->update(['content' => 'Modificato']);
    instructionMigration()->up();

    expect(AiInstructionSection::query()->where('section', 'context')->value('content'))->toBe(frozenMigrationSections()->get('context'))
        ->and(AiInstructionSection::query()->where('section', 'role')->value('content'))->toBe('Modificato');
});

it('migrates nothing when there is no settings row', function () {
    instructionMigration()->up();

    expect(AiInstructionSection::query()->count())->toBe(0);
});

it('seeds the seven sections from its own copy of the starting text, not from a class of the application', function () {
    rowWithOldInstructions('');

    instructionMigration()->up();

    $copy = file_get_contents(database_path('migrations/data/2027_01_07_ai_instruction_sections.it.txt'));
    expect(AiInstructionSection::query()->pluck('content', 'section')->all())->toBe(AiInstructionSections::fromText($copy)->all())
        ->and(file_get_contents(database_path('migrations/2027_01_07_100000_seed_ai_instruction_sections_from_settings_row.php')))->not->toContain('AiStartingInstructions');
});

it('rolls back the drop of the instructions column with the text rebuilt from the sections', function () {
    $drop = require database_path('migrations/2027_01_08_100000_drop_instructions_from_ai_assistant_settings.php');
    app(AiAssistantSettingsService::class)->current();
    AiInstructionSection::query()->delete();
    AiInstructionSection::query()->create(['section' => 'role', 'content' => 'Sei un assistente.']);
    AiInstructionSection::query()->create(['section' => 'format', 'content' => 'Breve.']);

    $drop->down();

    expect(DB::table('ai_assistant_settings')->value('instructions'))->toBe("## Ruolo\nSei un assistente.\n\n## Formato\nBreve.");
    $drop->up();
    expect(Schema::hasColumn('ai_assistant_settings', 'instructions'))->toBeFalse();
});

it('restores every section or none', function () {
    $service = app(AiInstructionSectionService::class);
    $service->restoreAll();
    $service->save('role', 'Testo cambiato.');

    $calls = 0;
    AiInstructionSection::saving(function () use (&$calls) {
        if (++$calls === 3) {
            throw new RuntimeException('database down');
        }
    });
    try {
        expect(fn () => $service->restoreAll())->toThrow(RuntimeException::class);
    } finally {
        AiInstructionSection::flushEventListeners();
    }

    expect($service->effective()->get('role'))->toBe('Testo cambiato.');
});

/** The migration seeds from its own copy, which stays as it was when the migration was written while the starting text evolves. */
function frozenMigrationSections(): AiInstructionSections
{
    return AiInstructionSections::fromText(file_get_contents(database_path('migrations/data/2027_01_07_ai_instruction_sections.it.txt')));
}
