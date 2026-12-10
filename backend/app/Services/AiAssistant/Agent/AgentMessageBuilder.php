<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent;

use App\Models\AiMessage;
use App\Models\AiTurn;
use App\Models\Attachment;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Memory\AiConversationMemory;
use App\Services\AiAssistant\Memory\AiMemoryEntry;
use App\Services\AiAssistant\Memory\AiMemoryInput;
use App\Services\AiAssistant\Memory\AiMemoryPlan;
use App\Services\AiAssistant\Model\AttachmentPart;
use App\Services\AiAssistant\Model\NeutralMessage;
use App\Services\AiAssistant\Model\NeutralRole;
use App\Services\AiAssistant\Model\TextPart;
use App\Services\AiAssistant\Model\ToolDefinition;
use App\Services\AiAssistant\Settings\AiOperatingParameters;
use Illuminate\Support\Facades\Storage;

/**
 * Messages sent to the model for a turn (spec 0433, D-5): the memory plans them (fixed core, then
 * the summary, then the history, then the person's message) and this class feeds it and turns
 * its plan into the messages of the request. A mention reaches the model as a type and an
 * identifier only (D-2); the page guide and the interface language ride on the current message
 * so the system prompt, and with it the cacheable prefix, never changes.
 */
final class AgentMessageBuilder
{
    public function __construct(private readonly AiConversationMemory $memory) {}

    /**
     * @param  string  $instructions  the sections of the instructions composed in their fixed order (ADR 0029): the whole system text
     * @param  list<array<string, mixed>>  $tools  definitions (name, description, parameters), sent in their own request field, not as a message
     */
    public function input(AiTurn $turn, string $instructions, array $tools, int $contextWindow, ?AiOperatingParameters $parameters = null): AiMemoryInput
    {
        $conversation = $turn->conversation;

        return new AiMemoryInput(
            core: $instructions,
            instructions: '',
            tools: $tools,
            entries: $this->entries($turn),
            summary: $conversation->summary,
            summaryCount: $conversation->summary_count,
            contextWindow: $contextWindow,
            toolsInMessages: false,
            parameters: $parameters ?? new AiOperatingParameters,
        );
    }

    /**
     * The plan as what goes to the model: the system entries (instructions, summary) merge into the
     * system text, the rest into messages. The lines that stand for the tool results of earlier turns
     * ride on the answer of that turn, so no tool result appears without the call it answers.
     *
     * @param  list<ToolDefinition>  $tools
     * @param  ?AiTurn  $turn  when given, the files of its message ride on the last person message
     */
    public function request(AiMemoryPlan $plan, array $tools = [], ?AiTurn $turn = null): TurnPrompt
    {
        $system = [];
        $messages = [];
        $notes = [];

        foreach ($plan->messages as $entry) {
            if ($entry->role === 'tool') {
                $notes[] = $entry->text;

                continue;
            }

            if ($entry->text === '') {
                continue;
            }

            if ($entry->role === 'system') {
                $system[] = $entry->text;

                continue;
            }

            if ($entry->role === 'assistant' && $notes !== []) {
                $entry = new AiMemoryEntry('assistant', implode("\n", [...$notes, $entry->text]));
                $notes = [];
            } elseif ($notes !== []) {
                $messages[] = new NeutralMessage(NeutralRole::Assistant, [new TextPart(implode("\n", $notes))]);
                $notes = [];
            }

            $messages[] = new NeutralMessage(NeutralRole::from($entry->role), [new TextPart($entry->text)]);
        }

        $files = $turn === null ? [] : $this->attachmentParts($turn);
        $last = $messages[array_key_last($messages)] ?? null;
        if ($files !== [] && $last?->role === NeutralRole::User) {
            $messages[array_key_last($messages)] = new NeutralMessage(NeutralRole::User, [...$last->parts, ...$files]);
        }

        return new TurnPrompt(implode("\n\n", $system), $messages, $tools);
    }

    /**
     * What the person attached to the message that starts the turn, other than sheets: the bytes of the file for the model.
     * Earlier messages keep their sheets as text (see `entries()`), never their files.
     *
     * @return list<TextPart|AttachmentPart>
     */
    private function attachmentParts(AiTurn $turn): array
    {
        $parts = [];

        /** @var Attachment $attachment */
        foreach ($turn->userMessage->attachments()->orderBy('id')->get() as $attachment) {
            // a sheet already rides in the text of the message (see `currentText()`)
            if ($this->sheetBlock($attachment) !== null) {
                continue;
            }

            $kind = match (true) {
                str_starts_with((string) $attachment->mime_type, 'image/') => ModelInput::Image,
                str_starts_with((string) $attachment->mime_type, 'audio/') => ModelInput::Audio,
                default => ModelInput::Document,
            };
            $bytes = Storage::disk($attachment->disk)->get($attachment->path);
            $parts[] = $bytes === null
                ? new TextPart('<attachment name="'.$this->xml($attachment->original_name).'">The file could not be read and is not included.</attachment>')
                : new AttachmentPart($kind, (string) $attachment->mime_type, $attachment->original_name, base64_encode($bytes));
        }

        return $parts;
    }

    /** The sheet of an attachment as the text table saved at upload; null for any other file. */
    private function sheetBlock(Attachment $attachment): ?string
    {
        $table = $attachment->metadata['text'] ?? null;

        return $table === null ? null : '<attachment name="'.$this->xml($attachment->original_name).'">'."\n".$this->xml($table, attribute: false)."\n</attachment>";
    }

    /**
     * The saved history not yet covered by the summary, each past turn followed by one entry per
     * tool it used (the memory turns those into a line), then the current message.
     *
     * @return list<AiMemoryEntry>
     */
    private function entries(AiTurn $turn): array
    {
        $current = $turn->userMessage;
        $history = array_values(array_filter(
            $this->memory->entriesOf($turn->conversation),
            fn (AiMemoryEntry $entry): bool => $entry->id < $current->id,
        ));

        $steps = AiTurn::query()
            ->where('ai_conversation_id', $turn->ai_conversation_id)
            ->where('id', '<', $turn->id)
            ->whereIn('user_message_id', array_map(fn (AiMemoryEntry $entry): ?int => $entry->id, $history))
            ->get(['id', 'user_message_id', 'steps'])
            ->mapWithKeys(fn (AiTurn $earlier): array => [$earlier->user_message_id => $earlier->steps ?? []]);

        // The text of the sheets of earlier messages stays in the history (the memory summarises it when the
        // window is short); files that are not sheets are not sent again
        $sheets = Attachment::query()
            ->where('attachable_type', (new AiMessage)->getMorphClass())
            ->whereIn('attachable_id', array_map(fn (AiMemoryEntry $entry): ?int => $entry->id, $history))
            ->orderBy('id')->get()
            ->groupBy('attachable_id')
            ->map(fn ($attachments): string => $attachments->map(fn (Attachment $attachment): ?string => $this->sheetBlock($attachment))->filter()->implode("\n\n"))
            ->filter();

        $entries = [];
        foreach ($history as $entry) {
            $entries[] = isset($sheets[$entry->id]) ? new AiMemoryEntry($entry->role, $entry->text."\n\n".$sheets[$entry->id], id: $entry->id) : $entry;

            foreach ($steps[$entry->id] ?? [] as $step) {
                $entries[] = new AiMemoryEntry('tool', '', $step['tool'], AssistantTools::historyOperation($step['operation'] ?? null), $entry->id);
            }
        }

        $entries[] = new AiMemoryEntry('user', $this->currentText($current, $turn), id: $current->id);

        return $entries;
    }

    private function currentText(AiMessage $message, AiTurn $turn): string
    {
        $blocks = [$message->content, '<interface_language>'.$this->xml($turn->locale, attribute: false).'</interface_language>'];

        foreach ($message->mentions ?? [] as $mention) {
            $blocks[] = '<record module="'.$this->xml($mention['module']).'" id="'.$this->xml($mention['id']).'"/>';
        }

        if (filled($turn->page_guide_text)) {
            $key = filled($message->page_guide_key) ? ' key="'.$this->xml($message->page_guide_key).'"' : '';
            $blocks[] = "<page_guide{$key}>\n".$this->xml($turn->page_guide_text, attribute: false)."\n</page_guide>";
        }

        if (filled($turn->guide_index)) {
            $blocks[] = $this->guideIndexBlock($turn->guide_index);
        }

        // the sheets of this message are part of its text, so the memory counts them in the window
        foreach ($message->attachments()->orderBy('id')->get() as $attachment) {
            $sheet = $this->sheetBlock($attachment);
            if ($sheet !== null) {
                $blocks[] = $sheet;
            }
        }

        return implode("\n\n", $blocks);
    }

    /**
     * @param  list<array{key: string, title: string, group: string, path: string}>  $index
     */
    private function guideIndexBlock(array $index): string
    {
        $lines = array_map(
            fn (array $entry): string => '<guide key="'.$this->xml($entry['key']).'" group="'.$this->xml($entry['group']).'" path="'.$this->xml($entry['path']).'">'.$this->xml($entry['title'], attribute: false).'</guide>',
            $index,
        );

        return "<guide_index>\nUse read_guide with a key listed here, or search the guides listed here with a query.\n".implode("\n", $lines)."\n</guide_index>";
    }

    /**
     * Text that is not the person's message is data: no value can close a tag or open another.
     * Double quotes are escaped only inside attributes, so apostrophes and quotes of a guide stay readable.
     */
    private function xml(mixed $value, bool $attribute = true): string
    {
        return htmlspecialchars((string) $value, ENT_XML1 | ($attribute ? ENT_COMPAT : ENT_NOQUOTES), 'UTF-8');
    }
}
