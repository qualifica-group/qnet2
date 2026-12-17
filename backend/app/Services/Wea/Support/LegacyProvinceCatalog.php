<?php

declare(strict_types=1);

namespace App\Services\Wea\Support;

use App\Models\Province;
use App\Support\Geo\ItalianGeoLocalizer;

/**
 * The legacy `provincies` reference table (spec 0464, D-3): plate code, row id,
 * name and region as the legacy QNet serialized them. qnet-2 keeps provinces by
 * their English name only, so the plate code is recovered through the same
 * localizer the migration used to resolve it.
 */
final class LegacyProvinceCatalog
{
    /** @var array<string, array{0: int, 1: string, 2: string}> plate code => [legacy row id, name, region] */
    private const array PROVINCES = [
        'AG' => [1, 'Agrigento', 'Sicilia'],
        'AL' => [2, 'Alessandria', 'Piemonte'],
        'AN' => [3, 'Ancona', 'Marche'],
        'AO' => [4, 'Aosta', 'Valle d\'Aosta'],
        'AP' => [5, 'Ascoli Piceno', 'Marche'],
        'AQ' => [6, 'L\'Aquila', 'Abruzzo'],
        'AR' => [7, 'Arezzo', 'Toscana'],
        'AT' => [8, 'Asti', 'Piemonte'],
        'AV' => [9, 'Avellino', 'Campania'],
        'BA' => [10, 'Bari', 'Puglia'],
        'BG' => [11, 'Bergamo', 'Lombardia'],
        'BI' => [12, 'Biella', 'Piemonte'],
        'BL' => [13, 'Belluno', 'Veneto'],
        'BN' => [14, 'Benevento', 'Campania'],
        'BO' => [15, 'Bologna', 'Emilia-Romagna'],
        'BR' => [16, 'Brindisi', 'Puglia'],
        'BS' => [17, 'Brescia', 'Lombardia'],
        'BT' => [18, 'Barletta-Andria-Trani', 'Puglia'],
        'BZ' => [19, 'Bolzano', 'Trentino-Alto Adige'],
        'CA' => [20, 'Cagliari', 'Sardegna'],
        'CB' => [21, 'Campobasso', 'Molise'],
        'CE' => [22, 'Caserta', 'Campania'],
        'CH' => [23, 'Chieti', 'Abruzzo'],
        'CL' => [24, 'Caltanissetta', 'Sicilia'],
        'CN' => [25, 'Cuneo', 'Piemonte'],
        'CO' => [26, 'Como', 'Lombardia'],
        'CR' => [27, 'Cremona', 'Lombardia'],
        'CS' => [28, 'Cosenza', 'Calabria'],
        'CT' => [29, 'Catania', 'Sicilia'],
        'CZ' => [30, 'Catanzaro', 'Calabria'],
        'EN' => [31, 'Enna', 'Sicilia'],
        'FC' => [32, 'Forlì-Cesena', 'Emilia-Romagna'],
        'FE' => [33, 'Ferrara', 'Emilia-Romagna'],
        'FG' => [34, 'Foggia', 'Puglia'],
        'FI' => [35, 'Firenze', 'Toscana'],
        'FM' => [36, 'Fermo', 'Marche'],
        'FR' => [37, 'Frosinone', 'Lazio'],
        'GE' => [38, 'Genova', 'Liguria'],
        'GO' => [39, 'Gorizia', 'Friuli-Venezia Giulia'],
        'GR' => [40, 'Grosseto', 'Toscana'],
        'IM' => [41, 'Imperia', 'Liguria'],
        'IS' => [42, 'Isernia', 'Molise'],
        'KR' => [43, 'Crotone', 'Calabria'],
        'LC' => [44, 'Lecco', 'Lombardia'],
        'LE' => [45, 'Lecce', 'Puglia'],
        'LI' => [46, 'Livorno', 'Toscana'],
        'LO' => [47, 'Lodi', 'Lombardia'],
        'LT' => [48, 'Latina', 'Lazio'],
        'LU' => [49, 'Lucca', 'Toscana'],
        'MB' => [50, 'Monza e della Brianza', 'Lombardia'],
        'MC' => [51, 'Macerata', 'Marche'],
        'ME' => [52, 'Messina', 'Sicilia'],
        'MI' => [53, 'Milano', 'Lombardia'],
        'MN' => [54, 'Mantova', 'Lombardia'],
        'MO' => [55, 'Modena', 'Emilia-Romagna'],
        'MS' => [56, 'Massa e Carrara', 'Toscana'],
        'MT' => [57, 'Matera', 'Basilicata'],
        'NA' => [58, 'Napoli', 'Campania'],
        'NO' => [59, 'Novara', 'Piemonte'],
        'NU' => [60, 'Nuoro', 'Sardegna'],
        'OR' => [61, 'Oristano', 'Sardegna'],
        'PA' => [62, 'Palermo', 'Sicilia'],
        'PC' => [63, 'Piacenza', 'Emilia-Romagna'],
        'PD' => [64, 'Padova', 'Veneto'],
        'PE' => [65, 'Pescara', 'Abruzzo'],
        'PG' => [66, 'Perugia', 'Umbria'],
        'PI' => [67, 'Pisa', 'Toscana'],
        'PN' => [68, 'Pordenone', 'Friuli-Venezia Giulia'],
        'PO' => [69, 'Prato', 'Toscana'],
        'PR' => [70, 'Parma', 'Emilia-Romagna'],
        'PT' => [71, 'Pistoia', 'Toscana'],
        'PU' => [72, 'Pesaro e Urbino', 'Marche'],
        'PV' => [73, 'Pavia', 'Lombardia'],
        'PZ' => [74, 'Potenza', 'Basilicata'],
        'RA' => [75, 'Ravenna', 'Emilia-Romagna'],
        'RC' => [76, 'Reggio Calabria', 'Calabria'],
        'RE' => [77, 'Reggio Emilia', 'Emilia-Romagna'],
        'RG' => [78, 'Ragusa', 'Sicilia'],
        'RI' => [79, 'Rieti', 'Lazio'],
        'RM' => [80, 'Roma', 'Lazio'],
        'RN' => [81, 'Rimini', 'Emilia-Romagna'],
        'RO' => [82, 'Rovigo', 'Veneto'],
        'SA' => [83, 'Salerno', 'Campania'],
        'SI' => [84, 'Siena', 'Toscana'],
        'SO' => [85, 'Sondrio', 'Lombardia'],
        'SP' => [86, 'La spezia', 'Liguria'],
        'SR' => [87, 'Siracusa', 'Sicilia'],
        'SS' => [88, 'Sassari', 'Sardegna'],
        'SU' => [89, 'Sud Sardegna', 'Sardegna'],
        'SV' => [90, 'Savona', 'Liguria'],
        'TA' => [91, 'Taranto', 'Puglia'],
        'TE' => [92, 'Teramo', 'Abruzzo'],
        'TN' => [93, 'Trento', 'Trentino-Alto Adige'],
        'TO' => [94, 'Torino', 'Piemonte'],
        'TP' => [95, 'Trapani', 'Sicilia'],
        'TR' => [96, 'Terni', 'Umbria'],
        'TS' => [97, 'Trieste', 'Friuli-Venezia Giulia'],
        'TV' => [98, 'Treviso', 'Veneto'],
        'UD' => [99, 'Udine', 'Friuli-Venezia Giulia'],
        'VA' => [100, 'Varese', 'Lombardia'],
        'VB' => [101, 'Verbano Cusio Ossola', 'Piemonte'],
        'VC' => [102, 'Vercelli', 'Piemonte'],
        'VE' => [103, 'Venezia', 'Veneto'],
        'VI' => [104, 'Vicenza', 'Veneto'],
        'VR' => [105, 'Verona', 'Veneto'],
        'VT' => [106, 'Viterbo', 'Lazio'],
        'VV' => [107, 'Vibo Valentia', 'Calabria'],
        'VS' => [108, 'Medio Campidano', 'Sardegna'],
        'CI' => [109, 'Carbonia-Iglesias', 'Sardegna'],
        'OT' => [110, 'Olbia-Tempio', 'Sardegna'],
        'OG' => [111, 'Ogliastra', 'Sardegna'],
    ];

    /** @var array<string, string>|null English province name => plate code */
    private static ?array $codeByEnglishName = null;

    /**
     * @return array{id: int, sigla: string, provincia: string, regione: string}|null
     */
    public static function forProvince(?Province $province): ?array
    {
        $code = $province === null ? null : (self::codesByEnglishName()[mb_strtolower($province->name)] ?? null);

        return $code === null ? null : self::forCode($code);
    }

    /**
     * @return array{id: int, sigla: string, provincia: string, regione: string}|null
     */
    public static function forCode(string $code): ?array
    {
        $row = self::PROVINCES[$code] ?? null;

        return $row === null ? null : ['id' => $row[0], 'sigla' => $code, 'provincia' => $row[1], 'regione' => $row[2]];
    }

    /**
     * The qnet-2 province names behind legacy `provincies` row ids.
     *
     * @param  list<int>  $legacyIds
     * @return list<string>
     */
    public static function englishNamesForLegacyIds(array $legacyIds): array
    {
        $localizer = app(ItalianGeoLocalizer::class);
        $names = [];

        foreach (self::PROVINCES as $code => [$id]) {
            $name = in_array($id, $legacyIds, true) ? $localizer->province($code) : null;

            if ($name !== null) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * @return array<string, string>
     */
    private static function codesByEnglishName(): array
    {
        if (self::$codeByEnglishName === null) {
            $localizer = app(ItalianGeoLocalizer::class);
            self::$codeByEnglishName = [];

            foreach (array_keys(self::PROVINCES) as $code) {
                $name = $localizer->province($code);

                if ($name !== null) {
                    self::$codeByEnglishName[mb_strtolower($name)] = $code;
                }
            }
        }

        return self::$codeByEnglishName;
    }
}
