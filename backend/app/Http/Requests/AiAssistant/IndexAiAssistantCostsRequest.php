<?php

declare(strict_types=1);

namespace App\Http\Requests\AiAssistant;

use App\Services\AiAssistant\Settings\AiOperatingParametersService;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * GET /api/ai-assistant/costs (spec 0433): the period, inclusive at both ends. Default: from the
 * first of the month of `to` up to today, in the timezone of the spend periods.
 */
class IndexAiAssistantCostsRequest extends FormRequest
{
    private const string DATE_FORMAT = 'Y-m-d';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:'.self::DATE_FORMAT, 'before_or_equal:to', $this->maximumRange()],
            'to' => ['required', 'date_format:'.self::DATE_FORMAT, 'before_or_equal:'.$this->today()],
        ];
    }

    public function from(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!'.self::DATE_FORMAT, $this->validated('from'));
    }

    public function to(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!'.self::DATE_FORMAT, $this->validated('to'));
    }

    protected function prepareForValidation(): void
    {
        $to = $this->input('to', $this->today());
        $from = $this->input('from');

        // A non-date value is left as it is: the format rule rejects it
        if ($from === null && is_string($to) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $from = substr($to, 0, 8).'01';
        }

        $this->merge(['from' => $from, 'to' => $to]);
    }

    // The cost day is the Italian one (the ledger writes `incurred_on` on it), not the UTC day of the application
    private function today(): string
    {
        return now()->setTimezone((string) config('ai-assistant.costs.period_timezone'))->format(self::DATE_FORMAT);
    }

    private function maximumRange(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $from = is_string($value) ? date_create_immutable($value) : false;
            $to = is_string($this->input('to')) ? date_create_immutable($this->input('to')) : false;

            if ($from !== false && $to !== false && $from->diff($to)->days >= (int) app(AiOperatingParametersService::class)->current()->get('costs.report_max_days')) {
                $fail(__('The period is too long.'));
            }
        };
    }
}
