<?php

declare(strict_types=1);

use MeinSlip\Core\Database;
use MeinSlip\Core\Ddl;

/**
 * Impressum und Datenschutzerklaerung vorbelegen. Betreiberin ist die
 * Chic & Chill GmbH; die Angaben stammen aus ihrem Impressum.
 *
 * Ueberschreibt nichts: Steht im Adminbereich schon ein Text, bleibt er.
 */
return new class {
    public function bezeichnung(): string
    {
        return 'Automat: Rechtstexte vorbelegen';
    }

    public function hoch(Database $db, Ddl $d): void
    {
        foreach (['impressum' => self::IMPRESSUM, 'datenschutz' => self::DATENSCHUTZ] as $schluessel => $text) {
            $bisher = $db->wert('SELECT wert FROM automat_einstellungen WHERE schluessel = ?', [$schluessel]);
            if ($bisher === null) {
                $db->einfuegen('automat_einstellungen', ['schluessel' => $schluessel, 'wert' => $text]);
            } elseif (trim((string) $bisher) === '') {
                $db->ausfuehren('UPDATE automat_einstellungen SET wert = ? WHERE schluessel = ?', [$text, $schluessel]);
            }
        }
    }

    private const IMPRESSUM = <<<'TXT'
Angaben gemäß § 5 DDG

Chic & Chill GmbH
Leipziger Straße 90
04552 Borna
Deutschland

Vertreten durch die Geschäftsführer
Robby Klier, Linda Enzmann

Sitz der Gesellschaft: Borna
Registergericht: Amtsgericht Leipzig
Handelsregisternummer: HRB 45544
USt-IdNr.: DE462251567

Kontakt
Telefon: 03433 859 94 60
E-Mail: hello@meinslip.de

Verantwortlich für den Inhalt gemäß § 18 Abs. 2 MStV
Robby Klier
Leipziger Straße 90
04552 Borna

MeinSlip ist ein Angebot der Chic & Chill GmbH. Die Stücke werden über Verkaufsautomaten verkauft. Vertragspartnerin beim Kauf am Automaten ist die Chic & Chill GmbH.

Haftung für Inhalte
Wir haben die Informationen dieser Website sorgfältig geprüft. Für die Vollständigkeit, Richtigkeit und Aktualität können wir trotzdem keine Gewähr übernehmen. Die persönlichen Nachrichten hinter den QR-Codes stammen von den jeweiligen Anbieterinnen. Wir prüfen sie, bevor ein Stück in den Automaten kommt.

Haftung für Links
Für Inhalte externer Seiten, auf die wir verlinken (zum Beispiel Kartendienste), sind deren Betreiber verantwortlich. Zum Zeitpunkt der Verlinkung waren keine rechtswidrigen Inhalte erkennbar.

Urheberrecht
Texte, Bilder, Videos und Sprachnachrichten auf dieser Website sind urheberrechtlich geschützt. Jede Vervielfältigung oder Weitergabe, insbesondere der Inhalte hinter den QR-Codes, braucht unsere vorherige schriftliche Zustimmung.
TXT;

    private const DATENSCHUTZ = <<<'TXT'
Datenschutzerklärung

Hier steht, welche Daten wir auf meinslip.de verarbeiten, wofür und wie lange. Wir erheben nur, was für den Betrieb nötig ist. Es gibt keine Werbe- oder Analyse-Cookies, kein Tracking und keine eingebundenen Dienste von Drittanbietern. Die Schrift liefern wir selbst aus.

1. Verantwortliche
Chic & Chill GmbH, vertreten durch die Geschäftsführer Robby Klier und Linda Enzmann, Leipziger Straße 90, 04552 Borna, E-Mail: hello@meinslip.de. Weitere Angaben findest du im Impressum.

2. Hosting und Server-Protokolle
Die Website liegt bei der ALL-INKL.COM – Neue Medien Münnich, Hauptstraße 68, 02742 Friedersdorf, auf Servern in Deutschland. Mit ihr besteht ein Vertrag zur Auftragsverarbeitung. Beim Aufruf einer Seite verarbeitet der Server technisch notwendige Daten: IP-Adresse, Datum und Uhrzeit, aufgerufene Adresse, übertragene Datenmenge, Statuscode sowie Browser und Betriebssystem. Das dient dem sicheren und stabilen Betrieb (Art. 6 Abs. 1 lit. f DSGVO). Die Protokolle löscht der Hoster nach seinen Fristen.

3. Cookies
Wir setzen nur Cookies, die für die Funktion nötig sind (§ 25 Abs. 2 Nr. 2 TDDDG, Art. 6 Abs. 1 lit. f DSGVO):
- ms_formular: Schutz von Formularen gegen Missbrauch, bis zum Schließen des Browsers
- ms_konto: Anmeldung im Käuferkonto, höchstens 90 Tage
- ms_anbieterin: Anmeldung im Bereich für Anbieterinnen, höchstens 30 Tage
- ms_admin und ms_vorschau: nur für unser Team (Verwaltung und Vorschau)
- ms_meldung: kurze Rückmeldung nach dem Speichern, 60 Sekunden

4. Käuferkonto und QR-Code
Den Inhalt hinter einem QR-Code siehst du nur mit einem Konto. Dafür speichern wir deine E-Mail-Adresse, dein Passwort als Hash (nicht im Klartext), den Zeitpunkt deiner Bestätigung, dass du mindestens 18 Jahre alt bist, und den Zeitpunkt der letzten Anmeldung. Löst du einen Code ein, verknüpfen wir das Stück mit deinem Konto, damit du die Nachricht später wieder öffnen kannst. Wir protokollieren außerdem ohne Personenbezug, wann eine QR-Seite aufgerufen oder eine Nachricht geöffnet wurde. Rechtsgrundlage ist die Erfüllung des Vertrags (Art. 6 Abs. 1 lit. b DSGVO). Die Daten bleiben gespeichert, bis du die Löschung deines Kontos verlangst. Schreib dafür an hello@meinslip.de.

Bezahlt wird am Automaten. Online erheben wir keine Zahlungsdaten.

5. Anfragen nach dem Öffnen einer Nachricht
Tippst du auf „Mehr von …“ oder fragst eine persönliche Antwort an, speichern wir die Anfrage mit dem Stück, deinem Text, deinem Konto und, falls angegeben, deinen Kontaktdaten. Wir nutzen das nur, um dir zu antworten (Art. 6 Abs. 1 lit. b DSGVO). Deine E-Mail-Adresse geben wir nicht an die Anbieterin weiter. Erledigte Anfragen löschen wir, sobald wir sie nicht mehr brauchen.

6. Bewerbung als Anbieterin
Über das Formular „Anbieterin werden“ speichern wir Pseudonym, Kontaktweg, Stadt und deine Nachricht, um mit dir Kontakt aufzunehmen (Art. 6 Abs. 1 lit. b DSGVO). Kommt keine Zusammenarbeit zustande, löschen wir die Angaben.

7. Anbieterinnen
Von Anbieterinnen speichern wir Pseudonym, Vorstellungstext, Kontaktdaten, die Login-E-Mail, das Passwort als Hash und ihre Stücke mit Nachrichten, Fotos, Videos und Sprachnachrichten. Die Volljährigkeit prüfen wir persönlich anhand eines Ausweises. Wir speichern nur das Ergebnis mit Datum, keine Kopie des Ausweises. Fotos rechnen wir beim Hochladen neu und entfernen dabei Standort- und Kameradaten. Rechtsgrundlage ist der Vertrag mit der Anbieterin (Art. 6 Abs. 1 lit. b DSGVO) sowie unsere rechtliche Pflicht zur Altersprüfung (Art. 6 Abs. 1 lit. c DSGVO). Endet die Zusammenarbeit, löschen wir die Daten, soweit keine Aufbewahrungspflichten bestehen.

8. Schutz vor Angriffen auf Anmeldungen
Bei fehlgeschlagenen Anmeldungen speichern wir kurzzeitig einen Hashwert der IP-Adresse, um Passwort-Rateversuche zu bremsen (Art. 6 Abs. 1 lit. f DSGVO). Nach einer erfolgreichen Anmeldung oder nach kurzer Zeit wird er gelöscht.

9. E-Mail-Kontakt
Schreibst du uns, verarbeiten wir deine Nachricht und Adresse, um zu antworten (Art. 6 Abs. 1 lit. b oder f DSGVO).

10. Empfänger
Eine Weitergabe an Dritte findet nicht statt, außer an unseren Hoster (siehe 2) oder wenn wir gesetzlich dazu verpflichtet sind.

11. Deine Rechte
Du hast das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch gegen Verarbeitungen auf Grundlage von Art. 6 Abs. 1 lit. f DSGVO. Eine Einwilligung kannst du jederzeit für die Zukunft widerrufen. Schreib dazu an hello@meinslip.de.
Du kannst dich außerdem bei einer Datenschutz-Aufsichtsbehörde beschweren, zum Beispiel bei der Sächsischen Datenschutz- und Transparenzbeauftragten, Devrientstraße 5, 01067 Dresden.

12. Datensicherheit
Die Verbindung zu meinslip.de ist per HTTPS verschlüsselt. Fotos, Videos und Sprachnachrichten liegen außerhalb des öffentlichen Webverzeichnisses und sind nur nach Anmeldung abrufbar.

Stand: Dezember 2026
TXT;
};
