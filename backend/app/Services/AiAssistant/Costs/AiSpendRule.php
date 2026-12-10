<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Costs;

use App\Models\AiAssistantSetting;
use App\Models\AiCostReservation;
use App\Models\AiSpendLimit;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The one rule that says whether a subject has room (spec 0458): spent in the period, plus what is reserved,
 * plus what is asked now, must not pass the limit. The ledger asks it before a call and after it; the costs
 * page reads the same measure.
 */
class AiSpendRule
{
    public function __construct(private readonly AiSpendMeter $meter, private readonly AiPersonalLimit $personal) {}

    /**
     * The limit that has no room for $extra more dollars, or null when every limit has. When several have
     * none, the one a reset does not lift (zero) comes first, then the one that resets last: until then the
     * person stays stopped.
     *
     * @param  list<int>  $functionIds  the functions photographed on the message of the turn
     * @param  Collection<int, AiCostReservation>  $open  the open reservations that weigh on the limits
     */
    public function exceeded(AiAssistantSetting $setting, int $userId, array $functionIds, string $extra, Collection $open, CarbonInterface $now): ?AiSpendLimitHit
    {
        $hits = [];
        foreach ($this->limits($setting, $userId, $functionIds) as $limit) {
            if ($limit->amount === null) {
                continue;
            }
            // A function carries its equal share of the new cost, like its open reservations
            $share = $limit->functionName === null ? $extra : AiMoney::divide($extra, count($functionIds));
            $needed = AiMoney::add(AiMoney::add($this->meter->spent($limit->subject, $setting, $now), $this->meter->reserved($limit->subject, $open)), $share);
            // A limit at zero blocks even a free call: zero does not pass zero
            $zero = AiMoney::compare($limit->amount, '0') === 0;
            if ($zero || AiMoney::compare($needed, $limit->amount) > 0) {
                $hits[] = new AiSpendLimitHit($limit->scope, $this->meter->nextResetAt($limit->subject, $setting, $now), $limit->functionName, $zero);
            }
        }

        return $this->decisive($hits);
    }

    /**
     * @param  list<AiSpendLimitHit>  $hits
     */
    private function decisive(array $hits): ?AiSpendLimitHit
    {
        foreach ($hits as $hit) {
            if ($hit->zero) {
                return $hit;
            }
        }

        return array_reduce($hits, fn (?AiSpendLimitHit $best, AiSpendLimitHit $hit): AiSpendLimitHit => $best === null || $hit->resetsAt->greaterThan($best->resetsAt) ? $hit : $best);
    }

    /**
     * Every limit that applies, with or without an amount: the person, the company and each active function of the message. The person
     * reads the functions photographed on the message, the same on which the cost is divided.
     *
     * @param  list<int>  $functionIds
     * @return list<AiApplicableLimit>
     */
    private function limits(AiAssistantSetting $setting, int $userId, array $functionIds): array
    {
        $limits = [
            new AiApplicableLimit(AiSpendLimitReached::SCOPE_PERSON, AiSpendSubject::person($userId), $this->personal->for($userId, $setting, $functionIds)['amount_usd']),
            new AiApplicableLimit(AiSpendLimitReached::SCOPE_TOTAL, AiSpendSubject::company(), $setting->spend_cap_total_usd),
        ];
        $rows = AiSpendLimit::query()
            ->join('business_functions', 'business_functions.id', '=', 'ai_spend_limits.business_function_id')
            ->whereIn('ai_spend_limits.business_function_id', $functionIds)->where('business_functions.is_active', true)
            ->get(['ai_spend_limits.business_function_id', 'ai_spend_limits.amount_usd', 'business_functions.name']);
        foreach ($rows as $row) {
            $limits[] = new AiApplicableLimit(AiSpendLimitReached::SCOPE_FUNCTION, AiSpendSubject::businessFunction((int) $row->business_function_id), $row->amount_usd, (string) $row->name);
        }

        return $limits;
    }
}
