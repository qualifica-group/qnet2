<?php

declare(strict_types=1);

namespace App\Exports\Runs;

use App\Services\ExportService;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * Resolves the kind of an export run from its `resource` (spec 0465, D-1): a key of config('exports.kinds')
 * (integrations add theirs from their service provider), otherwise a table domain, exported by ExportService.
 */
final class ExportKindRegistry
{
    public function __construct(private readonly Container $container) {}

    public function resolve(string $resource): ExportKind
    {
        /** @var array<string, class-string<ExportKind>> $kinds */
        $kinds = (array) config('exports.kinds', []);

        if (isset($kinds[$resource])) {
            return $this->container->make($kinds[$resource]);
        }

        if (array_key_exists($resource, (array) config('tables.definitions', []))) {
            return $this->container->make(ExportService::class);
        }

        throw new InvalidArgumentException("Unknown export kind [{$resource}].");
    }
}
