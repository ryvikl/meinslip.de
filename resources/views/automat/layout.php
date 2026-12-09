<?php
use MeinSlip\Http\Formularschutz;
/** @var string $inhalt @var string $titel @var array $einstellungen @var bool $vorschau */
?><!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<meta name="theme-color" content="#141118">
<meta name="format-detection" content="telephone=no">
<title><?= e($titel) ?></title>
<link rel="stylesheet" href="/assets/css/automat.css?v=2">
<link rel="icon" href="/assets/symbole/app-icon.png">
</head>
<body>
<?php if ($vorschau): ?>
<div class="vorschau-band"><?= te('automat.layout_vorschau_noch_nicht_veroeffentlicht') ?>
  <form method="post" action="/vorschau-beenden"><?= Formularschutz::feld() ?><button type="submit"><?= te('automat.layout_vorschau_beenden') ?></button></form>
</div>
<?php endif; ?>
<header class="kopf"><div class="huelle"><a class="marke" href="/"><?= marke() ?></a>
  <?php if (($anbieterinKonto ?? null) !== null): ?><a href="/mein-bereich" style="font-weight:500;text-decoration:none"><?= te('automatbereich.mein_bereich') ?></a><?php elseif (($konto ?? null) !== null): ?><a href="/konto" style="font-weight:500;text-decoration:none"><?= te('automat.code_meine_stuecke') ?></a><?php endif; ?>
</div></header>
<main><div class="huelle">
<?= $inhalt ?>
</div></main>
<footer class="fuss"><div class="huelle">
  <nav aria-label="<?= te('automat.layout_rechtliches') ?>">
    <a href="/automat"><?= te('automat.finden_automat_finden') ?></a>
    <a href="/anbieterin-werden"><?= te('automat.layout_anbieterin_werden') ?></a>
    <a href="/mein-bereich/anmelden"><?= te('automatbereich.login_anbieterinnen') ?></a>
    <?php if (($einstellungen['kontakt_email'] ?? '') !== ''): ?><a href="mailto:<?= e($einstellungen['kontakt_email']) ?>"><?= e($einstellungen['kontakt_email']) ?></a><?php endif; ?>
    <a href="/impressum"><?= te('automat.bald_impressum') ?></a>
    <a href="/datenschutz"><?= te('automat.bald_datenschutz') ?></a>
  </nav>
  <div><?= te('automat.layout_nur_fuer_volljaehrige') ?></div>
</div></footer>
</body>
</html>
