<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Zahlen fuer die Uebersicht im Adminbereich.
 *
 * Alles wird aus den Stuecken gerechnet, nichts gespeichert. "Verkauft" zaehlt
 * ab verkauft_am, also ab dem Moment, in dem ein Stueck auf verkauft gesetzt
 * oder sein Code eingeloest wurde. Tage sind deutsche Kalendertage.
 */
final class Kennzahlen
{
    private const ZONE = 'Europe/Berlin';

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Der Marktplatz in Zahlen: Mitglieder, Shops, Artikel, Unterhaltungen.
     * Sichtbar ist ein Shop, wenn er aktiv und sein Alter geprüft ist.
     *
     * @return array{mitglieder:int, mitglieder_neu:int, shops:int, shops_offen:int, artikel:int, artikel_neu:int, unterhaltungen:int, unterhaltungen_aktiv:int}
     */
    public function marktplatz(bool $mitTest, ?string $jetzt = null): array
    {
        $seit = gmdate('Y-m-d H:i:s', strtotime(($jetzt ?? Zeit::jetzt()) . ' UTC') - 7 * 86400);
        $test = $mitTest ? '' : ' AND a.ist_test = 0';
        $zahl = fn (string $sql, array $werte = []): int => (int) $this->db->wert($sql, $werte);
        $sichtbar = ' a.aktiv = 1 AND a.alter_status = ?' . $test;
        $online = "FROM automat_artikel r JOIN automat_anbieterinnen a ON a.id = r.anbieterin_id WHERE r.status = 'online' AND" . $sichtbar . ($mitTest ? '' : ' AND r.ist_test = 0');

        return [
            'mitglieder' => $zahl('SELECT COUNT(*) FROM automat_kaeufer'),
            'mitglieder_neu' => $zahl('SELECT COUNT(*) FROM automat_kaeufer WHERE angelegt_am >= ?', [$seit]),
            'shops' => $zahl('SELECT COUNT(*) FROM automat_anbieterinnen a WHERE a.shop_slug IS NOT NULL AND' . $sichtbar, [Anbieterinnen::ALTER_GEPRUEFT]),
            'shops_offen' => (new Verbund($this->db))->offenePruefungen(),
            'artikel' => $zahl('SELECT COUNT(*) ' . $online, [Anbieterinnen::ALTER_GEPRUEFT]),
            'artikel_neu' => $zahl('SELECT COUNT(*) ' . $online . ' AND r.angelegt_am >= ?', [Anbieterinnen::ALTER_GEPRUEFT, $seit]),
            'unterhaltungen' => $zahl('SELECT COUNT(*) FROM automat_unterhaltungen'),
            'unterhaltungen_aktiv' => $zahl('SELECT COUNT(*) FROM automat_unterhaltungen WHERE letzte_am >= ?', [$seit]),
        ];
    }

    /**
     * @return array{
     *   umsatz_cent:int, verkauft:int, im_automat:int, entwurf:int, eingeloest:int,
     *   verkauft_30:int, verkauft_davor:int, umsatz_30:int,
     *   tage:list<array{tag:string,anzahl:int,cent:int}>,
     *   standorte:list<array<string,mixed>>, anbieterinnen:list<array<string,mixed>>,
     *   letzte:list<array<string,mixed>>, ungeprueft:int
     * }
     */
    public function uebersicht(bool $mitTest, int $tage = 30, ?\DateTimeImmutable $jetzt = null): array
    {
        $test = $mitTest ? '' : ' AND s.ist_test = 0';
        $zone = new \DateTimeZone(self::ZONE);
        $heute = ($jetzt ?? new \DateTimeImmutable('now'))->setTimezone($zone)->setTime(0, 0);
        $start = $heute->modify('-' . ($tage - 1) . ' days');
        $davor = $start->modify('-' . $tage . ' days');
        $utc = static fn (\DateTimeImmutable $z): string => $z->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        $status = ['entwurf' => 0, 'im_automat' => 0, 'verkauft' => 0, 'archiviert' => 0];
        $umsatz = 0;
        foreach ($this->db->alle(
            'SELECT s.status, COUNT(*) AS n, COALESCE(SUM(s.preis_cent), 0) AS cent FROM automat_stuecke s WHERE 1 = 1' . $test . ' GROUP BY s.status'
        ) as $z) {
            $status[(string) $z['status']] = (int) $z['n'];
            if ($z['status'] === Stuecke::VERKAUFT) {
                $umsatz = (int) $z['cent'];
            }
        }

        // Verkaeufe der letzten zwei Zeitraeume, in PHP auf Kalendertage verteilt.
        $reihe = [];
        for ($i = 0; $i < $tage; $i++) {
            $reihe[$start->modify("+{$i} days")->format('Y-m-d')] = ['anzahl' => 0, 'cent' => 0];
        }
        $verkauftDavor = 0;
        foreach ($this->db->alle(
            'SELECT s.verkauft_am, s.preis_cent FROM automat_stuecke s WHERE s.status = ? AND s.verkauft_am >= ?' . $test,
            [Stuecke::VERKAUFT, $utc($davor)]
        ) as $z) {
            $tag = (new \DateTimeImmutable((string) $z['verkauft_am'], new \DateTimeZone('UTC')))->setTimezone($zone)->format('Y-m-d');
            if (isset($reihe[$tag])) {
                $reihe[$tag]['anzahl']++;
                $reihe[$tag]['cent'] += (int) $z['preis_cent'];
            } elseif ($tag < $start->format('Y-m-d')) {
                $verkauftDavor++;
            }
        }
        $liste = [];
        foreach ($reihe as $tag => $w) {
            $liste[] = ['tag' => $tag, 'anzahl' => $w['anzahl'], 'cent' => $w['cent']];
        }

        return [
            'umsatz_cent' => $umsatz,
            'verkauft' => $status['verkauft'],
            'im_automat' => $status['im_automat'],
            'entwurf' => $status['entwurf'],
            'eingeloest' => (int) $this->db->wert('SELECT COUNT(*) FROM automat_stuecke s WHERE s.eingeloest_am IS NOT NULL' . $test),
            'verkauft_30' => array_sum(array_column($liste, 'anzahl')),
            'verkauft_davor' => $verkauftDavor,
            'umsatz_30' => array_sum(array_column($liste, 'cent')),
            'tage' => $liste,
            'standorte' => $this->db->alle(
                'SELECT o.id, o.name,'
                . ' SUM(CASE WHEN s.status = ? THEN 1 ELSE 0 END) AS im_automat,'
                . ' SUM(CASE WHEN s.status = ? THEN 1 ELSE 0 END) AS verkauft'
                . ' FROM automat_standorte o LEFT JOIN automat_stuecke s ON s.standort_id = o.id' . $test
                . ($mitTest ? '' : ' WHERE o.ist_test = 0')
                . ' GROUP BY o.id, o.name ORDER BY o.name',
                [Stuecke::IM_AUTOMAT, Stuecke::VERKAUFT]
            ),
            'anbieterinnen' => $this->db->alle(
                'SELECT a.id, a.pseudonym, COUNT(*) AS verkauft, COALESCE(SUM(s.preis_cent), 0) AS cent'
                . ' FROM automat_stuecke s JOIN automat_anbieterinnen a ON a.id = s.anbieterin_id'
                . ' WHERE s.status = ?' . $test . ' GROUP BY a.id, a.pseudonym ORDER BY verkauft DESC, a.pseudonym LIMIT 5',
                [Stuecke::VERKAUFT]
            ),
            'letzte' => $this->db->alle(
                'SELECT s.id, s.artikelnummer, s.preis_cent, s.verkauft_am, s.eingeloest_am, a.pseudonym'
                . ' FROM automat_stuecke s JOIN automat_anbieterinnen a ON a.id = s.anbieterin_id'
                . ' WHERE s.status = ? AND s.verkauft_am IS NOT NULL' . $test . ' ORDER BY s.verkauft_am DESC LIMIT 6',
                [Stuecke::VERKAUFT]
            ),
            'ungeprueft' => (int) $this->db->wert(
                'SELECT COUNT(*) FROM automat_anbieterinnen s WHERE s.aktiv = 1 AND s.alter_status <> ?' . $test,
                [Anbieterinnen::ALTER_GEPRUEFT]
            ),
        ];
    }
}
