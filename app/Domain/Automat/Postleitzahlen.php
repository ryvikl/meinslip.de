<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

/**
 * Postleitzahlen von Deutschland, Oesterreich und der Schweiz, aus
 * database/daten/plz.tsv (Quelle GeoNames, CC BY 4.0).
 *
 * Bewusst eine Datei und keine Tabelle: Die Daten aendern sich nie zur
 * Laufzeit, und knapp 50.000 Zeilen sind in wenigen Millisekunden gelesen.
 */
final class Postleitzahlen
{
    public const LAENDER = ['DE', 'AT', 'CH'];

    /** @var array<string,list<array{land:string,plz:string,ort:string,lat:float,lng:float}>> */
    private static array $speicher = [];

    public function __construct(private readonly ?string $datei = null)
    {
    }

    /** @return list<array{land:string,plz:string,ort:string,lat:float,lng:float}> */
    private function alle(): array
    {
        $datei = $this->datei ?? dirname(__DIR__, 3) . '/database/daten/plz.tsv';
        if (!isset(self::$speicher[$datei])) {
            $liste = [];
            $h = @fopen($datei, 'rb');
            if ($h !== false) {
                while (($zeile = fgets($h)) !== false) {
                    $t = explode("\t", rtrim($zeile, "\n"));
                    if (count($t) === 5) {
                        $liste[] = ['land' => $t[0], 'plz' => $t[1], 'ort' => $t[2], 'lat' => (float) $t[3], 'lng' => (float) $t[4]];
                    }
                }
                fclose($h);
            }
            self::$speicher[$datei] = $liste;
        }

        return self::$speicher[$datei];
    }

    /**
     * Alle Orte zu einer Postleitzahl. Ohne Land wird in allen dreien gesucht.
     *
     * @return list<array{land:string,plz:string,ort:string,lat:float,lng:float}>
     */
    public function zuPlz(string $plz, ?string $land = null): array
    {
        $plz = self::plzSaeubern($plz);
        if ($plz === '') {
            return [];
        }

        return array_values(array_filter(
            $this->alle(),
            static fn (array $o): bool => $o['plz'] === $plz && ($land === null || $o['land'] === $land)
        ));
    }

    /**
     * Vorschlaege beim Tippen: Ziffern suchen nach dem Anfang der PLZ, alles
     * andere nach dem Anfang des Ortsnamens.
     *
     * @return list<array{land:string,plz:string,ort:string,lat:float,lng:float}>
     */
    public function vorschlaege(string $eingabe, ?string $land = null, int $grenze = 8): array
    {
        $eingabe = trim($eingabe);
        $ziffern = self::plzSaeubern($eingabe);
        $nachPlz = $ziffern !== '' && preg_match('/^\d/', $eingabe) === 1;
        $name = self::glatt($eingabe);
        if ((!$nachPlz && mb_strlen($name) < 2) || ($nachPlz && strlen($ziffern) < 2)) {
            return [];
        }
        $treffer = [];
        $gesehen = [];
        foreach ($this->alle() as $o) {
            if ($land !== null && $o['land'] !== $land) {
                continue;
            }
            $passt = $nachPlz ? str_starts_with($o['plz'], $ziffern) : str_starts_with(self::glatt($o['ort']), $name);
            if (!$passt) {
                continue;
            }
            // Bei der Namenssuche reicht ein Eintrag je Ort und Land.
            $schluessel = $nachPlz ? $o['land'] . $o['plz'] . $o['ort'] : $o['land'] . $o['ort'];
            if (isset($gesehen[$schluessel])) {
                continue;
            }
            $gesehen[$schluessel] = true;
            $treffer[] = $o;
            if (count($treffer) >= $grenze) {
                break;
            }
        }

        return $treffer;
    }

    /**
     * Macht aus einer freien Eingabe ("80331", "München", "8001 Zürich") einen
     * Ort — oder null, wenn nichts passt.
     *
     * @return array{land:string,plz:string,ort:string,lat:float,lng:float}|null
     */
    public function finden(string $eingabe, ?string $land = null): ?array
    {
        $eingabe = trim($eingabe);
        if ($eingabe === '') {
            return null;
        }
        if (preg_match('/^(\d{4,5})\b\s*(.*)$/u', $eingabe, $m) === 1) {
            $orte = $this->zuPlz($m[1], $land);
            foreach ($orte as $o) {
                if ($m[2] !== '' && self::glatt($o['ort']) === self::glatt($m[2])) {
                    return $o;
                }
            }

            return $orte[0] ?? null;
        }
        $name = self::glatt($eingabe);
        $anfang = null;
        foreach ($this->alle() as $o) {
            if ($land !== null && $o['land'] !== $land) {
                continue;
            }
            $ort = self::glatt($o['ort']);
            if ($ort === $name) {
                return $o;
            }
            if ($anfang === null && str_starts_with($ort, $name)) {
                $anfang = $o;
            }
        }

        return $anfang;
    }

    /** Luftlinie in Kilometern. */
    public static function entfernung(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return 6371.0 * 2 * asin(min(1.0, sqrt($a)));
    }

    public static function plzSaeubern(string $plz): string
    {
        return preg_match('/^\s*(\d{4,5}|\d{2,3})\b/', $plz, $m) === 1 ? $m[1] : '';
    }

    /** Kleinschreibung ohne Umlaute und Zeichen, fuer den Vergleich. */
    public static function glatt(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = strtr($text, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'ç' => 'c', 'ô' => 'o', 'î' => 'i', 'û' => 'u']);

        return (string) preg_replace('/[^a-z0-9]+/', ' ', $text);
    }
}
