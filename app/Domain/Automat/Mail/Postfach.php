<?php

declare(strict_types=1);

namespace MeinSlip\Domain\Automat\Mail;

/**
 * Postfach-Ansicht fuer den Adminbereich: Ordner mit deutschen Namen,
 * Liste mit Seiten und Suche, einzelne Nachricht, Aufraeumen.
 */
final class Postfach
{
    public const JE_SEITE = 25;

    /** Rolle => [Anzeige, Sonderflag, bekannte Namen] */
    private const ROLLEN = [
        'eingang' => ['Posteingang', null, ['inbox']],
        'gesendet' => ['Gesendet', '\\sent', ['sent', 'gesendet', 'sent items', 'sent messages', 'gesendete objekte', 'gesendete elemente']],
        'entwuerfe' => ['Entwürfe', '\\drafts', ['drafts', 'entwürfe', 'entwurf']],
        'spam' => ['Spam', '\\junk', ['spam', 'junk', 'junk-e-mail']],
        'papierkorb' => ['Papierkorb', '\\trash', ['trash', 'papierkorb', 'deleted items', 'deleted messages', 'gelöschte elemente']],
    ];

    private readonly Imap $imap;
    /** @var list<array{name:string,anzeige:string,rolle:?string}>|null */
    private ?array $ordnerCache = null;

    public function __construct(MailKonfig $konfig, ?Imap $imap = null)
    {
        $this->imap = $imap ?? new Imap($konfig);
    }

    /**
     * Ordnerliste: erst die bekannten in fester Reihenfolge, dann eigene.
     *
     * @return list<array{name:string,anzeige:string,rolle:?string,ungelesen?:int,nachrichten?:int}>
     */
    public function ordner(bool $mitZahlen = true): array
    {
        if ($this->ordnerCache !== null) {
            return $mitZahlen ? $this->mitZahlen($this->ordnerCache) : $this->ordnerCache;
        }
        $roh = $this->imap->ordner();
        $vergeben = [];
        foreach (array_keys(self::ROLLEN) as $rolle) {
            foreach ($roh as $i => $o) {
                if (isset($vergeben[$i])) {
                    continue;
                }
                if (self::passt($o, $rolle)) {
                    $vergeben[$i] = $rolle;
                    break;
                }
            }
        }
        $liste = [];
        foreach (array_keys(self::ROLLEN) as $rolle) {
            $i = array_search($rolle, $vergeben, true);
            if ($i !== false) {
                $liste[] = ['name' => $roh[$i]['name'], 'anzeige' => self::ROLLEN[$rolle][0], 'rolle' => $rolle];
            }
        }
        foreach ($roh as $i => $o) {
            if (!isset($vergeben[$i])) {
                $anzeige = $o['anzeige'];
                if (str_starts_with(strtoupper($anzeige), 'INBOX' . $o['trenner'])) {
                    $anzeige = substr($anzeige, 6);
                }
                $liste[] = ['name' => $o['name'], 'anzeige' => $anzeige, 'rolle' => null];
            }
        }
        $this->ordnerCache = $liste;

        return $mitZahlen ? $this->mitZahlen($liste) : $liste;
    }

    /** @param list<array<string,mixed>> $liste @return list<array<string,mixed>> */
    private function mitZahlen(array $liste): array
    {
        foreach ($liste as &$o) {
            $o = $this->imap->status($o['name']) + $o;
        }
        unset($o);

        return $liste;
    }

    /** @param array{name:string,anzeige:string,flags:list<string>,trenner:string} $o */
    private static function passt(array $o, string $rolle): bool
    {
        [, $flag, $namen] = self::ROLLEN[$rolle];
        if ($rolle === 'eingang') {
            return strtoupper($o['name']) === 'INBOX';
        }
        if ($flag !== null && in_array($flag, $o['flags'], true)) {
            return true;
        }
        $kurz = mb_strtolower($o['anzeige']);
        $teile = explode($o['trenner'] ?: '.', $kurz);

        return in_array(end($teile), $namen, true);
    }

    /** Ordnername zur Rolle, z. B. fuer "Gesendet". */
    public function ordnerFuer(string $rolle): ?string
    {
        foreach ($this->ordner(false) as $o) {
            if ($o['rolle'] === $rolle) {
                return $o['name'];
            }
        }

        return null;
    }

    public function gueltigerOrdner(string $name): string
    {
        foreach ($this->ordner(false) as $o) {
            if ($o['name'] === $name) {
                return $name;
            }
        }

        return 'INBOX';
    }

    /**
     * @return array{eintraege:list<array<string,mixed>>,gesamt:int,seite:int,seiten:int}
     */
    public function liste(string $ordner, int $seite = 1, string $suche = ''): array
    {
        $uids = $this->imap->suchen($ordner, $suche);
        $gesamt = count($uids);
        $seiten = max(1, (int) ceil($gesamt / self::JE_SEITE));
        $seite = max(1, min($seite, $seiten));
        $ausschnitt = array_slice($uids, ($seite - 1) * self::JE_SEITE, self::JE_SEITE);

        $koepfe = $this->imap->koepfe($ordner, $ausschnitt);
        $eintraege = [];
        foreach ($ausschnitt as $uid) {
            if (!isset($koepfe[$uid])) {
                continue;
            }
            $k = $koepfe[$uid];
            $m = Mime::nurKopf($k['kopf']);
            $von = $m->adressen('from')[0] ?? ['name' => '', 'email' => ''];
            $an = $m->adressen('to')[0] ?? ['name' => '', 'email' => ''];
            $eintraege[] = [
                'uid' => $uid,
                'von' => $von['name'] !== '' ? $von['name'] : $von['email'],
                'von_email' => $von['email'],
                'an' => $an['name'] !== '' ? $an['name'] : $an['email'],
                'betreff' => $m->betreff(),
                'zeit' => $m->zeit(),
                'gelesen' => in_array('\\seen', $k['flags'], true),
                'markiert' => in_array('\\flagged', $k['flags'], true),
                'beantwortet' => in_array('\\answered', $k['flags'], true),
                'anhang' => $m->hatAnhang(),
                'groesse' => $k['groesse'],
            ];
        }

        return ['eintraege' => $eintraege, 'gesamt' => $gesamt, 'seite' => $seite, 'seiten' => $seiten];
    }

    public function nachricht(string $ordner, int $uid, bool $alsGelesen = true): ?Mime
    {
        $roh = $this->imap->roh($ordner, $uid);
        if ($roh === null) {
            return null;
        }
        if ($alsGelesen) {
            $this->imap->flag($ordner, [$uid], '\\Seen', true);
        }

        return Mime::lesen($roh);
    }

    /** @param list<int> $uids */
    public function gelesen(string $ordner, array $uids, bool $gelesen): void
    {
        $this->imap->flag($ordner, $uids, '\\Seen', $gelesen);
    }

    /** @param list<int> $uids */
    public function markieren(string $ordner, array $uids, bool $an): void
    {
        $this->imap->flag($ordner, $uids, '\\Flagged', $an);
    }

    public function beantwortet(string $ordner, int $uid): void
    {
        $this->imap->flag($ordner, [$uid], '\\Answered', true);
    }

    /**
     * In den Papierkorb; liegt sie schon dort, endgueltig weg.
     *
     * @param list<int> $uids
     */
    public function loeschen(string $ordner, array $uids): void
    {
        $papierkorb = $this->ordnerFuer('papierkorb');
        if ($papierkorb === null || $papierkorb === $ordner) {
            $this->imap->endgueltigLoeschen($ordner, $uids);

            return;
        }
        $this->imap->verschieben($ordner, $uids, $papierkorb);
    }

    /** @param list<int> $uids */
    public function verschieben(string $ordner, array $uids, string $ziel): void
    {
        $this->imap->verschieben($ordner, $uids, $this->gueltigerOrdner($ziel));
    }

    public function papierkorbLeeren(): int
    {
        $papierkorb = $this->ordnerFuer('papierkorb');
        if ($papierkorb === null) {
            return 0;
        }
        $uids = $this->imap->suchen($papierkorb);
        $this->imap->endgueltigLoeschen($papierkorb, $uids);

        return count($uids);
    }

    public function gesendetAblegen(string $nachricht): void
    {
        $gesendet = $this->ordnerFuer('gesendet');
        if ($gesendet !== null) {
            $this->imap->ablegen($gesendet, $nachricht);
        }
    }

    public function ungelesenImEingang(): int
    {
        return $this->imap->status('INBOX')['ungelesen'];
    }
}
