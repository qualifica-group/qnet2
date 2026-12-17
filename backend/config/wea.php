<?php

/*
|--------------------------------------------------------------------------
| WeA adapter (spec 0464)
|--------------------------------------------------------------------------
|
| `native_service_codes` (D-11, user decision 2026-12-17): the service code of a
| product born in qnet-2, by the name of its product category or of the nearest
| ancestor listed here (the most specific name wins). A legacy product keeps
| its own `products.legacy_service_code` (D-10). A category with no listed
| name on its branch has no code (D-12): its commesse appear under no
| `filter_service`.
|
*/

return [
    'native_service_codes' => [
        'ISO' => 2,
        'SOA' => 3,
        'Sicurezza' => 4,
        'Avvalimenti' => 5,
        'Gare - Avvalimenti' => 5,
        'GDPR' => 6,
        'Ricerca & Selezione' => 7,
        'APL' => 8,
        'Finanza Agevolata - Industria 4.0' => 9,
        'Finanza Agevolata - IPERAMMORTAMENTO' => 9,
        'Finanza Agevolata' => 10,
        'Finanza Agevolata - FONDI' => 11,
        'Finanza Agevolata - FNC' => 11,
        'Finanza Agevolata - FORMAZIONE CONTINUA' => 11,
        'Finanza Agevolata - FUNT' => 11,
        'Finanza Agevolata - FRC' => 11,
        'Gare' => 12,
        'Accreditamenti' => 13,
        'Istruzione' => 15,
        'Autofinanziato' => 15,
        'Corsi E-Campus' => 15,
        'Formazione' => 16,
    ],

    /*
    | `business_function_service_codes` (D-19, user decision 2026-12-17): a commessa none of whose
    | revenue lines has a `filter_service` code appears under the codes of its business functions
    | (by qnet-2 name), and under 1 (ALTRO) when none of them is listed here.
    */
    'business_function_service_codes' => [
        'ISO' => 2,
        'SOA' => 3,
        'Sicurezza' => 4,
        'Avvalimenti' => 5,
        '[OLD] AVVALIMENTI' => 5,
        'Privacy' => 6,
        'Agenzia per il Lavoro' => 8,
        'Finanza Agevolata' => 10,
        'Fondi Interprofessionali' => 11,
        'Gare' => 12,
        'Accreditamenti' => 13,
        'Istruzione' => 15,
        'Formazione' => 16,
    ],
];
