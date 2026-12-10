<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use App\Models\AiEmptyScreenSetting;
use InvalidArgumentException;

/**
 * Reads and writes the empty chat screen per language: the saved row, or the default text.
 */
final class AiEmptyScreenService
{
    /**
     * An unknown language answers with the default language.
     */
    public function get(string $locale): AiEmptyScreen
    {
        $locale = $this->knownLocale($locale) ? $locale : AiEmptyScreenDefaults::DEFAULT_LOCALE;
        $row = AiEmptyScreenSetting::query()->where('locale', $locale)->first();

        return $row === null
            ? $this->default($locale)
            : new AiEmptyScreen($row->text, $row->suggestions);
    }

    /**
     * @return array<string, AiEmptyScreen>
     */
    public function all(): array
    {
        $screens = [];
        foreach (array_keys(AiEmptyScreenDefaults::all()) as $locale) {
            $screens[$locale] = $this->get($locale);
        }

        return $screens;
    }

    /**
     * @param  list<string>  $suggestions
     */
    public function save(string $locale, string $text, array $suggestions): AiEmptyScreen
    {
        if (! $this->knownLocale($locale)) {
            throw new InvalidArgumentException('Unknown empty screen language.');
        }
        $screen = new AiEmptyScreen($text, $suggestions);

        AiEmptyScreenSetting::query()->updateOrCreate(
            ['locale' => $locale],
            ['text' => $screen->text, 'suggestions' => $screen->suggestions],
        );

        return $screen;
    }

    private function knownLocale(string $locale): bool
    {
        return array_key_exists($locale, AiEmptyScreenDefaults::all());
    }

    private function default(string $locale): AiEmptyScreen
    {
        $default = AiEmptyScreenDefaults::all()[$locale];

        return new AiEmptyScreen($default['text'], $default['suggestions']);
    }
}
