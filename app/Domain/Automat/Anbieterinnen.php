<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

final class Anbieterinnen
{
    public const ALTER_OFFEN = 'offen';
    public const ALTER_GEPRUEFT = 'geprueft';
    public const ALTER_ABGELEHNT = 'abgelehnt';

    public const ALTER_STATUS = [
        self::ALTER_OFFEN => 'Prüfung offen',
        self::ALTER_GEPRUEFT => 'Volljährigkeit geprüft',
        self::ALTER_ABGELEHNT => 'Abgelehnt',
    ];

    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array<string,mixed>> */
    public function alle(): array
    {
        return $this->db->alle(
            'SELECT a.*, (SELECT COUNT(*) FROM automat_stuecke s WHERE s.anbieterin_id = a.id) AS stueckzahl
             FROM automat_anbieterinnen a ORDER BY a.ist_test ASC, a.pseudonym ASC'
        );
    }

    /** @return array<string,mixed>|null */
    public function finden(int $id): ?array
    {
        return $this->db->eine('SELECT * FROM automat_anbieterinnen WHERE id = ?', [$id]);
    }

    /** @param array<string,mixed> $daten */
    public function anlegen(array $daten, bool $istTest = false): int
    {
        $werte = $this->pruefen($daten);

        $id = $this->db->einfuegen('automat_anbieterinnen', $werte + [
            'ist_test' => $istTest ? 1 : 0,
            'angelegt_am' => Zeit::jetzt(),
        ]);
        (new Shop($this->db))->slugFuer($id);

        return $id;
    }

    /** @param array<string,mixed> $daten */
    public function aendern(int $id, array $daten): void
    {
        $bisher = $this->finden($id) ?? throw new AutomatFehler('Anbieterin nicht gefunden.');
        $werte = $this->pruefen($daten, $bisher);

        $this->db->ausfuehren(
            'UPDATE automat_anbieterinnen SET pseudonym = :pseudonym, vorstellung = :vorstellung,
             alter_status = :alter_status, alter_geprueft_am = :alter_geprueft_am, alter_notiz = :alter_notiz,
             kontakt_intern = :kontakt_intern, aktiv = :aktiv WHERE id = :id',
            $werte + ['id' => $id]
        );
        // Heisst der Shop jetzt anders, heisst auch sein Kaeuferkonto so.
        (new Verbund($this->db))->angleichen($id);
    }

    /** Was die Anbieterin in ihrem Bereich selbst pflegt. */
    public function profilAendern(int $id, string $vorstellung, string $kontakt): void
    {
        $this->db->ausfuehren(
            'UPDATE automat_anbieterinnen SET vorstellung = ?, kontakt_intern = ? WHERE id = ?',
            [mb_substr(trim($vorstellung), 0, 2000), mb_substr(trim($kontakt), 0, 2000), $id]
        );
    }

    /**
     * @param array<string,mixed> $daten
     * @param array<string,mixed>|null $bisher
     * @return array<string,mixed>
     */
    private function pruefen(array $daten, ?array $bisher = null): array
    {
        $pseudonym = trim((string) ($daten['pseudonym'] ?? ''));
        if ($pseudonym === '' || mb_strlen($pseudonym) > 40) {
            throw new AutomatFehler('Bitte ein Pseudonym mit höchstens 40 Zeichen angeben.');
        }

        $doppelt = $this->db->wert(
            'SELECT COUNT(*) FROM automat_anbieterinnen WHERE pseudonym = ? AND id <> ?',
            [$pseudonym, (int) ($bisher['id'] ?? 0)]
        );
        if ((int) $doppelt > 0) {
            throw new AutomatFehler('Dieses Pseudonym ist bereits vergeben.');
        }

        $status = (string) ($daten['alter_status'] ?? self::ALTER_OFFEN);
        if (!array_key_exists($status, self::ALTER_STATUS)) {
            $status = self::ALTER_OFFEN;
        }

        $geprueftAm = $bisher['alter_geprueft_am'] ?? null;
        if ($status === self::ALTER_GEPRUEFT && $geprueftAm === null) {
            $geprueftAm = Zeit::jetzt();
        }
        if ($status !== self::ALTER_GEPRUEFT) {
            $geprueftAm = null;
        }

        return [
            'pseudonym' => $pseudonym,
            'vorstellung' => mb_substr(trim((string) ($daten['vorstellung'] ?? '')), 0, 2000),
            'alter_status' => $status,
            'alter_geprueft_am' => $geprueftAm,
            'alter_notiz' => mb_substr(trim((string) ($daten['alter_notiz'] ?? '')), 0, 2000),
            'kontakt_intern' => mb_substr(trim((string) ($daten['kontakt_intern'] ?? '')), 0, 2000),
            'aktiv' => !empty($daten['aktiv']) ? 1 : 0,
        ];
    }
}
