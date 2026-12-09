<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Alles, was im Adminbereich ohne Codeaenderung einstellbar ist.
 * Fehlt ein Wert in der Datenbank, gilt der Vorgabewert.
 */
final class Einstellungen
{
    public const VORGABEN = [
        'preis_cent' => '4000',
        'standort_name' => '',
        'standort_adresse' => '',
        'standort_hinweis' => '',
        'karten_link' => '',
        'oeffnungszeiten' => '',
        'kontakt_email' => 'hello@meinslip.de',
        'anbieterin_verguetung' => '',
        'impressum' => '',
        'datenschutz' => '',
        'veroeffentlicht' => '0',
    ];

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string,string> */
    public function alle(): array
    {
        $werte = self::VORGABEN;
        foreach ($this->db->alle('SELECT schluessel, wert FROM automat_einstellungen') as $zeile) {
            $schluessel = (string) $zeile['schluessel'];
            if (array_key_exists($schluessel, $werte)) {
                $werte[$schluessel] = (string) ($zeile['wert'] ?? '');
            }
        }

        return $werte;
    }

    public function wert(string $schluessel): string
    {
        return $this->alle()[$schluessel] ?? '';
    }

    public function preisCent(): int
    {
        return max(0, (int) $this->wert('preis_cent'));
    }

    public function veroeffentlicht(): bool
    {
        return $this->wert('veroeffentlicht') === '1';
    }

    /** @param array<string,string> $werte */
    public function speichern(array $werte): void
    {
        $this->db->transaktion(function () use ($werte): void {
            foreach ($werte as $schluessel => $wert) {
                if (!array_key_exists($schluessel, self::VORGABEN)) {
                    continue;
                }
                $vorhanden = $this->db->wert(
                    'SELECT COUNT(*) FROM automat_einstellungen WHERE schluessel = ?',
                    [$schluessel]
                );
                if ((int) $vorhanden > 0) {
                    $this->db->ausfuehren(
                        'UPDATE automat_einstellungen SET wert = ? WHERE schluessel = ?',
                        [$wert, $schluessel]
                    );
                } else {
                    $this->db->einfuegen('automat_einstellungen', ['schluessel' => $schluessel, 'wert' => $wert]);
                }
            }
        });
    }

    /** "40,00 €" wird zu 4000. Leere oder unsinnige Eingaben ergeben null. */
    public static function euroZuCent(string $eingabe): ?int
    {
        $eingabe = trim(str_replace(['€', ' '], '', $eingabe));
        if ($eingabe === '') {
            return null;
        }
        if (str_contains($eingabe, ',')) {
            $eingabe = str_replace('.', '', $eingabe);
            $eingabe = str_replace(',', '.', $eingabe);
        }
        if (!is_numeric($eingabe)) {
            return null;
        }
        $cent = (int) round(((float) $eingabe) * 100);

        return $cent >= 0 && $cent <= 1000000 ? $cent : null;
    }
}
