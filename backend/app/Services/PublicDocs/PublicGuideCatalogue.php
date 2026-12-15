<?php

declare(strict_types=1);

namespace App\Services\PublicDocs;

use App\Services\AiAssistant\Guides\GuideBundleReader;
use App\Services\NavigationService;

/**
 * The in-app guides published without sign-in (spec 0461), read from the same bundle as the "?" panel and
 * the AI assistant: the general guide first, then the menu pages in menu order, then the sidebar footer
 * pages. A menu item whose `feature` is off, or a module that does not register its items, publishes nothing.
 */
final class PublicGuideCatalogue
{
    public const string GENERAL_KEY = 'general';

    /** Pages opened from the sidebar footer, outside the menu tree (`help-footer-guides.ts`). */
    public const array FOOTER_KEYS = ['notifications', 'settings'];

    public function __construct(private readonly GuideBundleReader $reader) {}

    /**
     * @return array<string, array<string, mixed>> key => guide, in publishing order
     */
    public function guides(string $locale): array
    {
        $bundle = $this->reader->bundle();
        $guides = [];
        foreach ([self::GENERAL_KEY, ...$this->menuKeys(config('navigation.items', [])), ...self::FOOTER_KEYS] as $key) {
            $guide = $bundle->guide($key, $locale);
            if ($guide !== null) {
                $guides[$key] = $guide;
            }
        }

        return $guides;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function guide(string $key, string $locale): ?array
    {
        return $this->guides($locale)[$key] ?? null;
    }

    /**
     * Keys of the items with a page, skipping a switched-off item together with its children.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return list<string>
     */
    private function menuKeys(array $items): array
    {
        $keys = [];
        foreach ($items as $item) {
            if (isset($item['feature']) && ! NavigationService::featureEnabled($item['feature'])) {
                continue;
            }
            if (! empty($item['route'])) {
                $keys[] = $item['key'];
            }
            array_push($keys, ...$this->menuKeys($item['children'] ?? []));
        }

        return $keys;
    }
}
