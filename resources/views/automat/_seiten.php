<?php
/**
 * Die Seiten der Website und was sonst im Fuß steht, als Listen.
 * Gebraucht vom Logo-Menü und von den Einstellungen: Angemeldet fehlt der Fuß.
 *
 * Setzt $seitenWeb und $seitenRecht: Listen aus [Ziel, Name, Pfad des Zeichens, Zusatz].
 * Der Zusatz »browser« blendet den Eintrag in der installierten App aus.
 *
 * @var array $einstellungen @var ?array $konto @var ?array $anbieterinKonto
 */
$seitenWeb = [
    ['/', te('automat.menue_start'), 'M3 11.5L12 4l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z', ''],
    ['/shops', te('automatshop.nav_shops'), 'M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9h16M9 20v-6h6v6', ''],
    ['/kaufen', te('automat.nav_der_automat'), 'M6 8h12l-1 12H7zM9 8V6a3 3 0 016 0v2', ''],
    ['/anbieterin-werden', te('automat.nav_selbst_verkaufen'), 'M12 20s-7-4.5-7-9.5a4 4 0 017-2.6 4 4 0 017 2.6c0 5-7 9.5-7 9.5z', ''],
    ['/automat', te('automat.finden_automat_finden'), 'M6 3h12v18H6zM9 7h6M9 11h6M10 16h4', ''],
];
if (($konto ?? null) === null && ($anbieterinKonto ?? null) === null) {
    // Gäste haben keine Leiste unten: Timeline und Entdecken stehen hier.
    array_splice($seitenWeb, 2, 0, [
        ['/entdecken', te('automatprofil.entdecken'), 'M12 20s-7-4.4-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.6-7 10-7 10z', ''],
        ['/timeline', te('automatprofil.timeline'), 'M4 5h16v14H4zM4 10h16M9 10v9', ''],
    ]);
    $seitenWeb[] = ['/konto/anmelden', te('automat.nav_anmelden'), 'M14 4h5v16h-5M10 8l4 4-4 4M14 12H4', ''];
    $seitenWeb[] = ['/konto/registrieren', te('automat.anmelden_kostenlos_registrieren'), 'M10 12a4 4 0 100-8 4 4 0 000 8zM3 21a7 7 0 0114 0M19 8v6M16 11h6', ''];
}
$seitenRecht = [];
$seitenMail = trim((string) (($einstellungen ?? [])['kontakt_email'] ?? ''));
if ($seitenMail !== '') {
    $seitenRecht[] = ['mailto:' . $seitenMail, e($seitenMail), 'M4 6h16v12H4zM4 7l8 6 8-6', ''];
}
$seitenRecht[] = ['/app', te('automatapp.fuss'), 'M7 3h10v18H7zM12 8v7M9 12.5l3 3 3-3', 'browser'];
$seitenRecht[] = ['/impressum', te('automat.bald_impressum'), 'M6 3h9l3 3v15H6zM9 9h6M9 13h6M9 17h4', ''];
$seitenRecht[] = ['/datenschutz', te('automat.bald_datenschutz'), 'M12 3l8 3v6c0 4.5-3.2 7.8-8 9-4.8-1.2-8-4.5-8-9V6z', ''];
$seitenRecht[] = ['/datenschutz', te('automat.einwilligung_aendern'), 'M4 7h9M17 7h3M4 17h3M11 17h9M15 4.5v5M9 14.5v5', 'einwilligung'];
