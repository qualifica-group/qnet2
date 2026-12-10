<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

/**
 * A family (OpenRouter author, Anthropic line, ...) as the aggregate of its models (spec 0456): the
 * backend computes it, the first grid of the OpenRouter view shows it.
 */
final readonly class ModelFamily
{
    public function __construct(
        public string $name,
        public int $modelCount,
        public ?string $latestReleaseAt,
    ) {}

    /**
     * Families by the date of their newest model, newest first (families without a date last, by name).
     *
     * @param  list<ModelDescriptor>  $models
     * @return list<self>
     */
    public static function aggregate(array $models): array
    {
        $groups = [];
        foreach ($models as $model) {
            $groups[$model->family][] = $model->releasedAt;
        }

        $families = [];
        foreach ($groups as $name => $dates) {
            $families[] = new self((string) $name, count($dates), ($dated = array_filter($dates)) === [] ? null : max($dated));
        }
        usort($families, fn (self $a, self $b): int => [$b->latestReleaseAt ?? '', $a->name] <=> [$a->latestReleaseAt ?? '', $b->name]);

        return $families;
    }

    /**
     * @return array{name: string, model_count: int, latest_release_at: string|null}
     */
    public function toArray(): array
    {
        return ['name' => $this->name, 'model_count' => $this->modelCount, 'latest_release_at' => $this->latestReleaseAt];
    }
}
