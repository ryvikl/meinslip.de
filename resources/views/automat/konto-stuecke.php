<?php
use MeinSlip\Domain\Automat\Zeit;
/** @var list<array<string,mixed>> $stuecke */
?>
<section class="nachricht-kopf">
  <h1><?= te('automat.code_meine_stuecke') ?></h1>
  <p class="leise"><?= te('automatprofil.stuecke_einleitung') ?></p>
</section>
<?php if ($stuecke === []): ?>
<p class="leer"><?= te('automat.konto_du_hast_noch_kein') ?></p>
<?php endif; ?>
<?php foreach ($stuecke as $s): ?>
<a class="karte" href="/s/<?= e((string) $s['code']) ?>" style="display:block;text-decoration:none;color:inherit">
  <strong><?= te('automat.konto_nachricht_von') ?> <?= e((string) $s['pseudonym']) ?></strong>
  <div class="leise"><?= e((string) $s['artikelnummer']) ?> <?= te('automat.konto_freigeschaltet_am') ?> <?= e(Zeit::anzeigen((string) $s['eingeloest_am'])) ?></div>
</a>
<?php endforeach; ?>
