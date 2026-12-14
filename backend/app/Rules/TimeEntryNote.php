<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Spec 0460, D-5: the note of a voce must say what was done, at least
 * MIN_LENGTH characters once trimmed. Trimmed here too, not only by the HTTP
 * middleware, because the bulk-complete console command validates its raw
 * payload. `isComplete()` is the same test the team view counts with (D-6).
 */
final class TimeEntryNote implements ValidationRule
{
    public const int MIN_LENGTH = 10;

    private const string TOO_SHORT_MESSAGE = 'The note must contain at least :min characters.';

    public static function isComplete(?string $note): bool
    {
        return $note !== null && mb_strlen(trim($note)) >= self::MIN_LENGTH;
    }

    /**
     * @param  Closure(string): void  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isComplete($value)) {
            $fail(__(self::TOO_SHORT_MESSAGE, ['min' => self::MIN_LENGTH]));
        }
    }
}
