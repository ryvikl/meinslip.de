<?php
use MeinSlip\Http\Formularschutz;
/**
 * Adminbereich: Seitenleiste am Desktop, Leiste oben am Handy.
 *
 * @var string $inhalt @var string $titel @var array|null $admin @var array|null $meldung
 * @var array{anfragen:int,bewerbungen:int} $offen @var string $pfad
 */
$punkte = [
    ['/admin', te('automatadmin.layout_uebersicht'), 0],
    ['/admin/stuecke', te('automatadmin.anbieterin_stuecke'), 0],
    ['/admin/standorte', te('automatbereich.standorte'), 0],
    ['/admin/anbieterinnen', te('automatadmin.anbieterinnen_anbieterinnen'), (int) ($offen['shops'] ?? 0)],
    ['/admin/verifizierung', te('automatprofil.verifizierung'), (int) ($offen['verifizierung'] ?? 0)],
    ['/admin/meldungen', te('automatgemeinschaft.meldungen'), (int) ($offen['meldungen'] ?? 0)],
    ['/admin/artikel', te('automatshop.shop_artikel'), 0],
    ['/admin/mail', te('automatmail.postfach'), 0],
    ['/admin/anfragen', te('automatadmin.anfragen_anfragen'), (int) ($offen['anfragen'] ?? 0)],
    ['/admin/bewerbungen', te('automatadmin.bewerbungen_bewerbungen'), (int) ($offen['bewerbungen'] ?? 0)],
    ['/admin/statistik', te('automatadmin.stat_statistik'), 0],
    ['/admin/einstellungen', te('automatadmin.einstellungen_einstellungen'), 0],
];
$aktiv = static fn (string $ziel): bool => $ziel === '/admin'
    ? rtrim($pfad ?? '', '/') === '/admin'
    : str_starts_with($pfad ?? '', $ziel) || ($ziel === '/admin/stuecke' && str_starts_with($pfad ?? '', '/admin/etiketten'));
$hier = te('automatadmin.nav_menue');
$offenGesamt = 0;
foreach ($punkte as [$ziel, $name, $zahl]) {
    $offenGesamt += $zahl;
    if ($aktiv($ziel)) {
        $hier = $name;
    }
}
?><!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<meta name="theme-color" content="#f5f5f7">
<title><?= e($titel) ?> <?= te('automatadmin.layout_meinslip_admin') ?></title>
<link rel="stylesheet" href="/assets/css/verwaltung.css?v=6">
<script src="/assets/js/verwaltung.js?v=1" defer></script>
<link rel="icon" href="/assets/symbole/app-icon.png">
</head>
<body class="<?= $admin !== null ? 'v' : 'v v--gast' ?>">
<?php if ($admin !== null): ?>
<aside class="v-seite">
  <a class="v-marke" href="/admin"><b><?= marke() ?></b><small><?= te('automatadmin.layout_admin') ?></small></a>
  <button class="v-menueknopf" type="button" aria-expanded="false" aria-controls="v-nav" aria-label="<?= te('automatadmin.nav_menue') ?>: <?= $hier ?>"><span><?= $hier ?></span><?php if ($offenGesamt > 0): ?><b><?= $offenGesamt ?></b><?php endif; ?><i aria-hidden="true"></i></button>
  <nav class="v-nav" id="v-nav" aria-label="<?= te('automatadmin.nav_menue') ?>">
    <?php foreach ($punkte as [$ziel, $name, $zahl]): ?>
    <a href="<?= e($ziel) ?>"<?= $aktiv($ziel) ? ' aria-current="page"' : '' ?>><span><?= $name ?></span><?php if ($zahl > 0): ?><b><?= $zahl ?></b><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="v-seite__fuss">
    <a href="/" target="_blank" rel="noopener"><?= te('automatadmin.layout_website') ?></a>
    <a href="/admin/passwort"<?= $aktiv('/admin/passwort') ? ' aria-current="page"' : '' ?>><?= te('automatadmin.passwort_passwort_aendern') ?></a>
    <form method="post" action="/admin/abmelden"><?= Formularschutz::feld() ?><button type="submit"><?= te('automatadmin.layout_abmelden') ?></button></form>
  </div>
</aside>
<?php else: ?>
<header class="v-gastkopf"><a class="v-marke" href="/admin"><b><?= marke() ?></b><small><?= te('automatadmin.layout_admin') ?></small></a></header>
<?php endif; ?>
<main class="v-inhalt">
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?= $inhalt ?>
</main>
<?php require dirname(__DIR__) . '/_sofort.php'; ?>
</body>
</html>
