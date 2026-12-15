<?php

declare(strict_types=1);

namespace Database\Seeders\QualificaCatalog;

/**
 * Who is the "Partner commerciale" of the GOL learners' offers, read by
 * QualificaLegacyCommercialPartnerSeeder. Pure data: the qnet-2 referent filled in
 * by the client's staff in qnet2-partner-segnalatore-commesse-2026-12-03.xlsx and
 * the user's choices of 2026-12-15 on namesakes and colleagues without a referent.
 */
final class LegacyCommercialPartnerCatalogue
{
    /** Legacy partner name (the file's spelling) => qnet-2 referent id. */
    public const array REFERENTS = [
        // Matched by name in the analysis ("Abbinabile = Si").
        'Fernando Annunziata' => 1418, 'Fernando annunziata' => 1418,
        'Marco Fedele' => 6315,
        'Vincenzo Crisci' => 4444, 'VINCENZO CRISCI' => 4444, 'vincenzo crisci' => 4444,
        'Gaetano Della Porta' => 5245, 'Gaetano della Porta' => 5245, 'GAETANO DELLA PORTA' => 5245,
        'gaetano della porta' => 5245, 'Gaetano Della porta' => 5245,
        'Raffaele Ferraro' => 231, 'Ferraro Raffaele' => 231,
        'Fabio Mariniello' => 318, 'FABIO MARINIELLO' => 318,
        'Gianluca Greco' => 7443,
        'Davide Bozza' => 2759,
        'Simone Seneca' => 12519,
        'Valentina Scala' => 465, 'VALENTINA SCALA' => 465,
        'Luigi Ciotola' => 4014, 'LUIGI CIOTOLA' => 4014,
        'Biagio Fusco' => 6780,
        'TAGLIALATELA SCAFATI MARILISA' => 496, 'TAGLIALATELA SCAFATI MArilisa' => 496,
        'TAGLIALATELA SCAFATI MARIA' => 13353,
        'Giulia Costanzo' => 4393,
        'Giovanni Banco' => 2368,
        'Antonio Alvoni' => 1260,
        "Gabriele D'aloisio" => 156, "Gabriele D'Aloisio" => 156,
        'Nunzia Duraccio' => 5911,
        'Marco Baldi' => 2347,
        'Rosa Falzarano' => 6244,
        'Michela Fabozzi' => 6180,
        'Francesca Forgione' => 6617,
        'Elena De Rosa' => 5039,
        'Antonio Costanzo' => 4389,
        'CAF CASAVATORE' => 3006,
        'Caf Paolo Mondragone' => 9841,
        'Enzo Mataluna' => 9412,
        'Francesca Evangelista' => 6147,
        'Marika Caputo' => 3341,
        'Simona Chiacchio' => 3842,
        // Indicated by the client's staff ("Referente qnet-2" column).
        'Marilisa Taglialatela' => 496, 'TAGLIALATELA SCFATI MARILISA' => 496, 'TAGLIALTELA SCAFATI MARILISA' => 496,
        'TAGLIALATELA SCAFATI MATILISA' => 496, 'TAGLILATELA SCAFATI MARILISA' => 496, 'TAGLIALATEELA SCAFATI MARILISA' => 496,
        'TAGLIALATELA SCAFATI MARLISA' => 496, 'TAGLIALATELA SCAFATIMARILISA' => 496, '2907' => 496, 'Giugliano' => 496,
        'Interno' => 6368, 'Interno 9' => 6368, 'social' => 6368, 'Camilla' => 6368,
        'Anna Garofalo' => 6883,
        'Domenico Bocchetti' => 5911,
        'Elena' => 5039,
        'DIRETTO VILLARICCA (RAFFAELE)' => 231, 'DIRETTO RAFFAELE (VILLARICCA) CAF SAVARESE' => 231,
        'Francesca F.' => 6617,
        "Gabriele D'Alosio" => 156,
        'GRECO' => 7443, 'Greco' => 7443,
        'Ida' => 10495,
        'Mariniello' => 318,
        'ROBERTO C.' => 4254,
        // Namesakes and an unlinked referent, chosen by the user on 2026-12-15.
        'Pasquale Vetrano' => 14141, 'PASQUALE VETRANO' => 14141, 'Pasqale Vetrano' => 14141,
        'Angelo Ferraro' => 6403, 'FERRARO' => 6403,
        'Domenico Communara' => 4194,
        'Francesco Tessitore' => 13691, 'FRANCESCO TESSITORE' => 13691,
        'Lea Pellegrino' => 10732, 'LEA PELLEGRINO' => 10732,
        'Caf Elena Sbarra/Romano' => 11738,
        'Emilianna Credentino' => 4432,
        // Legacy spellings outside the file (offers that had a reporter), user request 2026-12-15
        // "o li associ o li ricrei": obvious variants and an existing internal referent.
        'TAGLIALATELA SCAFAT MARILISA' => 496, 'TAGLIALATELA SCAFARI MARILISA' => 496, 'TAFLIALATELA SCAFATI MARILISA' => 496,
        'DIRETTO RAFFAELE (VILLARICCA)' => 231, 'DIRETTO RAFFAELE' => 231,
        'ANGELO FERRARO' => 6403,
        'FERNANDO ANNUNZIATA' => 1418,
        'Anna Formisano' => 241,
    ];

    /** Legacy partner name => id of the user without a referent: an internal referent linked to it is created. */
    public const array USERS = [
        'Laura' => 79,
        'Alessandra Mentella' => 46,
        'Chiara Centracchio' => 56, 'Chiara' => 56,
        'Giulia Centrella' => 308,
        'Chiara Farano' => 337,
        // Asked by the user on 2026-12-15 ("se non esistono su qnet2 creali"): the legacy G.A.3 accounts.
        'Anna Vitale' => 424,
        'Arianna' => 209,
        'Nicoletta' => 122, // Nicoletta Esposito, the only colleague with that name
    ];

    /**
     * Legacy partner name => the internal referent to create when no internal referent with
     * that name exists (user request 2026-12-15): card first/last name and referent type.
     */
    public const array NEW_REFERENTS = [
        'CAF Gianluca Casoria' => ['first_name' => 'CAF Gianluca', 'last_name' => 'Casoria', 'type' => 'Commerciale'],
        'Benevento' => ['first_name' => 'Benevento', 'last_name' => null, 'type' => 'Commerciale'],
    ];

    /**
     * qnet-2 user named by the legacy (the G.A.3 of the learner's opportunity) without a
     * linked referent => the referent the client's staff chose for that same person.
     */
    public const array USER_REFERENTS = [
        6 => 6180,     // Michela Fabozzi
        8 => 6244,     // Rosa Falzarano
        15 => 3842,    // Simona Chiacchio
        25 => 6617,    // Francesca Forgione
        76 => 496,     // Marilisa Scafati Taglialatela
        86 => 3341,    // Marika Caputo
        135 => 7443,   // Gianluca Greco
        218 => 2368,   // ". Banco" = Giovanni Banco
        224 => 2759,   // Davide Bozza
        318 => 4389,   // Antonio Costanzo
        322 => 156,    // Gabriele D'Aloisio
        327 => 5039,   // Elena De Rosa
        333 => 5911,   // Nunzia Duraccio
        336 => 6147,   // Francesca Evangelista
        342 => 6403,   // Angelo Ferraro
        343 => 231,    // Raffaele Ferraro
        366 => 9841,   // caf paolo mondragone
        414 => 13691,  // Francesco Tessitore
    ];

    /** Second account of the same person => the account the referent is linked to (user choice 2026-12-15). */
    public const array USER_ALIASES = [
        363 => 46, // Alessandra Mentella, inactive duplicate
    ];
}
