<?php

declare(strict_types=1);

namespace App\Services\Wea\Customers;

use App\Models\CustomFieldValue;
use App\Models\Registry;
use App\Models\Tag;
use Illuminate\Support\Collection;

/**
 * The tags of a page of registries, from the registries `tags` custom field
 * (a list of qnet-2 tag ids), in two queries.
 */
final class CustomerTags
{
    private const string ENTITY = 'registries';

    private const string FIELD = 'tags';

    /**
     * @param  Collection<int, Registry>  $registries
     * @return array<int, list<Tag>> registry id => its tags, in the stored order
     */
    public function forRegistries(Collection $registries): array
    {
        $idsByRegistry = CustomFieldValue::query()
            ->where('entity_type', self::ENTITY)
            ->whereIn('entity_id', $registries->modelKeys())
            ->get(['entity_id', 'values'])
            ->mapWithKeys(static fn (CustomFieldValue $row): array => [$row->entity_id => array_map('intval', (array) ($row->values[self::FIELD] ?? []))]);

        $tags = Tag::query()->whereIn('id', $idsByRegistry->flatten()->unique()->all())->get()->keyBy('id');
        $byRegistry = [];

        foreach ($idsByRegistry as $registryId => $tagIds) {
            $byRegistry[$registryId] = collect($tagIds)->map(static fn (int $id): ?Tag => $tags->get($id))->filter()->values()->all();
        }

        return $byRegistry;
    }
}
