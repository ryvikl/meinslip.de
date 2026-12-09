<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $konto @var array $stuecke @var int $ungelesen @var ?array $meldung */
?>
<section class="nachricht-kopf">
  <h1><?= te('automatshop.mein_konto') ?></h1>
  <p class="leise"><?= te('automat.konto_angemeldet_als') ?> <?= e((string) $konto['email']) ?></p>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<a class="karte" href="/konto/nachrichten" style="display:block;text-decoration:none;color:inherit">
  <strong><?= te('automatshop.nachrichten') ?></strong>
  <?php if ($ungelesen > 0): ?><span class="marke-klein warn"><?= te('automatshop.neu_anzahl', ['anzahl' => (string) $ungelesen]) ?></span><?php endif; ?>
</a>
<h2><?= te('automat.code_meine_stuecke') ?></h2>
<?php if ($stuecke === []): ?>
<div class="karte"><p style="margin:0"><?= te('automat.konto_du_hast_noch_kein') ?></p></div>
<?php endif; ?>
<?php foreach ($stuecke as $s): ?>
<a class="karte" href="/s/<?= e((string) $s['code']) ?>" style="display:block;text-decoration:none;color:inherit">
  <strong><?= te('automat.konto_nachricht_von') ?> <?= e((string) $s['pseudonym']) ?></strong>
  <div class="leise"><?= e((string) $s['artikelnummer']) ?> <?= te('automat.konto_freigeschaltet_am') ?> <?= e(Zeit::anzeigen((string) $s['eingeloest_am'])) ?></div>
</a>
<?php endforeach; ?>
<form method="post" action="/konto/name" class="karte">
  <?= Formularschutz::feld() ?>
  <label for="name"><?= te('automatshop.dein_name') ?></label>
  <input id="name" name="name" type="text" maxlength="40" value="<?= e((string) ($konto['name'] ?? '')) ?>">
  <p class="leise"><?= te('automatshop.dein_name_hinweis') ?></p>
  <button class="knopf zweit" type="submit"><?= te('automatshop.speichern') ?></button>
</form>
<form method="post" action="/konto/abmelden" class="knoepfe"><?= Formularschutz::feld() ?><button class="knopf zweit" type="submit"><?= te('automat.konto_abmelden') ?></button></form>
