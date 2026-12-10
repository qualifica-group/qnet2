<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use App\Models\AiWritePolicySetting;
use InvalidArgumentException;

/**
 * Reads and saves the write policy of the assistant (single row, spec 0456). The policy is what QNET2
 * sends to the connector with every request of the entry; the page can lower the values, never raise them
 * above the ceilings the connector states (ADR 0030, rule 4). The connector reduces any value above its
 * own ceilings anyway: the refusal here is the fixed answer the person sees, not the only barrier.
 */
final class AiWritePolicyService
{
    private const array CLASS_COLUMNS = ['creazione' => 'create', 'modifica' => 'modify', 'eliminazione' => 'delete'];

    private const array PREFIXES = ['soglia' => 'threshold', 'limite_ora' => 'hour_limit', 'limite_giorno' => 'day_limit'];

    /**
     * The saved policy, or the initial values of the contract when nothing is saved.
     */
    public function current(): AiWritePolicy
    {
        return AiWritePolicySetting::query()->first()?->toPolicy() ?? new AiWritePolicy;
    }

    /**
     * @param  array<string, mixed>  $data  the object of the contract (Italian keys, integers)
     *
     * @throws AiWritePolicyException
     */
    public function save(array $data, AiWriteCeilings $ceilings): AiWritePolicy
    {
        // Step 1: shape and intervals
        try {
            $policy = AiWritePolicy::fromArray($data);
        } catch (InvalidArgumentException) {
            throw AiWritePolicyException::invalid();
        }

        // Step 2: no value above a known ceiling
        if ($ceilings->policy !== null) {
            $limits = $this->flatten($ceilings->policy);
            $above = array_keys(array_filter(
                $this->flatten($policy),
                fn (int $value, string $field): bool => $value > $limits[$field],
                ARRAY_FILTER_USE_BOTH,
            ));
            if ($above !== []) {
                throw AiWritePolicyException::aboveCeiling($above);
            }
        }

        // Step 3: the single row
        $row = AiWritePolicySetting::query()->first() ?? new AiWritePolicySetting;
        $row->fill($this->columns($policy))->save();

        return $policy;
    }

    /**
     * @return array<string, int> `soglia.creazione` => value, `finestra_ms` => value
     */
    private function flatten(AiWritePolicy $policy): array
    {
        $contract = $policy->toArray();
        $flat = ['finestra_ms' => $contract['finestra_ms'], 'gruppo_massimo' => $contract['gruppo_massimo']];
        foreach (array_keys(self::PREFIXES) as $key) {
            foreach ($contract[$key] as $class => $value) {
                $flat["{$key}.{$class}"] = $value;
            }
        }

        return $flat;
    }

    /**
     * @return array<string, int>
     */
    private function columns(AiWritePolicy $policy): array
    {
        $columns = ['window_ms' => $policy->windowMs, 'max_group' => $policy->maxGroup];
        foreach (['threshold' => $policy->threshold, 'hour_limit' => $policy->hourLimit, 'day_limit' => $policy->dayLimit] as $prefix => $values) {
            foreach (self::CLASS_COLUMNS as $class) {
                $columns["{$prefix}_{$class}"] = $values[$class];
            }
        }

        return $columns;
    }
}
