<?php

declare(strict_types=1);

namespace MeinSlip\Http\Automat;

use MeinSlip\Core\Request;
use MeinSlip\Core\Response;
use MeinSlip\Core\Router;
use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Mail\MailFehler;
use MeinSlip\Domain\Automat\Mail\MailKonfig;
use MeinSlip\Domain\Automat\Mail\Mime;
use MeinSlip\Domain\Automat\Mail\Postfach;
use MeinSlip\Domain\Automat\Mail\Signaturen;
use MeinSlip\Domain\Automat\Mail\Versand;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;

/**
 * Postfach hello@meinslip.de im Adminbereich: lesen, schreiben, antworten,
 * weiterleiten, aufraeumen. Dazu die Verwaltung der Signaturen.
 *
 * Die Zugangsdaten stehen nur in der .env (MAIL_*). Fehlen sie, zeigt
 * /admin/mail eine Anleitung statt eines Fehlers.
 *
 * HTML-Mails laufen in einem iframe mit sandbox und eigener CSP: kein
 * Skript, keine externen Bilder (Tracking-Pixel), keine Formulare.
 */
final class MailRouten
{
    public const WURZEL = '/admin/mail';

    private ?Postfach $postfach = null;

    public function __construct(private readonly Kontext $k)
    {
    }

    public function registrieren(Router $router): void
    {
        $w = self::WURZEL;
        $router->get($w, $this->geschuetzt(fn (Request $a): Response => $this->liste($a)));
        $router->get($w . '/nachricht/{uid}', $this->geschuetzt(fn (Request $a, array $p): Response => $this->lesen($a, (int) $p['uid'])));
        $router->get($w . '/nachricht/{uid}/anhang/{nr}', $this->geschuetzt(fn (Request $a, array $p): Response => $this->anhang($a, (int) $p['uid'], (int) $p['nr'])));
        $router->get($w . '/neu', $this->geschuetzt(fn (Request $a): Response => $this->schreiben($a)));
        // POST, damit vorbelegte Texte mit Geheimnissen (Einladungslinks)
        // nicht als Query-String in Serverlogs landen.
        $router->post($w . '/neu', $this->schreibend(fn (Request $a): Response => $this->schreiben($a)));
        $router->post($w . '/senden', $this->schreibend(fn (Request $a): Response => $this->senden($a)));
        $router->post($w . '/aktion', $this->schreibend(fn (Request $a): Response => $this->aktion($a)));
        $router->post($w . '/papierkorb-leeren', $this->schreibend(fn (Request $a): Response => $this->papierkorbLeeren()));

        $router->get($w . '/signaturen', $this->geschuetzt(fn (Request $a): Response => $this->signaturen()));
        $router->get($w . '/signaturen/neu', $this->geschuetzt(fn (Request $a): Response => $this->signaturForm(null)));
        $router->post($w . '/signaturen/neu', $this->schreibend(fn (Request $a): Response => $this->signaturSpeichern($a, null)));
        $router->get($w . '/signaturen/{id}', $this->geschuetzt(fn (Request $a, array $p): Response => $this->signaturForm((int) $p['id'])));
        $router->post($w . '/signaturen/{id}', $this->schreibend(fn (Request $a, array $p): Response => $this->signaturSpeichern($a, (int) $p['id'])));
        $router->post($w . '/signaturen/{id}/loeschen', $this->schreibend(fn (Request $a, array $p): Response => $this->signaturLoeschen((int) $p['id'])));
    }

    // --- Rahmen ----------------------------------------------------------------------

    private function geschuetzt(callable $ziel): callable
    {
        return function (Request $a, array $p = []) use ($ziel): Response {
            if ($this->k->admin() === null) {
                return Response::weiterleitung(AdminRouten::WURZEL . '/anmelden');
            }
            try {
                return $ziel($a, $p);
            } catch (MailFehler $f) {
                return $this->k->adminSeite('admin.mail-fehler', ['titel' => t('automatmail.postfach'), 'fehler' => $f->getMessage()], 502);
            }
        };
    }

    private function schreibend(callable $ziel): callable
    {
        return $this->geschuetzt(function (Request $a, array $p = []) use ($ziel): Response {
            if (!Formularschutz::gueltig($a)) {
                return $this->zurueck(self::WURZEL, t('automatmail.formular_abgelaufen'), 'fehler');
            }

            return $ziel($a, $p);
        });
    }

    private function zurueck(string $pfad, string $text, string $art = 'ok'): Response
    {
        Kontext::meldung($text, $art);

        return Response::weiterleitung($pfad, 303);
    }

    private function postfach(): ?Postfach
    {
        if ($this->postfach === null) {
            $konfig = MailKonfig::ausEnv();
            $this->postfach = $konfig === null ? null : new Postfach($konfig);
        }

        return $this->postfach;
    }

    private function ohneKonfig(): Response
    {
        return $this->k->adminSeite('admin.mail-einrichten', ['titel' => t('automatmail.postfach')]);
    }

    private static function ordnerLink(string $ordner, array $mehr = []): string
    {
        return self::WURZEL . '?' . http_build_query(['ordner' => $ordner] + $mehr);
    }

    // --- Postfach ----------------------------------------------------------------------

    private function liste(Request $a): Response
    {
        $postfach = $this->postfach();
        if ($postfach === null) {
            return $this->ohneKonfig();
        }
        $ordner = $postfach->gueltigerOrdner((string) $a->eingabe('ordner', 'INBOX'));
        $suche = trim(mb_substr((string) $a->eingabe('suche', ''), 0, 100));
        $liste = $postfach->liste($ordner, max(1, (int) $a->ganzzahl('seite', 1)), $suche);
        $alleOrdner = $postfach->ordner();
        $aktuell = null;
        foreach ($alleOrdner as $o) {
            if ($o['name'] === $ordner) {
                $aktuell = $o;
            }
        }

        return $this->k->adminSeite('admin.mail', [
            'titel' => t('automatmail.postfach'),
            'ordnerListe' => $alleOrdner,
            'ordner' => $ordner,
            'aktuell' => $aktuell,
            'suche' => $suche,
            'liste' => $liste,
            'absender' => MailKonfig::ausEnv()?->absender ?? '',
        ]);
    }

    private function lesen(Request $a, int $uid): Response
    {
        $postfach = $this->postfach();
        if ($postfach === null) {
            return $this->ohneKonfig();
        }
        $ordner = $postfach->gueltigerOrdner((string) $a->eingabe('ordner', 'INBOX'));
        $mail = $postfach->nachricht($ordner, $uid);
        if ($mail === null) {
            return Response::text(t('automatmail.nicht_gefunden'), 404);
        }
        $bilder = $a->eingabe('bilder') === '1';

        return $this->k->adminSeite('admin.mail-nachricht', [
            'titel' => $mail->betreff() !== '' ? $mail->betreff() : t('automatmail.ohne_betreff'),
            'mail' => $mail,
            'uid' => $uid,
            'ordner' => $ordner,
            'ordnerListe' => $postfach->ordner(false),
            'htmlDokument' => $mail->html !== '' ? self::htmlDokument($mail, $bilder) : null,
            'bilder' => $bilder,
            'hatFremdeBilder' => $mail->html !== '' && preg_match('/<img[^>]+src\s*=\s*["\']?\s*https?:/i', $mail->html) === 1,
        ]);
    }

    /**
     * Baut das Dokument fuer das iframe. Eingebettete Bilder (cid:) werden zu
     * data:-URIs, alles andere Externe blockt die CSP. Externe Bilder nur auf
     * ausdruecklichen Klick.
     */
    public static function htmlDokument(Mime $mail, bool $externeBilder = false): string
    {
        $html = $mail->html;
        foreach ($mail->anhaenge as $anhang) {
            if (($anhang['cid'] ?? '') === '' || !str_starts_with((string) $anhang['typ'], 'image/') || strlen($anhang['daten']) > 3_000_000) {
                continue;
            }
            $uri = 'data:' . $anhang['typ'] . ';base64,' . base64_encode($anhang['daten']);
            $html = str_ireplace('cid:' . $anhang['cid'], $uri, $html);
        }
        if (!$externeBilder) {
            // Zusaetzlich zur CSP: Der Vorab-Parser des Browsers kann Bilder
            // laden, bevor die CSP aus dem meta-Tag greift. Deshalb externe
            // Quellen schon hier unschaedlich machen.
            $html = (string) preg_replace('/(<[^>]*?\s)(src|srcset|background|poster)(\s*=\s*["\']?\s*(?:https?:|\/\/))/i', '$1data-ms-$2$3', $html);
            $html = (string) preg_replace('/url\(\s*(["\']?)\s*(?:https?:|\/\/)/i', 'url($1about:invalid#', $html);
            $html = (string) preg_replace('/<link\b[^>]*>/i', '', $html);
        }
        $bilder = $externeBilder ? 'data: https:' : 'data:';
        $csp = "default-src 'none'; style-src 'unsafe-inline'; img-src " . $bilder . "; font-src data:; form-action 'none'";

        return '<!DOCTYPE html><html><head><meta charset="utf-8">'
            . '<meta http-equiv="Content-Security-Policy" content="' . $csp . '">'
            . '<meta name="referrer" content="no-referrer"><base target="_blank">'
            . '<style>body{margin:0;padding:16px;font:15px/1.5 system-ui,sans-serif;color:#1d1d1f;background:#fff;word-wrap:break-word}img{max-width:100%;height:auto}</style>'
            . '</head><body>' . $html . '</body></html>';
    }

    private function anhang(Request $a, int $uid, int $nr): Response
    {
        $postfach = $this->postfach();
        if ($postfach === null) {
            return $this->ohneKonfig();
        }
        $ordner = $postfach->gueltigerOrdner((string) $a->eingabe('ordner', 'INBOX'));
        $mail = $postfach->nachricht($ordner, $uid, false);
        $anhang = $mail?->anhaenge[$nr] ?? null;
        if ($anhang === null) {
            return Response::text(t('automatmail.nicht_gefunden'), 404);
        }

        return Response::download($anhang['daten'], (string) $anhang['name']);
    }

    private function aktion(Request $a): Response
    {
        $postfach = $this->postfach();
        if ($postfach === null) {
            return $this->ohneKonfig();
        }
        $ordner = $postfach->gueltigerOrdner((string) $a->eingabe('ordner', 'INBOX'));
        $uids = array_values(array_filter(array_map('intval', (array) ($a->formular['uid'] ?? [])), static fn (int $u): bool => $u > 0));
        $zurueck = (string) $a->eingabe('zurueck', '');
        $ziel = str_starts_with($zurueck, self::WURZEL) && !str_contains($zurueck, '//') ? $zurueck : self::ordnerLink($ordner);
        if ($uids === []) {
            return $this->zurueck($ziel, t('automatmail.nichts_ausgewaehlt'), 'fehler');
        }

        $text = match ((string) $a->eingabe('aktion', '')) {
            'gelesen' => $this->tun(fn () => $postfach->gelesen($ordner, $uids, true), 'automatmail.ok_gelesen'),
            'ungelesen' => $this->tun(fn () => $postfach->gelesen($ordner, $uids, false), 'automatmail.ok_ungelesen'),
            'markieren' => $this->tun(fn () => $postfach->markieren($ordner, $uids, true), 'automatmail.ok_markiert'),
            'entmarkieren' => $this->tun(fn () => $postfach->markieren($ordner, $uids, false), 'automatmail.ok_entmarkiert'),
            'loeschen' => $this->tun(fn () => $postfach->loeschen($ordner, $uids), 'automatmail.ok_geloescht'),
            'spam' => $this->tun(fn () => $postfach->verschieben($ordner, $uids, (string) $postfach->ordnerFuer('spam')), 'automatmail.ok_verschoben'),
            'verschieben' => $this->tun(fn () => $postfach->verschieben($ordner, $uids, (string) $a->eingabe('ziel', 'INBOX')), 'automatmail.ok_verschoben'),
            default => null,
        };
        if ($text === null) {
            return $this->zurueck($ziel, t('automatmail.unbekannte_aktion'), 'fehler');
        }
        // Nach Loeschen oder Verschieben aus der Leseansicht zurueck zur Liste.
        if (in_array($a->eingabe('aktion'), ['loeschen', 'spam', 'verschieben'], true) && str_contains($ziel, '/nachricht/')) {
            $ziel = self::ordnerLink($ordner);
        }

        return $this->zurueck($ziel, $text);
    }

    private function tun(callable $was, string $schluessel): string
    {
        $was();

        return t($schluessel);
    }

    private function papierkorbLeeren(): Response
    {
        $postfach = $this->postfach();
        if ($postfach === null) {
            return $this->ohneKonfig();
        }
        $anzahl = $postfach->papierkorbLeeren();

        return $this->zurueck(self::ordnerLink((string) ($postfach->ordnerFuer('papierkorb') ?? 'INBOX')), t('automatmail.ok_papierkorb', ['anzahl' => (string) $anzahl]));
    }

    // --- Schreiben ---------------------------------------------------------------------

    private function schreiben(Request $a, ?array $eingabe = null, ?string $fehler = null): Response
    {
        $postfach = $this->postfach();
        if ($postfach === null) {
            return $this->ohneKonfig();
        }
        $signaturen = new Signaturen($this->k->db());
        $art = (string) ($eingabe['art'] ?? $a->eingabe('art', ''));
        $art = in_array($art, ['antworten', 'allen', 'weiter'], true) ? $art : '';
        $bezugOrdner = (string) ($eingabe['bezug_ordner'] ?? $a->eingabe('ordner', 'INBOX'));
        $bezugUid = (int) ($eingabe['bezug_uid'] ?? $a->ganzzahl('uid', 0));

        $w = $eingabe ?? [
            'an' => mb_substr((string) $a->eingabe('an', ''), 0, 300),
            'cc' => '', 'bcc' => '',
            'betreff' => mb_substr((string) $a->eingabe('betreff', ''), 0, 200),
            'text' => mb_substr((string) $a->eingabe('text', ''), 0, 5000),
            'signatur_id' => (string) ($signaturen->standard()['id'] ?? ''),
            'zitat' => '1',
        ];
        $original = null;
        if ($art !== '' && $bezugUid > 0) {
            $bezugOrdner = $postfach->gueltigerOrdner($bezugOrdner);
            $original = $postfach->nachricht($bezugOrdner, $bezugUid, false);
            if ($original !== null && $eingabe === null) {
                $w = $this->vorbelegen($w, $art, $original);
            }
        }

        return $this->k->adminSeite('admin.mail-schreiben', [
            'titel' => t('automatmail.neue_mail'),
            'w' => $w,
            'art' => $original === null ? '' : $art,
            'bezugOrdner' => $bezugOrdner,
            'bezugUid' => $original === null ? 0 : $bezugUid,
            'zitat' => $original === null ? '' : self::zitat($original, $art),
            'weiterAnhaenge' => $original !== null && $art === 'weiter' ? $original->anhaenge : [],
            'signaturen' => $signaturen->alle(),
            'absender' => MailKonfig::ausEnv()?->absender ?? '',
            'fehler' => $fehler,
        ], $fehler === null ? 200 : 422);
    }

    /** @param array<string,string> $w @return array<string,string> */
    private function vorbelegen(array $w, string $art, Mime $original): array
    {
        $eigene = strtolower(MailKonfig::ausEnv()?->absender ?? '');
        $betreff = $original->betreff();
        if ($art === 'weiter') {
            $w['betreff'] = preg_match('/^(wg|fwd?):/i', $betreff) ? $betreff : 'Fwd: ' . $betreff;

            return $w;
        }
        $w['betreff'] = preg_match('/^(re|aw):/i', $betreff) ? $betreff : 'Re: ' . $betreff;
        $antwortAn = $original->adressen('reply-to') ?: $original->adressen('from');
        $w['an'] = implode(', ', array_column($antwortAn, 'email'));
        if ($art === 'allen') {
            $cc = [];
            foreach (array_merge($original->adressen('to'), $original->adressen('cc')) as $adr) {
                $email = strtolower($adr['email']);
                if ($email !== $eigene && !in_array($email, array_map('strtolower', array_column($antwortAn, 'email')), true)) {
                    $cc[$email] = $adr['email'];
                }
            }
            $w['cc'] = implode(', ', $cc);
        }

        return $w;
    }

    /** Zitierter Text unter der Antwort bzw. Kopf der weitergeleiteten Mail. */
    private static function zitat(Mime $original, string $art): string
    {
        $text = $original->text !== '' ? $original->text : Mime::htmlZuText($original->html);
        $text = trim(str_replace("\r\n", "\n", $text));
        $von = $original->adressen('from')[0] ?? ['name' => '', 'email' => ''];
        $wer = trim($von['name'] . ' <' . $von['email'] . '>');
        $wann = $original->zeit() === null ? '' : Zeit::anzeigen(gmdate('Y-m-d H:i:s', $original->zeit()));

        if ($art === 'weiter') {
            return t('automatmail.weitergeleitet_kopf') . "\n"
                . t('automatmail.feld_von') . ': ' . $wer . "\n"
                . t('automatmail.feld_datum') . ': ' . $wann . "\n"
                . t('automatmail.feld_betreff') . ': ' . $original->betreff() . "\n"
                . t('automatmail.feld_an') . ': ' . $original->wert('to') . "\n\n" . $text;
        }
        $zeilen = array_map(static fn (string $z): string => '>' . ($z === '' || $z[0] === '>' ? '' : ' ') . $z, explode("\n", mb_substr($text, 0, 20000)));

        return t('automatmail.zitat_kopf', ['wann' => $wann, 'wer' => $wer]) . "\n" . implode("\n", $zeilen);
    }

    private function senden(Request $a): Response
    {
        $konfig = MailKonfig::ausEnv();
        $postfach = $this->postfach();
        if ($konfig === null || $postfach === null) {
            return $this->ohneKonfig();
        }
        $f = $a->formular;
        $w = [
            'an' => mb_substr((string) ($f['an'] ?? ''), 0, 2000),
            'cc' => mb_substr((string) ($f['cc'] ?? ''), 0, 2000),
            'bcc' => mb_substr((string) ($f['bcc'] ?? ''), 0, 2000),
            'betreff' => mb_substr(trim((string) ($f['betreff'] ?? '')), 0, 200),
            'text' => mb_substr((string) ($f['text'] ?? ''), 0, 200000),
            'signatur_id' => (string) ($f['signatur_id'] ?? ''),
            'zitat' => ($f['zitat'] ?? '') === '1' ? '1' : '0',
            'art' => (string) ($f['art'] ?? ''),
            'bezug_ordner' => (string) ($f['bezug_ordner'] ?? 'INBOX'),
            'bezug_uid' => (string) (int) ($f['bezug_uid'] ?? 0),
        ];

        try {
            $anhaenge = self::hochgeladeneAnhaenge();
            $bezug = [];
            $zitat = '';
            $original = null;
            $bezugOrdner = $postfach->gueltigerOrdner($w['bezug_ordner']);
            if (in_array($w['art'], ['antworten', 'allen', 'weiter'], true) && (int) $w['bezug_uid'] > 0) {
                $original = $postfach->nachricht($bezugOrdner, (int) $w['bezug_uid'], false);
            }
            if ($original !== null) {
                $mid = trim($original->wert('message-id'));
                if ($w['art'] !== 'weiter' && $mid !== '') {
                    $bezug = ['in_reply_to' => $mid, 'references' => trim($original->wert('references') . ' ' . $mid)];
                }
                if ($w['zitat'] === '1' || $w['art'] === 'weiter') {
                    $zitat = self::zitat($original, $w['art']);
                }
                if ($w['art'] === 'weiter') {
                    $behalten = array_map('intval', (array) ($f['weiter_anhang'] ?? []));
                    foreach ($original->anhaenge as $i => $anh) {
                        if (in_array($i, $behalten, true)) {
                            $anhaenge[] = ['name' => (string) $anh['name'], 'typ' => (string) $anh['typ'], 'daten' => $anh['daten']];
                        }
                    }
                }
            }
            $signatur = $w['signatur_id'] === '' ? null : (new Signaturen($this->k->db()))->finden((int) $w['signatur_id']);
            $text = Signaturen::zusammensetzen($w['text'], $signatur['text'] ?? null, $zitat);
            if ($w['betreff'] === '') {
                throw new MailFehler(t('automatmail.betreff_fehlt'));
            }

            $roh = (new Versand($konfig))->senden(
                Versand::adressliste($w['an']),
                Versand::adressliste($w['cc']),
                Versand::adressliste($w['bcc']),
                $w['betreff'],
                $text,
                $anhaenge,
                $bezug
            );
        } catch (MailFehler | AutomatFehler $fehler) {
            return $this->schreiben($a, $w, $fehler->getMessage());
        }

        // Ab hier ist die Mail raus. Ablegen und Markieren duerfen scheitern,
        // ohne dass es nach einem Fehlschlag beim Senden aussieht.
        $hinweis = t('automatmail.ok_gesendet');
        try {
            $postfach->gesendetAblegen($roh);
            if ($original !== null && $w['art'] !== 'weiter') {
                $postfach->beantwortet($bezugOrdner, (int) $w['bezug_uid']);
            }
        } catch (MailFehler) {
            $hinweis = t('automatmail.ok_gesendet_nicht_abgelegt');
        }

        return $this->zurueck(self::WURZEL, $hinweis);
    }

    /** @return list<array{name:string,typ:string,daten:string}> */
    private static function hochgeladeneAnhaenge(): array
    {
        $roh = $_FILES['anhaenge'] ?? null;
        if (!is_array($roh) || !is_array($roh['name'] ?? null)) {
            return [];
        }
        $liste = [];
        foreach (array_keys($roh['name']) as $i) {
            $fehler = (int) ($roh['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($fehler === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($fehler !== UPLOAD_ERR_OK || !is_uploaded_file((string) $roh['tmp_name'][$i])) {
                throw new MailFehler(t('automatmail.anhang_fehler', ['name' => (string) $roh['name'][$i]]));
            }
            $typ = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $roh['tmp_name'][$i]) ?: 'application/octet-stream';
            $liste[] = [
                'name' => mb_substr(basename((string) $roh['name'][$i]), 0, 150),
                'typ' => $typ,
                'daten' => (string) file_get_contents((string) $roh['tmp_name'][$i]),
            ];
        }

        return $liste;
    }

    // --- Signaturen ----------------------------------------------------------------------

    private function signaturen(): Response
    {
        return $this->k->adminSeite('admin.mail-signaturen', [
            'titel' => t('automatmail.signaturen'),
            'liste' => (new Signaturen($this->k->db()))->alle(),
        ]);
    }

    private function signaturForm(?int $id, ?array $eingabe = null, ?string $fehler = null): Response
    {
        $signatur = $id === null ? null : (new Signaturen($this->k->db()))->finden($id);
        if ($id !== null && $signatur === null) {
            return Response::text(t('automatmail.nicht_gefunden'), 404);
        }

        return $this->k->adminSeite('admin.mail-signatur', [
            'titel' => t('automatmail.signaturen'),
            'signatur' => $signatur,
            'w' => $eingabe ?? $signatur ?? ['name' => '', 'text' => '', 'ist_standard' => 0],
            'fehler' => $fehler,
        ], $fehler === null ? 200 : 422);
    }

    private function signaturSpeichern(Request $a, ?int $id): Response
    {
        $w = [
            'name' => trim((string) $a->eingabe('name', '')),
            'text' => (string) ($a->formular['text'] ?? ''),
            'ist_standard' => $a->eingabe('ist_standard') === '1' ? 1 : 0,
        ];
        try {
            (new Signaturen($this->k->db()))->speichern($id, $w['name'], $w['text'], $w['ist_standard'] === 1);
        } catch (MailFehler | AutomatFehler $f) {
            return $this->signaturForm($id, $w, $f->getMessage());
        }

        return $this->zurueck(self::WURZEL . '/signaturen', t('automatmail.ok_signatur'));
    }

    private function signaturLoeschen(int $id): Response
    {
        (new Signaturen($this->k->db()))->loeschen($id);

        return $this->zurueck(self::WURZEL . '/signaturen', t('automatmail.ok_signatur_weg'));
    }
}
