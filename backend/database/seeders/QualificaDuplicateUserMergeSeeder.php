<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Concerns\SyncsPersonName;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Merges the two accounts of the same person into one (user decision
 * 2026-11-30): `php artisan db:seed --class=QualificaDuplicateUserMergeSeeder`.
 *
 * The account kept is the one of the email KEEP_EMAIL (the legacy link, the
 * hours, the tasks, the daily logins); everything the DROP_EMAIL account is
 * referenced by moves onto it, then that account is deleted and the kept one
 * takes the person's name.
 *
 * The references are found from the schema, not listed by hand: every foreign
 * key to `users`, so a table added later or a row written in production after
 * the local copy is moved as well. A row that would break a unique index once
 * moved (both accounts on the same task, two employment profiles) is a
 * duplicate of a row the kept account already has: it is dropped instead.
 * The authorship morphs (activity log causer, notifications) move too.
 *
 * Bulk query-builder writes: no activity log, no notification, no observer
 * for each of the thousands of rows. One transaction; idempotent, since a
 * second run finds no DROP_EMAIL account and only re-applies the name.
 */
class QualificaDuplicateUserMergeSeeder extends Seeder
{
    use SyncsPersonName;

    public const string KEEP_EMAIL = 'yailin.calderon@qualificagroup.com';

    public const string DROP_EMAIL = 'lilly.claderon@qualificagroup.com';

    public const string FIRST_NAME = 'Lilli';

    public const string LAST_NAME = 'Claderon';

    /** Morph prefix per table: the account as author, not as the account itself. */
    private const array AUTHOR_MORPHS = ['activity_log' => 'causer', 'notifications' => 'notifiable'];

    public function run(): void
    {
        $keep = User::query()->where('email', self::KEEP_EMAIL)->first();

        if ($keep === null) {
            $this->command?->warn(sprintf('%s not found: nothing to do.', self::KEEP_EMAIL));

            return;
        }

        $drop = User::query()->where('email', self::DROP_EMAIL)->first();

        DB::transaction(function () use ($keep, $drop): void {
            if ($drop !== null) {
                // Step 1: every foreign key to the dropped account points at the kept one.
                $this->report($this->moveForeignKeys($drop->id, $keep->id));

                // Step 2: what the dropped account authored.
                $this->report($this->moveAuthorMorphs($drop, $keep->id));

                // Step 3: the empty account goes, with its own card, tokens and roles.
                $this->deleteAccount($drop);
            }

            // Step 4: the kept account takes the person's name.
            $this->rename($keep);
        });
    }

    /**
     * @return array<string, int> "table.column" => rows moved
     */
    private function moveForeignKeys(int $dropId, int $keepId): array
    {
        $moved = [];

        foreach ($this->userForeignKeys() as [$table, $column]) {
            $this->dropDuplicates($table, $column, $dropId, $keepId);

            $moved["{$table}.{$column}"] = DB::table($table)->where($column, $dropId)->update([$column => $keepId]);
        }

        return $moved;
    }

    /**
     * Every single-column foreign key to `users.id`.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function userForeignKeys(): array
    {
        $keys = [];

        foreach (Schema::getTables() as $table) {
            foreach (Schema::getForeignKeys($table['name']) as $foreignKey) {
                if ($foreignKey['foreign_table'] === 'users' && count($foreignKey['columns']) === 1) {
                    $keys[] = [$table['name'], $foreignKey['columns'][0]];
                }
            }
        }

        return $keys;
    }

    /**
     * Deletes the dropped account's rows that the kept account already holds
     * under a unique index on the column: moving them would violate it.
     */
    private function dropDuplicates(string $table, string $column, int $dropId, int $keepId): void
    {
        foreach (Schema::getIndexes($table) as $index) {
            if (! $index['unique'] || $index['primary'] || ! in_array($column, $index['columns'], true)) {
                continue;
            }

            $others = array_values(array_diff($index['columns'], [$column]));

            if ($others === []) {
                if (DB::table($table)->where($column, $keepId)->exists()) {
                    DB::table($table)->where($column, $dropId)->delete();
                }

                continue;
            }

            foreach (DB::table($table)->where($column, $keepId)->get($others) as $keptRow) {
                $values = (array) $keptRow;

                // A NULL never collides in a unique index.
                if (! in_array(null, $values, true)) {
                    DB::table($table)->where($column, $dropId)->where($values)->delete();
                }
            }
        }
    }

    /**
     * @return array<string, int> "table.morph" => rows moved
     */
    private function moveAuthorMorphs(User $drop, int $keepId): array
    {
        $moved = [];

        foreach (self::AUTHOR_MORPHS as $table => $morph) {
            $moved["{$table}.{$morph}"] = DB::table($table)
                ->where("{$morph}_type", $drop->getMorphClass())
                ->where("{$morph}_id", $drop->id)
                ->update(["{$morph}_id" => $keepId]);
        }

        return $moved;
    }

    private function deleteAccount(User $drop): void
    {
        $drop->personalData?->delete();
        $drop->tokens()->delete();
        $drop->delete();

        $this->command?->info(sprintf('%s (#%d) deleted.', self::DROP_EMAIL, $drop->id));
    }

    private function rename(User $keep): void
    {
        $keep->forceFill(['name' => self::FIRST_NAME.' '.self::LAST_NAME])->save();
        $this->syncPersonName($keep, self::FIRST_NAME, self::LAST_NAME);

        $this->command?->info(sprintf('%s (#%d) is now "%s".', self::KEEP_EMAIL, $keep->id, $keep->name));
    }

    /**
     * @param  array<string, int>  $moved
     */
    private function report(array $moved): void
    {
        foreach (array_filter($moved) as $reference => $rows) {
            $this->command?->info(sprintf('%s: %d rows moved.', $reference, $rows));
        }
    }
}
