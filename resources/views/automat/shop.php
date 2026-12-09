<?php
use MeinSlip\Http\Formularschutz;
/** @var array $shop @var array $artikel @var ?array $meldung @var ?array $konto */
$slug = (string) $shop['shop_slug'];
?>
<section class="nachricht-kopf">
  <p class="vorzeile"><?= te('automatshop.shop') ?></p>
  <h1><?= e((string) $shop['pseudonym']) ?></h1>
  <?php if (trim((string) $shop['vorstellung']) !== ''): ?><p class="mehrzeilig"><?= e((string) $shop['vorstellung']) ?></p><?php endif; ?>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($konto === null): ?>
<div class="karte shop-hinweis"><p><?= te('automatshop.fotos_nur_mit_konto') ?></p>
  <div class="zeile-knoepfe"><a class="knopf klein" href="<?= e('/konto/registrieren?weiter=/shop/' . $slug) ?>"><?= te('automatshop.konto_anlegen') ?></a><a class="knopf klein zweit" href="<?= e('/konto/anmelden?weiter=/shop/' . $slug) ?>"><?= te('automatshop.anmelden') ?></a></div>
</div>
<?php endif; ?>

<?php if ($artikel === []): ?><div class="karte"><p><?= te('automatshop.shop_leer') ?></p></div><?php else: ?>
<?php $liste = $artikel; require __DIR__ . '/_artikel-raster.php'; ?>
<?php endif; ?>

<?php if ($konto !== null): ?>
<form method="post" action="<?= e('/shop/' . $slug . '/nachricht') ?>" class="karte">
  <?= Formularschutz::feld() ?>
  <label for="text"><?= te('automatshop.nachricht_an', ['name' => (string) $shop['pseudonym']]) ?></label>
  <textarea id="text" name="text" maxlength="4000" required placeholder="<?= te('automatshop.nachricht_platzhalter') ?>"></textarea>
  <button class="knopf" type="submit"><?= te('automatshop.senden') ?></button>
</form>
<?php endif; ?>
