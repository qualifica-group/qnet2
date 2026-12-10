<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

/**
 * The sections of the settings page, in the order of the page. A new section is a class in this folder
 * plus one line here.
 */
class AiSettingsSections
{
    private const array SECTIONS = [
        GeneralSettingsSection::class,
        ServiceSettingsSection::class,
        ModelSettingsSection::class,
        ChainSettingsSection::class,
        FallbacksSettingsSection::class,
        ReasoningSettingsSection::class,
        ProviderSettingsSection::class,
        RoutingSettingsSection::class,
        InstructionsSettingsSection::class,
        EmptyScreenSettingsSection::class,
        WritesSettingsSection::class,
        AdvancedSettingsSection::class,
    ];

    /** @var list<SettingsSection>|null */
    private ?array $sections = null;

    /**
     * @return list<SettingsSection>
     */
    public function all(): array
    {
        return $this->sections ??= array_map(static fn (string $class): SettingsSection => app($class), self::SECTIONS);
    }

    public function find(string $key): ?SettingsSection
    {
        foreach ($this->all() as $section) {
            if ($section->key() === $key) {
                return $section;
            }
        }

        return null;
    }
}
