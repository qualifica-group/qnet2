<?php

use App\Services\AiAssistant\Settings\AiInstructionSections;

it('splits today\'s instructions into the seven sections and composes the same text back', function () {
    $text = trim(file_get_contents(__DIR__.'/../../../Fixtures/AiAssistant/previous-default-instructions.txt'));
    $sections = AiInstructionSections::fromText($text);

    expect(array_keys($sections->all()))->toBe(AiInstructionSections::KEYS)
        ->and($sections->get('role'))->toStartWith('Sei il collega esperto di QNet')
        ->and($sections->compose())->toBe($text);
});

it('keeps text it cannot place in the section before it, so nothing an admin wrote is lost', function () {
    $text = "Preambolo libero\n\n## Ruolo\nUno\n\n## Titolo nuovo\nDue\n\n## Vincoli\nTre";
    $sections = AiInstructionSections::fromText($text);

    expect($sections->get('role'))->toBe("Preambolo libero\n\nUno\n\n## Titolo nuovo\nDue")
        ->and($sections->get('constraints'))->toBe('Tre');
});

it('composes only the sections that have text, in the fixed order', function () {
    $sections = new AiInstructionSections(['format' => 'B', 'role' => 'A', 'context' => '  ']);

    expect($sections->compose())->toBe("## Ruolo\nA\n\n## Formato\nB");
});

it('rejects a section it does not know', function () {
    new AiInstructionSections(['nope' => 'x']);
})->throws(InvalidArgumentException::class);

it('keeps a text with no known heading as the role', function () {
    expect(AiInstructionSections::fromText("Solo testo\nlibero")->all())->toBe(['role' => "Solo testo\nlibero"]);
});

it('reads an empty text as no sections', function () {
    expect(AiInstructionSections::fromText('')->all())->toBe([])
        ->and((new AiInstructionSections)->compose())->toBe('');
});
