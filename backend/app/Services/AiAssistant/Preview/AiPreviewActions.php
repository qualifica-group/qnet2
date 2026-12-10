<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Preview;

/**
 * What became of each action of a confirmed group, as the card shows it (ADR 0030). It comes only from
 * `dati.azioni` of the answer of the connector (`group-outcome.ts`): `partita` is `sent`, `non_partita`
 * `not_sent`, `incerta` (or `incerto`, which the verification data of an uncertain action writes over the envelope) `uncertain`, each with the number of the action and the connector code of the reason.
 */
final class AiPreviewActions
{
    public const string SENT = 'sent';

    public const string NOT_SENT = 'not_sent';

    public const string UNCERTAIN = 'uncertain';

    private const array STATES = ['partita' => self::SENT, 'non_partita' => self::NOT_SENT, 'incerta' => self::UNCERTAIN, 'incerto' => self::UNCERTAIN];

    /**
     * @param  array<string, mixed>  $envelope  the decoded answer of the connector
     * @return list<array{number: int, state: string, code: string|null}>|null null when the answer has no usable list of actions
     */
    public static function fromEnvelope(array $envelope): ?array
    {
        $list = is_array($envelope['dati'] ?? null) ? ($envelope['dati']['azioni'] ?? null) : null;

        if (! is_array($list) || $list === []) {
            return null;
        }

        $actions = [];
        $seen = [];
        foreach ($list as $entry) {
            $state = is_array($entry) && is_string($entry['esito'] ?? null) ? (self::STATES[$entry['esito']] ?? null) : null;

            if ($state === null || ! is_int($entry['numero'] ?? null) || $entry['numero'] < 1 || isset($seen[$entry['numero']])) {
                return null;
            }

            $seen[$entry['numero']] = true;
            $actions[] = ['number' => $entry['numero'], 'state' => $state, 'code' => is_string($entry['codice'] ?? null) ? $entry['codice'] : null];
        }

        return $actions;
    }

    /**
     * @param  list<array{number: int, state: string, code: string|null}>  $actions
     */
    public static function has(array $actions, string $state): bool
    {
        return array_any($actions, fn (array $action): bool => $action['state'] === $state);
    }
}
