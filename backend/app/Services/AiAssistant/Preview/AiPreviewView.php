<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Preview;

/**
 * What the chat shows of a preview: per action its title and the values that will be written, the consequences
 * once. The connector sends it as data for this channel only (`anteprima_strutturata` in the `dati` of
 * `prepare_write`): nothing is read out of its Markdown text, which carries the notes of the card, paths and
 * table names for the MCP clients. A field that is missing or has another shape gives no view, and the card
 * then shows the Markdown as it came.
 */
final class AiPreviewView
{
    /**
     * @return array{actions: list<array{title: string, rows: list<array{label: string, value: string}>}>, consequences: list<string>, warnings: list<string>, blocked_reason: string|null}|null
     */
    public static function fromConnector(mixed $structured): ?array
    {
        if (! is_array($structured) || ! self::isListOfArrays($structured['azioni'] ?? null) || $structured['azioni'] === []) {
            return null;
        }

        $actions = array_map(self::action(...), $structured['azioni']);
        $consequences = self::strings($structured['conseguenze'] ?? null);
        $warnings = self::strings($structured['avvisi'] ?? null);
        $reason = $structured['motivo_non_confermabile'] ?? null;

        if (in_array(null, $actions, true) || $consequences === null || $warnings === null || ($reason !== null && ! is_string($reason))) {
            return null;
        }

        return ['actions' => $actions, 'consequences' => $consequences, 'warnings' => $warnings, 'blocked_reason' => $reason];
    }

    /**
     * @param  array<string, mixed>  $action
     * @return array{title: string, rows: list<array{label: string, value: string}>}|null
     */
    private static function action(array $action): ?array
    {
        if (! is_string($action['titolo'] ?? null) || ! self::isListOfArrays($action['righe'] ?? null)) {
            return null;
        }

        $rows = array_map(
            fn (array $row): ?array => is_string($row['etichetta'] ?? null) && is_string($row['valore'] ?? null)
                ? ['label' => $row['etichetta'], 'value' => $row['valore']]
                : null,
            $action['righe'],
        );

        return in_array(null, $rows, true) ? null : ['title' => $action['titolo'], 'rows' => $rows];
    }

    /**
     * @return list<string>|null
     */
    private static function strings(mixed $list): ?array
    {
        return is_array($list) && array_is_list($list) && array_all($list, fn (mixed $item): bool => is_string($item)) ? $list : null;
    }

    private static function isListOfArrays(mixed $list): bool
    {
        return is_array($list) && array_is_list($list) && array_all($list, fn (mixed $item): bool => is_array($item));
    }
}
