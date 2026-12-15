<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Models\Opportunity;
use App\Models\PersonalData;
use App\Models\Registry;
use App\Support\Fiscal\ItalianTaxCode;
use Closure;

/**
 * The tax code of the learner on the registry card that has none (user decision
 * 2026-12-15, fixed in qnet-2 and not in the legacy): the legacy keeps it only on the
 * learner's "Info Preliminari Formazione" card, while the learner statement reaches
 * the learner's offer through the registry's tax code. The code is written as the
 * legacy has it, also when not formally valid or already on another card (a duplicate
 * of the same person: the statement looks the offer up on every card with that code),
 * by user request of 2026-12-15; such codes are reported. Only a registry with more
 * than one legacy code is left out. Written without activity log nor `updated_at`.
 */
final class LegacyLearnerTaxCodeWriter
{
    private int $written = 0;

    /**
     * @param  list<array<string, mixed>>  $items  legacy `learner-commercial-partners` items
     * @param  Closure(string): void  $warn
     */
    public function write(array $items, Closure $warn): void
    {
        // Step 1: the legacy tax codes of each migrated learner's registry
        $registries = Opportunity::query()->whereIn('old_id', array_column($items, 'opportunity_id'))->toBase()->pluck('registry_id', 'old_id');
        $codes = [];
        foreach ($items as $item) {
            $registryId = $registries[(int) $item['opportunity_id']] ?? null;
            if ($registryId !== null && is_string($item['tax_code'] ?? null)) {
                $codes[(int) $registryId][ItalianTaxCode::normalize($item['tax_code'])] = true;
            }
        }

        // Step 2: the cards still without a tax code take the one the legacy has
        $cards = PersonalData::query()
            ->where('personable_type', (new Registry)->getMorphClass())
            ->whereIn('personable_id', array_keys($codes))
            ->where(fn ($query) => $query->whereNull('tax_code')->orWhere('tax_code', ''))
            ->get(['id', 'personable_id']);

        foreach ($cards as $card) {
            $taxCode = $this->taxCodeFor($card->personable_id, array_keys($codes[$card->personable_id]), $warn);

            if ($taxCode !== null) {
                $this->written += PersonalData::query()->whereKey($card->id)->toBase()->update(['tax_code' => $taxCode]);
            }
        }
    }

    public function writtenCount(): int
    {
        return $this->written;
    }

    /**
     * @param  list<string>  $taxCodes
     * @param  Closure(string): void  $warn
     */
    private function taxCodeFor(int $registryId, array $taxCodes, Closure $warn): ?string
    {
        if (count($taxCodes) !== 1) {
            $warn(sprintf('Anagrafica #%d: piu\' codici fiscali nel legacy (%s), lasciata senza.', $registryId, implode(', ', $taxCodes)));

            return null;
        }

        $taxCode = $taxCodes[0];

        if (! ItalianTaxCode::isValid($taxCode)) {
            $warn(sprintf('Anagrafica #%d: codice fiscale legacy %s non valido, messo lo stesso.', $registryId, $taxCode));
        }

        $other = PersonalData::query()->where('tax_code', $taxCode)->value('personable_id');

        if ($other !== null) {
            $warn(sprintf('Anagrafica #%d: codice fiscale %s gia\' sull\'anagrafica #%d (doppione?), messo lo stesso.', $registryId, $taxCode, $other));
        }

        return $taxCode;
    }
}
