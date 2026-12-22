<?php

declare(strict_types=1);

namespace App\Imports\UserTaxCodes;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Loads the tax codes of the users from a file (spec 0468): read, decide row by
 * row, then write the valid ones in one transaction unless it is only a preview.
 */
final class UserTaxCodeImporter
{
    public function __construct(
        private readonly UserTaxCodeFileReader $reader,
        private readonly UserTaxCodePlanner $planner,
    ) {}

    /**
     * @return array{applied: bool, summary: array<string, int>, changes: list<array<string, mixed>>, issues: list<array<string, mixed>>}
     */
    public function handle(string $path, bool $dryRun, User $actor): array
    {
        // Step 1: read the file (422 when unreadable or a column is missing)
        $rows = $this->reader->read($path);

        // Step 2: match the users and check every code
        $plan = $this->planner->plan($rows, $actor);

        // Step 3: write through the model, so the activity log keeps the old code
        $applied = ! $dryRun && $plan->hasChanges();
        if ($applied) {
            DB::transaction(static function () use ($plan): void {
                foreach ($plan->updates() as ['card' => $card, 'new' => $code]) {
                    $card->update(['tax_code' => $code]);
                }
            });
        }

        return $plan->toResponse($applied);
    }
}
