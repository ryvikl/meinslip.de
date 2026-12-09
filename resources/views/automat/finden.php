<?php /** @var array $einstellungen @var array $standorte */ $e = $einstellungen; $mitDetails = true; ?>
<section class="nachricht-kopf">
  <h1><?= te('automat.finden_automat_finden') ?></h1>
  <?php if (count($standorte) > 1): ?><p class="leise"><?= te('automatbereich.anzahl_automaten', ['anzahl' => (string) count($standorte)]) ?></p><?php endif; ?>
</section>
<section class="karte">
  <?php require __DIR__ . '/_standort.php'; ?>
</section>
<section class="karte">
  <p class="leise" style="margin:0"><?= te('automat.finden_bezahlt_wird_direkt_am') ?></p>
</section>
<p><a href="/"><?= te('automat.code_zur_startseite') ?></a></p>
