<?php

declare(strict_types=1);

namespace Database\Seeders;

/**
 * One-shot for the 30.11.2026 revisions of the seven tender quote layouts
 * (INFO GARE, PREPARAZIONE GARE, ISCRIZIONE ALBO FORNITORI, AVV_GRADE,
 * AVV_ QUALIFICA, AVV_REAL, Mepa):
 * `php artisan db:seed --class=QualificaTenderLayoutsRevisionSeeder --force`.
 * Same rules as its parent, on these layouts only: config and description
 * overwritten (hand edits included), name and flags kept, a missing layout
 * skipped, the letterhead each already owns reused.
 */
class QualificaTenderLayoutsRevisionSeeder extends QualificaQuoteLayoutRevisionSeeder
{
    /** @var array<int, string> */
    public const array REVISED_LAYOUTS = [
        'tender_information',
        'tender_preparation',
        'supplier_register',
        'availment_grade',
        'availment_qualifica',
        'availment_real',
        'mepa',
    ];
}
