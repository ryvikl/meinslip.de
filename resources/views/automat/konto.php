<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $konto @var array $stuecke */
?>
<section class="nachricht-kopf">
  <h1>Meine Stücke</h1>
  <p class="leise">Angemeldet als <?= e((string) $konto['email']) ?></p>
</section>
<?php if ($stuecke === []): ?>
<div class="karte"><p style="margin:0">Du hast noch kein Stück freigeschaltet. Scanne den QR-Code aus deiner Verpackung.</p></div>
<?php endif; ?>
<?php foreach ($stuecke as $s): ?>
<a class="karte" href="/s/<?= e((string) $s['code']) ?>" style="display:block;text-decoration:none;color:inherit">
  <strong>Nachricht von <?= e((string) $s['pseudonym']) ?></strong>
  <div class="leise"><?= e((string) $s['artikelnummer']) ?> · freigeschaltet am <?= e(Zeit::anzeigen((string) $s['eingeloest_am'])) ?></div>
</a>
<?php endforeach; ?>
<form method="post" action="/konto/abmelden" class="knoepfe"><?= Formularschutz::feld() ?><button class="knopf zweit" type="submit">Abmelden</button></form>
