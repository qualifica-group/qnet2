<?php

declare(strict_types=1);

namespace Database\Seeders;

/**
 * One-shot for an installation seeded before these quote layouts joined
 * QuoteDocumentLayoutCatalogue:
 * `php artisan db:seed --class=QualificaAddedQuoteLayoutsSeeder --force`.
 * A fresh installation gets them through its parent, run by
 * QualificaTemplateSeeder.
 *
 * Same rules as its parent, on the listed layouts only, so that it never
 * brings back a catalogue layout the operators deleted: create-only (a code
 * already present, or a name another quote layout holds, is left alone),
 * active, never the default. A layout added to this list later is created by
 * the next run, the ones already there are untouched (one of this list
 * deleted after the run would come back on a re-run).
 */
class QualificaAddedQuoteLayoutsSeeder extends QualificaQuoteDocumentLayoutSeeder
{
    /** @var array<int, string> */
    public const ?array ONLY_LAYOUTS = ['iso_iqi'];
}
