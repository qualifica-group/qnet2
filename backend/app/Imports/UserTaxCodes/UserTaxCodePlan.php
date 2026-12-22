<?php

declare(strict_types=1);

namespace App\Imports\UserTaxCodes;

use App\Imports\ChartOfAccounts\ImportRow;
use App\Models\PersonalData;
use App\Models\User;

/**
 * What a tax code file would write (spec 0468): the cards to update, the rows
 * already aligned and the rows left out with their reason.
 */
final class UserTaxCodePlan
{
    /** @var list<array{card: PersonalData, new: string}> */
    private array $updates = [];

    /** @var list<array{row: int, user_id: int, name: string, old: ?string, new: string}> */
    private array $changes = [];

    /** @var list<array{row: int, user_id: string, name: string, message: string}> */
    private array $issues = [];

    private int $unchanged = 0;

    public function __construct(private readonly int $rowCount) {}

    public function addChange(ImportRow $row, User $user, ?string $old, string $new): void
    {
        $this->updates[] = ['card' => $user->personalData, 'new' => $new];
        $this->changes[] = ['row' => $row->number, 'user_id' => $user->id, 'name' => $user->name, 'old' => $old, 'new' => $new];
    }

    public function addUnchanged(): void
    {
        $this->unchanged++;
    }

    public function addIssue(ImportRow $row, string $message): void
    {
        $this->issues[] = [
            'row' => $row->number,
            'user_id' => $row->cells[UserTaxCodeFileReader::USER_ID],
            'name' => $row->cells[UserTaxCodeFileReader::NAME],
            'message' => $message,
        ];
    }

    public function hasChanges(): bool
    {
        return $this->updates !== [];
    }

    /**
     * @return list<array{card: PersonalData, new: string}>
     */
    public function updates(): array
    {
        return $this->updates;
    }

    /**
     * @return array{applied: bool, summary: array<string, int>, changes: list<array<string, mixed>>, issues: list<array<string, mixed>>}
     */
    public function toResponse(bool $applied): array
    {
        $added = count(array_filter($this->changes, static fn (array $change): bool => $change['old'] === null));

        return [
            'applied' => $applied,
            'summary' => [
                'rows' => $this->rowCount,
                'added' => $added,
                'replaced' => count($this->changes) - $added,
                'unchanged' => $this->unchanged,
                'skipped' => count($this->issues),
            ],
            'changes' => $this->changes,
            'issues' => $this->issues,
        ];
    }
}
