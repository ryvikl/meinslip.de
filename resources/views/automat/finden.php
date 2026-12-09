<?php /** @var array $einstellungen */ $e = $einstellungen; ?>
<section class="nachricht-kopf">
  <h1><?= te('automat.finden_automat_finden') ?></h1>
</section>
<section class="karte">
  <?php require __DIR__ . '/_standort.php'; ?>
  <?php if ($e['karten_link'] !== ''): ?>
  <div class="knoepfe"><a class="knopf" href="<?= e($e['karten_link']) ?>" rel="noopener noreferrer" target="_blank"><?= te('automat.finden_in_karten_app_oeffnen') ?></a></div>
  <?php endif; ?>
</section>
<section class="karte">
  <div class="preis"><strong><?= e(geld_kurz((int) $e['preis_cent'])) ?></strong><span><?= te('automat.finden_pro_stueck') ?></span></div>
  <p class="leise" style="margin:0"><?= te('automat.finden_bezahlt_wird_direkt_am') ?></p>
</section>
<p><a href="/"><?= te('automat.code_zur_startseite') ?></a></p>
