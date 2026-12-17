<?php

declare(strict_types=1);

namespace App\Notes\Contracts;

use App\DataObjects\Notes\NoteSubject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Optional capability of a NotableEntity (spec 0466, D-2): the short card the
 * notes dialog shows above the thread, so the operator knows which record they
 * are writing on. The host module picks the facts; the notes core only asks
 * (AC-021: no module is named in app/Notes/). A host without it answers with
 * its label alone.
 */
interface DescribesNoteSubject
{
    /**
     * $viewer already reads $record's notes; $quoteId, when given, is a scoping
     * unit $record owns (validated by the request).
     */
    public function subject(Model $record, User $viewer, ?int $quoteId): NoteSubject;
}
