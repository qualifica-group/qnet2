<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Agent\OpenRouter;

use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Model\AttachmentPart;
use App\Services\AiAssistant\Model\NeutralPart;
use App\Services\AiAssistant\Model\TextPart;

/**
 * The content of a person message for OpenRouter. Only text: the parts joined into one string. With a
 * file: the list of content parts, the text first, then `image_url`, `file` (PDF) and `input_audio`.
 */
final class OpenRouterContentPartTranslator
{
    /** @var array<string, string> audio MIME type => format OpenRouter names */
    private const array AUDIO_FORMATS = ['audio/wav' => 'wav', 'audio/x-wav' => 'wav', 'audio/mpeg' => 'mp3'];

    /**
     * @param  list<NeutralPart>  $parts  text and attachment parts of one message
     * @return string|list<array<string, mixed>>
     */
    public function content(array $parts): string|array
    {
        $texts = array_map(
            static fn (TextPart $part): string => $part->text,
            array_filter($parts, static fn (NeutralPart $part): bool => $part instanceof TextPart),
        );
        $files = array_values(array_filter($parts, static fn (NeutralPart $part): bool => $part instanceof AttachmentPart));

        if ($files === []) {
            return implode("\n\n", $texts);
        }

        return [['type' => 'text', 'text' => implode("\n\n", $texts)], ...array_map($this->file(...), $files)];
    }

    /**
     * @return array<string, mixed>
     */
    private function file(AttachmentPart $part): array
    {
        return match ($part->kind) {
            ModelInput::Image => ['type' => 'image_url', 'image_url' => ['url' => $this->dataUrl($part)]],
            ModelInput::Document => ['type' => 'file', 'file' => ['filename' => $part->name, 'file_data' => $this->dataUrl($part)]],
            default => ['type' => 'input_audio', 'input_audio' => ['data' => $part->data, 'format' => self::AUDIO_FORMATS[$part->mime] ?? 'wav']],
        };
    }

    private function dataUrl(AttachmentPart $part): string
    {
        return "data:{$part->mime};base64,{$part->data}";
    }
}
