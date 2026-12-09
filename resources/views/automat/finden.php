<?php /** @var array $einstellungen */ $e = $einstellungen; ?>
<section class="nachricht-kopf">
  <h1>Automat finden</h1>
</section>
<section class="karte">
  <?php require __DIR__ . '/_standort.php'; ?>
  <?php if ($e['karten_link'] !== ''): ?>
  <div class="knoepfe"><a class="knopf" href="<?= e($e['karten_link']) ?>" rel="noopener noreferrer" target="_blank">In Karten-App öffnen</a></div>
  <?php endif; ?>
</section>
<section class="karte">
  <div class="preis"><strong><?= e(geld_kurz((int) $e['preis_cent'])) ?></strong><span>pro Stück</span></div>
  <p class="leise" style="margin:0">Bezahlt wird direkt am Automaten.</p>
</section>
<p><a href="/">← Zur Startseite</a></p>
