<?php

declare(strict_types=1);

namespace App\Services\Wea\OrderStudents;

use Integrations\Formalab\Services\LearnerStatement\LearnerStatement;

/**
 * The `riepilogo_costi` block of the legacy students response (the legacy
 * `buildCostiRiepilogo`): costs by category, revenue, forecast margin, the
 * partner commissions of the learners who passed, and what the region paid.
 * Costs are the work order's actual costs and the revenue its quote lines,
 * exactly as the prospetto reads them.
 */
final class CostSummary
{
    private const int DECIMALS = 2;

    /**
     * @param  list<array<string, mixed>>  $students  the rows of StudentRows
     * @return array<string, mixed>
     */
    public function build(LearnerStatement $statement, array $students): array
    {
        $calculator = $statement->calculator;
        $breakdown = CostBreakdown::of($statement->workOrder);

        // Step 1: costs and revenue
        $learnerCosts = $calculator->learnerCosts();
        $totalCosts = $calculator->totalCosts();
        $learnerRevenue = array_sum(array_column($students, 'ricavo_totale'));
        $totalRevenue = $calculator->trainingRevenue() + $learnerRevenue;
        $margin = $totalRevenue - $totalCosts;

        // Step 2: commissions of the learners who passed, on the forecast margin
        $passed = count(array_filter($students, static fn (array $s): bool => $s['corso_superato'] === true));
        $commissions = $this->commissions($students, $margin, $passed);

        return [
            'costo_discenti' => round($learnerCosts, self::DECIMALS),
            'costo_discenti_calcolato' => round((float) array_sum(array_column($students, 'importo_oda')), self::DECIMALS),
            'costi_dipendenti' => round($breakdown->total(CostBreakdown::EMPLOYEES), self::DECIMALS),
            'costi_attrezzature' => round($breakdown->total(CostBreakdown::EQUIPMENT), self::DECIMALS),
            'costi_veicoli' => round($breakdown->total(CostBreakdown::VEHICLES), self::DECIMALS),
            'costi_spese' => round($breakdown->total(CostBreakdown::EXPENSES), self::DECIMALS),
            'costi_prodotti' => round($breakdown->total(CostBreakdown::PRODUCTS), self::DECIMALS),
            'altri_costi' => round($totalCosts - $learnerCosts, self::DECIMALS),
            'totale_costi' => round($totalCosts, self::DECIMALS),
            'dettaglio_costi' => $breakdown->detail(),
            'ricavi_servizi' => round($calculator->trainingRevenue(), self::DECIMALS),
            'ricavi_discenti' => round($learnerRevenue, self::DECIMALS),
            'totale_ricavi_previsto' => round($totalRevenue, self::DECIMALS),
            'margine_previsto' => round($margin, self::DECIMALS),
            'utile_per_discente' => $passed > 0 ? round($margin / $passed, self::DECIMALS) : 0,
            'totale_provvigioni_partner' => round($commissions, self::DECIMALS),
            'mol_qualifica' => round($margin - $commissions, self::DECIMALS),
            'regione' => $this->region($calculator->advance(), $calculator->balance(), $totalRevenue, $totalCosts, $commissions),
            'num_discenti_totali' => count($students),
            'num_discenti_superati' => $passed,
            'tariffa_costo_h' => $this->rate($statement->rates->costPerHour()),
            'tariffa_ricavo_h' => $statement->rates->revenuePerHour(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $students
     */
    private function commissions(array $students, float $margin, int $passed): float
    {
        $total = 0.0;

        foreach ($students as $student) {
            if ($student['corso_superato'] !== true) {
                continue;
            }

            $percentage = $student['partner_pct_provvigione'] ?? 0;

            $total += $percentage > 0 && $passed > 0
                ? round((($margin / $passed) * $percentage) / 100, self::DECIMALS)
                : (float) ($student['partner_importo_provvigione'] ?? 0);
        }

        return $total;
    }

    /**
     * @return array<string, float|null>
     */
    private function region(float $advance, float $balance, float $totalRevenue, float $totalCosts, float $commissions): array
    {
        $received = $advance + $balance;
        $actualMargin = $received > 0 ? $received - $totalCosts : null;

        return [
            'importo_anticipo' => round($advance, self::DECIMALS),
            'importo_saldo' => round($balance, self::DECIMALS),
            'totale_ricevuto' => round($received, self::DECIMALS),
            'differenza_vs_previsto' => $received > 0 ? round($received - $totalRevenue, self::DECIMALS) : null,
            'margine_reale' => $actualMargin === null ? null : round($actualMargin, self::DECIMALS),
            'mol_qualifica_reale' => $actualMargin === null ? null : round($actualMargin - $commissions, self::DECIMALS),
        ];
    }

    /** The legacy constant is the integer 1: a whole rate is written without decimals. */
    private function rate(float $rate): int|float
    {
        return floor($rate) === $rate ? (int) $rate : $rate;
    }
}
