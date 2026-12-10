<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Catalog;

/**
 * The `provider` object of an OpenRouter request (spec 0456, "Fornitori del modello"). The data collection
 * criteria, `require_parameters` and the max price always go through unchanged; the preference decides the rest:
 * none means "the fastest at the moment" (`sort: throughput`), providers mean `order: [them, in order]` with the
 * others allowed to take over. Every position of the chain carries its own preference.
 */
final class OpenRouterRouting
{
    private const array CRITERIA = ['zdr', 'data_collection', 'require_parameters'];

    private const string SORT_FASTEST = 'throughput';

    /**
     * @param  array<string, mixed>  $criteria  the routing settings in the OpenRouter shape
     * @param  list<string>  $preferredProviders
     * @param  array<string, string>|null  $maxPrice
     * @return array<string, mixed>
     */
    public function provider(array $criteria, array $preferredProviders, ?array $maxPrice): array
    {
        $provider = array_intersect_key($criteria, array_flip(self::CRITERIA));

        if ($preferredProviders !== []) {
            $provider += ['order' => $preferredProviders, 'allow_fallbacks' => true];
        } else {
            $provider += ['sort' => self::SORT_FASTEST];
        }

        return filled($maxPrice) ? $provider + ['max_price' => $maxPrice] : $provider;
    }
}
