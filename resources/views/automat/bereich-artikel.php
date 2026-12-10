<?php
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Http\Formularschutz;
/** @var ?array $artikel @var array $w @var array $bilder @var ?string $fehler @var ?array $meldung */
$v = static fn (string $k): string => e((string) ($w[$k] ?? ''));
?>
<p><a href="/mein-bereich/shop">← <?= te('automatshop.mein_shop') ?></a></p>
<section class="nachricht-kopf"><h1<?= $artikel === null ? '' : ' data-sichern-zeigt="titel"' ?>><?= $artikel === null ? te('automatshop.neuer_artikel') : e((string) $artikel['titel']) ?></h1></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>

<form method="post" action="/mein-bereich/artikel/<?= $artikel === null ? 'neu' : (int) $artikel['id'] ?>" enctype="multipart/form-data" class="karte"<?= $artikel === null ? '' : ' data-sichern' ?>>
  <?= Formularschutz::feld() ?>
  <label for="titel"><?= te('automatshop.titel') ?></label>
  <input id="titel" name="titel" type="text" maxlength="120" required value="<?= $v('titel') ?>" placeholder="<?= te('automatshop.titel_platzhalter') ?>">
  <label for="preis"><?= te('automatshop.preis') ?> <span class="leise"><?= te('automatshop.preis_hinweis') ?></span></label>
  <input id="preis" name="preis" type="text" inputmode="decimal" required value="<?= $v('preis') ?>" placeholder="35,00">
  <label for="kategorie"><?= te('automatshop.kategorie') ?></label>
  <select id="kategorie" name="kategorie" required>
    <option value=""><?= te('automatshop.kat_waehlen') ?></option>
    <?php foreach (Shop::KATEGORIEN as $k): ?><option value="<?= $k ?>"<?= ($w['kategorie'] ?? '') === $k ? ' selected' : '' ?>><?= te('automatshop.kat_' . $k) ?></option><?php endforeach; ?>
  </select>
  <label for="beschreibung"><?= te('automatshop.beschreibung') ?></label>
  <textarea id="beschreibung" name="beschreibung" maxlength="3000" placeholder="<?= te('automatshop.beschreibung_platzhalter') ?>"><?= $v('beschreibung') ?></textarea>
  <label for="versand"><?= te('automatshop.versand') ?> <span class="leise"><?= te('automatshop.versand_hinweis') ?></span></label>
  <input id="versand" name="versand" type="text" maxlength="200" value="<?= $v('versand') ?>">
  <fieldset class="standort" data-standort>
    <legend><?= te('automatsuche.standort') ?></legend>
    <p class="leise standort__hinweis"><?= te('automatsuche.standort_hinweis') ?></p>
    <div class="standort__zeile">
      <div>
        <label for="land"><?= te('automatsuche.land') ?></label>
        <select id="land" name="land"><?php foreach (\MeinSlip\Domain\Automat\Postleitzahlen::LAENDER as $l): ?><option value="<?= $l ?>"<?= ($w['land'] ?? 'DE') === $l ? ' selected' : '' ?>><?= te('automatsuche.land_' . strtolower($l)) ?></option><?php endforeach; ?></select>
      </div>
      <div>
        <label for="plz"><?= te('automatsuche.plz') ?></label>
        <input id="plz" name="plz" type="text" inputmode="numeric" maxlength="5" autocomplete="off" list="plz-liste" value="<?= $v('plz') ?>" placeholder="80331">
        <datalist id="plz-liste"></datalist>
      </div>
      <div class="standort__ort">
        <label for="ort"><?= te('automatsuche.ort') ?></label>
        <select id="ort" name="ort"><?php if (($w['ort'] ?? '') !== ''): ?><option selected><?= $v('ort') ?></option><?php else: ?><option value=""><?= te('automatsuche.ort_leer') ?></option><?php endif; ?></select>
      </div>
    </div>
    <label class="haken"><input type="checkbox" name="uebergabe" value="1"<?= !empty($w['uebergabe']) ? ' checked' : '' ?>> <span><?= te('automatsuche.uebergabe_moeglich') ?></span></label>
  </fieldset>
  <label for="status"><?= te('automatshop.status') ?></label>
  <select id="status" name="status">
    <?php foreach (Shop::STATUS as $s): ?><option value="<?= $s ?>"<?= ($w['status'] ?? '') === $s ? ' selected' : '' ?>><?= te('automatshop.status_' . $s) ?></option><?php endforeach; ?>
  </select>

  <label for="fotos"><?= te('automatshop.fotos') ?> <span class="leise"><?= te('automatshop.fotos_hinweis') ?></span></label>
  <?php if ($bilder !== []): ?>
  <ul class="foto-leiste">
    <?php foreach ($bilder as $b): ?><li><img src="/mein-bereich/artikel-bild/<?= (int) $b['id'] ?>?g=480" alt=""><button class="knopf klein zweit" type="submit" form="foto-<?= (int) $b['id'] ?>"><?= te('automatshop.foto_entfernen') ?></button></li><?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <input id="fotos" name="fotos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
  <button class="knopf" type="submit"<?= $artikel === null ? '' : ' data-sichern-knopf' ?>><?= te('automatshop.speichern_und_weiter') ?></button>
</form>
<?php foreach ($bilder as $b): ?>
<form method="post" action="/mein-bereich/artikel-bild/<?= (int) $b['id'] ?>/loeschen" id="foto-<?= (int) $b['id'] ?>" hidden><?= Formularschutz::feld() ?></form>
<?php endforeach; ?>

<?php if ($artikel !== null): ?>
<section class="abschnitt" id="automat">
  <h2><?= te('automatbereich.automat_titel') ?></h2>
  <div class="karte">
  <?php if (($stueck ?? null) === null): ?>
    <p><?= te('automatbereich.automat_text') ?></p>
    <ol class="anleitung">
      <li><?= te('automatbereich.automat_schritt_1') ?></li>
      <li><?= te('automatbereich.automat_schritt_2') ?></li>
      <li><?= te('automatbereich.automat_schritt_3') ?></li>
    </ol>
    <?php if (($automaten ?? []) === []): ?>
    <p class="leise"><?= te('automatbereich.automat_keiner') ?></p>
    <?php else: ?>
    <form method="post" action="/mein-bereich/artikel/<?= (int) $artikel['id'] ?>/automat"><?= Formularschutz::feld() ?>
      <label for="standort_id"><?= te('automatbereich.automat_welcher') ?></label>
      <select id="standort_id" name="standort_id" required>
        <?php foreach ($automaten as $o): ?><option value="<?= (int) $o['id'] ?>"><?= e((string) $o['name']) ?></option><?php endforeach; ?>
      </select>
      <div class="knoepfe"><button class="knopf zweit" type="submit"><?= te('automatbereich.automat_anmelden') ?></button></div>
    </form>
    <?php endif; ?>
  <?php else: ?>
    <p><span class="marke-klein automat-marke"><?= te('automatbereich.automat_marke') ?> · <?= te('automatbereich.stueck_status_' . $stueck['status']) ?></span><?= $stueck['standort_name'] ? ' ' . e((string) $stueck['standort_name']) : '' ?></p>
    <p class="leise"><?= te('automatbereich.stueck_hinweis_' . $stueck['status']) ?></p>
    <div class="zeile-knoepfe">
      <a class="knopf klein zweit" href="/mein-bereich/stuecke/<?= (int) $stueck['id'] ?>"><?= te('automatbereich.automat_nachricht') ?></a>
      <a class="knopf klein zweit" href="/mein-bereich/stuecke/<?= (int) $stueck['id'] ?>/etikett" target="_blank" rel="noopener"><?= te('automatbereich.automat_etikett') ?></a>
      <?php if ($stueck['status'] === \MeinSlip\Domain\Automat\Stuecke::ENTWURF): ?>
      <form method="post" action="/mein-bereich/artikel/<?= (int) $artikel['id'] ?>/automat-zurueck"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit"><?= te('automatbereich.automat_zurueck') ?></button></form>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  </div>
</section>
<form method="post" action="/mein-bereich/artikel/<?= (int) $artikel['id'] ?>/loeschen" class="nach-karte"><?= Formularschutz::feld() ?>
  <button class="knopf klein zweit" type="submit" data-frage="<?= te('automatshop.frage_artikel_loeschen') ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatshop.artikel_loeschen') ?></button>
</form>
<?php endif; ?>
