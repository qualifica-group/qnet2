<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Preview;

use App\Enums\AiPreviewOutcome;
use App\Enums\AiPreviewState;
use Carbon\CarbonImmutable;

/**
 * The preview of a write as the turn stores it and the browser reads it (spec 0433, `AiPreview`).
 * It comes ONLY from the result of `prepare_write` returned by the connector (D-19): `content` is
 * the Markdown the connector wrote, sanitised by it and kept as it is; nothing the model said
 * about the write ever lands here. `view` is the structured view the connector sends for this channel
 * (`anteprima_strutturata`), already mapped by `AiPreviewView`; without it the card shows `content`.
 */
final readonly class AiPreview
{
    /** `preview_id` of the connector: 12 random bytes in hexadecimal. */
    private const string ID_PATTERN = '/^[0-9a-f]{24}$/';

    public function __construct(
        public string $id,
        public bool $confirmable,
        public string $content,
        public CarbonImmutable $expiresAt,
        public AiPreviewState $state = AiPreviewState::Open,
        public ?AiPreviewOutcome $outcome = null,
        /** @var list<array{number: int, state: string, code: string|null}>|null set only after a group was confirmed */
        public ?array $actions = null,
        /** @var array{actions: list<array{title: string, rows: list<array{label: string, value: string}>}>, consequences: list<string>, warnings: list<string>, blocked_reason: string|null}|null */
        public ?array $view = null,
    ) {}

    /**
     * The preview in the text of a `prepare_write` result, or null when the connector did not
     * return a valid one (a refusal, an error, another shape): then the result is an ordinary one.
     */
    public static function fromToolResult(string $resultText, CarbonImmutable $expiresAt): ?self
    {
        $envelope = json_decode($resultText, true);
        $connector = is_array($envelope) && is_array($envelope['connettore'] ?? null) ? $envelope['connettore'] : [];
        $data = is_array($envelope) && is_array($envelope['dati'] ?? null) ? $envelope['dati'] : [];

        $valid = ($connector['esito'] ?? null) === 'riuscita'
            && is_string($data['preview_id'] ?? null) && preg_match(self::ID_PATTERN, $data['preview_id']) === 1
            && is_bool($data['confermabile'] ?? null)
            && is_string($data['anteprima'] ?? null) && $data['anteprima'] !== '';

        return $valid ? new self($data['preview_id'], $data['confermabile'], $data['anteprima'], $expiresAt, view: AiPreviewView::fromConnector($data['anteprima_strutturata'] ?? null)) : null;
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    public static function fromArray(array $stored): self
    {
        return new self(
            (string) $stored['id'],
            (bool) $stored['confirmable'],
            (string) $stored['content'],
            CarbonImmutable::parse((string) $stored['expires_at']),
            AiPreviewState::from((string) $stored['state']),
            isset($stored['outcome']) ? AiPreviewOutcome::from((string) $stored['outcome']) : null,
            $stored['actions'] ?? null,
            $stored['view'] ?? null,
        );
    }

    /**
     * @return array{id: string, confirmable: bool, content: string, expires_at: string, state: string, outcome: string|null, actions: list<array{number: int, state: string, code: string|null}>|null, view: array<string, mixed>|null}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'confirmable' => $this->confirmable,
            'content' => $this->content,
            'expires_at' => $this->expiresAt->toIso8601String(),
            'state' => $this->state->value,
            'outcome' => $this->outcome?->value,
            'actions' => $this->actions,
            'view' => $this->view,
        ];
    }

    public function isOpen(): bool
    {
        return $this->state === AiPreviewState::Open;
    }

    public function isPast(): bool
    {
        return ! $this->expiresAt->isFuture();
    }

    /**
     * The state the click or the clock gave it; the outcome is set apart, by withOutcome, when the decision is saved.
     */
    public function settled(AiPreviewOutcome $outcome): self
    {
        return new self($this->id, $this->confirmable, $this->content, $this->expiresAt, $outcome->previewState(), null, null, $this->view);
    }

    /**
     * @param  list<array{number: int, state: string, code: string|null}>|null  $actions
     */
    public function withOutcome(AiPreviewOutcome $outcome, ?array $actions = null): self
    {
        return new self($this->id, $this->confirmable, $this->content, $this->expiresAt, $this->state, $outcome, $actions, $this->view);
    }
}
