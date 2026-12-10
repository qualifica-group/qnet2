<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

use InvalidArgumentException;
use JsonException;
use TypeError;

/**
 * Write policy QNET2 sends to the connector with every request to `/assistant/mcp` (spec 0456, frozen
 * contract of 10/12/2026): threshold per class, window, largest group, hourly and daily limits per class.
 * Serialised as the JSON object of the contract (Italian keys) in the `x-assistant-write-policy` header.
 * The ceilings above which the connector reduces a value are its own (`GET /assistant/policy`): this
 * object checks only the lower bounds and the window ceiling, so a value above a ceiling is not an error here.
 */
final readonly class AiWritePolicy
{
    public const string HEADER = 'x-assistant-write-policy';

    public const int MAX_HEADER_BYTES = 1024;

    public const int WINDOW_MIN_MS = 60_000;

    public const int WINDOW_MAX_MS = 3_600_000;

    private const array CLASSES = ['creazione' => 'create', 'modifica' => 'modify', 'eliminazione' => 'delete'];

    /** The columns of the table are `unsignedInteger`: a larger value would fail at the database, not at the validation. */
    private const int COLUMN_MAX = 4_294_967_295;

    private const array SCALARS = ['finestra_ms' => 'windowMs', 'gruppo_massimo' => 'maxGroup'];

    private const array PER_CLASS = ['soglia' => 'threshold', 'limite_ora' => 'hourLimit', 'limite_giorno' => 'dayLimit'];

    /**
     * @param  array{create: int, modify: int, delete: int}  $threshold  actions per class that start without confirmation in the window
     * @param  array{create: int, modify: int, delete: int}  $hourLimit
     * @param  array{create: int, modify: int, delete: int}  $dayLimit
     */
    public function __construct(
        public array $threshold = ['create' => 10, 'modify' => 10, 'delete' => 10],
        public int $windowMs = 300_000,
        public int $maxGroup = 50,
        public array $hourLimit = ['create' => 100, 'modify' => 100, 'delete' => 10],
        public array $dayLimit = ['create' => 300, 'modify' => 300, 'delete' => 30],
    ) {
        $this->assertRange($windowMs, self::WINDOW_MIN_MS, self::WINDOW_MAX_MS);
        $this->assertRange($maxGroup, 1, self::COLUMN_MAX);
        foreach ([$threshold, $hourLimit, $dayLimit] as $perClass) {
            if (array_keys($perClass) !== array_values(self::CLASSES)) {
                throw new InvalidArgumentException('The write policy needs one value per class.');
            }
            array_walk($perClass, fn (mixed $value) => $this->assertRange($value, 0, self::COLUMN_MAX));
        }
    }

    /**
     * @return array{soglia: array<string, int>, finestra_ms: int, gruppo_massimo: int, limite_ora: array<string, int>, limite_giorno: array<string, int>}
     */
    public function toArray(): array
    {
        $perClass = fn (array $values): array => array_combine(array_keys(self::CLASSES), [$values['create'], $values['modify'], $values['delete']]);

        return [
            'soglia' => $perClass($this->threshold),
            'finestra_ms' => $this->windowMs,
            'gruppo_massimo' => $this->maxGroup,
            'limite_ora' => $perClass($this->hourLimit),
            'limite_giorno' => $perClass($this->dayLimit),
        ];
    }

    /**
     * Value of the `x-assistant-write-policy` header.
     */
    public function toHeader(): string
    {
        return json_encode($this->toArray(), JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $data  the object of the contract: every key present, no other key, integers only
     *
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        $keys = [...array_keys(self::SCALARS), ...array_keys(self::PER_CLASS)];
        if (count($data) !== count($keys) || array_diff($keys, array_keys($data)) !== []) {
            throw new InvalidArgumentException('The write policy has missing or unknown keys.');
        }

        $arguments = [];
        foreach (self::SCALARS as $key => $argument) {
            $arguments[$argument] = $data[$key];
        }
        foreach (self::PER_CLASS as $key => $argument) {
            $arguments[$argument] = self::perClass($data[$key]);
        }

        try {
            return new self(...$arguments);
        } catch (TypeError) {
            throw new InvalidArgumentException('A write policy value is not an integer in its range.');
        }
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function fromJson(string $json): self
    {
        try {
            $data = json_decode($json, true, 4, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('The write policy is not valid JSON.');
        }
        if (! is_array($data) || array_is_list($data)) {
            throw new InvalidArgumentException('The write policy is not an object.');
        }

        return self::fromArray($data);
    }

    /**
     * @return array{create: int, modify: int, delete: int}
     */
    private static function perClass(mixed $values): array
    {
        if (! is_array($values) || count($values) !== count(self::CLASSES) || array_diff(array_keys(self::CLASSES), array_keys($values)) !== []) {
            throw new InvalidArgumentException('The write policy needs one value per class.');
        }

        return ['create' => $values['creazione'], 'modify' => $values['modifica'], 'delete' => $values['eliminazione']];
    }

    private function assertRange(mixed $value, int $min, int $max): void
    {
        if (! is_int($value) || $value < $min || $value > $max) {
            throw new InvalidArgumentException('A write policy value is not an integer in its range.');
        }
    }
}
