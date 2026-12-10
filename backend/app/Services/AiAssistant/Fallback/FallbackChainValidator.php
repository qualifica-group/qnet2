<?php

declare(strict_types=1);

namespace App\Services\AiAssistant\Fallback;

use App\Models\AiFallbackModel;
use App\Services\AiAssistant\Catalog\ModelDescriptor;
use App\Services\AiAssistant\Catalog\ModelInput;

/**
 * Checks a reserve list before it is saved (ADR 0031, rules 1 and 3): at most four, all of the active
 * service (the catalog given is the one of that service), no duplicate, none equal to the main model, and
 * each accepting at least the inputs of the main model.
 */
final class FallbackChainValidator
{
    /**
     * @param  list<string>  $reserveIds  in order
     * @param  list<ModelDescriptor>  $catalog  the models of the active service
     * @return list<FallbackRejection> empty when the list is valid
     */
    public function validate(ModelDescriptor $main, array $reserveIds, array $catalog): array
    {
        $byId = [];
        foreach ($catalog as $model) {
            $byId[$model->id] = $model;
        }

        $rejections = [];
        $seen = [];
        foreach ($reserveIds as $index => $id) {
            $position = $index + 1;
            $code = match (true) {
                $position > AiFallbackModel::MAX => 'too_many',
                ! isset($byId[$id]) => 'unknown_model',
                $id === $main->id => 'same_as_main',
                isset($seen[$id]) => 'duplicate',
                default => $this->missingInputs($main, $byId[$id]) !== [] ? 'missing_inputs' : null,
            };
            $seen[$id] = true;
            if ($code !== null) {
                $rejections[] = new FallbackRejection($position, $code, $this->text($code, $main, $byId[$id] ?? null));
            }
        }

        return $rejections;
    }

    /**
     * @return list<string>
     */
    private function missingInputs(ModelDescriptor $main, ModelDescriptor $reserve): array
    {
        $missing = array_filter($main->inputs, fn (ModelInput $input): bool => ! $reserve->accepts($input));

        return array_values(array_map(fn (ModelInput $input): string => $input->value, $missing));
    }

    private function text(string $code, ModelDescriptor $main, ?ModelDescriptor $reserve): string
    {
        return __('ai_fallback.'.$code, match ($code) {
            'too_many' => ['max' => AiFallbackModel::MAX],
            'missing_inputs' => ['inputs' => implode(', ', $this->missingInputs($main, $reserve))],
            default => [],
        });
    }
}
