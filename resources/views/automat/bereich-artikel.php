<?php
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Http\Formularschutz;
/** @var ?array $artikel @var array $w @var array $bilder @var ?string $fehler @var ?array $meldung */
$v = static fn (string $k): string => e((string) ($w[$k] ?? ''));
?>
<p><a href="/mein-bereich/shop">← <?= te('automatshop.mein_shop') ?></a></p>
<section class="nachricht-kopf"><h1><?= $artikel === null ? te('automatshop.neuer_artikel') : e((string) $artikel['titel']) ?></h1></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>

<form method="post" action="/mein-bereich/artikel/<?= $artikel === null ? 'neu' : (int) $artikel['id'] ?>" enctype="multipart/form-data" class="karte">
  <?= Formularschutz::feld() ?>
  <label for="titel"><?= te('automatshop.titel') ?></label>
  <input id="titel" name="titel" type="text" maxlength="120" required value="<?= $v('titel') ?>" placeholder="<?= te('automatshop.titel_platzhalter') ?>">
  <label for="preis"><?= te('automatshop.preis') ?> <span class="leise"><?= te('automatshop.preis_hinweis') ?></span></label>
  <input id="preis" name="preis" type="text" inputmode="decimal" required value="<?= $v('preis') ?>" placeholder="35,00">
  <label for="beschreibung"><?= te('automatshop.beschreibung') ?></label>
  <textarea id="beschreibung" name="beschreibung" maxlength="3000" placeholder="<?= te('automatshop.beschreibung_platzhalter') ?>"><?= $v('beschreibung') ?></textarea>
  <label for="versand"><?= te('automatshop.versand') ?> <span class="leise"><?= te('automatshop.versand_hinweis') ?></span></label>
  <input id="versand" name="versand" type="text" maxlength="200" value="<?= $v('versand') ?>">
  <label for="status"><?= te('automatshop.status') ?></label>
  <select id="status" name="status">
    <?php foreach (Shop::STATUS as $s): ?><option value="<?= $s ?>"<?= ($w['status'] ?? '') === $s ? ' selected' : '' ?>><?= te('automatshop.status_' . $s) ?></option><?php endforeach; ?>
  </select>

  <label for="fotos"><?= te('automatshop.fotos') ?> <span class="leise"><?= te('automatshop.fotos_hinweis') ?></span></label>
  <?php if ($bilder !== []): ?>
  <ul class="foto-leiste">
    <?php foreach ($bilder as $b): ?><li><img src="/mein-bereich/artikel-bild/<?= (int) $b['id'] ?>" alt=""><button class="knopf klein zweit" type="submit" form="foto-<?= (int) $b['id'] ?>"><?= te('automatshop.foto_entfernen') ?></button></li><?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <input id="fotos" name="fotos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
  <button class="knopf" type="submit"><?= te('automatshop.speichern_und_weiter') ?></button>
</form>
<?php foreach ($bilder as $b): ?>
<form method="post" action="/mein-bereich/artikel-bild/<?= (int) $b['id'] ?>/loeschen" id="foto-<?= (int) $b['id'] ?>" hidden><?= Formularschutz::feld() ?></form>
<?php endforeach; ?>

<?php if ($artikel !== null): ?>
<form method="post" action="/mein-bereich/artikel/<?= (int) $artikel['id'] ?>/loeschen" class="inline"><?= Formularschutz::feld() ?>
  <button class="knopf klein zweit" type="submit" data-frage="<?= te('automatshop.frage_artikel_loeschen') ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatshop.artikel_loeschen') ?></button>
</form>
<?php endif; ?>
