<?php

declare(strict_types=1);

namespace App\Services\ProductLines;

use App\Models\EmploymentProfile;
use Illuminate\Database\Eloquent\Model;

/**
 * The single write path for a record's `product_lines` collection (funzione
 * aziendale + categoria prodotto), shared by every owner that carries one —
 * Opportunity (plus its request-management channel, which writes the SAME
 * Opportunity rows), Project and Campaign (spec 0094), AND the user's
 * employment competence (`employment_product_lines`, spec 0111/0129 —
 * EmploymentWriter). One writer, so the delete-all + insert rule cannot
 * diverge between owners or between an owner's own write channels — the same
 * reason OpportunityProductInterestWriter exists for the sibling collection.
 *
 * $owner is untyped beyond Model on purpose: the collection is reached via
 * whichever concrete `productLines()` HasMany relation the owner exposes,
 * never re-declared here.
 *
 * Spec 0132, D-3/D-4 split the two remaining callers' row shape in two: a
 * CARD row (opportunity/project/campaign/commessa) carries only
 * `product_category_id` — its business function is computed on the fly from
 * the category wherever it is read (spec 0446: never stored, so a category
 * moved or re-linked shows at once). A COMPETENCE row is OUT of spec 0132's
 * scope (D-4): it still carries its own `business_function_id` (and a
 * nullable `product_category_id`) verbatim, exactly as before. Since spec
 * 0446 the OWNER tells the two shapes apart: an EmploymentProfile
 * writes its competence rows as given, every other owner its categories only.
 */
final class ProductLineWriter
{
    /**
     * Full-replace sync: delete-all + insert, idempotent within the caller's
     * transaction. Every row is expected to be already valid (no duplicate
     * category / pair, category with a resolvable business function) —
     * ValidatesProductLines/CompetenceLineSetValidator is what enforces that,
     * on each write endpoint.
     *
     * @param  array<int, array{business_function_id: int, product_category_id: int|null}|array{product_category_id: int}>  $lines
     */
    public function sync(Model $owner, array $lines): void
    {
        $owner->productLines()->delete();

        foreach ($owner instanceof EmploymentProfile ? $lines : $this->cardRows($lines) as $row) {
            $owner->productLines()->create($row);
        }

        // The relation is a resolution criterion for the workflow and for the
        // applicable attributes: a stale loaded copy would make both read the
        // pre-sync rows.
        $owner->unsetRelation('productLines');
    }

    /**
     * A CARD row (opportunity, project, campaign, commessa) stores its category
     * only: its business function is computed on the fly from it (spec 0446),
     * so a `business_function_id` a caller still passes is dropped. A
     * COMPETENCE row (EmploymentProfile owner) is written as given.
     *
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, array{product_category_id: int}>
     */
    private function cardRows(array $lines): array
    {
        return array_map(static fn (array $line): array => ['product_category_id' => (int) $line['product_category_id']], $lines);
    }
}
