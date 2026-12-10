<?php

return [
    'GET /ai-assistant/config' => [
        'summary' => 'Get the AI assistant configuration',
        'description' => 'Returns what a client needs before chatting: whether the floating and page assistant are enabled, whether a provider is configured, the driver and model name, the limits (message length, guide length, mentions, files, file size, accepts_attachments, accepted MIME types) and the modules whose records the user may mention. Provider keys are never exposed. Requires ai-assistant.use.',
    ],
    'GET /ai-assistant/settings' => [
        'summary' => 'Get the AI assistant settings',
        'description' => 'Returns the settings as sections, in the order of the page: general (switch and monthly spend caps), service (whether the OpenRouter key is present on the server, never its value), model, fallbacks, reasoning, provider, routing, instructions (with their length limit), empty_screen, writes and advanced, plus who changed the settings last and when. A section not built yet is an empty object. The row is created with the initial values on first read. Reserved to the super-admin role (403 otherwise).',
    ],
    'PUT /ai-assistant/settings/{section}' => [
        'summary' => 'Save one section of the AI assistant settings',
        'description' => 'Validates and saves the fields sent for the section named in the path (404 for an unknown section; 422 with the fixed text "The settings values are not valid." and the errors per field for a rejected value) and records author and date in the activity log. Answers the same body as the read. In the model section a changed model_id must be in the filtered model list, otherwise 422 with "The selected model is not available." (503 when OpenRouter cannot confirm it); the saved model is accepted without asking OpenRouter. Reserved to the super-admin role.',
    ],
    'GET /ai-assistant/models' => [
        'summary' => 'List the models the assistant can use',
        'description' => 'Reads OpenRouter from the backend (cached for a few minutes) and returns only models with tool calling and text-only input and output, with context length and prices in dollars per million tokens (input, output, cache read), the flag of the chosen model, search on id and name, and offset and limit (default 50, max 100). 503 when OpenRouter is not reachable. Reserved to the super-admin role.',
    ],
    'GET /ai-assistant/catalog/providers' => [
        'summary' => 'List the OpenRouter providers of a model',
        'description' => 'Takes service (only openrouter) and model (author/slug) in the query and returns the providers of that model that match the data collection criteria already saved in the settings (no prompt retention, tool support), with availability, prices per million tokens and, when OpenRouter publishes them and the key is present, speed and latency (null otherwise). The answer is cached for a few minutes. 422 for an invalid service or model; 503 when OpenRouter is not reachable. Reserved to the super-admin role.',
    ],
    'GET /ai-assistant/suggested-prices' => [
        'summary' => 'Get the suggested prices of a model of a direct service',
        'description' => 'Takes service (anthropic or openai) and model_id in the query and returns prices (dollars per million tokens: input, output, cache read) read from the public OpenRouter catalog, to prefill the price form of the model; prices is null when the catalog does not list the model. The browser never calls OpenRouter. 422 for an invalid service or model. Reserved to the super-admin role.',
    ],
    'GET /ai-assistant/conversations' => [
        'summary' => 'List my AI assistant conversations',
        'description' => 'Returns the conversations of the authenticated user only, most recently answered first (never answered ones last), as a paginated list driven by offset and limit (default 30). Requires ai-assistant.use.',
    ],
    'POST /ai-assistant/conversations' => [
        'summary' => 'Start an AI assistant conversation',
        'description' => 'Creates an empty conversation owned by the authenticated user, with no body needed; its title is set from the first message. Returns 201 with the conversation. Requires ai-assistant.use.',
    ],
    'GET /ai-assistant/conversations/{conversation}' => [
        'summary' => 'Get an AI assistant conversation with its messages',
        'description' => 'Returns the conversation with all its messages and their attachments. Only the owner can read it (403 otherwise). Requires ai-assistant.use.',
    ],
    'DELETE /ai-assistant/conversations/{conversation}' => [
        'summary' => 'Delete an AI assistant conversation',
        'description' => 'Deletes the conversation, its messages and their uploaded files. Only the owner can delete it (403 otherwise). Returns success with null data. Requires ai-assistant.use.',
    ],
    'POST /ai-assistant/conversations/{conversation}/messages' => [
        'summary' => 'Send a message and start an assistant turn',
        'description' => 'Sends one user turn (content, locale it or en, optional mentions as module + record id, optional files as multipart, refused with 422 on files when the model is text-only, optional page guide text; the model receives only module and id of a mention). The message is saved at once and the turn is queued: answers 202 with the saved user message and the turn (status queued), with no stream; the answer is read by polling the turn. 409 when the conversation already has a turn that is not final; 503 with data.reason not_configured or switched_off, in which case nothing is written. Validation and mention access (403/422) are checked before any row is written. The message stays even if the turn fails. Owner only; requires ai-assistant.use.',
    ],
    'GET /ai-assistant/conversations/{conversation}/turns/{turn}' => [
        'summary' => 'Get the state of an assistant turn',
        'description' => 'Returns the turn the browser polls until its status is final: status (queued, running, awaiting_confirmation, completed, failed, cancelled, limit_reached), the partial answer text while running, the steps taken with a short translated label and their state, the saved answer message once completed, the queue position while queued and, for a turn that ended without an answer, a fixed error code and text and, for a turn stopped by a spending limit, `limit` with the instant the limit resets and the name of the function (null when the limit has no date). The turn must belong to the conversation (404 otherwise); only the owner can read it (403). Requires ai-assistant.use.',
    ],
    'POST /ai-assistant/conversations/{conversation}/turns/{turn}/confirm' => [
        'summary' => 'Confirm the open preview of an assistant turn',
        'description' => 'Takes preview_id and confirms the preview the turn is waiting on: the confirmation goes through the confirmation route of the connector, never through a tool, and the turn is queued again to tell the result. Answers 202 with the turn. 404 when the preview is not the one of this turn; 409 with data.reason when it cannot be confirmed or is no longer open (decided, cancelled or expired); 503 when the connector cannot be reached, in which case the preview stays open and nothing is repeated. Only the owner of the conversation; requires ai-assistant.use.',
    ],
    'POST /ai-assistant/conversations/{conversation}/turns/{turn}/cancel' => [
        'summary' => 'Cancel the open preview of an assistant turn',
        'description' => 'Takes preview_id and cancels the preview the turn is waiting on, so nothing is written, and the turn is queued again to tell it. Answers 202 with the turn. 404 when the preview is not the one of this turn; 409 with data.reason when it is no longer open. Only the owner of the conversation; requires ai-assistant.use.',
    ],
    'GET /ai-assistant/costs' => [
        'summary' => 'Get the AI assistant costs',
        'description' => 'Takes from and to (dates, to not in the future, from not after to, within the maximum range) and returns the period, the totals, the cost by day, by function, by user and by model (dollars, requests and tokens), and the month spend against the caps. Reserved to the super-admin role (403 otherwise).',
    ],
    'GET /ai-assistant/restrictions/roles' => [
        'summary' => 'List the AI restrictions of the roles',
        'description' => 'Returns every role except super-admin with the actions (read, create, update, delete) the AI may not perform for its members, plus who changed the row last and when (null when never changed). A restriction stops only the AI, in the chat and in the MCP clients: the permissions of the role in QNET2 do not change. Reserved to the super-admin role (403 otherwise).',
    ],
    'PUT /ai-assistant/restrictions/roles' => [
        'summary' => 'Save the AI restrictions of the roles',
        'description' => 'Takes items, each with the role id and the full list of its forbidden actions (read, create, update, delete; an empty list removes every restriction); roles not sent stay as they are. All or nothing: 422 when an id is unknown, repeated or the super-admin role, and nothing is saved. Records author and date in the activity log. Answers the same body as the read. Reserved to the super-admin role.',
    ],
    'GET /ai-assistant/restrictions/users' => [
        'summary' => 'List the AI restrictions of the users',
        'description' => 'Returns the users the AI can be restricted for with their roles and, for each action (read, create, update, delete), whether it is forbidden in effect, whether the roles forbid it (inherited) and the setting of the user (override: true, false or null when the user follows the roles). The setting of the user wins over the roles; a forbidden read also forbids the other three. Reserved to the super-admin role (403 otherwise).',
    ],
    'PUT /ai-assistant/restrictions/users' => [
        'summary' => 'Save the AI restrictions of the users',
        'description' => 'Takes items, each with the user id and overrides for the four actions (read, create, update, delete): true forbids, false allows even when a role forbids, null follows the roles; four null values give the user back to the roles. Users not sent stay as they are. All or nothing: 422 when an id is not in the list of the read or is repeated, and nothing is saved. Records author and date in the activity log. Answers the same body as the read. Reserved to the super-admin role.',
    ],
    'GET /ai-assistant/spend-limits/company' => [
        'summary' => 'Get the AI spend limit of the company',
        'description' => 'Returns the period (daily, weekly, monthly), when it began and when it resets, the company limit in dollars (null when none), what was spent in the period, and the last manual reset with its author. Reserved to the super-admin role (403 otherwise).',
    ],
    'PUT /ai-assistant/spend-limits/company' => [
        'summary' => 'Save the AI spend limit of the company',
        'description' => 'Takes the period and the amount in dollars (null removes the limit; zero stops every call). Answers the same body as the read. Reserved to the super-admin role.',
    ],
    'POST /ai-assistant/spend-limits/company/reset' => [
        'summary' => 'Reset the AI spend of the company',
        'description' => 'Starts the spent amount of the company from zero without deleting any cost; records who and when. Answers the same body as the read. Reserved to the super-admin role.',
    ],
    'GET /ai-assistant/spend-limits/functions' => [
        'summary' => 'List the AI spend limits of the business functions',
        'description' => 'Returns the period and, for each active function, its type, its people, the amount for the whole function, the amount for each of its people, what it spent and its last reset and change. Reserved to the super-admin role (403 otherwise).',
    ],
    'PUT /ai-assistant/spend-limits/functions' => [
        'summary' => 'Save the AI spend limits of the business functions',
        'description' => 'Takes the period and items, each with the function id and the two amounts (null for none). Functions not sent stay as they are. All or nothing: 422 when an id is unknown, inactive or repeated, and nothing is saved. Answers the same body as the read. Reserved to the super-admin role.',
    ],
    'POST /ai-assistant/spend-limits/functions/{businessFunction}/reset' => [
        'summary' => 'Reset the AI spend of a business function',
        'description' => 'Starts the spent amount of one active function from zero; the others and the company do not change (422 for an inactive function). Answers the row of the function. Reserved to the super-admin role.',
    ],
    'GET /ai-assistant/spend-limits/users' => [
        'summary' => 'List the AI spend limits of the users',
        'description' => 'Returns the period, the general amount for each person and, for each active user, the own amount, the limit in effect (own, from a function, general or none) with where it comes from, what was spent and the last reset and change. Reserved to the super-admin role (403 otherwise).',
    ],
    'PUT /ai-assistant/spend-limits/users' => [
        'summary' => 'Save the AI spend limits of the users',
        'description' => 'Takes the period, the general amount and items, each with the user id and the own amount (null for none). Users not sent stay as they are. All or nothing: 422 when an id is not an active user or is repeated, and nothing is saved. Answers the same body as the read. Reserved to the super-admin role.',
    ],
    'POST /ai-assistant/spend-limits/users/{user}/reset' => [
        'summary' => 'Reset the AI spend of a user',
        'description' => 'Starts the spent amount of one active user from zero; the others and the company do not change (422 for an inactive or technical user). Answers the row of the user. Reserved to the super-admin role.',
    ],
    'GET /ai-assistant/messages/{message}/attachments/{attachment}' => [
        'summary' => 'Download an AI message attachment',
        'description' => 'Downloads the file attached to a message, as a binary response with its original name. Only the owner of the message\'s conversation can download it (403 otherwise); 404 when the file no longer exists. Requires ai-assistant.use.',
    ],
];
