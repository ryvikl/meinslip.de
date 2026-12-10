<?php

declare(strict_types=1);

/**
 * Befuellt eine leere Datenbank mit Demo-Shops fuer die Bildschirmfotos der
 * Startseite. Gestartet wird das ueber bauen.sh, von Hand so:
 *
 *   DB_PFAD=/pfad/demo.sqlite MEDIEN_PFAD=/pfad/medien php docs/startseite/saat.php
 *
 * Alles hier ist erfunden: Namen, Texte und Fotos (die Fotos sind KI-erzeugt).
 */

use MeinSlip\Core\Autoloader;
use MeinSlip\Core\Database;
use MeinSlip\Core\Env;
use MeinSlip\Core\Migrator;
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Einstellungen;
use MeinSlip\Domain\Automat\Kaeuferkonten;
use MeinSlip\Domain\Automat\Profil;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Domain\Automat\Stories;
use MeinSlip\Domain\Automat\Verbund;
use MeinSlip\Domain\Automat\Wuensche;

$wurzel = dirname(__DIR__, 2);
$fotos = __DIR__ . '/fotos';
if ((getenv('DB_PFAD') ?: '') === '' || (getenv('MEDIEN_PFAD') ?: '') === '') {
    fwrite(STDERR, "DB_PFAD und MEDIEN_PFAD müssen gesetzt sein, damit nichts in der echten Datenbank landet.\n");
    exit(1);
}

require $wurzel . '/app/Core/Autoloader.php';
Autoloader::starten($wurzel);
require $wurzel . '/app/Support/hilfen.php';
Env::laden($wurzel . '/.env');

$db = Database::ausEnv();
(new Migrator($db, $wurzel . '/database/migrations'))->hoch();

if ((int) $db->wert('SELECT COUNT(*) FROM automat_anbieterinnen') > 0) {
    fwrite(STDERR, "Die Datenbank ist nicht leer. Abbruch.\n");
    exit(1);
}

$ja = static fn (): bool => true;
$passwort = 'demo-passwort-1';

/** Ein Foto als Eintrag wie aus $_FILES. Die Vorlage bleibt liegen. */
$datei = static function (int $nr) use ($fotos): array {
    $quelle = sprintf('%s/%02d.jpg', $fotos, $nr);
    $kopie = tempnam(sys_get_temp_dir(), 'demo');
    copy($quelle, $kopie);

    return ['name' => basename($quelle), 'type' => 'image/jpeg', 'tmp_name' => $kopie, 'error' => UPLOAD_ERR_OK, 'size' => filesize($kopie)];
};
$vor = static fn (int $minuten): string => gmdate('Y-m-d H:i:s', time() - $minuten * 60);

$anbieterinnen = new Anbieterinnen($db);
$profil = new Profil($db, $ja);
$shop = new Shop($db);
$stories = new Stories($db, $ja);
$konten = new Kaeuferkonten($db);
$chat = new Chat($db);
$verbund = new Verbund($db);

// --- Shops ---------------------------------------------------------------

$shops = [
    'mila' => ['Mila Rosé', 13, '20095', 'Hamburg', true, 'Spitze, Pastell und lange Tragezeiten. Ich schreibe dir zu jedem Stück ein paar Zeilen dazu.', 'Spitze, Sets, 48 h', 'Neu im Shop 💜', [
        [5, 'Rosa Spitzen-Bralette', 'Mein liebstes für zu Hause. Ein ganzer Sonntag auf dem Sofa.', '32,00', 'bhs', false],
        [21, 'Weißer Spitzenbody', 'Einen Abend getragen, beim Ausgehen.', '55,00', 'dessous', false],
        [2, 'Weißer Baumwollslip', 'Schlicht, weich, 24 Stunden getragen.', '19,00', 'slips', true],
        [10, 'Flieder-Set aus Spitze', 'BH und Slip, zusammen getragen. Zwei Tage, einmal Sport dazwischen.', '48,00', 'sets', true],
    ]],
    'lena' => ['Lena Noir', 14, '80331', 'München', true, 'Schwarz steht mir am besten. Strümpfe, Spitze und alles, was nach Abend aussieht.', 'Schwarz, Nylons, Strings', 'Heute Abend packe ich Päckchen.', [
        [1, 'Schwarzer Spitzenstring', 'Getragen im Büro und danach im Kino. Gut 14 Stunden.', '35,00', 'strings', true],
        [6, 'Halterlose Strümpfe, schwarz', 'Ein langer Abend, viel getanzt.', '22,00', 'struempfe', false],
        [11, 'Netzstrumpfhose', 'Konzertnacht. Mehr verrate ich im Chat.', '18,00', 'struempfe', false],
        [24, 'Satin-Negligé in Schwarz', 'Drei Nächte darin geschlafen.', '45,00', 'dessous', true],
    ]],
    'carla' => ['Carla Rot', 15, '10115', 'Berlin', false, 'Bunt, laut, ehrlich. Wünsch dir was, ich sage dir, ob ich es mache.', 'Seide, Farbe, Wünsche', 'Wünsche sind offen.', [
        [3, 'Roter Seidenstring', 'Date-Abend. Zwölf Stunden, davon vier beim Tanzen.', '38,00', 'strings', false],
        [23, 'Pinkes Baumwoll-Set', 'Zwei Tage Festival.', '42,00', 'sets', true],
        [8, 'Smaragdgrünes Satin-Set', 'Ein Wochenende lang.', '52,00', 'sets', false],
    ]],
    'fuchs' => ['Frau Fuchs', 17, '50667', 'Köln', false, 'Sport, Socken, Alltag. Was ich trage, trage ich wirklich.', 'Socken, Sport, Alltag', 'Laufrunde geschafft. Die Socken gibt es ab heute.', [
        [7, 'Weiße Sneakersocken', 'Zehn Kilometer am Rhein und danach noch einkaufen.', '15,00', 'socken', true],
        [4, 'Graue Sport-Panty', 'Zwei Einheiten im Studio.', '25,00', 'sport', true],
        [22, 'Graue Wollstrümpfe', 'Ein Wochenende in der Hütte.', '20,00', 'socken', false],
    ]],
    'stella' => ['Stella Samt', 16, '70173', 'Stuttgart', true, 'Nahtlos und nude, meistens. Am Wochenende gern am See.', 'Nude, nahtlos, Bademode', 'Zurück vom See.', [
        [9, 'Nahtloser Hipster in Nude', 'Ein Bürotag und der Weg nach Hause mit dem Rad.', '24,00', 'slips', false],
        [12, 'Slip mit Pünktchen', 'Ein Tag am See, unterm Kleid.', '21,00', 'slips', true],
    ]],
];

$ids = [];
$artikel = [];
$minuten = 60 * 30;
foreach ($shops as $kurz => [$name, $bild, $plz, $ort, $verifiziert, $vorstellung, $schlagworte, $status, $liste]) {
    $id = $anbieterinnen->anlegen(['pseudonym' => $name, 'alter_status' => Anbieterinnen::ALTER_GEPRUEFT, 'aktiv' => 1]);
    $ids[$kurz] = $id;
    $profil->aendern($id, ['vorstellung' => $vorstellung, 'plz' => $plz, 'land' => 'DE', 'ort' => $ort, 'schlagworte' => $schlagworte]);
    $profil->bildSetzen($id, $datei($bild));
    $profil->statusSetzen($id, $status);
    $db->ausfuehren('UPDATE automat_anbieterinnen SET email = ?, passwort_hash = ?, verifiziert_am = ? WHERE id = ?', [
        $kurz . '@demo.invalid', password_hash($passwort, PASSWORD_DEFAULT), $verifiziert ? $vor(60 * 24 * 20) : null, $id,
    ]);
    foreach ($liste as [$foto, $titel, $text, $preis, $kategorie, $uebergabe]) {
        $aid = $shop->anlegen($id, [
            'titel' => $titel, 'beschreibung' => $text, 'preis' => $preis, 'kategorie' => $kategorie,
            'versand' => 'Neutral verpackt, Versand 4,50 €', 'status' => Shop::ONLINE,
            'plz' => $plz, 'land' => 'DE', 'ort' => $ort, 'uebergabe' => $uebergabe ? '1' : '',
        ]);
        $shop->bildHinzufuegen($aid, $datei($foto), $ja);
        $minuten -= 97;
        $db->ausfuehren('UPDATE automat_artikel SET angelegt_am = ? WHERE id = ?', [$vor($minuten), $aid]);
        $artikel[$titel] = $aid;
    }
}

// --- Kaeufer -----------------------------------------------------------------

$kaeufer = [];
foreach (['nachtfalter' => 'Hamburg', 'herr_leise' => 'Hamburg', 'tom_aus_k' => 'Köln', 'samtpfote' => 'Berlin', 'kaffee_um_vier' => 'München', 'der_stille' => 'Stuttgart'] as $name => $ort) {
    $kaeufer[$name] = $konten->registrieren($name . '@demo.invalid', $passwort, true, $name);
}
$ich = $kaeufer['nachtfalter'];
$db->ausfuehren("UPDATE automat_kaeufer SET land = 'DE', plz = '20095', ort = 'Hamburg', entdecken_wo = '20095 Hamburg', entdecken_umkreis = 50 WHERE id = ?", [$ich]);
$profil->kaeuferBildSetzen($ich, $datei(20));

foreach ($kaeufer as $name => $kid) {
    foreach ($ids as $kurz => $aid) {
        if ($name === 'nachtfalter' ? $kurz !== 'stella' : (crc32($name . $kurz) % 3 !== 0)) {
            $profil->folgen($kid, $aid);
        }
    }
}

// --- Beitraege ---------------------------------------------------------------

$beitraege = [
    ['mila', 'Guten Morgen ☕ Heute trage ich das Flieder-Set. Ab morgen liegt es im Shop.', 20, 38],
    ['lena', 'Drei Päckchen gehen heute raus. Neutral verpackt, wie immer.', 19, 135],
    ['fuchs', 'Zehn Kilometer am Rhein. Die Socken haben was erlebt.', null, 260],
    ['carla', 'Schublade neu sortiert. Was soll als Nächstes online?', 18, 420],
    ['stella', 'Wochenende am See. Der Pünktchen-Slip war dabei.', 12, 900],
    ['mila', 'Danke für die lieben Nachrichten zum Body 🤍', null, 1500],
    ['lena', 'Neu im Shop: Satin für die Nacht.', 24, 2100],
];
$bid = [];
foreach (array_reverse($beitraege, true) as $nr => [$kurz, $text, $foto, $alt]) {
    $bid[$nr] = $profil->beitragAnlegen($ids[$kurz], $text, $foto === null ? null : $datei($foto), $vor($alt));
}
$herzen = [[0, ['nachtfalter', 'herr_leise', 'samtpfote', 'kaffee_um_vier', 'der_stille']], [1, ['nachtfalter', 'tom_aus_k', 'kaffee_um_vier']], [2, ['tom_aus_k', 'nachtfalter']], [3, ['samtpfote', 'herr_leise', 'der_stille', 'tom_aus_k']], [4, ['der_stille']], [6, ['kaffee_um_vier', 'nachtfalter', 'samtpfote']]];
foreach ($herzen as [$b, $wer]) {
    foreach ($wer as $name) {
        $db->einfuegen('automat_herzen', ['beitrag_id' => $bid[$b], 'kaeufer_id' => $kaeufer[$name], 'angelegt_am' => $vor(20)]);
    }
}
$kommentare = [
    [0, 'herr_leise', null, 'Flieder steht dir bestimmt hervorragend.', 30],
    [0, null, 'mila', 'Danke dir 💜', 26],
    [0, 'samtpfote', null, 'Bitte reservieren!', 12],
    [1, 'kaffee_um_vier', null, 'Meins war nach zwei Tagen da. Top.', 100],
    [3, 'tom_aus_k', null, 'Das hellblaue aus der zweiten Reihe.', 300],
    [3, null, 'carla', 'Notiert 😄', 280],
];
foreach ($kommentare as [$b, $kaeuferName, $shopKurz, $text, $alt]) {
    $db->einfuegen('automat_kommentare', [
        'beitrag_id' => $bid[$b], 'kaeufer_id' => $kaeuferName === null ? null : $kaeufer[$kaeuferName],
        'anbieterin_id' => $shopKurz === null ? null : $ids[$shopKurz], 'text' => $text, 'angelegt_am' => $vor($alt),
    ]);
}

// --- Stories -----------------------------------------------------------------

foreach ([['mila', 10, 'Heute dabei 💜', 50], ['lena', 19, 'Versandtag', 140], ['fuchs', 4, 'Nach dem Training', 200], ['carla', 23, 'Festival-Set, frisch zurück', 330], ['stella', 9, 'Bürotag', 600]] as [$kurz, $foto, $text, $alt]) {
    $stories->anlegen($ids[$kurz], $datei($foto), $text, $vor($alt));
}

// --- Chat, Wunsch, Bewertungen -------------------------------------------------

$schreiben = static function (int $u, string $von, string $text, int $alt, ?int $artikelId = null, bool $kauf = false) use ($db, $vor): void {
    $db->einfuegen('automat_chat_nachrichten', [
        'unterhaltung_id' => $u, 'von' => $von, 'text' => $text, 'artikel_id' => $artikelId,
        'ist_kaufanfrage' => $kauf ? 1 : 0, 'angelegt_am' => $vor($alt),
    ]);
    $db->ausfuehren('UPDATE automat_unterhaltungen SET letzte_am = ? WHERE id = ?', [$vor($alt), $u]);
};

$u = $chat->unterhaltung($ich, $ids['mila']);
$schreiben($u, Chat::KAEUFER, 'Hallo Mila, ist das Flieder-Set noch zu haben?', 95, $artikel['Flieder-Set aus Spitze']);
$schreiben($u, Chat::ANBIETERIN, 'Hi! Ja, ist es. Ich trage es heute noch, dann sind es zwei volle Tage 💜', 88);
$schreiben($u, Chat::KAEUFER, 'Perfekt. Kannst du es am Freitag verschicken?', 80);
$schreiben($u, Chat::ANBIETERIN, 'Klar. Neutral verpackt, mit ein paar Zeilen von mir dazu.', 71);
$schreiben($u, Chat::KAEUFER, 'Dann nehme ich es.', 64, $artikel['Flieder-Set aus Spitze'], true);
$schreiben($u, Chat::ANBIETERIN, 'Reserviert für dich 💜 Den Rest klären wir gleich hier.', 9);
$db->ausfuehren('UPDATE automat_unterhaltungen SET kaeufer_gelesen_am = ?, anbieterin_gelesen_am = ? WHERE id = ?', [$vor(60), $vor(8), $u]);

$u2 = $chat->unterhaltung($ich, $ids['fuchs']);
$schreiben($u2, Chat::KAEUFER, 'Gibt es die Sneakersocken auch nach einem Halbmarathon?', 400);
$schreiben($u2, Chat::ANBIETERIN, 'Im April laufe ich einen. Ich melde mich 😉', 380);
$db->ausfuehren('UPDATE automat_unterhaltungen SET kaeufer_gelesen_am = ?, anbieterin_gelesen_am = ? WHERE id = ?', [$vor(370), $vor(370), $u2]);

$u3 = $chat->unterhaltung($ich, $ids['lena']);
$schreiben($u3, Chat::ANBIETERIN, 'Dein Päckchen ist unterwegs.', 1500);
$db->ausfuehren('UPDATE automat_unterhaltungen SET kaeufer_gelesen_am = ?, anbieterin_gelesen_am = ? WHERE id = ?', [$vor(1400), $vor(1500), $u3]);

$wuensche = new Wuensche($db);
$w = $wuensche->anfragen($ich, $ids['carla'], 'Der rote Seidenstring, aber drei Tage getragen. Gern mit einer kleinen Notiz dazu.', '', '50');
$wunschId = (int) $w[0];
$wuensche->annehmen($wunschId, $ids['carla'], '55,00', 'Mache ich. Ab Montag trage ich ihn für dich.');
$wuensche->anfragen($kaeufer['tom_aus_k'], $ids['fuchs'], 'Laufsocken nach einem langen Lauf am Sonntag, bitte nicht gewaschen.', '', '20');

foreach ([['herr_leise', 'mila', 5, 'Schnell da, liebevoll verpackt, die Zeilen dazu waren das Beste.'], ['kaffee_um_vier', 'mila', 5, 'Genau wie beschrieben.'], ['samtpfote', 'lena', 5, 'Sehr netter Kontakt.'], ['tom_aus_k', 'fuchs', 4, 'Ehrlich und unkompliziert.'], ['der_stille', 'stella', 5, '']] as [$wer, $kurz, $sterne, $text]) {
    $db->einfuegen('automat_bewertungen', ['kaeufer_id' => $kaeufer[$wer], 'anbieterin_id' => $ids[$kurz], 'sterne' => $sterne, 'text' => $text === '' ? null : $text, 'angelegt_am' => $vor(3000)]);
}

// Mila verkauft und kauft mit einem Konto.
$milaKonto = $konten->registrieren('mila@demo.invalid', $passwort, true, 'mila_rose');
$verbund->verbinden($ids['mila']);

(new Einstellungen($db))->speichern(['veroeffentlicht' => '1']);

echo "Demo-Daten stehen. Käufer: nachtfalter@demo.invalid, Shop: mila@demo.invalid, Passwort: {$passwort}\n";
