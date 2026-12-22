<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validates POST /api/users/tax-codes/import (spec 0468): a csv/txt/xlsx file
 * (extension AND content type) and the preview/apply switch. The per-user
 * authorization lives in UserTaxCodePlanner; this requires the base ability.
 */
class ImportUserTaxCodesRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User $actor */
        $actor = $this->user();

        return $actor->can('users.update');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:xlsx,csv,txt',
                'extensions:xlsx,csv,txt',
                'max:'.(int) config('imports.max_file_kb'),
            ],
            'dry_run' => ['required', Rule::in(['1', '0', 'true', 'false'])],
        ];
    }

    /**
     * The upload moved to a temp file that keeps its (validated) extension, which
     * is how the reader tells xlsx from text. The caller deletes it.
     */
    public function spreadsheetPath(): string
    {
        /** @var UploadedFile $file */
        $file = $this->file('file');

        return $file->move(sys_get_temp_dir(), uniqid('user-tax-codes-').'.'.Str::lower($file->getClientOriginalExtension()))->getPathname();
    }

    public function isDryRun(): bool
    {
        return $this->boolean('dry_run');
    }
}
