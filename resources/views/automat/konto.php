<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $konto @var array $stuecke */
?>
<section class="nachricht-kopf">
  <h1><?= te('automat.code_meine_stuecke') ?></h1>
  <p class="leise"><?= te('automat.konto_angemeldet_als') ?> <?= e((string) $konto['email']) ?></p>
</section>
<?php if ($stuecke === []): ?>
<div class="karte"><p style="margin:0"><?= te('automat.konto_du_hast_noch_kein') ?></p></div>
<?php endif; ?>
<?php foreach ($stuecke as $s): ?>
<a class="karte" href="/s/<?= e((string) $s['code']) ?>" style="display:block;text-decoration:none;color:inherit">
  <strong><?= te('automat.konto_nachricht_von') ?> <?= e((string) $s['pseudonym']) ?></strong>
  <div class="leise"><?= e((string) $s['artikelnummer']) ?> <?= te('automat.konto_freigeschaltet_am') ?> <?= e(Zeit::anzeigen((string) $s['eingeloest_am'])) ?></div>
</a>
<?php endforeach; ?>
<form method="post" action="/konto/abmelden" class="knoepfe"><?= Formularschutz::feld() ?><button class="knopf zweit" type="submit"><?= te('automat.konto_abmelden') ?></button></form>
