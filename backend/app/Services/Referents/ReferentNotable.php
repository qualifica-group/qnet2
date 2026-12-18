<?php

declare(strict_types=1);

namespace App\Services\Referents;

use App\DataObjects\Notes\NoteSubject;
use App\Models\Referent;
use App\Models\User;
use App\Notes\Contracts\DescribesNoteSubject;
use App\Notes\PermissionGatedNotable;
use App\Support\Notes\NoteSubjectFields;
use Illuminate\Database\Eloquent\Model;

/**
 * The `referents` notable_types descriptor (spec 0312): the notes thread of a
 * referent, readable with `referents.view` like the record itself
 * (ReferentPolicy::view has no other condition).
 */
final class ReferentNotable extends PermissionGatedNotable implements DescribesNoteSubject
{
    /** Anagrafiche named on the notes dialog card (spec 0466). */
    private const int SUBJECT_REGISTRIES_LIMIT = 3;

    public function modelClass(): string
    {
        return Referent::class;
    }

    public function label(Model $record): string
    {
        /** @var Referent $record */
        return (string) $record->name;
    }

    /**
     * Spec 0466: the referent's own contacts and the first anagrafiche it belongs to.
     */
    public function subject(Model $record, User $viewer, ?int $quoteId): NoteSubject
    {
        /** @var Referent $record */
        $contacts = NoteSubjectFields::contacts($record, $viewer, NoteSubjectFields::REFERENT_CONTACTS_PERMISSION);
        $registries = $record->registries()
            ->orderBy('registries.name')
            ->limit(self::SUBJECT_REGISTRIES_LIMIT)
            ->pluck('registries.name');

        return new NoteSubject($this->label($record), [
            'phone' => $contacts['phone'],
            'email' => $contacts['email'],
            'registries' => $registries->implode(', '),
        ]);
    }

    protected function viewPermission(): string
    {
        return 'referents.view';
    }

    protected function detailPath(Model $record): string
    {
        return '/referents/'.$record->getKey();
    }
}
