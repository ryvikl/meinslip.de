<?php
/** Kopf der Statistikseiten: Reiter und Zeitraum. @var int $tage @var string $reiter @var ?string $besucher */
$zeitraeume = [1 => te('automatadmin.stat_heute'), 7 => te('automatadmin.stat_tage', ['anzahl' => 7]), 30 => te('automatadmin.stat_tage', ['anzahl' => 30]), 90 => te('automatadmin.stat_tage', ['anzahl' => 90])];
$basis = $reiter === 'protokoll' ? '/admin/statistik/protokoll' : '/admin/statistik';
?>
<header class="v-kopf">
  <div>
    <h1><?= te('automatadmin.stat_statistik') ?></h1>
    <p class="leise"><?= te('automatadmin.stat_unterzeile') ?></p>
  </div>
  <a class="knopf klein zweit" href="/admin/statistik/export?tage=<?= $tage ?>"><?= te('automatadmin.stat_export') ?></a>
</header>
<div class="s-leiste">
  <nav class="zeile" aria-label="<?= te('automatadmin.stat_ansicht') ?>">
    <a href="/admin/statistik?tage=<?= $tage ?>"<?= $reiter === 'uebersicht' ? ' aria-current="page"' : '' ?>><?= te('automatadmin.stat_auswertung') ?></a>
    <a href="/admin/statistik/protokoll?tage=<?= $tage ?>"<?= $reiter === 'protokoll' ? ' aria-current="page"' : '' ?>><?= te('automatadmin.stat_protokoll') ?></a>
  </nav>
  <?php if (empty($besucher)): ?>
  <nav class="zeile" aria-label="<?= te('automatadmin.stat_zeitraum') ?>">
    <?php foreach ($zeitraeume as $n => $name): ?>
    <a href="<?= $basis ?>?tage=<?= $n ?>"<?= $tage === $n ? ' aria-current="true"' : '' ?>><?= $name ?></a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>
</div>
