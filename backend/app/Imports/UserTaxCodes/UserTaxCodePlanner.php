<?php

declare(strict_types=1);

namespace App\Imports\UserTaxCodes;

use App\Authorization\AuthorizationRegistry;
use App\Imports\ChartOfAccounts\ImportRow;
use App\Imports\Support\PayrollLookups;
use App\Models\User;
use App\Rules\TaxCode;
use App\Support\InputFormat;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Decides, row by row, which tax codes would be written (spec 0468 D-1..D-5).
 * A row with a problem is left out with its reason and never blocks the others.
 */
final class UserTaxCodePlanner
{
    private const string FIELD = 'personal_data.tax_code';

    public function __construct(
        private readonly AuthorizationRegistry $authorization,
        private readonly PayrollLookups $lookups,
    ) {}

    /**
     * @param  list<ImportRow>  $rows
     */
    public function plan(array $rows, User $actor): UserTaxCodePlan
    {
        $plan = new UserTaxCodePlan(count($rows));

        // Step 1: users of the file, users already holding its codes, values repeated in it
        $ids = array_map($this->userId(...), $rows);
        $codes = array_map($this->taxCode(...), $rows);
        $users = User::query()->excludingServiceAccounts()->with(['personalData', 'roles'])->whereKey(array_filter($ids))->get()->keyBy('id');
        $idCounts = array_count_values(array_filter($ids));
        $codeCounts = array_count_values(array_filter($codes));
        $holders = $this->lookups->usersByTaxCode(array_keys($codeCounts));

        // Step 2: each row is written, already aligned or left out
        foreach ($rows as $index => $row) {
            $id = $ids[$index];
            $code = $codes[$index];
            $user = $users->get($id);

            $issue = $this->rowIssue($row, $id, $code, $idCounts, $codeCounts, $users)
                ?? $this->userIssue($user, $code, $holders[$code] ?? [], $actor);

            if ($issue !== null) {
                $plan->addIssue($row, $issue);

                continue;
            }

            $old = $user->personalData->tax_code;
            $old = $old === null || trim($old) === '' ? null : $old;

            if ($old !== null && InputFormat::taxCode($old) === $code) {
                $plan->addUnchanged();
            } else {
                $plan->addChange($row, $user, $old, $code);
            }
        }

        return $plan;
    }

    /** Null when the cell is not a positive whole number. */
    private function userId(ImportRow $row): ?int
    {
        $value = $row->cells[UserTaxCodeFileReader::USER_ID];

        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1], 'flags' => FILTER_NULL_ON_FAILURE]);
    }

    private function taxCode(ImportRow $row): string
    {
        return InputFormat::taxCode($row->cells[UserTaxCodeFileReader::TAX_CODE]);
    }

    /**
     * Problems of the row itself and of its match with a user.
     *
     * @param  array<int, int>  $idCounts
     * @param  array<string, int>  $codeCounts
     * @param  Collection<int, User>  $users
     */
    private function rowIssue(ImportRow $row, ?int $id, string $code, array $idCounts, array $codeCounts, Collection $users): ?string
    {
        $user = $users->get($id);

        return match (true) {
            $id === null => $this->message('invalid_id'),
            $idCounts[$id] > 1 => $this->message('duplicate_id'),
            $user === null => $this->message('user_not_found'),
            $this->nameKey($row->cells[UserTaxCodeFileReader::NAME]) !== $this->nameKey($user->name) => $this->message('name_mismatch', ['name' => $user->name]),
            $code === '' => $this->message('missing_tax_code'),
            $codeCounts[$code] > 1 => $this->message('duplicate_tax_code'),
            default => null,
        };
    }

    /**
     * Editable by the actor, valid and not held by another user. Unlike the user form, a
     * registry with the same code is fine: it is the employee's own supplier registry (spec 0431).
     *
     * @param  list<int>  $holders  ids of the users already holding the code
     */
    private function userIssue(User $user, string $code, array $holders, User $actor): ?string
    {
        $editable = Gate::forUser($actor)->allows('update', $user)
            && $this->authorization->resolve('users')->fieldPermissions($actor, $user)[self::FIELD]->editable;
        if (! $editable) {
            return $this->message('forbidden');
        }
        if ($user->personalData === null) {
            return $this->message('no_card');
        }

        // Only the card type goes with the code: names and birth date are not compared (D-4).
        $data = ['type' => $user->personalData->type->value, 'tax_code' => $code];
        if (Validator::make($data, ['tax_code' => ['max:32', new TaxCode]])->fails()) {
            return $this->message('invalid_tax_code');
        }

        return array_diff($holders, [$user->id]) === [] ? null : $this->message('taken_tax_code');
    }

    /** The words of a name, whatever their order, case and accents. */
    private function nameKey(string $name): string
    {
        $words = explode(' ', Str::lower(Str::squish(Str::ascii($name))));
        sort($words);

        return implode(' ', $words);
    }

    /**
     * @param  array<string, scalar>  $replace
     */
    private function message(string $key, array $replace = []): string
    {
        return __("user_tax_codes.import.issues.{$key}", $replace);
    }
}
