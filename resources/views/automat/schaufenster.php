<?php
use MeinSlip\Http\Formularschutz;
/**
 * Layout fuer Startseite, Kaeuferseite und Anbieterinnenseite.
 * Eigener Stil, eigenes Stylesheet (schaufenster.css).
 *
 * @var string $inhalt @var string $titel @var bool $vorschau @var bool $vollbreit
 */
?><!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="rating" content="adult">
<meta name="RATING" content="RTA-5042-1996-1400-1577-RTA">
<meta name="referrer" content="no-referrer">
<meta name="theme-color" content="#000000">
<meta name="format-detection" content="telephone=no">
<title><?= e($titel) ?></title>
<link rel="preload" href="/assets/fonts/inter-latin-600.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/css/schaufenster.css?v=46">
<link rel="icon" href="/assets/symbole/icon-192.png">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="apple-touch-icon" href="/assets/symbole/apple-touch-icon.png">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="MeinSlip">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<script src="/assets/js/schaufenster.js?v=1" defer></script>
</head>
<body<?= (($konto ?? null) !== null || ($anbieterinKonto ?? null) !== null) ? ' data-angemeldet' : '' ?><?= ($alterstor ?? null) !== null ? ' class="mit-alterstor"' : '' ?>>
<?php if (($alterstor ?? null) !== null): ?>
<div class="alterstor" data-alterstor tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="alterstor-titel">
  <form class="alterstor__karte" method="post" action="/alter">
    <input type="hidden" name="zurueck" value="<?= e($alterZurueck ?? '/') ?>">
    <span class="alterstor__zahl" aria-hidden="true">18+</span>
    <?php if ($alterstor === 'nein'): ?>
    <h2 id="alterstor-titel"><?= te('automat.alter_zu_jung_titel') ?></h2>
    <p><?= te('automat.alter_zu_jung') ?></p>
    <button class="alterstor__nochmal" type="submit" name="antwort" value="neu"><?= te('automat.alter_nochmal') ?></button>
    <?php else: ?>
    <h2 id="alterstor-titel"><?= te('automat.alter_titel') ?></h2>
    <p><?= te('automat.alter_text') ?></p>
    <div class="alterstor__knoepfe">
      <button class="knopf" type="submit" name="antwort" value="ja"><?= te('automat.alter_ja') ?></button>
      <button class="knopf zweit" type="submit" name="antwort" value="nein"><?= te('automat.alter_nein') ?></button>
    </div>
    <?php endif; ?>
    <p class="alterstor__recht"><a href="/impressum"><?= te('automat.bald_impressum') ?></a> · <a href="/datenschutz"><?= te('automat.bald_datenschutz') ?></a></p>
  </form>
</div>
<?php endif; ?>
<?php if ($vorschau): ?>
<div class="vorschau"><?= te('automat.layout_vorschau_noch_nicht_veroeffentlicht') ?>
  <form method="post" action="/vorschau-beenden"><?= Formularschutz::feld() ?><button type="submit"><?= te('automat.layout_vorschau_beenden') ?></button></form>
</div>
<?php endif; ?>
<header class="leiste">
  <div class="leiste__innen">
    <?php require __DIR__ . '/_seiten.php'; ?>
    <details class="seitenmenue" data-menue>
      <summary tabindex="-1"><a class="marke" href="/" data-seitenmenue><?= marke() ?></a></summary>
      <div class="plus__blatt seitenmenue__blatt" role="menu">
        <p class="plus__titel"><?= te('automat.menue_seiten') ?></p>
        <?php foreach ($seitenWeb as [$sZiel, $sName, $sPfad, $sZusatz]): ?>
        <a role="menuitem" href="<?= e($sZiel) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $sPfad ?>"/></svg><span><?= $sName ?></span></a>
        <?php endforeach; ?>
        <hr class="plus__trenner">
        <?php foreach ($seitenRecht as [$sZiel, $sName, $sPfad, $sZusatz]): ?>
        <a role="menuitem" href="<?= e($sZiel) ?>"<?= $sZusatz === 'browser' ? ' class="nur-browser"' : '' ?><?= $sZusatz === 'einwilligung' ? ' data-einwilligung-oeffnen' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $sPfad ?>"/></svg><span><?= $sName ?></span></a>
        <?php endforeach; ?>
        <p class="seitenmenue__hinweis"><?= te('automat.layout_nur_fuer_volljaehrige') ?></p>
      </div>
    </details>
    <nav aria-label="<?= te('automat.nav_hauptnavigation') ?>">
      <a href="/timeline"><?= te('automatprofil.timeline') ?></a>
      <a href="/entdecken"><?= te('automatprofil.entdecken') ?></a>
      <a href="/shops"><?= te('automatshop.nav_shops') ?></a>
      <a href="/kaufen"><?= te('automat.nav_automat') ?></a>
      <a href="/anbieterin-werden"><?= te('automat.nav_selbst_verkaufen') ?></a>
      <?php if (($anbieterinKonto ?? null) !== null): ?><a href="/mein-bereich"><?= te('automatbereich.mein_bereich') ?></a><?php elseif (($konto ?? null) !== null): ?><a href="/konto"><?= te('automatshop.mein_konto') ?></a><a href="/konto/nachrichten"><?= te('automatshop.nachrichten') ?></a><?php endif; ?>
    </nav>
    <?php if (($konto ?? null) !== null || ($anbieterinKonto ?? null) !== null): $glockeNeu = (int) (($zaehler ?? [])['glocke'] ?? 0); ?>
    <?php if (($konto ?? null) !== null && ($anbieterinKonto ?? null) === null): ?><a class="leiste__glocke leiste__stuecke" href="/konto/stuecke" aria-label="<?= te('automat.code_meine_stuecke') ?>"<?= str_starts_with((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/konto/stuecke') ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11h16v9H4zM3 7h18v4H3zM12 7v13M12 7c-1.6-3.6-6-2.8-4.6 0M12 7c1.6-3.6 6-2.8 4.6 0"/></svg></a><?php endif; ?>
    <a class="leiste__glocke" href="/aktivitaet" aria-label="<?= te('automatglocke.glocke') ?>"<?= str_starts_with((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/aktivitaet') ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16V11a6 6 0 0112 0v5l1.6 2.4H4.4zM10 20.5a2.2 2.2 0 004 0"/></svg><b class="zahl" data-zahl="glocke"<?= $glockeNeu > 0 ? '' : ' hidden' ?>><?= $glockeNeu > 99 ? '99+' : $glockeNeu ?></b></a>
    <?php else: ?>
    <a class="leiste__konto" href="/konto/anmelden"><?= te('automat.nav_anmelden') ?></a>
    <?php endif; ?>
    <?php if (($konto ?? null) !== null || ($anbieterinKonto ?? null) !== null):
        $plus = ($anbieterinKonto ?? null) !== null
            ? [
                ['/mein-bereich/story', te('automatplus.story'), 'M12 3a9 9 0 100 18 9 9 0 000-18zM12 8v8M8 12h8'],
                ['/mein-bereich#neu', te('automatplus.beitrag'), 'M4 5h16v14H4zM4 15l4.5-4.5 4 4 3-3L20 16'],
                ['/mein-bereich/artikel/neu', te('automatplus.artikel'), 'M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9h16M12 12v5M9.5 14.5h5'],
                ['/mein-bereich#status', te('automatplus.status'), 'M12 3a9 9 0 100 18 9 9 0 000-18zM12 7.5V12l3 2'],
                ['/automat', te('automatplus.automat'), 'M6 3h12v18H6zM9 7h6M9 11h6M10 16h4'],
                // Ein Konto fuer alles: Wer verkauft, folgt, merkt und kauft auch.
                ...(($konto ?? null) === null ? [] : [
                    ['/konto/folge-ich', te('automatprofil.folge_liste'), 'M9 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7zM2.5 20a6.5 6.5 0 0113 0M16 11l2 2 3.5-4'],
                    ['/konto/merkliste', te('automatplus.merkliste'), 'M12 20s-7-4.5-7-9.5a4 4 0 017-2.6 4 4 0 017 2.6c0 5-7 9.5-7 9.5z'],
                    ['/konto/stuecke', te('automat.code_meine_stuecke'), 'M4 11h16v9H4zM3 7h18v4H3zM12 7v13M12 7c-1.6-3.6-6-2.8-4.6 0M12 7c1.6-3.6 6-2.8 4.6 0'],
                ]),
            ]
            : [
                ['/automat', te('automatplus.automat'), 'M6 3h12v18H6zM9 7h6M9 11h6M10 16h4'],
                ['/suche', te('automatplus.suche'), 'M11 4a7 7 0 100 14 7 7 0 000-14zM20 20l-4-4'],
                ['/konto/stuecke', te('automat.code_meine_stuecke'), 'M4 11h16v9H4zM3 7h18v4H3zM12 7v13M12 7c-1.6-3.6-6-2.8-4.6 0M12 7c1.6-3.6 6-2.8 4.6 0'],
                ['/konto/folge-ich', te('automatprofil.folge_liste'), 'M9 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7zM2.5 20a6.5 6.5 0 0113 0M16 11l2 2 3.5-4'],
                ['/konto/merkliste', te('automatplus.merkliste'), 'M12 20s-7-4.5-7-9.5a4 4 0 017-2.6 4 4 0 017 2.6c0 5-7 9.5-7 9.5z'],
                ['/konto#profil', te('automatplus.profil'), 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0'],
                ['/konto#verkaufen', te('automatshop.eroeffnen_knopf'), 'M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9h16M12 12v5M9.5 14.5h5'],
                ['/anbieterin-werden', te('automatplus.verkaufen'), 'M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9h16M9 20v-6h6v6'],
            ];
    ?>
    <details class="plus" data-plus>
      <summary aria-label="<?= te('automatplus.titel') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></summary>
      <div class="plus__blatt" role="menu">
        <p class="plus__titel"><?= te('automatplus.titel') ?></p>
        <?php foreach ($plus as [$ziel, $name, $pfad]): ?>
        <a role="menuitem" href="<?= e($ziel) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $pfad ?>"/></svg><span><?= $name ?></span></a>
        <?php endforeach; ?>
        <hr class="plus__trenner">
        <a role="menuitem" href="/app" class="plus__app"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10v18H7zM12 8v7M9 12.5l3 3 3-3"/></svg><span><?= te('automatplus.app') ?></span></a>
        <?php if (($anbieterinKonto ?? null) !== null): ?><a role="menuitem" href="/mein-bereich/shop"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h10"/></svg><span><?= te('automatplus.verwalten') ?></span></a>
        <a role="menuitem" href="/mein-bereich/einstellungen"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h9M17 7h3M4 17h3M11 17h9M15 4.5v5M9 14.5v5"/></svg><span><?= te('automatprofil.einstellungen') ?></span></a><?php endif; ?>
      </div>
    </details>
    <?php else: ?>
    <a class="pille pille--klein" href="/konto/registrieren"><?= te('automat.nav_registrieren') ?></a>
    <?php endif; ?>
  </div>
</header>
<?php if (!empty($vollbreit)): ?>
<main>
<?= $inhalt ?>
</main>
<?php else: ?>
<main class="schmal"><div class="schmal__innen<?= !empty($weit) ? ' schmal__innen--weit' : '' ?>">
<?= $inhalt ?>
</div></main>
<?php endif; ?>
<footer class="fuss">
  <div class="fuss__innen">
    <p class="fuss__hinweis"><?= te('automat.layout_nur_fuer_volljaehrige') ?></p>
    <nav aria-label="<?= te('automat.layout_rechtliches') ?>">
      <a href="/shops"><?= te('automatshop.nav_shops') ?></a>
      <a href="/kaufen"><?= te('automat.nav_der_automat') ?></a>
      <a href="/anbieterin-werden"><?= te('automat.nav_selbst_verkaufen') ?></a>
      <a href="/automat"><?= te('automat.finden_automat_finden') ?></a>
      <a href="/konto/anmelden"><?= te('automat.nav_anmelden') ?></a>
      <a href="/konto/registrieren"><?= te('automat.anmelden_kostenlos_registrieren') ?></a>
      <?php if (($einstellungen['kontakt_email'] ?? '') !== ''): ?><a href="mailto:<?= e($einstellungen['kontakt_email']) ?>"><?= e($einstellungen['kontakt_email']) ?></a><?php endif; ?>
      <a href="/app"><?= te('automatapp.fuss') ?></a>
      <a href="/impressum"><?= te('automat.bald_impressum') ?></a>
      <a href="/datenschutz"><?= te('automat.bald_datenschutz') ?></a>
      <a href="/datenschutz" data-einwilligung-oeffnen><?= te('automat.einwilligung_aendern') ?></a>
    </nav>
    <p class="fuss__marke"><?= marke() ?></p>
  </div>
</footer>
<?php
$ort = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$profilZiel = ($anbieterinKonto ?? null) !== null ? '/mein-bereich' : ((($konto ?? null) !== null) ? '/konto' : '/konto/anmelden');
$drin = ($konto ?? null) !== null || ($anbieterinKonto ?? null) !== null;
// Wer ein Profilbild hat, sieht es im Profil-Tab statt des Symbols.
$eigenesBild = null;
if (!empty(($anbieterinKonto ?? [])['profilbild'])) {
    $eigenesBild = '/mein-bereich/bild/profil?v=' . substr(md5((string) $anbieterinKonto['profilbild']), 0, 8) . '&g=160';
} elseif (($anbieterinKonto ?? null) === null && !empty(($konto ?? [])['profilbild'])) {
    $eigenesBild = '/kaeufer/bild/' . (int) $konto['id'] . '?v=' . substr(md5((string) $konto['profilbild']), 0, 8) . '&g=160';
}
$postfach = ($anbieterinKonto ?? null) !== null ? '/mein-bereich/nachrichten' : '/konto/nachrichten';
$imPostfach = str_contains($ort, '/nachrichten');
$ungelesen = (int) (($zaehler ?? [])['nachrichten'] ?? 0);
// Angemeldet braucht niemand den Weg zur Startseite, dafuer das Postfach.
$erster = $drin
    ? [$postfach, te('automatshop.nachrichten'), 'M4 5h16v11H9l-5 4z', $imPostfach, $ungelesen]
    : ['/', te('automat.tab_start'), 'M3 11.5L12 4l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z', $ort === '/', 0];
$tabs = [
    $erster,
    ['/timeline', te('automatprofil.timeline'), 'M4 5h16v14H4zM4 10h16M9 10v9', str_starts_with($ort, '/timeline'), 0],
    ['/entdecken', te('automatprofil.entdecken'), 'M12 20s-7-4.4-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.6-7 10-7 10z', str_starts_with($ort, '/entdecken'), 0],
    ['/shops', te('automatshop.nav_shops'), 'M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9h16M9 20v-6h6v6', str_starts_with($ort, '/shop'), 0],
    [$profilZiel, te('automat.tab_profil'), 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0', !$imPostfach && (str_starts_with($ort, '/konto') || str_starts_with($ort, '/mein-bereich')), 0],
];
?>
<nav class="tabs" aria-label="<?= te('automat.tab_leiste') ?>">
  <?php foreach ($tabs as $i => [$ziel, $name, $pfad, $an, $zahl]): ?>
  <a href="<?= e($ziel) ?>"<?= $an ? ' aria-current="page"' : '' ?><?= $i === 2 ? ' class="tabs__mitte"' : '' ?>><i><?php if ($i === 4 && $eigenesBild !== null): ?><img class="tabs__bild" src="<?= e($eigenesBild) ?>" alt="" width="27" height="27"><?php else: ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $pfad ?>"/></svg><?php endif; ?><?php if ($i === 0 && $drin): ?><b class="zahl" data-zahl="nachrichten"<?= $zahl > 0 ? '' : ' hidden' ?>><?= $zahl > 99 ? '99+' : $zahl ?></b><?php endif; ?></i><span><?= $name ?></span></a>
  <?php endforeach; ?>
</nav>
<aside class="einwilligung" data-einwilligung hidden aria-label="<?= te('automat.einwilligung_titel') ?>">
  <p><strong><?= te('automat.einwilligung_titel') ?></strong> <?= te('automat.einwilligung_text') ?> <a href="/datenschutz"><?= te('automat.einwilligung_mehr') ?></a></p>
  <div class="einwilligung__knoepfe">
    <button type="button" class="pille pille--hell pille--klein" data-einwilligung-antwort="nein"><?= te('automat.einwilligung_nein') ?></button>
    <button type="button" class="pille pille--klein" data-einwilligung-antwort="ja"><?= te('automat.einwilligung_ja') ?></button>
  </div>
</aside>
<aside class="einbau" data-einbau hidden aria-label="<?= te('automatapp.banner_titel') ?>">
  <img src="/assets/symbole/icon-192.png" width="44" height="44" alt="">
  <p><strong><?= te('automatapp.banner_titel') ?></strong><?= te('automatapp.banner_text') ?></p>
  <button type="button" class="einbau__los" data-einbau-knopf hidden><?= te('automatapp.banner_knopf') ?></button>
  <a class="einbau__los" href="/app" data-einbau-anleitung hidden><?= te('automatapp.banner_anleitung') ?></a>
  <button type="button" class="einbau__zu" data-einbau-zu aria-label="<?= te('automatapp.banner_schliessen') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
</aside>
<?php if (($konto ?? null) !== null || ($anbieterinKonto ?? null) !== null): ?>
<dialog class="blatt unten" id="kommentar-blatt" aria-labelledby="kommentar-blatt-titel">
  <header class="unten__kopf" data-unten-griff>
    <span class="unten__griff" aria-hidden="true"></span>
    <h2 id="kommentar-blatt-titel"><?= te('automatgemeinschaft.kommentare') ?></h2>
    <button type="button" class="unten__zu" data-blatt-zu aria-label="<?= te('allgemein.schliessen') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
  </header>
  <div class="unten__inhalt" data-kommentar-inhalt aria-live="polite"></div>
</dialog>
<?php endif; ?>
<script src="/assets/js/zuschnitt.js?v=1" defer></script>
<script src="/assets/js/sozial.js?v=19" defer></script>
<?php require dirname(__DIR__) . '/_sofort.php'; ?>
<script src="/assets/js/pwa.js?v=4" defer></script>
<script src="/assets/js/statistik.js?v=2" defer></script>
</body>
</html>
