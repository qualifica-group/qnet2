<?php

declare(strict_types=1);

namespace App\Services\Wea\OrderStudents;

use App\Models\Opportunity;
use App\Models\Quote;
use Illuminate\Database\Eloquent\Builder;
use Integrations\Formalab\Models\FormalabLearnerCommission;
use Integrations\Formalab\Services\LearnerStatement\CommissionBook;

/**
 * Per learner (by tax code), what qnet-2 knows of the legacy `pre_info_formaziones`
 * row: the stored commission and the offer carrying the "Partner commerciale".
 * Ids are LEGACY ids (spec 0464 D-2). The partner referent comes from the offer
 * `CommissionBook` picks (most recent offer of the learner's registries that
 * has a partner). The opportunity stands for the legacy pre-info's: qnet-2 does
 * not keep that link, so it is the oldest opportunity of the learner's
 * registries that has an offer (else the oldest one): the legacy one for 99%
 * of the learners with a single opportunity and about 75% of the others.
 */
final class LearnerPartnerLookup
{
    /**
     * @param  array<string, FormalabLearnerCommission>  $commissions  tax code => stored row
     * @param  array<string, int|null>  $partners  tax code => partner referent old_id
     * @param  array<string, int|null>  $opportunities  tax code => opportunity old_id
     */
    private function __construct(
        private readonly array $commissions,
        private readonly array $partners,
        private readonly array $opportunities,
    ) {}

    /**
     * @param  list<string>  $taxCodes  normalized
     */
    public static function for(array $taxCodes, CommissionBook $book): self
    {
        $commissions = FormalabLearnerCommission::query()->whereIn('tax_code', $taxCodes)->get()->keyBy('tax_code')->all();

        $taxCodesOfRegistry = [];
        foreach ($taxCodes as $taxCode) {
            foreach ($book->registryIdsOf($taxCode) as $registryId) {
                $taxCodesOfRegistry[$registryId][] = $taxCode;
            }
        }

        return new self(
            $commissions,
            self::partners($taxCodesOfRegistry),
            self::opportunities($taxCodesOfRegistry),
        );
    }

    public function opportunityId(string $taxCode): ?int
    {
        return $this->opportunities[$taxCode] ?? null;
    }

    public function partnerId(string $taxCode): ?int
    {
        return $this->partners[$taxCode] ?? null;
    }

    /** Null when the learner has no stored row or no percentage (legacy `isset`). */
    public function percentage(string $taxCode): ?float
    {
        $value = ($this->commissions[$taxCode] ?? null)?->percentage;

        return $value === null ? null : (float) $value;
    }

    public function amount(string $taxCode): ?float
    {
        $value = ($this->commissions[$taxCode] ?? null)?->amount;

        return $value === null ? null : (float) $value;
    }

    /**
     * @param  array<int, list<string>>  $taxCodesOfRegistry
     * @return array<string, int|null>
     */
    private static function partners(array $taxCodesOfRegistry): array
    {
        if ($taxCodesOfRegistry === []) {
            return [];
        }

        $quotes = Quote::query()
            ->whereNotNull('commercial_partner_id')
            ->whereHas('opportunity', static fn (Builder $query) => $query->whereIn('registry_id', array_keys($taxCodesOfRegistry)))
            ->with(['opportunity:id,registry_id', 'commercialPartner:id,old_id'])
            ->orderBy('id')
            ->get(['id', 'opportunity_id', 'commercial_partner_id']);

        $partners = [];
        foreach ($quotes as $quote) {
            foreach ($taxCodesOfRegistry[$quote->opportunity->registry_id] ?? [] as $taxCode) {
                $partners[$taxCode] = $quote->commercialPartner?->old_id;
            }
        }

        return $partners;
    }

    /**
     * @param  array<int, list<string>>  $taxCodesOfRegistry
     * @return array<string, int|null>
     */
    private static function opportunities(array $taxCodesOfRegistry): array
    {
        if ($taxCodesOfRegistry === []) {
            return [];
        }

        // Those with an offer first, the oldest first: the learner's training enrolment is its first opportunity.
        $opportunities = Opportunity::query()
            ->whereIn('registry_id', array_keys($taxCodesOfRegistry))
            ->withExists('quotes')
            ->orderByDesc('quotes_exists')
            ->orderBy('id')
            ->get(['id', 'registry_id', 'old_id']);

        $chosen = [];
        foreach ($opportunities as $opportunity) {
            foreach ($taxCodesOfRegistry[$opportunity->registry_id] ?? [] as $taxCode) {
                if (! array_key_exists($taxCode, $chosen)) {
                    $chosen[$taxCode] = $opportunity->old_id;
                }
            }
        }

        return $chosen;
    }
}
