<?php

use App\Models\AiFallbackModel;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelPrices;
use App\Services\AiAssistant\Fallback\FallbackChainService;
use App\Services\AiAssistant\Fallback\InvalidFallbackChainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

function serviceModel(string $id): ModelDescriptor
{
    return new ModelDescriptor($id, $id, 'acme', null, 100000, null, [], [], null, false, true, new ModelPrices);
}

function checkAndReplace(FallbackChainService $service, ModelDescriptor $main, array $reserveIds, array $catalog): void
{
    $service->check($main, $reserveIds, $catalog);
    $service->replace($reserveIds);
}

it('saves the reserves at positions 1 to 4 in the given order', function () {
    $main = serviceModel('a/main');
    $catalog = [$main, serviceModel('a/one'), serviceModel('a/two')];
    $service = app(FallbackChainService::class);

    checkAndReplace($service, $main, ['a/two', 'a/one'], $catalog);

    expect(AiFallbackModel::query()->orderBy('position')->pluck('model_id', 'position')->all())
        ->toBe([1 => 'a/two', 2 => 'a/one'])
        ->and(array_map(fn ($r) => $r->modelId, $service->reserves()))->toBe(['a/two', 'a/one']);
});

it('replaces the previous list, and an empty list clears it', function () {
    $main = serviceModel('a/main');
    $catalog = [$main, serviceModel('a/one'), serviceModel('a/two')];
    $service = app(FallbackChainService::class);

    checkAndReplace($service, $main, ['a/one', 'a/two'], $catalog);
    checkAndReplace($service, $main, ['a/two'], $catalog);
    expect(array_map(fn ($r) => $r->modelId, $service->reserves()))->toBe(['a/two']);

    checkAndReplace($service, $main, [], $catalog);
    expect(array_map(fn ($r) => $r->modelId, $service->reserves()))->toBe([])->and(AiFallbackModel::query()->count())->toBe(0);
});

it('refuses an invalid list with the rejections and leaves the saved list unchanged', function () {
    $main = serviceModel('a/main');
    $catalog = [$main, serviceModel('a/one')];
    $service = app(FallbackChainService::class);
    checkAndReplace($service, $main, ['a/one'], $catalog);

    try {
        checkAndReplace($service, $main, ['a/main'], $catalog);
        $this->fail('expected an exception');
    } catch (InvalidFallbackChainException $e) {
        expect(array_map(fn ($r) => $r->code, $e->rejections))->toBe(['same_as_main']);
    }

    expect(array_map(fn ($r) => $r->modelId, $service->reserves()))->toBe(['a/one']);
});

it('leaves the saved list unchanged when its activity row cannot be written', function () {
    $main = serviceModel('a/main');
    $catalog = [$main, serviceModel('a/one'), serviceModel('a/two')];
    $service = app(FallbackChainService::class);
    checkAndReplace($service, $main, ['a/one'], $catalog);

    Activity::creating(fn () => throw new RuntimeException('log down'));
    try {
        expect(fn () => checkAndReplace($service, $main, ['a/two'], $catalog))->toThrow(RuntimeException::class);
    } finally {
        Activity::flushEventListeners();
    }

    expect(array_map(fn ($r) => $r->modelId, $service->reserves()))->toBe(['a/one']);
});
