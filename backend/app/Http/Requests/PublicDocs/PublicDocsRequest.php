<?php

declare(strict_types=1);

namespace App\Http\Requests\PublicDocs;

use App\Services\PublicDocs\PublicDocsBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query of the public guides (spec 0461): only the language of the text.
 */
class PublicDocsRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Public by design: the guides describe the application, they hold no data.
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'lang' => ['sometimes', 'string', Rule::in(PublicDocsBuilder::LOCALES)],
        ];
    }

    public function docsLocale(): string
    {
        return $this->validated('lang', PublicDocsBuilder::DEFAULT_LOCALE);
    }
}
