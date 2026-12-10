<?php

namespace App\Http\Requests\AiAssistant;

use App\Actions\AiAssistant\SendAiMessageData;
use App\Models\AiConversation;
use App\Services\AiAssistant\Attachments\AllowedAttachmentTypes;
use App\Services\AiAssistant\Attachments\AllowedAttachmentTypesResolver;
use App\Services\AiAssistant\Attachments\SpreadsheetAttachmentConverter;
use App\Services\AiAssistant\Attachments\SpreadsheetTable;
use App\Services\AiAssistant\Guides\GuideIndexEntry;
use App\Services\AiAssistant\Mentions\AiMentionRegistry;
use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * One chat turn (spec 0347). Authorization runs first (owner of the
 * conversation), so another user's conversation answers 403 before any
 * validation detail. Every limit is the one saved in the advanced settings (default: config/ai-assistant.php).
 */
class StoreAiMessageRequest extends FormRequest
{
    public const array LOCALES = ['it', 'en'];

    private const int GUIDE_KEY_MAX_CHARS = 100;

    /** Upper bound of the guide index, well above the guides authored today. */
    private const int GUIDE_INDEX_MAX_ENTRIES = 200;

    /** @var array<string, SpreadsheetTable> the sheets among the files by the key of the file in the request, read while the type rule runs */
    private array $sheets = [];

    public function authorize(): bool
    {
        $conversation = $this->route('conversation');

        return $conversation instanceof AiConversation
            && ($this->user()?->can('update', $conversation) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $limits = app(AiOperatingParametersService::class)->current();

        return [
            'content' => ['required', 'string', 'max:'.(int) $limits->get('max_message_chars')],
            'mentions' => ['sometimes', 'array', 'max:'.(int) $limits->get('max_mentions')],
            'mentions.*.module' => ['required', 'string', Rule::in(app(AiMentionRegistry::class)->modules())],
            'mentions.*.id' => ['required', 'integer', 'min:1'],
            ...$this->fileRules(),
            'page_guide_key' => ['nullable', 'string', 'max:'.self::GUIDE_KEY_MAX_CHARS],
            'page_guide_text' => ['nullable', 'string', 'max:'.(int) $limits->get('guide_max_chars')],
            'guide_index' => ['sometimes', 'array', 'max:'.self::GUIDE_INDEX_MAX_ENTRIES],
            'guide_index.*.key' => ['required', 'string', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'max:'.GuideIndexEntry::KEY_MAX, 'distinct'],
            'guide_index.*.title' => ['required', 'string', 'max:'.GuideIndexEntry::TEXT_MAX],
            'guide_index.*.group' => ['required', 'string', 'max:'.GuideIndexEntry::TEXT_MAX],
            'guide_index.*.path' => ['required', 'string', 'max:'.GuideIndexEntry::TEXT_MAX],
            'locale' => ['required', Rule::in(self::LOCALES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'files.prohibited' => __('Attachments are not allowed.'),
            'files.max' => __('Too many files are attached.'),
            'files.*.max' => __('A file is too big.'),
        ];
    }

    public function toData(): SendAiMessageData
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->safe()->all();
        [$files, $sheets] = $this->filesWithSheets($validated['files'] ?? []);

        return new SendAiMessageData(
            content: (string) $validated['content'],
            mentions: array_values(array_map(
                static fn (array $mention): array => ['module' => (string) $mention['module'], 'id' => (int) $mention['id']],
                $validated['mentions'] ?? [],
            )),
            files: $files,
            pageGuideKey: $validated['page_guide_key'] ?? null,
            pageGuideText: $validated['page_guide_text'] ?? null,
            locale: (string) $validated['locale'],
            guideIndex: array_values(array_map(
                static fn (array $entry): GuideIndexEntry => GuideIndexEntry::fromArray($entry),
                $validated['guide_index'] ?? [],
            )),
            sheets: $sheets,
        );
    }

    /**
     * The files renumbered from 0 with their sheets under the same new number: the keys of the request may not
     * start at 0 or run in sequence, and a sheet must stay with its own file.
     *
     * @param  array<array-key, mixed>  $uploads
     * @return array{list<UploadedFile>, array<int, SpreadsheetTable>}
     */
    private function filesWithSheets(array $uploads): array
    {
        $files = [];
        $sheets = [];
        foreach ($uploads as $key => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            if (isset($this->sheets[(string) $key])) {
                $sheets[count($files)] = $this->sheets[(string) $key];
            }
            $files[] = $file;
        }

        return [$files, $sheets];
    }

    /**
     * The model and its catalog are asked only when the message carries files.
     *
     * @return array<string, array<int, mixed>>
     */
    private function fileRules(): array
    {
        if (! $this->has('files')) {
            return [];
        }

        $types = app(AllowedAttachmentTypesResolver::class)->current();

        return $types->accepts()
            ? ['files' => ['array', 'max:'.$types->maxFiles], 'files.*' => ['bail', 'file', 'max:'.$types->maxFileSizeKb, $this->typeRule($types)]]
            : ['files' => ['prohibited']];
    }

    /**
     * Type allowed for the main model; a sheet is read here once, so a file that cannot be read never gets stored.
     */
    private function typeRule(AllowedAttachmentTypes $types): Closure
    {
        return function (string $attribute, mixed $file, Closure $fail) use ($types): void {
            // files over the limit are refused by the `files` rule: none of them is read
            if (! $file instanceof UploadedFile || count((array) $this->file('files')) > $types->maxFiles) {
                return;
            }

            $extension = $file->getClientOriginalExtension();
            if (! $types->allows((string) $file->getMimeType(), $extension)) {
                $fail(__('This file type is not allowed with the current model.'));

                return;
            }

            if (! in_array(strtolower($extension), AllowedAttachmentTypes::SHEET_EXTENSIONS, true)) {
                return;
            }

            try {
                $this->sheets[substr($attribute, strlen('files.'))] = app(SpreadsheetAttachmentConverter::class)->convertUpload($file, $types->sheetMaxRows);
            } catch (Throwable) {
                $fail(__('The spreadsheet could not be read.'));
            }
        };
    }
}
