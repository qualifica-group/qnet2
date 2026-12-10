<?php

return [
    'key_rejected' => 'The model service rejected the key. Check the key in the assistant settings.',
    'all_failed' => 'The main model and the fallbacks are not answering. Try again shortly.',
    'time_up' => 'The turn time ran out before a model answered.',
    'too_many' => 'You can choose at most :max fallback models.',
    'unknown_model' => 'The model does not exist in the active service.',
    'duplicate' => 'This model is already in the fallback list.',
    'same_as_main' => 'A fallback cannot be the main model.',
    'price_missing' => 'The price of :models is not available: choose another model.',
    'reserve_conflict' => 'The fallback in position :position does not fit this model: :reason',
    'missing_inputs' => 'The main model also accepts :inputs: the fallback must accept them.',
    'level_not_allowed' => 'This model does not allow the reasoning level :level.',
    'provider_needs_openrouter' => 'Only OpenRouter lets you choose the provider.',
    'provider_duplicate' => 'This provider is already in the list.',
    'provider_too_many' => 'You can choose at most :max providers per model.',
    'provider_not_available' => 'This provider does not serve the model with the current data collection criteria.',
];
