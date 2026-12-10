<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings\Sections;

use App\Http\Requests\AiAssistant\Sections\EmptyScreenSectionRequest;
use App\Http\Resources\AiAssistant\Sections\EmptyScreenSectionResource;
use App\Models\AiAssistantSetting;
use App\Models\User;
use App\Services\AiAssistant\Settings\AiEmptyScreenService;

/** Empty chat screen: text and three suggestions per language, kept in their own table. */
class EmptyScreenSettingsSection implements SettingsSection
{
    public function __construct(private readonly AiEmptyScreenService $screens) {}

    public function key(): string
    {
        return 'empty_screen';
    }

    public function requestClass(): string
    {
        return EmptyScreenSectionRequest::class;
    }

    public function resourceClass(): string
    {
        return EmptyScreenSectionResource::class;
    }

    /**
     * @return array<string, array{text: string, suggestions: list<string>}>
     */
    public function read(AiAssistantSetting $row): array
    {
        return array_map(static fn ($screen): array => $screen->toArray(), $this->screens->all());
    }

    public function save(AiAssistantSetting $row, array $validated, User $actor): void
    {
        foreach ($validated as $locale => $screen) {
            $this->screens->save($locale, $screen['text'], array_values($screen['suggestions']));
        }
    }
}
