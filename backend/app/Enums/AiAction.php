<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The classes of action the super-admin can forbid to the AI (spec 0457, D-2). The order is the one of the answers.
 */
enum AiAction: string
{
    case Read = 'read';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $action): string => $action->value, self::cases());
    }

    /** Column of `ai_restrictions` that holds the setting of this action. */
    public function column(): string
    {
        return $this->value.'_forbidden';
    }
}
