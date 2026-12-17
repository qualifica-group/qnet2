<?php

return [
    'POST /exports/{domain}' => [
        'summary' => 'Start an export of a table',
        'description' => 'Starts a CSV or XLSX export of the table {domain} (same domains as /tables/{domain}) with the grid state, so the file holds the rows the grid shows: format, columns (colId plus the header to print), optional sortModel, filterModel, advancedFilters, customFilterRules, search, the scope keys opportunityId, quoteId, registryId, referentId, work_order_type honoured by some domains, and an optional label (the name shown in the list of exports). Answers 201 with export_run: completed (mode sync) when the file is small enough to be written at once, processing (mode async) otherwise; then download from GET /exports/runs/{id}/download. 404 for an unknown domain; requires the domain\'s export permission.',
    ],
    'GET /exports/runs/summary' => [
        'summary' => 'Count the caller\'s exports in progress and ready',
        'description' => 'Returns processing (the caller\'s exports still being generated) and ready (completed, with a file, never downloaded).',
    ],
    'GET /exports/runs/{exportRun}' => [
        'summary' => 'Get the status of an export',
        'description' => 'Returns the caller\'s export run, whatever started it: label, status (processing, completed, failed or expired), mode (sync or async), format (csv, xlsx or zip), file name, row count, has_file, error_message, created_at, completed_at, downloaded_at and expires_at. 404 when the run belongs to another user.',
    ],
    'GET /exports/runs/{exportRun}/download' => [
        'summary' => 'Download an exported file',
        'description' => 'Streams the generated file of the caller\'s export run as an attachment; the first download sets downloaded_at. 404 when the run has no file (in progress, failed or expired) or belongs to another user.',
    ],
    'DELETE /exports/runs/{exportRun}' => [
        'summary' => 'Delete an export',
        'description' => 'Deletes the caller\'s export run and its file. 422 while the run is still in progress; 404 when it belongs to another user.',
    ],
    'DELETE /exports/runs/downloaded' => [
        'summary' => 'Delete the exports already downloaded',
        'description' => 'Deletes every export run of the caller already downloaded at least once, with their files, and returns the number deleted.',
    ],
];
