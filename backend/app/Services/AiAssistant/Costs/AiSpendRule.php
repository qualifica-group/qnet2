<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Models\AiAssistantSetting;
use App\Models\AiCostReservation;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The one rule that says whether a subject has room (spec 0458): spent in the period, plus what is reserved,
 * plus what is asked now, must not pass the limit. The ledger asks it before a call and after it; the costs
 * page reads the same measure.
 */
class AiSpendRule
{
    public function __construct(private readonly AiSpendMeter $meter) {}

    /**
     * The scope of the first limit that has no room for $extra more dollars, or null when every limit has.
     *
     * @param  Collection<int, AiCostReservation>  $open  the open reservations that weigh on the limits
     */
    public function exceeded(AiAssistantSetting $setting, int $userId, string $extra, Collection $open, CarbonInterface $now): ?string
    {
        foreach ($this->limits($setting, $userId) as $scope => [$subject, $limit]) {
            if ($limit === null) {
                continue;
            }
            $needed = AiMoney::add(AiMoney::add($this->meter->spent($subject, $setting, $now), $this->meter->reserved($subject, $open)), $extra);
            if (AiMoney::compare($needed, AiMoney::from($limit)) > 0) {
                return $scope;
            }
        }

        return null;
    }

    /**
     * Every limit that applies, with the subject it is measured on: the place where a limit of the person
     * or of a function is added.
     *
     * @return array<string, array{0: AiSpendSubject, 1: string|null}>
     */
    private function limits(AiAssistantSetting $setting, int $userId): array
    {
        return [
            AiSpendLimitReached::SCOPE_PERSON => [AiSpendSubject::person($userId), $setting->spend_cap_person_usd],
            AiSpendLimitReached::SCOPE_TOTAL => [AiSpendSubject::company(), $setting->spend_cap_total_usd],
        ];
    }
}
