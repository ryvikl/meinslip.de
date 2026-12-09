<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/** Automaten-Standorte. Inaktive Standorte erscheinen nicht auf der Website. */
final class Standorte
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array<string,mixed>> */
    public function alle(): array
    {
        return $this->db->alle(
            'SELECT o.*, (SELECT COUNT(*) FROM automat_stuecke s WHERE s.standort_id = o.id AND s.status = ?) AS im_automat
             FROM automat_standorte o ORDER BY o.ist_test ASC, o.reihenfolge ASC, o.name ASC',
            [Stuecke::IM_AUTOMAT]
        );
    }

    /** Was Besucher sehen. Teststandorte nur in der Vorschau. @return list<array<string,mixed>> */
    public function sichtbare(bool $mitTest): array
    {
        return $this->db->alle(
            'SELECT * FROM automat_standorte WHERE aktiv = 1' . ($mitTest ? '' : ' AND ist_test = 0')
            . ' ORDER BY reihenfolge ASC, name ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function finden(int $id): ?array
    {
        return $this->db->eine('SELECT * FROM automat_standorte WHERE id = ?', [$id]);
    }

    /** @param array<string,mixed> $daten */
    public function anlegen(array $daten, bool $istTest = false): int
    {
        return $this->db->einfuegen('automat_standorte', $this->pruefen($daten) + [
            'ist_test' => $istTest ? 1 : 0,
            'angelegt_am' => Zeit::jetzt(),
        ]);
    }

    /** @param array<string,mixed> $daten */
    public function aendern(int $id, array $daten): void
    {
        $this->finden($id) ?? throw new AutomatFehler('Standort nicht gefunden.');
        $this->db->ausfuehren(
            'UPDATE automat_standorte SET name = :name, adresse = :adresse, hinweis = :hinweis, karten_link = :karten_link,
             oeffnungszeiten = :oeffnungszeiten, aktiv = :aktiv, reihenfolge = :reihenfolge WHERE id = :id',
            $this->pruefen($daten) + ['id' => $id]
        );
    }

    /** Loeschen geht nur ohne zugeordnete Stuecke, sonst deaktivieren. */
    public function loeschen(int $id): void
    {
        if ((int) $this->db->wert('SELECT COUNT(*) FROM automat_stuecke WHERE standort_id = ?', [$id]) > 0) {
            throw new AutomatFehler('Diesem Standort sind noch Stücke zugeordnet. Deaktiviere ihn stattdessen.');
        }
        $this->db->ausfuehren('DELETE FROM automat_standorte WHERE id = ?', [$id]);
    }

    /**
     * @param array<string,mixed> $daten
     * @return array<string,mixed>
     */
    private function pruefen(array $daten): array
    {
        $name = trim((string) ($daten['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            throw new AutomatFehler('Bitte einen Namen mit höchstens 120 Zeichen angeben.');
        }
        $karte = trim((string) ($daten['karten_link'] ?? ''));
        if ($karte !== '' && !preg_match('#^https://#i', $karte)) {
            throw new AutomatFehler('Der Kartenlink muss mit https:// beginnen.');
        }

        return [
            'name' => $name,
            'adresse' => mb_substr(trim((string) ($daten['adresse'] ?? '')), 0, 300),
            'hinweis' => mb_substr(trim((string) ($daten['hinweis'] ?? '')), 0, 600),
            'karten_link' => $karte !== '' ? mb_substr($karte, 0, 500) : null,
            'oeffnungszeiten' => mb_substr(trim((string) ($daten['oeffnungszeiten'] ?? '')), 0, 600),
            'aktiv' => !empty($daten['aktiv']) ? 1 : 0,
            'reihenfolge' => max(0, min(999, (int) ($daten['reihenfolge'] ?? 0))),
        ];
    }
}
