<?php
use MeinSlip\Http\Formularschutz;
/** @var string $inhalt @var string $titel @var array|null $admin @var array|null $meldung */
?><!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title><?= e($titel) ?> · MeinSlip Admin</title>
<link rel="stylesheet" href="/assets/css/automat.css?v=1">
</head>
<body class="admin">
<header class="kopf"><div class="huelle">
  <div style="width:100%">
    <div class="zeile" style="justify-content:space-between">
      <a class="marke" href="/admin">Mein<span>Slip</span> <span style="color:var(--gedaempft);font-weight:500">Admin</span></a>
      <?php if ($admin !== null): ?>
      <form method="post" action="/admin/abmelden" class="inline"><?= Formularschutz::feld() ?><button class="knopf zweit klein" type="submit">Abmelden</button></form>
      <?php endif; ?>
    </div>
    <?php if ($admin !== null): ?>
    <nav class="haupt" aria-label="Admin">
      <a href="/admin">Übersicht</a>
      <a href="/admin/stuecke">Stücke</a>
      <a href="/admin/anbieterinnen">Anbieterinnen</a>
      <a href="/admin/anfragen">Anfragen</a>
      <a href="/admin/bewerbungen">Bewerbungen</a>
      <a href="/admin/einstellungen">Einstellungen</a>
      <a href="/" target="_blank" rel="noopener">Website ↗</a>
    </nav>
    <?php endif; ?>
  </div>
</div></header>
<main><div class="huelle">
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?= $inhalt ?>
</div></main>
</body>
</html>
