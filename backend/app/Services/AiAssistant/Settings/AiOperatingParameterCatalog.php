<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Settings;

/**
 * The declared list of operating parameters (spec 0456, ADR 0029). A ticket that needs a new parameter
 * appends one row here and its default to `config/ai-assistant.php`; validation and form follow.
 * The two queue timeouts are infrastructure and stay out (they live in `.env`).
 */
final class AiOperatingParameterCatalog
{
    private const string INT = AiOperatingParameterDefinition::TYPE_INT;

    private const string FLOAT = AiOperatingParameterDefinition::TYPE_FLOAT;

    /** name => [type, min, max, unit, group] */
    private const array ROWS = [
        'agent.max_model_calls' => [self::INT, 1, 50, 'calls', 'turn'],
        'agent.max_tool_calls' => [self::INT, 1, 100, 'calls', 'turn'],
        'agent.max_turn_seconds' => [self::INT, 30, 1500, 'seconds', 'turn'],
        'agent.max_output_tokens' => [self::INT, 256, 64000, 'tokens', 'turn'],
        'agent.max_active_turns_per_user' => [self::INT, 1, 20, 'turns', 'turn'],
        'agent.stale_margin_seconds' => [self::INT, 10, 900, 'seconds', 'turn'],
        'agent.poll_interval_ms' => [self::INT, 500, 10000, 'milliseconds', 'turn'],
        'timeout_seconds' => [self::INT, 10, 600, 'seconds', 'timeouts'],
        'connect_timeout_seconds' => [self::INT, 1, 60, 'seconds', 'timeouts'],
        'connector.timeout_seconds' => [self::INT, 5, 300, 'seconds', 'timeouts'],
        'connector.connect_timeout_seconds' => [self::INT, 1, 60, 'seconds', 'timeouts'],
        'settings.models_cache_seconds' => [self::INT, 0, 86400, 'seconds', 'catalog'],
        'settings.catalog_timeout_seconds' => [self::INT, 2, 60, 'seconds', 'catalog'],
        'agent.preview_ttl_seconds' => [self::INT, 60, 600, 'seconds', 'preview'],
        'agent.preview_margin_seconds' => [self::INT, 1, 60, 'seconds', 'preview'],
        'memory.summary_threshold_percent' => [self::INT, 10, 95, 'percent', 'memory'],
        'memory.keep_recent_turns' => [self::INT, 1, 20, 'turns', 'memory'],
        'memory.max_summaries' => [self::INT, 1, 20, 'summaries', 'memory'],
        'memory.summary_max_words' => [self::INT, 50, 2000, 'words', 'memory'],
        'memory.bytes_per_token' => [self::FLOAT, 1, 8, 'bytes', 'memory'],
        'memory.fallback_context_tokens' => [self::INT, 4000, 1000000, 'tokens', 'memory'],
        'max_message_chars' => [self::INT, 500, 100000, 'characters', 'messages'],
        'guide_max_chars' => [self::INT, 1000, 200000, 'characters', 'messages'],
        'guide_search_max_results' => [self::INT, 1, 20, 'results', 'messages'],
        'guide_search_max_chars' => [self::INT, 500, 100000, 'characters', 'messages'],
        'max_mentions' => [self::INT, 0, 20, 'mentions', 'messages'],
        'settings.instructions_max_chars' => [self::INT, 1000, 100000, 'characters', 'messages'],
        'max_files' => [self::INT, 0, 20, 'files', 'attachments'],
        'max_file_size_kb' => [self::INT, 64, 51200, 'kilobytes', 'attachments'],
        'sheet_max_rows' => [self::INT, 10, 5000, 'rows', 'attachments'],
        'retention_days' => [self::INT, 1, 3650, 'days', 'attachments'],
        'costs.input_margin_tokens' => [self::INT, 0, 20000, 'tokens', 'costs'],
        'costs.reservation_ttl_minutes' => [self::INT, 5, 1440, 'minutes', 'costs'],
        'costs.report_max_days' => [self::INT, 31, 1830, 'days', 'costs'],
    ];

    /**
     * @return list<AiOperatingParameterDefinition>
     */
    public static function definitions(): array
    {
        $definitions = [];
        foreach (self::ROWS as $name => [$type, $min, $max, $unit, $group]) {
            $definitions[] = new AiOperatingParameterDefinition($name, $type, $min, $max, $unit, $group);
        }

        return $definitions;
    }

    public static function find(string $name): ?AiOperatingParameterDefinition
    {
        return in_array($name, array_keys(self::ROWS), true)
            ? self::definitions()[array_search($name, array_keys(self::ROWS), true)]
            : null;
    }
}
