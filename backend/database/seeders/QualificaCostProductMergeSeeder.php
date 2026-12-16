<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * One-shot (user request 2026-12-15): merges the cost products created in
 * qnet-2 (QualificaCatalog\CostCatalogue, plus "Discenti formazione" made by
 * hand) into the legacy ones the offers and commesse already use. Every row
 * pointing at a new product moves to its legacy twin, then the new product is
 * deleted. The legacy product keeps its legacy name (without the "[OLD] "
 * mark), is activated and takes the new product's place in the active "Costi"
 * branch: its own "[OLD] Costi" root is inactive, so there it could not be
 * picked on a new offer.
 *
 * Identified by id, as read on the production copy, with the names checked:
 * on a database where an id names another product the seeder stops. A new
 * product already gone is skipped, so a second run changes nothing. Run with
 * `php artisan db:seed --class=QualificaCostProductMergeSeeder --force`.
 */
class QualificaCostProductMergeSeeder extends Seeder
{
    /** Mark of the migrated catalogue, dropped from the kept name. */
    public const string LEGACY_MARK = '[OLD] ';

    /** New (merged away) => legacy (kept), each as [id, name]. */
    public const array MERGES = [
        [[983, 'Docenti formazione'], [2457, 'FOR_Docenti']],
        [[3013, 'Discenti formazione'], [2460, 'FOR_Discenti']],
        [[985, 'Piattaforma formazione'], [2459, 'FOR_Piattaforma']],
        [[984, "Commissione d'esame"], [2458, 'FOR_Commissione']],
        [[982, 'Spese varie'], [2455, '[OLD] Spese varie']],
        [[988, 'Alloggi'], [2446, '[OLD] Alloggi']],
    ];

    public function run(): void
    {
        $references = $this->productReferences();
        $moved = 0;
        $deleted = 0;

        DB::transaction(function () use ($references, &$moved, &$deleted): void {
            foreach (self::MERGES as [[$newId, $newName], [$keptId, $keptName]]) {
                // Step 1: both products checked by name; a new product already merged is skipped
                $new = $this->product($newId, $newName, required: false);

                if ($new === null) {
                    continue;
                }

                $kept = $this->product($keptId, $keptName, required: true);

                // Step 2: every row of the new product moves to the legacy one
                $moved += $this->moveReferences($references, $new->id, $kept->id);

                // Step 3: the legacy product takes the new one's place, then the new one goes
                $kept->update([
                    'name' => Str::after($kept->name, self::LEGACY_MARK),
                    'category_id' => $new->category_id,
                    'is_active' => true,
                ]);
                $new->delete();
                $deleted++;
            }
        });

        $this->command?->info(sprintf('Prodotti di costo uniti ed eliminati: %d. Righe spostate: %d.', $deleted, $moved));
    }

    private function product(int $id, string $name, bool $required): ?Product
    {
        $product = Product::query()->find($id);

        if ($product === null && ! $required) {
            return null;
        }

        if ($product?->name !== $name) {
            throw new RuntimeException(sprintf('Il prodotto %d non e\' "%s": seeder interrotto.', $id, $name));
        }

        return $product;
    }

    /**
     * Every `table.column` with a foreign key to `products`, read from the
     * schema so no referencing table is left behind.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function productReferences(): array
    {
        $references = [];

        foreach (array_unique(Schema::getTableListing(schemaQualified: false)) as $table) {
            foreach (Schema::getForeignKeys($table) as $foreignKey) {
                if ($foreignKey['foreign_table'] === 'products') {
                    $references[$table.'.'.$foreignKey['columns'][0]] = [$table, $foreignKey['columns'][0]];
                }
            }
        }

        return array_values($references);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $references
     */
    private function moveReferences(array $references, int $fromId, int $toId): int
    {
        $moved = 0;

        foreach ($references as [$table, $column]) {
            $moved += DB::table($table)->where($column, $fromId)->update([$column => $toId]);
        }

        return $moved;
    }
}
