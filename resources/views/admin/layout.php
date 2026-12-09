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
<title><?= e($titel) ?> <?= te('automatadmin.layout_meinslip_admin') ?></title>
<link rel="stylesheet" href="/assets/css/automat.css?v=3">
</head>
<body class="admin">
<header class="kopf"><div class="huelle">
  <div style="width:100%">
    <div class="zeile" style="justify-content:space-between">
      <a class="marke" href="/admin"><?= marke() ?> <span style="color:var(--gedaempft);font-weight:500"><?= te('automatadmin.layout_admin') ?></span></a>
      <?php if ($admin !== null): ?>
      <form method="post" action="/admin/abmelden" class="inline"><?= Formularschutz::feld() ?><button class="knopf zweit klein" type="submit"><?= te('automatadmin.layout_abmelden') ?></button></form>
      <?php endif; ?>
    </div>
    <?php if ($admin !== null): ?>
    <nav class="haupt" aria-label="<?= te('automatadmin.layout_admin') ?>">
      <a href="/admin"><?= te('automatadmin.layout_uebersicht') ?></a>
      <a href="/admin/stuecke"><?= te('automatadmin.anbieterin_stuecke') ?></a>
      <a href="/admin/standorte"><?= te('automatbereich.standorte') ?></a>
      <a href="/admin/anbieterinnen"><?= te('automatadmin.anbieterinnen_anbieterinnen') ?></a>
      <a href="/admin/mail"><?= te('automatmail.postfach') ?></a>
      <a href="/admin/anfragen"><?= te('automatadmin.anfragen_anfragen') ?></a>
      <a href="/admin/bewerbungen"><?= te('automatadmin.bewerbungen_bewerbungen') ?></a>
      <a href="/admin/einstellungen"><?= te('automatadmin.einstellungen_einstellungen') ?></a>
      <a href="/" target="_blank" rel="noopener"><?= te('automatadmin.layout_website') ?></a>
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
