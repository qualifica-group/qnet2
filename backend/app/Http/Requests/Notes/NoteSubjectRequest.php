<?php

declare(strict_types=1);

namespace App\Http\Requests\Notes;

use App\Http\Requests\Notes\Concerns\ValidatesNotableEntity;
use App\Http\Requests\Notes\Concerns\ValidatesQuoteOwnership;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates GET /api/notes/subject (spec 0466): the host entity plus the
 * optional `quote_id` the dialog is locked on, which must belong to the host
 * (422 otherwise, same check as the notes index).
 *
 * Authorization is NOT handled here: it needs the resolved host record (the
 * notes read gate), so the controller runs it through NoteEntityRegistry.
 */
class NoteSubjectRequest extends FormRequest
{
    use ValidatesNotableEntity;
    use ValidatesQuoteOwnership;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->notableEntityRules(), [
            'quote_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(fn (Validator $validator) => $this->validateQuoteOwnership($validator, 'quote_id', $this->query('quote_id')));
    }

    public function quoteId(): ?int
    {
        $quoteId = $this->validated('quote_id');

        return $quoteId === null ? null : (int) $quoteId;
    }
}
