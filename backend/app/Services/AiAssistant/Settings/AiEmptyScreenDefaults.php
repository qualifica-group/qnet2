<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

/**
 * Texts of the empty chat screen shown until the administrator saves their own (ticket 10).
 * One read, one write and one guide suggestion per language.
 */
final class AiEmptyScreenDefaults
{
    public const string DEFAULT_LOCALE = 'it';

    /**
     * @return array<string, array{text: string, suggestions: list<string>}>
     */
    public static function all(): array
    {
        return [
            'it' => [
                'text' => 'Chiedimi di leggere o cambiare i tuoi dati, oppure come si fa qualcosa in QNET2',
                'suggestions' => [
                    'Mostrami le mie attività aperte di questa settimana',
                    'Sposta al prossimo lunedì la scadenza della mia attività più urgente',
                    'Come si crea una nuova commessa?',
                ],
            ],
            'en' => [
                'text' => 'Ask me to read or change your data, or how to do something in QNET2',
                'suggestions' => [
                    'Show me my open tasks for this week',
                    'Move the deadline of my most urgent task to next Monday',
                    'How do I create a new job order?',
                ],
            ],
        ];
    }
}
