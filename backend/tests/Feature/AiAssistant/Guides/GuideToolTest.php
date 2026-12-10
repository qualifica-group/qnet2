<?php

use App\Services\AiAssistant\Guides\GuideBundleReader;
use App\Services\AiAssistant\Guides\GuideIndexEntry;
use App\Services\AiAssistant\Guides\GuideTool;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function guide_tool_index(string ...$keys): array
{
    return array_map(fn (string $key) => new GuideIndexEntry($key, ucfirst($key), 'Gruppo', "Gruppo > {$key}"), $keys);
}

it('is a read-only tool in the neutral format with a key or a query argument', function () {
    $definition = app(GuideTool::class)->definition();

    expect($definition->name)->toBe(GuideTool::NAME)
        ->and($definition->parameters['type'])->toBe('object')
        ->and($definition->parameters['required'])->toBe([])
        ->and($definition->parameters['properties']['key']['type'])->toBe('string')
        ->and($definition->parameters['properties']['query']['type'])->toBe('string')
        ->and($definition->parameters['additionalProperties'])->toBeFalse();
});

it('returns the guide of another page when its key is in the index of the message', function () {
    $it = app(GuideTool::class)->run('work-orders', guide_tool_index('quotes', 'work-orders'), 'it');
    $en = app(GuideTool::class)->run('work-orders', guide_tool_index('work-orders'), 'en');

    expect($it)->toContain('Commesse')->and($en)->not->toBe($it)->and($en)->toContain('Work orders');
});

it('refuses with a fixed text a key outside the index, even if the guide exists', function () {
    $tool = app(GuideTool::class);

    expect($tool->run('work-orders', guide_tool_index('quotes'), 'it'))->toBe(GuideTool::REFUSAL)
        ->and($tool->run('Work-Orders', guide_tool_index('work-orders'), 'it'))->toBe(GuideTool::REFUSAL)
        ->and($tool->run('quotes', [], 'it'))->toBe(GuideTool::REFUSAL);
});

it('refuses the same way a key that is in the index but has no guide in the bundle', function () {
    expect(app(GuideTool::class)->run('not-authored', guide_tool_index('not-authored'), 'it'))->toBe(GuideTool::REFUSAL);
});

it('cuts the guide to the configured size', function () {
    config(['ai-assistant.guide_max_chars' => 200]);

    expect(mb_strlen(app(GuideTool::class)->run('work-orders', guide_tool_index('work-orders'), 'it')))->toBe(200);
});

it('cuts the guide to the size saved in the advanced settings', function () {
    app(AiOperatingParametersService::class)->save(['guide_max_chars' => 1000]);

    expect(mb_strlen(app(GuideTool::class)->run('work-orders', guide_tool_index('work-orders'), 'it')))->toBe(1000);
});

it('never calls the connector or any other service', function () {
    Http::fake();

    app(GuideTool::class)->run('work-orders', guide_tool_index('work-orders'), 'it');

    Http::assertNothingSent();
});

it('reads the bundle once and fails loudly when the file is missing or broken', function () {
    expect(fn () => (new GuideBundleReader('/nonexistent/guides.json'))->bundle())->toThrow(RuntimeException::class);

    $path = tempnam(sys_get_temp_dir(), 'guides');
    file_put_contents($path, '{"version":2}');
    expect(fn () => (new GuideBundleReader($path))->bundle())->toThrow(InvalidArgumentException::class);
    unlink($path);
});
