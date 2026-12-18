<?php

/*
| Spec 0465: the unified exports ("My exports"), their notification and the names of the kinds that are not a
| table (a table export is named by the client with its module label).
*/

return [

    // Boolean cell labels used by App\Exports\ExportValueFormatter for
    // `boolean`-typed columns (spec 0014), localized via the backend locale.
    'boolean_true' => 'Yes',
    'boolean_false' => 'No',

    'failed_message' => 'The file could not be generated. Try again; if it happens again, tell the administrator.',
    'still_processing' => 'The export is still being prepared: you can delete it once it is finished.',
    'notifications' => [
        'completed_title' => 'Export ready',
        'completed_line' => 'The file ":label" is ready: you find it in My exports.',
        'failed_title' => 'Export failed',
        'failed_line' => 'The file ":label" could not be generated. Try again from the page you started it from.',
    ],
    'status' => ['processing' => 'In progress', 'completed' => 'Ready', 'failed' => 'Failed', 'expired' => 'Expired'],
    'labels' => [
        'request-management-report' => 'Request management report',
        'enrollee-management-report' => 'Enrollee management report',
        'time-entries-filtered' => 'Time entries - filtered hours',
        'time-entries-monthly' => 'Time entries - monthly sheet',
        'time-entries-active-users' => 'Time entries - active users',
        'account-statement' => 'Account statement',
        'agent-sales-report-details' => 'Agent sales - details',
        'agent-sales-report-lines' => 'Agent sales - lines',
        'chart-of-accounts' => 'Chart of accounts',
        'absence-balances' => 'Absence balances',
        'attachments-archive' => 'Attachments (zip)',
        'formalab-learner-statements' => "Learners' accounting statement",
        'formalab-course-summary' => 'Training courses summary',
    ],
];
