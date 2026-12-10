<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat;

use MeinSlip\Core\Database;

/**
 * Verifizierte Profile. Kaeufer und Anbieterinnen fragen an, das Team
 * bestaetigt. Wer bestaetigt ist, traegt ueberall den Haken am Namen.
 */
final class Verifizierung
{
    public const KAEUFER = 'kaeufer';
    public const ANBIETERIN = 'anbieterin';

    public function __construct(private readonly Database $db)
    {
    }

    private static function tabelle(string $seite): string
    {
        return match ($seite) {
            self::KAEUFER => 'automat_kaeufer',
            self::ANBIETERIN => 'automat_anbieterinnen',
            default => throw new AutomatFehler('Unbekannte Kontoart.'),
        };
    }

    /** Anfrage stellen. Kaeufer brauchen dafuer einen Namen, sonst gaebe es nichts zu bestaetigen. */
    public function anfragen(string $seite, int $id, ?string $jetzt = null): void
    {
        $tabelle = self::tabelle($seite);
        $konto = $this->db->eine("SELECT * FROM {$tabelle} WHERE id = ?", [$id]);
        if ($konto === null || $konto['verifiziert_am'] !== null) {
            return;
        }
        if ($seite === self::KAEUFER && (new Verbund($this->db))->hatShop($id)) {
            throw new AutomatFehler('Den Haken gibt es für deinen Shop. Frag ihn dort an.');
        }
        if ($seite === self::KAEUFER) {
            foreach (['name', 'vorname', 'nachname', 'geburtstag'] as $feld) {
                if (trim((string) ($konto[$feld] ?? '')) === '') {
                    throw new AutomatFehler('Für die Verifizierung brauchen wir Benutzername, Vor- und Nachname und deinen Geburtstag. Trag sie bitte in deinem Profil ein.');
                }
            }
        }
        $this->db->ausfuehren("UPDATE {$tabelle} SET verifizierung_angefragt_am = ? WHERE id = ?", [$jetzt ?? Zeit::jetzt(), $id]);
    }

    /** Vom Team: bestaetigen oder wieder entziehen. Die Anfrage ist damit erledigt. */
    public function setzen(string $seite, int $id, bool $verifiziert, ?string $jetzt = null): void
    {
        $tabelle = self::tabelle($seite);
        $this->db->ausfuehren(
            "UPDATE {$tabelle} SET verifiziert_am = ?, verifizierung_angefragt_am = NULL WHERE id = ?",
            [$verifiziert ? ($jetzt ?? Zeit::jetzt()) : null, $id]
        );
        // Ein Haken fuer alles: Der des Shops gilt auch im Kaeuferkonto.
        if ($seite === self::ANBIETERIN) {
            (new Verbund($this->db))->angleichen($id);
        }
    }

    /**
     * Offene Anfragen und bestaetigte Profile, fuer die Verwaltung.
     *
     * @return array{offen:list<array<string,mixed>>,bestaetigt:list<array<string,mixed>>}
     */
    public function uebersicht(): array
    {
        $zeilen = array_merge(
            array_map(
                static fn (array $z): array => $z + ['seite' => self::KAEUFER],
                $this->db->alle(
                    "SELECT id, name, email, vorname, nachname, geburtstag, plz, ort, verifiziert_am, verifizierung_angefragt_am FROM automat_kaeufer
                     WHERE (verifiziert_am IS NOT NULL OR verifizierung_angefragt_am IS NOT NULL)
                       AND id NOT IN (SELECT kaeufer_id FROM automat_anbieterinnen WHERE kaeufer_id IS NOT NULL)"
                )
            ),
            array_map(
                static fn (array $z): array => $z + ['seite' => self::ANBIETERIN],
                $this->db->alle(
                    "SELECT id, pseudonym AS name, email, verifiziert_am, verifizierung_angefragt_am FROM automat_anbieterinnen
                     WHERE verifiziert_am IS NOT NULL OR verifizierung_angefragt_am IS NOT NULL"
                )
            )
        );
        $offen = array_values(array_filter($zeilen, static fn (array $z): bool => $z['verifiziert_am'] === null));
        $fertig = array_values(array_filter($zeilen, static fn (array $z): bool => $z['verifiziert_am'] !== null));
        usort($offen, static fn (array $a, array $b): int => strcmp((string) $a['verifizierung_angefragt_am'], (string) $b['verifizierung_angefragt_am']));
        usort($fertig, static fn (array $a, array $b): int => strcmp((string) $b['verifiziert_am'], (string) $a['verifiziert_am']));

        return ['offen' => $offen, 'bestaetigt' => $fertig];
    }

    public function offene(): int
    {
        return (int) $this->db->wert('SELECT COUNT(*) FROM automat_kaeufer WHERE verifiziert_am IS NULL AND verifizierung_angefragt_am IS NOT NULL')
            + (int) $this->db->wert('SELECT COUNT(*) FROM automat_anbieterinnen WHERE verifiziert_am IS NULL AND verifizierung_angefragt_am IS NOT NULL');
    }
}
