<?php

return [
    // Esiti della sincronizzazione checklist (salvati in sync_error e nel log).
    'not_configured' => 'Connessione DocumentiOk non configurata',
    'unauthorized' => 'Token DocumentiOk non valido',
    'conflict' => "Esiste gia' in DocumentiOk una checklist con questo identificativo non creata da QNet 2",
    'category_conflict' => "Esiste gia' in DocumentiOk una categoria non creata da QNet 2 con questo identificativo",
    'category_not_synced' => 'Categoria non sincronizzata: :reason',
    'validation_failed' => 'DocumentiOk ha rifiutato la checklist',
    'server_error' => 'DocumentiOk ha risposto con un errore del server (:status)',
    'network_error' => 'Impossibile contattare DocumentiOk',
    'unexpected_status' => 'Risposta imprevista da DocumentiOk (:status)',
    'job_generic_failure' => 'Sincronizzazione con DocumentiOk interrotta in modo imprevisto',

    // Prova connessione.
    'connection_not_configured' => 'Connessione DocumentiOk non configurata',
    'connection_ok' => 'Connessione a DocumentiOk riuscita',
    'connection_failed' => 'Connessione a DocumentiOk non riuscita (:status)',

    // Richieste di documenti (spec 0428).
    'request_conflict' => "DocumentiOk ha rifiutato la richiesta: esiste gia' una richiesta con questo identificativo",
    'request_status_closed' => "La richiesta non e' piu' modificabile",
    'request_not_remindable' => "Si puo' sollecitare solo una richiesta inviata o in corso",
    'request_not_cancellable' => "Una richiesta completata o scaduta non si puo' annullare",
    'request_not_reviewable' => "Si puo' lavorare solo su una richiesta inviata o in corso",
    'request_not_completable' => "Una richiesta in bozza, scaduta o annullata non si puo' chiudere",
    'request_item_not_found' => 'La voce non appartiene alla richiesta',
    'request_item_without_document' => 'La voce non ha nessun file caricato',
    'request_action_unavailable' => 'DocumentiOk non supporta ancora questa azione',
    'request_never_delivered' => "La richiesta non e' mai arrivata a DocumentiOk: correggila con Modifica e inviala di nuovo, oppure annullala",
    'request_rules_not_refreshable' => 'Si possono aggiornare le regole solo di una richiesta in bozza, inviata o in corso',
    'request_item_not_stoppable' => 'La voce non ha file in attesa della validazione AI',
    'checklist_not_synced' => "La checklist non e' ancora stata inviata a DocumentiOk: le regole si aggiornano dopo l'invio",
    'document_download_failed' => 'Impossibile scaricare il file da DocumentiOk',
    'document_not_found' => 'File non trovato',
    'webhook_not_found' => 'Non trovato',
    'webhook_invalid_signature' => 'Firma non valida',

    'attributes' => [
        'base_url' => 'URL base',
        'token' => 'token',
        'due_date' => 'scadenza',
        'recipient_email' => 'email del destinatario',
        'message' => 'messaggio',
        'document_checklist_id' => 'checklist',
        'webhook_secret' => 'segreto del webhook',
        'item_ids' => 'voci',
    ],
];
