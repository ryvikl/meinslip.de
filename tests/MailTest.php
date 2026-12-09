<?php

declare(strict_types=1);

namespace MeinSlip\Tests;

use MeinSlip\Domain\Automat\AutomatFehler;
use MeinSlip\Domain\Automat\Mail\Imap;
use MeinSlip\Domain\Automat\Mail\MailKonfig;
use MeinSlip\Domain\Automat\Mail\Mime;
use MeinSlip\Domain\Automat\Mail\Signaturen;
use MeinSlip\Domain\Automat\Mail\Versand;
use MeinSlip\Http\Automat\MailRouten;

/**
 * Postfach ohne Mailserver: Zerlegen, Bauen, Signaturen, HTML-Schutz.
 * Das Zusammenspiel mit IMAP und SMTP ist gegen einen lokalen Dovecot
 * geprueft, nicht hier.
 */
final class MailTest extends Testfall
{
    private function versand(): Versand
    {
        return new Versand(new MailKonfig('mail.example.invalid', 'u', 'p', 'hello@meinslip.de', 'MeinSlip'));
    }

    public function testLatin1MultipartMitKodiertemKopf(): void
    {
        $roh = "From: =?ISO-8859-1?Q?J=FCrgen_M=FCller?= <juergen@example.invalid>\r\n"
            . "Subject: =?ISO-8859-1?Q?Anfrage_f=FCr?= =?ISO-8859-1?Q?_Automat?=\r\n"
            . "Content-Type: multipart/alternative; boundary=\"XX\"\r\n\r\n"
            . "--XX\r\nContent-Type: text/plain; charset=ISO-8859-1\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\nGr=FC=DFe =80\r\n"
            . "--XX\r\nContent-Type: text/html; charset=ISO-8859-1\r\n\r\n<p>Gr\xFC\xDFe</p>\r\n--XX--\r\n";
        $m = Mime::lesen($roh);

        self::assertSame('Anfrage für Automat', $m->betreff());
        self::assertSame([['name' => 'Jürgen Müller', 'email' => 'juergen@example.invalid']], $m->adressen('from'));
        self::assertSame('Grüße €', trim($m->text));
        self::assertTrue(str_contains($m->html, 'Grüße'));
        self::assertSame([], $m->anhaenge);
    }

    public function testBauenUndWiederLesen(): void
    {
        $roh = $this->versand()->bauen(
            ['kunde@example.invalid'],
            ['zweite@example.invalid'],
            'Grüße – Test',
            "Hallo!\n.\nZeile mit Umlaut: äöü",
            [['name' => 'Rechnung März.pdf', 'typ' => 'application/pdf', 'daten' => '%PDF-1.4']],
            ['in_reply_to' => '<abc@x>', 'references' => '<abc@x>']
        );

        self::assertTrue(str_contains($roh, "In-Reply-To: <abc@x>\r\n"));
        self::assertTrue(str_contains($roh, "From: \"MeinSlip\" <hello@meinslip.de>\r\n"));
        self::assertTrue(str_contains($roh, "filename*=UTF-8''Rechnung%20M%C3%A4rz.pdf"));
        self::assertFalse(str_contains($roh, 'Bcc'));

        $m = Mime::lesen($roh);
        self::assertSame('Grüße – Test', $m->betreff());
        self::assertSame("Hallo!\n.\nZeile mit Umlaut: äöü", trim(str_replace("\r\n", "\n", $m->text)));
        self::assertSame('Rechnung März.pdf', $m->anhaenge[0]['name']);
        self::assertSame('%PDF-1.4', $m->anhaenge[0]['daten']);
        self::assertSame('zweite@example.invalid', $m->adressen('cc')[0]['email']);
    }

    public function testKopfzeilenInjektionWirdEntschaerft(): void
    {
        $roh = $this->versand()->bauen(['a@example.invalid'], [], "Hallo\r\nBcc: opfer@example.invalid", 'x');
        $kopf = substr($roh, 0, (int) strpos($roh, "\r\n\r\n"));

        self::assertFalse(str_contains($kopf, "\r\nBcc:"));
    }

    public function testAdressliste(): void
    {
        self::assertSame(
            ['a@example.invalid', 'b@example.invalid'],
            Versand::adressliste('Anna <a@example.invalid>; b@example.invalid, ')
        );
    }

    public function testImapZerlegen(): void
    {
        // Literale ersetzt antwortLesen() vorab durch \x00n\x00.
        $teile = Imap::zerlegen("* 3 FETCH (UID 7 FLAGS (\\Seen \\Flagged) BODY[HEADER.FIELDS (FROM)] \x000\x00 NIL \"a \\\"b\\\"\")", ['From:']);
        self::assertSame('*', $teile[0]);
        self::assertSame('FETCH', $teile[2]);
        $daten = $teile[3];
        self::assertSame('7', $daten[1]);
        self::assertSame(['\\Seen', '\\Flagged'], $daten[3]);
        self::assertSame('BODY[HEADER.FIELDS (FROM)]', $daten[4]);
        self::assertSame('From:', $daten[5]);
        self::assertNull($daten[6]);
        self::assertSame('a "b"', $daten[7]);
        self::assertSame('Entwürfe', Imap::utf7Dekodieren('Entw&APw-rfe'));
    }

    public function testSignaturen(): void
    {
        $s = new Signaturen($this->db);
        $standard = $s->standard();
        self::assertNotNull($standard);
        self::assertSame('MeinSlip', $standard['name']);

        $neu = $s->speichern(null, 'Kurz', "LG\r\nLinda", true);
        self::assertSame($neu, (int) $s->standard()['id']);
        self::assertSame(1, count(array_filter($s->alle(), static fn (array $x): bool => (int) $x['ist_standard'] === 1)));
        self::assertSame("LG\nLinda", $s->finden($neu)['text']);

        self::assertSame("Text\n\n-- \nLG\nLinda\n\n> Zitat\n", Signaturen::zusammensetzen("Text\r\n", "LG\nLinda", '> Zitat'));
        self::assertSame("Text\n", Signaturen::zusammensetzen('Text', null));

        $this->expectException(AutomatFehler::class);
        $s->speichern(null, '', 'x', false);
    }

    public function testHtmlDokumentBlocktExternesUndBettetCidEin(): void
    {
        $m = new Mime();
        $m->html = '<img src="cid:bild@x"><img src="https://tracker.example/p.gif"><div style="background:url(\'https://t.example/a.png\')"></div><link rel="stylesheet" href="https://t.example/s.css"><script>alert(1)</script>';
        $m->anhaenge = [['name' => 'b.png', 'typ' => 'image/png', 'daten' => 'PNG', 'cid' => 'bild@x', 'inline' => true]];

        $doc = MailRouten::htmlDokument($m);
        self::assertTrue(str_contains($doc, 'src="data:image/png;base64,UE5H"'));
        self::assertFalse(str_contains($doc, '<img src="https://tracker'));
        self::assertFalse(str_contains($doc, "url('https:"));
        self::assertFalse(str_contains($doc, '<link'));
        self::assertTrue(str_contains($doc, "default-src 'none'"));
        self::assertTrue(str_contains($doc, 'img-src data:;'));

        self::assertTrue(str_contains(MailRouten::htmlDokument($m, true), '<img src="https://tracker'));
    }
}
