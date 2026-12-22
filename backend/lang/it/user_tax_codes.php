<?php

return [
    'import' => [
        'errors' => [
            'unreadable_file' => 'Il file non può essere letto: usa un file xlsx, csv o txt.',
            'empty_file' => "Il file è vuoto: servono l'intestazione e almeno una riga.",
            'missing_columns' => 'Colonne mancanti nel file: :columns.',
            'too_many_rows' => 'Il file supera il limite di :max righe.',
        ],
        'issues' => [
            'invalid_id' => 'ID utente mancante o non valido.',
            'duplicate_id' => 'ID utente ripetuto nel file.',
            'user_not_found' => 'Nessun utente con questo ID.',
            'name_mismatch' => 'Il nome non corrisponde: in QNet questo ID è :name.',
            'missing_tax_code' => 'Codice fiscale mancante.',
            'duplicate_tax_code' => 'Codice fiscale ripetuto nel file.',
            'invalid_tax_code' => 'Codice fiscale non valido.',
            'taken_tax_code' => 'Codice fiscale già usato da un altro utente.',
            'forbidden' => 'Non puoi modificare il codice fiscale di questo utente.',
            'no_card' => "L'utente non ha i dati anagrafici: compilali dalla scheda.",
        ],
    ],
];
