<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Preview;

/**
 * What the chat shows of a preview: per action its title and the values that will be written, the consequences
 * once. The connector writes one Markdown text for its clients (`anteprima`, fixed texts T7): it also carries the
 * notes of the card of the operation, where each value comes from, paths and table names. Those never reach the
 * person; the connector is not touched and its text for the MCP clients stays as it is.
 *
 * The text is read by the labels of T7. A text that has no action in that shape gives no view, and the card
 * then shows the Markdown as it came.
 */
final class AiPreviewView
{
    private const string HEADER = '### Anteprima';

    private const string TABLE = '| Campo';

    private const string CONSEQUENCES = '**Conseguenze:** ';

    /** Block labels of T7 that are for the connector's clients: origins, required, unchanged, left empty, how to confirm, expiry, group lead. */
    private const array DROPPED_PREFIXES = ['**Da dove vengono', '**Obbligatori:', '**Restano come sono:', '**Lasciati vuoti:', '**Per procedere', '**Gruppo di ', 'Valida fino alle'];

    /** The value the card gives a field that cannot be sent: not a value that will be written. */
    private const string NOT_APPLICABLE = 'non applicabile: campo vietato';

    private const string TITLE_PATTERN = '/^\*\*(?:Azione \d+ di \d+: )?(.+?)\*\*: /su';

    private const string UNDO_WITH_PATH = '/Si può annullare con (?:GET|POST|PUT|PATCH|DELETE) \S+\.(?= |$)/u';

    private const string EFFECTS_DETAIL = '/ ?Dettaglio degli effetti: .*?\.(?= \p{Lu}|$)/su';

    private const string MARKDOWN_ESCAPE = '/\\\\([\\\\`*_\[\]<>|~&$])/u';

    /**
     * @return array{actions: list<array{title: string, table: string|null, consequences: string|null}>, consequences: string|null, notes: list<string>}|null
     */
    public static function fromContent(string $content): ?array
    {
        $actions = [];
        $notes = [];

        foreach (explode("\n\n", trim($content)) as $block) {
            if (str_starts_with($block, self::HEADER)) {
                $actions[] = ['title' => '', 'table' => null, 'consequences' => null];
            } elseif ($actions === [] || self::startsWithAny($block, self::DROPPED_PREFIXES)) {
                self::collectNote($block, $notes);
            } else {
                self::collectIntoLast($block, $actions, $notes);
            }
        }

        return $actions === [] ? null : self::withCommonConsequences($actions, $notes);
    }

    /**
     * @param  list<array{title: string, table: string|null, consequences: string|null}>  $actions
     * @param  list<string>  $notes
     */
    private static function collectIntoLast(string $block, array &$actions, array &$notes): void
    {
        $last = array_key_last($actions);

        if ($actions[$last]['title'] === '' && preg_match(self::TITLE_PATTERN, $block, $match) === 1) {
            $actions[$last]['title'] = self::unescape($match[1]);
        } elseif (str_starts_with($block, self::TABLE)) {
            $actions[$last]['table'] = self::tableOf($block);
        } elseif (str_starts_with($block, self::CONSEQUENCES)) {
            $actions[$last]['consequences'] = self::consequencesOf($block);
        } else {
            self::collectNote($block, $notes);
        }
    }

    /**
     * @param  list<string>  $notes
     */
    private static function collectNote(string $block, array &$notes): void
    {
        $dropped = self::startsWithAny($block, self::DROPPED_PREFIXES) || preg_match('/^[\s]*$/u', $block) === 1;

        if (! $dropped && ! in_array($block, $notes, true)) {
            $notes[] = $block;
        }
    }

    private static function tableOf(string $block): ?string
    {
        $lines = explode("\n", $block);
        $kept = array_filter($lines, fn (string $line): bool => ! str_ends_with($line, ' '.self::NOT_APPLICABLE.' |'));

        return count($kept) > 2 ? implode("\n", $kept) : null;
    }

    private static function consequencesOf(string $block): string
    {
        $text = substr($block, strlen(self::CONSEQUENCES));
        $text = preg_replace(self::UNDO_WITH_PATH, 'Si può annullare.', $text) ?? $text;

        return trim(preg_replace(self::EFFECTS_DETAIL, '', $text) ?? $text);
    }

    /**
     * The consequences that every action has are shown once.
     *
     * @param  list<array{title: string, table: string|null, consequences: string|null}>  $actions
     * @param  list<string>  $notes
     * @return array{actions: list<array{title: string, table: string|null, consequences: string|null}>, consequences: string|null, notes: list<string>}
     */
    private static function withCommonConsequences(array $actions, array $notes): array
    {
        $texts = array_unique(array_column($actions, 'consequences'));
        $common = count($texts) === 1 ? $texts[array_key_first($texts)] : null;

        return [
            'actions' => $common === null ? $actions : array_map(fn (array $action): array => [...$action, 'consequences' => null], $actions),
            'consequences' => $common,
            'notes' => $notes,
        ];
    }

    /**
     * @param  list<string>  $prefixes
     */
    private static function startsWithAny(string $block, array $prefixes): bool
    {
        return array_any($prefixes, fn (string $prefix): bool => str_starts_with($block, $prefix));
    }

    private static function unescape(string $text): string
    {
        return preg_replace(self::MARKDOWN_ESCAPE, '$1', $text) ?? $text;
    }
}
