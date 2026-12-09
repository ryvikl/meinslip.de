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
<meta name="referrer" content="no-referrer">
<meta name="theme-color" content="#000000">
<meta name="format-detection" content="telephone=no">
<title><?= e($titel) ?></title>
<link rel="preload" href="/assets/fonts/inter-latin-600.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/css/schaufenster.css?v=5">
<link rel="icon" href="/assets/symbole/app-icon.png">
<script src="/assets/js/schaufenster.js?v=1" defer></script>
</head>
<body>
<?php if ($vorschau): ?>
<div class="vorschau"><?= te('automat.layout_vorschau_noch_nicht_veroeffentlicht') ?>
  <form method="post" action="/vorschau-beenden"><?= Formularschutz::feld() ?><button type="submit"><?= te('automat.layout_vorschau_beenden') ?></button></form>
</div>
<?php endif; ?>
<header class="leiste">
  <div class="leiste__innen">
    <a class="marke" href="/"><?= marke() ?></a>
    <nav aria-label="<?= te('automat.nav_hauptnavigation') ?>">
      <a href="/shops"><?= te('automatshop.nav_shops') ?></a>
      <a href="/kaufen"><?= te('automat.nav_kaufen') ?></a>
      <a href="/anbieterin-werden"><?= te('automat.nav_verkaufen') ?></a>
      <?php if (($anbieterinKonto ?? null) !== null): ?><a href="/mein-bereich"><?= te('automatbereich.mein_bereich') ?></a><?php elseif (($konto ?? null) !== null): ?><a href="/konto"><?= te('automatshop.mein_konto') ?></a><a href="/konto/nachrichten"><?= te('automatshop.nachrichten') ?></a><?php endif; ?>
    </nav>
    <?php if (($konto ?? null) !== null || ($anbieterinKonto ?? null) !== null): ?>
    <a class="leiste__konto" href="<?= ($konto ?? null) !== null ? '/konto' : '/mein-bereich' ?>"><?= te('automat.nav_konto') ?></a>
    <?php else: ?>
    <a class="leiste__konto" href="/konto/anmelden"><?= te('automat.nav_anmelden') ?></a>
    <?php endif; ?>
    <a class="pille pille--klein" href="/automat"><?= te('automat.finden_automat_finden') ?></a>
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
      <a href="/kaufen"><?= te('automat.nav_kaufen') ?></a>
      <a href="/anbieterin-werden"><?= te('automat.nav_verkaufen') ?></a>
      <a href="/automat"><?= te('automat.finden_automat_finden') ?></a>
      <a href="/konto/anmelden"><?= te('automat.nav_anmelden') ?></a>
      <a href="/konto/registrieren"><?= te('automat.anmelden_kostenlos_registrieren') ?></a>
      <?php if (($einstellungen['kontakt_email'] ?? '') !== ''): ?><a href="mailto:<?= e($einstellungen['kontakt_email']) ?>"><?= e($einstellungen['kontakt_email']) ?></a><?php endif; ?>
      <a href="/impressum"><?= te('automat.bald_impressum') ?></a>
      <a href="/datenschutz"><?= te('automat.bald_datenschutz') ?></a>
      <a href="/datenschutz" data-einwilligung-oeffnen><?= te('automat.einwilligung_aendern') ?></a>
    </nav>
    <p class="fuss__marke"><?= marke() ?></p>
  </div>
</footer>
<aside class="einwilligung" data-einwilligung hidden aria-label="<?= te('automat.einwilligung_titel') ?>">
  <p><strong><?= te('automat.einwilligung_titel') ?></strong> <?= te('automat.einwilligung_text') ?> <a href="/datenschutz"><?= te('automat.einwilligung_mehr') ?></a></p>
  <div class="einwilligung__knoepfe">
    <button type="button" class="pille pille--hell pille--klein" data-einwilligung-antwort="nein"><?= te('automat.einwilligung_nein') ?></button>
    <button type="button" class="pille pille--klein" data-einwilligung-antwort="ja"><?= te('automat.einwilligung_ja') ?></button>
  </div>
</aside>
<script src="/assets/js/statistik.js?v=2" defer></script>
</body>
</html>
