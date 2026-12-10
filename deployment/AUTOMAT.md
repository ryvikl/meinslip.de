# MeinSlip Automat: Einrichtung und Start

Die Website zum Verkaufsautomaten läuft auf der vorhandenen Technik: PHP 8.2+, MySQL, All-Inkl-Webhosting, Deployment per GitHub Actions (siehe [`README.md`](README.md) in diesem Ordner). Kein Composer, kein Node auf dem Server.

## Adressen

| Was | Adresse |
| :--- | :--- |
| Startseite | `https://meinslip.de/` |
| Automat finden | `https://meinslip.de/automat` |
| Landingpage für Anbieterinnen | `https://meinslip.de/anbieterin-werden` |
| Alle Shops | `https://meinslip.de/shops` |
| Shop einer Anbieterin | `https://meinslip.de/shop/<name>` |
| Käuferkonto / Meine Stücke | `https://meinslip.de/konto` |
| Nachrichten (Käufer) | `https://meinslip.de/konto/nachrichten` |
| QR-Code eines Stücks | `https://meinslip.de/s/<code>` |
| Bereich für Anbieterinnen | `https://meinslip.de/mein-bereich` |
| **Adminbereich** | `https://meinslip.de/admin` |
| Vorschau-Link | steht im Adminbereich auf der Übersicht |
| Betriebsprüfung | `https://meinslip.de/zustand` |

Ein Konto für alles: Zu jedem Shop gehört ein Käuferkonto mit derselben E-Mail. Wer verkauft, folgt, kommentiert, schreibt und kauft mit derselben Anmeldung und tritt überall mit Name, Bild und Haken des Shops auf. Beide Postfächer liegen zusammen unter `/mein-bereich/nachrichten`.

## Erste Einrichtung auf dem Server

1. **Deployen.** Push auf `main` oder *Actions → Deployen → Run workflow*. Das Paket landet in `SSH_ZIEL`, z. B. `/www/htdocs/wXXXXXXX/meinslip`.
2. **Datenbank anlegen.** KAS → *Datenbanken* → neue MySQL-Datenbank. Sie ist dauerhaft und wird von All-Inkl gesichert.
3. **`.env` anlegen** (per SSH):
   ```bash
   cd /www/htdocs/wXXXXXXX/meinslip
   cp .env.BEISPIEL .env
   nano .env
   ```
   Pflicht: `APP_URL=https://meinslip.de`, `APP_UMGEBUNG=produktion`, `APP_DEBUG=false`, `APP_SCHLUESSEL` (mind. 32 Zeichen), `DB_NAME`, `DB_BENUTZER`, `DB_PASSWORT`.
   Schlüssel erzeugen: `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`
4. **Tabellen anlegen:** `php bin/migrate`
5. **Admin-Zugang anlegen:** `php bin/admin anlegen deine@adresse.de` (fragt das Passwort ab, mind. 12 Zeichen).
   Ohne SSH: `EINRICHTUNG_TOKEN` in der `.env` setzen, `https://meinslip.de/admin/erstes-konto?token=…` öffnen, danach den Token wieder leeren.
6. **Domain auf `public/` zeigen lassen.** KAS → *Domains* → meinslip.de → Zielverzeichnis `/meinslip/public`. Gleiches für `www.meinslip.de`.
7. **HTTPS.** KAS → *Domains* → meinslip.de → *SSL-Schutz* → Let's Encrypt aktivieren (auch für www). Die `.htaccess` leitet danach jeden http-Aufruf auf https um und setzt HSTS.
8. **Privaten Speicher prüfen.** `storage/audio/` (Sprachnachrichten) und `storage/automat-medien/` (Fotos, Videos) liegen außerhalb von `public/`. Das Deployment legt beide an, rsync fasst sie nie an. `https://meinslip.de/zustand` muss `"audiospeicher":"ok"` und `"medienspeicher":"ok"` melden.

Upload-Größen: Sprachnachricht bis 25 MB, Foto bis 8 MB, Video bis 200 MB. Damit Videos durchgehen, im KAS unter *PHP-Einstellungen* `upload_max_filesize` und `post_max_size` auf mindestens 256M stellen, `max_execution_time` auf 300.

## Vorschau

Zwei Wege, beide ohne dass Besucher etwas sehen:

- **Angemeldet im Adminbereich** siehst du die echte Website samt Testdaten, auch solange die Domain „Bald verfügbar“ zeigt. Oben steht dann ein Band „Vorschau“.
- **Vorschau-Link** (Übersicht im Admin): `https://meinslip.de/vorschau/<token>`. Damit siehst du die Seite auf dem Handy ohne Anmeldung. Der Token ergibt sich aus `APP_SCHLUESSEL`; wer den Schlüssel ändert, macht alte Links ungültig.

Lokal ausprobieren, ganz ohne Server:

```bash
cp .env.example .env     # dann: APP_UMGEBUNG=entwicklung, DB_TREIBER=sqlite, DB_PFAD=storage/vorschau.sqlite,
                         #       APP_URL=http://localhost:8080, APP_SCHLUESSEL=<32+ Zeichen>
php bin/migrate
php bin/admin anlegen ich@example.com
php bin/testdaten anlegen
php -S 127.0.0.1:8080 -t public bin/entwicklungsrouter.php
```

Eine dauerhafte Vorschau auf dem Hosting geht als Subdomain `vorschau.meinslip.de` mit eigenem Verzeichnis, eigener Datenbank und `APP_UMGEBUNG=vorschau`. Dort darf `php bin/testdaten anlegen` laufen.

## Testdaten

Testprofile und Testnachrichten tragen in der Datenbank `ist_test = 1`.

- Öffentliche Besucher sehen sie nie. Ein Test-QR-Code verhält sich für sie wie ein unbekannter Code (404).
- In `APP_UMGEBUNG=produktion` verweigert `bin/testdaten anlegen` die Arbeit, und im Admin fehlt der Knopf dafür.
- Vor dem Start trotzdem löschen: Admin → Übersicht → „Testeinträge löschen“ oder `php bin/testdaten loeschen`.

## Täglicher Ablauf

0. **Standorte anlegen** unter *Standorte*: ein Eintrag je Automat mit Adresse, Öffnungszeiten und Kartenlink. Aktive Standorte stehen auf der Startseite und unter „Automat finden“, sortiert nach dem Feld „Reihenfolge“. Ein Standort mit Stücken lässt sich nicht löschen, nur deaktivieren.
1. **Anbieterin anlegen.** Pseudonym, kurze Vorstellung, interner Kontakt. Volljährigkeit persönlich prüfen (Ausweis ansehen, nicht kopieren) und Status auf „Volljährigkeit geprüft“ setzen. Vorher lässt sich kein Stück in den Automaten stellen, und kein Code ist einlösbar.
2. **Stück anlegen.** Anbieterin, Automat (Standort), Preis (Vorgabe aus den Einstellungen), Text, Sprachnachricht, Fotos und/oder Video. Fotos werden neu kodiert, dabei fallen Standort- und Kameradaten weg. Bei Videos geht das nicht: Die Anbieterin soll die Ortung in der Kamera-App ausschalten. HEIC-Fotos vom iPhone werden abgelehnt (als JPEG exportieren). Artikelnummer wird vorgeschlagen (MS-0001 …). Jedes Stück bekommt automatisch einen zufälligen Code mit 22 Zeichen.
3. **Etikett drucken.** Einzeln über „Etikett drucken“ oder mehrere in der Stückliste markieren. 60 × 74 mm, beim Drucken 100 % wählen.
4. **In den Automaten** → Status „Im Automaten“.
5. Der Käufer scannt, registriert sich kostenlos (E-Mail, Passwort, 18+-Bestätigung) und tippt „Nachricht öffnen“. Dann ist der Code für sein Konto eingelöst und das Stück automatisch „Verkauft“. Du kannst es auch von Hand auf verkauft setzen.
6. Anfragen („Mehr von …“, „Persönliche Antwort“) erscheinen unter *Anfragen* und am Stück. Antworten laufen über dich; es gibt keinen Chat und keine Onlinezahlung.

### Zugang für Anbieterinnen

Auf der Seite der Anbieterin unter „Zugang zu ‚Mein Bereich‘“ ihre E-Mail eintragen und „Einladungslink erzeugen“. Den Link schickst du ihr selbst, per Messenger oder E-Mail. Er gilt 7 Tage und funktioniert einmal. Darüber setzt sie ihr Passwort (mindestens 10 Zeichen). Danach meldet sie sich unter `/mein-bereich/anmelden` an.

Im Bereich kann sie:

- Vorstellung und Kontakt pflegen. Das Pseudonym ändert nur der Admin.
- Ihre Stücke mit Status und Standort sehen, auch ob die Nachricht geöffnet wurde.
- Bei Stücken im Status *Entwurf* Text, Sprachnachricht, Fotos und Video bearbeiten.

Sobald du ein Stück auf „Im Automaten“ setzt, ist der Inhalt für sie gesperrt. Er bleibt dann so, wie du ihn geprüft hast. „Zugang sperren“ meldet sie sofort ab und löscht ihr Passwort. Ein neuer Einladungslink gibt den Zugang wieder frei. Abgelehnte Anbieterinnen bekommen keinen Zugang.

Geht ein Etikett verloren, bevor der Code eingelöst wurde: „Neuen Code erzeugen“ und neu drucken. Das alte Etikett ist danach wertlos.

### So schützt der QR-Ablauf

- Seitenaufrufe, Linkvorschauen (WhatsApp, Telegram) und Sicherheitsscanner verbrauchen den Code nicht. Eingelöst wird nur per Tipp auf „Nachricht öffnen“ (POST mit Formular-Token).
- Inhalte sieht nur, wer registriert und angemeldet ist. Ohne Konto zeigt der QR-Link nur „Eine Nachricht von … zu deinem Stück“ und die Registrierung.
- Der Code wird an genau ein Konto gebunden. Mit diesem Konto ist die Nachricht auf jedem Gerät wieder abrufbar („Meine Stücke“). Alle anderen sehen „bereits eingelöst“.
- Audio, Fotos und Videos liegen mit Zufallsnamen außerhalb von `public/` und werden nur an das berechtigte Konto (oder an dich im Admin) ausgeliefert. Kein direkter Link, kein Cache.
- Passwort vergessen gibt es noch nicht, weil kein E-Mail-Versand eingerichtet ist. Bis dahin: Käufer melden sich bei dir, du hilfst von Hand.
- Das Protokoll je Stück speichert nur Zeitpunkt und Art des Aufrufs, keine IP-Adressen.

## Postfach

Unter *Admin → Postfach* liest und schreibst du die Mails von hello@meinslip.de. Ordner, Gelesen-Status und Gesendet bleiben mit Thunderbird oder dem Handy synchron, weil alles direkt per IMAP auf dem All-Inkl-Server liegt.

Einrichten, einmalig in der `.env` auf dem Server:

```
MAIL_HOST=w021dc27.kasserver.com
MAIL_IMAP_PORT=993
MAIL_PORT=465
MAIL_BENUTZER=m084a619
MAIL_PASSWORT=…            # Passwort des Postfachs aus dem KAS
MAIL_ABSENDER=hello@meinslip.de
MAIL_ABSENDER_NAME=MeinSlip
```

- Antworten, Allen antworten, Weiterleiten (mit den Originalanhängen), eigene Anhänge bis 15 MB.
- Signaturen unter *Postfach → Signaturen*. Die Standardsignatur ist beim Schreiben vorausgewählt.
- HTML-Mails laufen abgeschottet: keine Skripte, keine externen Bilder. Tracking-Pixel melden dem Absender also nicht, dass du gelesen hast. „Bilder laden“ hebt das für eine Mail auf.
- Anhänge kommen immer als Download, nie als Vorschau im Browser.
- Gesendet wird nur Text, kein HTML. Kommt in jedem Postfach an und landet seltener im Spam.
- Einladungslinks für Anbieterinnen lassen sich direkt per Mail schicken (Knopf unter dem Link).

## Shops und Nachrichten

Jede geprüfte Anbieterin hat einen eigenen Shop unter `/shop/<name>`. Den Namen bildet die Seite aus dem Pseudonym, einmal vergeben bleibt er.

- Anbieterinnen legen Artikel unter *Mein Bereich → Mein Shop* an: Titel, Preis, Beschreibung, Versandhinweis, bis zu 8 Fotos. Den Preis bestimmt sie selbst (1 bis 1.000 €). Auf der Website steht kein Festpreis mehr.
- Status je Artikel: Entwurf, Zu haben, Reserviert, Verkauft. Öffentlich sind nur Artikel, die zu haben oder reserviert sind, und nur von Anbieterinnen mit geprüftem Alter.
- Gäste sehen Fotos unscharf. Scharf erst mit Käuferkonto. Standortdaten (EXIF) fliegen beim Hochladen raus.
- „Kaufen anfragen“ öffnet einen Chat zwischen Käufer und Anbieterin. **Es gibt keine Online-Zahlung.** Bezahlung und Versand klären beide direkt. So fließt kein Geld über MeinSlip.
- Keine E-Mail-Adresse wird weitergegeben. Käufer erscheinen als „Käufer #…“ oder mit selbst gewähltem Chatnamen.
- Anbieterinnen können eine Unterhaltung sperren. Pro Unterhaltung und Stunde gehen höchstens 40 Nachrichten raus.
- Admin → *Shop-Artikel* zeigt alle Artikel. „Offline nehmen“ setzt einen Artikel zurück auf Entwurf.
- Der Automatenpreis unter *Einstellungen* bleibt intern und erscheint nicht mehr auf der Website.

## DNS für meinslip.de

Ich konnte die aktuellen DNS-Einträge aus dieser Umgebung nicht abfragen (ausgehende DNS-Abfragen sind gesperrt). Das Hosting steht aber fest: All-Inkl. Daraus folgt:

**Fall A: Domain ist bei All-Inkl registriert bzw. nutzt die All-Inkl-Nameserver** (`ns5.kasserver.com`, `ns6.kasserver.com`). Dann musst du **keinen DNS-Eintrag von Hand setzen**. Schritt 6 oben (Zielverzeichnis) und Schritt 7 (Let's Encrypt) genügen. A/AAAA für `meinslip.de` und `www` setzt der KAS selbst. Bestehende MX-, SPF- und DKIM-Einträge bleiben unangetastet, solange du unter *DNS-Einstellungen* nichts löschst.

**Fall B: Domain liegt bei einem anderen Anbieter.** Dort nur diese Einträge setzen bzw. ändern:

| Name | Typ | Wert |
| :--- | :--- | :--- |
| `@` (meinslip.de) | A | IPv4 deines All-Inkl-Servers |
| `@` (meinslip.de) | AAAA | IPv6 deines All-Inkl-Servers (falls angezeigt) |
| `www` | CNAME | `meinslip.de.` |

Die Server-IP steht im KAS unter *Account → Account-Informationen* bzw. ergibt sich aus `w0XXXXXX.kasserver.com`. **Nicht anfassen:** alle `MX`-Einträge, `TXT` mit `v=spf1`, `_dmarc`, `*._domainkey` (DKIM) sowie `autodiscover`/`autoconfig`. Damit läuft E-Mail weiter wie bisher. Erst nach der Umstellung Let's Encrypt im KAS anfordern, sonst schlägt die Zertifikatsprüfung fehl.

Prüfen: `https://meinslip.de/zustand` zeigt `{"anwendung":"ok","datenbank":"ok",…}`, und `http://meinslip.de` leitet auf https um.

## Freischalten

Vorher erledigen:

- [ ] Admin → *Einstellungen*: Standort, ggf. Öffnungszeiten, **Impressum** und **Datenschutzerklärung** eintragen. Ohne die beiden Texte lässt sich nicht veröffentlichen.
- [ ] Testdaten gelöscht.
- [ ] Mindestens ein echtes Stück einmal komplett durchgespielt: Etikett drucken, mit dem Handy scannen, Seite sehen. **Nicht** „Nachricht öffnen“ tippen, sonst ist der Code verbraucht. Dafür lieber ein eigenes Probestück anlegen und danach archivieren.

Dann: **Admin → Übersicht → „Website jetzt veröffentlichen“** und bestätigen. Ab diesem Moment sieht jeder die Startseite. Zurücknehmen geht mit demselben Knopf.

## Rechtliches, kurz

Kein Teil dieses Repositorys ist Rechtsberatung. Wichtig: Die Registrierung mit 18+-Häkchen ist **keine** Altersverifikation im Sinne des JMStV. Sie reicht nur für Inhalte, die nicht pornografisch sind; das steht so auch auf der Landingpage für Anbieterinnen. Vor dem Start klären lassen: Impressum und Datenschutzerklärung (inkl. der hier gespeicherten Daten: Bewerbungen, Anfragen mit freiwilligem Kontakt, Shop-Artikel und Fotos, Chatnachrichten zwischen Käufern und Anbieterinnen, technisch notwendige Cookies), Jugendschutz am Aufstellort des Automaten, steuerliche Behandlung der Anbieterinnen.
