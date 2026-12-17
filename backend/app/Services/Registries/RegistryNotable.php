<?php

declare(strict_types=1);

namespace App\Services\Registries;

use App\DataObjects\Notes\NoteSubject;
use App\Models\Registry;
use App\Models\User;
use App\Notes\Contracts\DescribesNoteSubject;
use App\Notes\PermissionGatedNotable;
use App\Support\Notes\NoteSubjectFields;
use Illuminate\Database\Eloquent\Model;

/**
 * The `registries` notable_types descriptor (spec 0312): the notes thread of an
 * anagrafica, readable with `registries.view` like the record itself
 * (RegistryPolicy::view has no other condition).
 */
final class RegistryNotable extends PermissionGatedNotable implements DescribesNoteSubject
{
    public function modelClass(): string
    {
        return Registry::class;
    }

    public function label(Model $record): string
    {
        /** @var Registry $record */
        return (string) $record->name;
    }

    /**
     * Spec 0466: VAT number, the anagrafica's own contacts and its primary referent.
     */
    public function subject(Model $record, User $viewer, ?int $quoteId): NoteSubject
    {
        /** @var Registry $record */
        $record->loadMissing(['personalData.contacts', 'primaryReferent']);
        $contacts = NoteSubjectFields::contacts($record, $viewer, NoteSubjectFields::REGISTRY_CONTACTS_PERMISSION);

        return new NoteSubject($this->label($record), [
            'vat_number' => $record->personalData?->vat_number,
            'phone' => $contacts['phone'],
            'email' => $contacts['email'],
            ...NoteSubjectFields::referent($record->primaryReferent, $viewer),
        ]);
    }

    protected function viewPermission(): string
    {
        return 'registries.view';
    }

    protected function detailPath(Model $record): string
    {
        return '/registries/'.$record->getKey();
    }
}
