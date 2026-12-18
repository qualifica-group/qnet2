<?php

declare(strict_types=1);

namespace App\Services\Wea\OrderStudents;

use App\Services\Wea\Support\LegacyFormat;
use Integrations\Formalab\Services\LearnerStatement\LearnerStatement;
use Integrations\Formalab\Services\LearnerStatement\StatementLearner;

/**
 * The `discenti` items of the legacy students response, key by key and in the
 * legacy order. Hours and amounts are the ones of the prospetto
 * (`LearnerFigures`). qnet-2 does not keep the legacy pre-info row: the
 * enrolment date is the start date of the class (99% of the legacy values),
 * and the notula carries its amount only (the notula workflow of ST-4 does not
 * exist, so every notula is at the legacy initial state).
 */
final class StudentRows
{
    public const string OUTCOME_PASSED = 'superato';

    public const string OUTCOME_FAILED = 'non_superato';

    public const string OUTCOME_ENROLLED = 'iscritto';

    /** Legacy `quotationexpensereports.stato` 0: the state of every notula before the IBAN is uploaded. */
    public const int NOTULA_STATE_INITIAL = 0;

    public const string NOTULA_STATE_INITIAL_TEXT = 'In attesa caricamento IBAN';

    private const int MINUTES_PER_HOUR = 60;

    private const int DECIMALS = 2;

    /**
     * @return list<array<string, mixed>>
     */
    public function build(LearnerStatement $statement, ?int $legacyOrderId): array
    {
        $learners = $statement->calculator->learners();
        $partners = LearnerPartnerLookup::for($statement->taxCodes(), $statement->book);
        $notulas = LearnerNotulas::amounts($statement);
        $totalHours = data_get($statement->class, 'corso.total_hours');
        $revenueRate = $statement->rates->revenuePerHour();
        $enrolledOn = LegacyFormat::date(data_get($statement->class, 'start_dt'), LegacyFormat::DATE_YMD);

        return array_map(
            fn (StatementLearner $learner): array => $this->row($learner, $legacyOrderId, $totalHours, $revenueRate, $enrolledOn, $partners, $notulas),
            $learners,
        );
    }

    /**
     * @param  array<string, float>  $notulas
     * @return array<string, mixed>
     */
    private function row(StatementLearner $learner, ?int $legacyOrderId, mixed $totalHours, float $revenueRate, ?string $enrolledOn, LearnerPartnerLookup $partners, array $notulas): array
    {
        $payload = $learner->payload;
        $taxCode = $learner->taxCode;
        $notula = $notulas[$taxCode] ?? null;

        return [
            'id' => (int) ($payload['id'] ?? 0),
            'order_id' => $legacyOrderId,
            'codice_fiscale' => $payload['fiscalcode'] ?? null,
            'opportunity_id' => $partners->opportunityId($taxCode),
            'cognome' => $payload['last_name'] ?? null,
            'nome' => $payload['name'] ?? null,
            'full_name' => trim($learner->lastName().' '.$learner->firstName()),
            'email' => $payload['email'] ?? null,
            'telefono' => $payload['phone'] ?? null,
            'data_iscrizione' => $enrolledOn,
            'ore_previste' => $totalHours,
            'ore_frequentate' => $this->clock($learner->int('ore_presenza'), $learner->int('minuti_presenza')),
            'ore_frequentate_decimali' => $this->decimal($learner->int('ore_presenza'), $learner->int('minuti_presenza')),
            'ore_assenze' => $this->clock($learner->int('ore_assenza'), $learner->int('minuti_assenza')),
            'ore_assenze_decimali' => $this->decimal($learner->int('ore_assenza'), $learner->int('minuti_assenza')),
            'esito' => $this->outcome($learner->passed),
            'corso_superato' => $learner->passed,
            'agente_commerciale_id' => $partners->partnerId($taxCode),
            'partner_commerciale' => LegacyFormat::name($learner->partner),
            'importo_oda' => $learner->passed === true ? $learner->cost : null,
            'ricavo_h_reale' => $revenueRate,
            'ricavo_h_considerate' => (float) $learner->revenueHours,
            'ricavo_totale' => $learner->revenue,
            'notula_ref' => $notula === null ? null : [
                'oda_id' => null,
                'progressive' => null,
                'stato' => self::NOTULA_STATE_INITIAL,
                'stato_text' => self::NOTULA_STATE_INITIAL_TEXT,
                'importo' => $notula,
            ],
            'partner_pct_provvigione' => $partners->percentage($taxCode),
            'partner_importo_provvigione' => $partners->amount($taxCode),
        ];
    }

    private function clock(int $hours, int $minutes): string
    {
        return $hours.'h '.$minutes.'m';
    }

    private function decimal(int $hours, int $minutes): float
    {
        return round($hours + ($minutes / self::MINUTES_PER_HOUR), self::DECIMALS);
    }

    private function outcome(?bool $passed): string
    {
        return match ($passed) {
            true => self::OUTCOME_PASSED,
            false => self::OUTCOME_FAILED,
            default => self::OUTCOME_ENROLLED,
        };
    }
}
