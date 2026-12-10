<?php

use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Fallback\FallbackChainValidator;

// ADR 0031 rules 1 and 3: the chain is checked when it is saved, with a fixed text for each refusal.

/** @param  list<ModelInput>  $inputs */
function descriptor(string $id, array $inputs = [ModelInput::Text], string $family = 'acme'): ModelDescriptor
{
    return new ModelDescriptor($id, $id, $family, null, 100000, null, $inputs, [], null, false, true, new ModelPrices);
}

function catalogOf(ModelDescriptor ...$models): array
{
    return array_values($models);
}

/** @return list<array{int, string}> */
function codes(array $rejections): array
{
    return array_map(fn ($r) => [$r->position, $r->code], $rejections);
}

it('accepts an empty chain and a valid one', function () {
    $main = descriptor('a/main');
    $catalog = catalogOf($main, descriptor('a/one'), descriptor('a/two'));

    expect((new FallbackChainValidator)->validate($main, [], $catalog))->toBe([])
        ->and((new FallbackChainValidator)->validate($main, ['a/one', 'a/two'], $catalog))->toBe([]);
});

it('refuses more than four reserves', function () {
    $main = descriptor('a/main');
    $ids = ['a/1', 'a/2', 'a/3', 'a/4', 'a/5'];
    $catalog = catalogOf($main, ...array_map(fn ($id) => descriptor($id), $ids));

    $rejections = (new FallbackChainValidator)->validate($main, $ids, $catalog);

    expect(codes($rejections))->toBe([[5, 'too_many']])
        ->and($rejections[0]->message)->toBe(__('ai_fallback.too_many', ['max' => 4]));
});

it('refuses a model outside the catalog of the active service', function () {
    $main = descriptor('a/main');

    expect(codes((new FallbackChainValidator)->validate($main, ['other/model'], catalogOf($main))))
        ->toBe([[1, 'unknown_model']]);
});

it('refuses a duplicate and the main model', function () {
    $main = descriptor('a/main');
    $catalog = catalogOf($main, descriptor('a/one'));

    expect(codes((new FallbackChainValidator)->validate($main, ['a/one', 'a/one', 'a/main'], $catalog)))
        ->toBe([[2, 'duplicate'], [3, 'same_as_main']]);
});

it('refuses a reserve that does not accept every input of the main model', function () {
    $main = descriptor('a/main', [ModelInput::Text, ModelInput::Image, ModelInput::Document]);
    $catalog = catalogOf(
        $main,
        descriptor('a/text-only'),
        descriptor('a/image', [ModelInput::Text, ModelInput::Image]),
        descriptor('a/all', [ModelInput::Text, ModelInput::Image, ModelInput::Document, ModelInput::Audio]),
    );

    $rejections = (new FallbackChainValidator)->validate($main, ['a/text-only', 'a/image', 'a/all'], $catalog);

    expect(codes($rejections))->toBe([[1, 'missing_inputs'], [2, 'missing_inputs']])
        ->and($rejections[0]->message)->toBe(__('ai_fallback.missing_inputs', ['inputs' => 'image, document']));
});

it('reports every problem of the list, not only the first', function () {
    $main = descriptor('a/main');
    $catalog = catalogOf($main, descriptor('a/one'));

    expect(codes((new FallbackChainValidator)->validate($main, ['x/y', 'a/main', 'a/one'], $catalog)))
        ->toBe([[1, 'unknown_model'], [2, 'same_as_main']]);
});

// Giudice giro 2, A4-1: the audio of the main model is an input the reserve must take too.
it('refuses a reserve without the audio the main model takes', function () {
    $main = descriptor('a/main', [ModelInput::Text, ModelInput::Audio]);
    $catalog = catalogOf($main, descriptor('a/no-audio'), descriptor('a/audio', [ModelInput::Text, ModelInput::Audio]));

    $rejections = (new FallbackChainValidator)->validate($main, ['a/no-audio', 'a/audio'], $catalog);

    expect(codes($rejections))->toBe([[1, 'missing_inputs']])
        ->and($rejections[0]->message)->toBe(__('ai_fallback.missing_inputs', ['inputs' => 'audio']));
});

// Giudice giro 2, A4-2: the chain of OpenRouter mixes families; the validator must not look at them.
it('accepts reserves of other families than the main model', function () {
    $main = descriptor('a/main', family: 'alpha');
    $catalog = catalogOf($main, descriptor('b/one', family: 'beta'), descriptor('c/two', family: 'gamma'));

    expect((new FallbackChainValidator)->validate($main, ['b/one', 'c/two'], $catalog))->toBe([]);
});
