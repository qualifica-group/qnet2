<?php

use App\Exports\CsvExportWriter;
use App\Exports\Runs\Kinds;
use App\Exports\XlsxExportWriter;

return [

    /*
    |--------------------------------------------------------------------------
    | Generic Domain-driven Export Engine
    |--------------------------------------------------------------------------
    |
    | Unlike config/imports.php, this registry needs no per-domain definition
    | class: every registered `App\Tables\TableDefinition` (config/tables.php)
    | already exposes everything ExportService needs (baseQuery, columns,
    | mapRow, the SSRM allow-lists), so ANY table domain gets export "for
    | free". This file only holds the format catalogue + the magic-value
    | constants (spec 0014 constraints).
    |
    */

    // Enabled formats — drives CreateExportRequest's Rule::in() AND
    // ExportWriterFactory's registry key lookup below.
    'formats' => ['csv', 'xlsx'],

    // Private disk the generated files are written to (never public).
    'disk' => 'local',

    // Directory (on the disk above) generated files are stored under.
    'directory' => 'exports',

    // Defensive cap on the number of rows a single export may write
    // (memory/time). The query is capped, never silently truncated without
    // being reflected in `row_count`.
    'max_rows' => (int) env('EXPORT_MAX_ROWS', 100000),

    // Rows fetched per lazy() cursor chunk while streaming the query into the
    // writer, keeping memory constant regardless of dataset size.
    'chunk_size' => (int) env('EXPORT_CHUNK_SIZE', 1000),

    // GenerateExportJob `$timeout`: what
    // Laravel's worker actually enforces per job (Worker::timeoutForJob favors
    // it over `queue:work --timeout`). A run killed at this limit lands in the
    // job's failed() and moves to `failed`, never stays `processing`. Must
    // stay BELOW queue.connections.database.retry_after, otherwise a second
    // worker picks the same job back up while the first is still running it.
    'job_timeout' => (int) env('EXPORT_JOB_TIMEOUT', 600),

    // Dedicated queue of every export job: a whole-table export holds its
    // worker for up to job_timeout, so on the shared `default` queue it would
    // stall notifications and integrations behind it. Served by its own worker
    // (`queue:work --queue=exports`), never by the default one.
    'queue' => env('EXPORT_QUEUE', 'exports'),

    // PHP date() format applied to `datetime`-typed columns by
    // ExportValueFormatter.
    'datetime_format' => env('EXPORT_DATETIME_FORMAT', 'Y-m-d H:i:s'),

    // Format => ExportWriter implementation (OCP registry, resolved through
    // the container by ExportWriterFactory). Adding a format (e.g. pdf) is a
    // new writer class + one line here — no core change.
    'writers' => [
        'csv' => CsvExportWriter::class,
        'xlsx' => XlsxExportWriter::class,
    ],

    // Spec 0465, D-2: an export whose estimate fits its kind's limit is written
    // inside the request and downloaded at once; a larger one goes on the
    // exports queue and its author is notified. PHP-FPM ends a request at 60 s
    // in production: the defaults stay well below it.
    'sync_max_rows' => (int) env('EXPORT_SYNC_MAX_ROWS', 2000),

    // The Formalab workbooks read each commessa's class from Formalab.
    'sync_max_work_orders' => (int) env('EXPORT_SYNC_MAX_WORK_ORDERS', 20),

    // The attachments archive copies every file into the zip.
    'sync_max_files' => (int) env('EXPORT_SYNC_MAX_FILES', 20),

    // Spec 0465, D-6: days a generated file stays downloadable (exports:prune).
    'retention_days' => (int) env('EXPORT_RETENTION_DAYS', 7),

    // Spec 0465, D-1: the export kinds that are not a table of
    // config/tables.php, by ExportRun `resource`. Integrations add theirs from
    // their service provider (e.g. Formalab).
    'kinds' => [
        'request-management-report' => Kinds\RequestManagementReportExport::class,
        'enrollee-management-report' => Kinds\RequestManagementReportExport::class,
        'time-entries-filtered' => Kinds\TimeEntriesFilteredExport::class,
        'time-entries-monthly' => Kinds\TimeEntriesMonthlyExport::class,
        'time-entries-active-users' => Kinds\TimeEntriesActiveUsersExport::class,
        'account-statement' => Kinds\AccountStatementExport::class,
        'agent-sales-report-details' => Kinds\AgentSalesReportDetailsExport::class,
        'agent-sales-report-lines' => Kinds\AgentSalesReportLinesExport::class,
        'chart-of-accounts' => Kinds\ChartOfAccountsExport::class,
        'absence-balances' => Kinds\AbsenceBalancesExport::class,
        'attachments-archive' => Kinds\AttachmentsArchiveExport::class,
    ],

];
