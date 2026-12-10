<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Prices;

use App\Enums\AiService;
use App\Models\AiDirectModelPrice;
use App\Services\AiAssistant\Catalog\ModelPrices;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Prices per model of the direct services, dollars per million tokens (spec 0456, story 36). The cost of
 * a call on Anthropic or OpenAI is tokens times these prices; input and output are mandatory, the others
 * optional. OpenRouter reports its own cost and has no row here.
 */
class DirectModelPriceService
{
    /** The column is `decimal(14,6)`: six decimals, 8 integer digits. */
    private const array PRICE_RULES = ['numeric', 'min:0', 'max:99999999.999999', 'decimal:0,6'];

    private const array PRICE_FIELDS = [
        'input' => 'input_usd_per_million',
        'output' => 'output_usd_per_million',
        'cache_read' => 'cache_read_usd_per_million',
        'cache_write' => 'cache_write_usd_per_million',
        'reasoning' => 'reasoning_usd_per_million',
    ];

    public function __construct(private readonly OpenRouterPublicPrices $publicPrices) {}

    /**
     * @return list<array{service: string, model_id: string, prices: array<string, string|null>}>
     */
    public function forService(AiService $service): array
    {
        return AiDirectModelPrice::query()->where('service', $service->value)->orderBy('model_id')->get()
            ->map(fn (AiDirectModelPrice $row): array => [
                'service' => $service->value,
                'model_id' => $row->model_id,
                'prices' => array_map(fn (string $column): ?string => $this->plain($row->{$column}), self::PRICE_FIELDS),
            ])->all();
    }

    /**
     * The price of a model of a direct service: the one of the equivalent model in the public OpenRouter
     * catalog. Null is «prezzo non disponibile» (not listed, variable price, service without a direct price
     * or catalog unreachable with nothing cached): the model cannot be chosen and a call on it fails.
     */
    public function priceOf(AiService $service, string $modelId): ?ModelPrices
    {
        return $this->publicPrices->forModel($service, $modelId);
    }

    /**
     * The given models of a direct service that have no price in the public catalog.
     *
     * @param  list<string>  $modelIds
     * @return list<string>
     */
    public function unavailable(AiService $service, array $modelIds): array
    {
        if ($service === AiService::OpenRouter) {
            return [];
        }

        return array_values(array_filter($modelIds, fn (string $id): bool => $this->priceOf($service, $id) === null));
    }

    /**
     * Suggested prices for a model, or null when OpenRouter does not list the id: then the admin types them.
     */
    public function prefill(AiService $service, string $modelId): ?ModelPrices
    {
        return $this->publicPrices->forModel($service, $modelId);
    }

    /**
     * Replaces the prices of one service with the given list.
     *
     * @param  list<array{model_id: string, prices: array<string, string|null>}>  $rows
     *
     * @throws ValidationException
     */
    public function save(AiService $service, array $rows): void
    {
        $this->assertDirect($service);
        $rows = Validator::make(['rows' => $rows], $this->rules(), $this->messages())->validate()['rows'];

        // Only the rows that differ are written, so the activity log records the real changes and a price list sent again leaves no trace
        DB::transaction(function () use ($service, $rows): void {
            // The index of the table compares ids without case: so does the match
            $saved = AiDirectModelPrice::query()->where('service', $service->value)->get()->keyBy(fn (AiDirectModelPrice $price): string => mb_strtolower($price->model_id));
            $kept = [];
            foreach ($rows as $row) {
                $values = ['model_id' => $row['model_id']];
                foreach (self::PRICE_FIELDS as $field => $column) {
                    $values[$column] = $row['prices'][$field] ?? null;
                }
                $key = mb_strtolower($row['model_id']);
                $kept[$key] = true;
                ($saved->get($key) ?? new AiDirectModelPrice(['service' => $service]))->fill($values)->save();
            }
            $saved->reject(fn (AiDirectModelPrice $price, string $key): bool => isset($kept[$key]))->each->delete();
        });
    }

    /**
     * The given models of a direct service that have no saved price: the page refuses to save them as chosen.
     *
     * @param  list<string>  $modelIds
     * @return list<string>
     */
    public function unpriced(AiService $service, array $modelIds): array
    {
        if ($service === AiService::OpenRouter) {
            return [];
        }
        $saved = AiDirectModelPrice::query()->where('service', $service->value)->pluck('model_id')->all();

        return array_values(array_diff($modelIds, $saved));
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        $rules = [
            'rows' => ['array'],
            'rows.*.model_id' => ['required', 'string', 'max:120', 'distinct:ignore_case'],
            'rows.*.prices' => ['required', 'array'],
            'rows.*.prices.input' => ['required', ...self::PRICE_RULES],
            'rows.*.prices.output' => ['required', ...self::PRICE_RULES],
        ];
        foreach (['cache_read', 'cache_write', 'reasoning'] as $field) {
            $rules["rows.*.prices.{$field}"] = ['nullable', ...self::PRICE_RULES];
        }

        return $rules;
    }

    /** @return array<string, string> fixed texts for the limits of the column `decimal(14,6)` */
    private function messages(): array
    {
        return [
            'rows.*.prices.*.decimal' => __('A price has at most six decimals.'),
            'rows.*.prices.*.max' => __('A price is too large.'),
        ];
    }

    private function assertDirect(AiService $service): void
    {
        if ($service === AiService::OpenRouter) {
            throw new InvalidArgumentException('OpenRouter has no saved prices.');
        }
    }

    private function plain(mixed $decimal): ?string
    {
        if ($decimal === null) {
            return null;
        }
        $value = rtrim(rtrim((string) $decimal, '0'), '.');

        return $value === '' ? '0' : $value;
    }
}
