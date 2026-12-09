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
<link rel="stylesheet" href="/assets/css/automat.css?v=1">
<link rel="icon" href="/assets/symbole/app-icon.png">
</head>
<body>
<?php if ($vorschau): ?>
<div class="vorschau-band">Vorschau – noch nicht veröffentlicht.
  <form method="post" action="/vorschau-beenden"><?= Formularschutz::feld() ?><button type="submit">Vorschau beenden</button></form>
</div>
<?php endif; ?>
<header class="kopf"><div class="huelle"><a class="marke" href="/">Mein<span>Slip</span></a>
  <?php if (($konto ?? null) !== null): ?><a href="/konto" style="font-weight:500;text-decoration:none">Meine Stücke</a><?php endif; ?>
</div></header>
<main><div class="huelle">
<?= $inhalt ?>
</div></main>
<footer class="fuss"><div class="huelle">
  <nav aria-label="Rechtliches">
    <a href="/automat">Automat finden</a>
    <a href="/anbieterin-werden">Anbieterin werden</a>
    <a href="/impressum">Impressum</a>
    <a href="/datenschutz">Datenschutz</a>
  </nav>
  <div>Nur für Volljährige.</div>
</div></footer>
</body>
</html>
