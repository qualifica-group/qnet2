<?php

declare(strict_types=1);

namespace Database\Seeders;

/**
 * One-shot for the 03.12.2026 revisions of the three APL layouts
 * (Layout_CONTRATTO DI SERVIZIO DI APPRENDISTATO PROFESSIONALIZZANTE,
 * LAYOUT PREVENTIVO R&S, Tirocini Extracurriculari Privati):
 * `php artisan db:seed --class=QualificaAplLayoutsRevisionSeeder --force`.
 * Same rules as its parent, on these layouts only: config and description
 * overwritten (hand edits included), name and flags kept, a missing layout
 * skipped, the images each already owns reused.
 */
class QualificaAplLayoutsRevisionSeeder extends QualificaQuoteLayoutRevisionSeeder
{
    /** @var array<int, string> */
    public const array REVISED_LAYOUTS = [
        'apprenticeship_contract',
        'recruitment_contract',
        'private_internship',
    ];
}
