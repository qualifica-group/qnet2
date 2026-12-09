<?php

return [
    'GET /documenti-ok/settings' => [
        'summary' => 'Get the DocumentiOk connection',
        'description' => 'Returns base_url, has_token (true when an access token is saved), has_webhook_secret (true when a webhook secret is saved), webhook_url (the absolute URL DocumentiOk must call) and updated_at. The token and the webhook secret are never returned, not even partially. With no connection saved it answers base_url null, has_token false, has_webhook_secret false and updated_at null. Requires document-checklists.manageConnection.',
    ],
    'PUT /documenti-ok/settings' => [
        'summary' => 'Save the DocumentiOk connection',
        'description' => 'Creates or updates the single connection. base_url is required, must be a URL of at most 255 characters and must use https (http is accepted only in local and testing environments). token is optional, 10 to 500 characters: when it is missing or empty the saved token is kept, otherwise it replaces it. webhook_secret is optional, 10 to 500 characters: omitted keeps the saved secret, an empty value removes it, otherwise it replaces it. Answers like the GET and never returns the token nor the secret. Requires document-checklists.manageConnection.',
    ],
    'POST /documenti-ok/settings/test' => [
        'summary' => 'Test the DocumentiOk connection',
        'description' => 'Takes no body: calls GET /me on the saved connection. Answers 200 with data.ok (true only when DocumentiOk replied 200), data.http_status (null when DocumentiOk could not be reached) and a data.message that never contains the token or the remote response. Answers 422 when no connection is configured. Requires document-checklists.manageConnection.',
    ],
];
