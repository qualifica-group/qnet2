<?php

/*
| Spec 0465: the unified exports ("I miei export"), their notification and the names of the kinds that are not a
| table (a table export is named by the client with its module label).
*/

return [

    // Boolean cell labels used by App\Exports\ExportValueFormatter for
    // `boolean`-typed columns (spec 0014), localized via the backend locale.
    'boolean_true' => 'Sì',
    'boolean_false' => 'No',

    'failed_message' => 'Non è stato possibile generare il file. Riprova; se succede ancora, avvisa l\'amministratore.',
    'still_processing' => 'L\'export è ancora in preparazione: potrai eliminarlo quando sarà finito.',
    'notifications' => [
        'completed_title' => 'Export pronto',
        'completed_line' => 'Il file ":label" è pronto: lo trovi in I miei export.',
        'failed_title' => 'Export non riuscito',
        'failed_line' => 'Non è stato possibile generare ":label". Riprova dalla pagina da cui l\'hai avviato.',
    ],
    'status' => ['processing' => 'In corso', 'completed' => 'Pronto', 'failed' => 'Fallito', 'expired' => 'Scaduto'],
    'labels' => [
        'request-management-report' => 'Report Gestione Richieste',
        'enrollee-management-report' => 'Report Gestione Iscritti',
        'time-entries-filtered' => 'Segnatempo - ore filtrate',
        'time-entries-monthly' => 'Segnatempo - foglio mensile',
        'time-entries-active-users' => 'Segnatempo - utenti attivi',
        'account-statement' => 'Estratto conto',
        'agent-sales-report-details' => 'Vendite agenti - dettaglio',
        'agent-sales-report-lines' => 'Vendite agenti - righe',
        'chart-of-accounts' => 'Piano dei conti',
        'absence-balances' => 'Saldi assenze',
        'attachments-archive' => 'Allegati (zip)',
        'formalab-learner-statements' => 'Prospetto contabilità discenti',
        'formalab-course-summary' => 'Riepilogo corsi formazione',
    ],
];
