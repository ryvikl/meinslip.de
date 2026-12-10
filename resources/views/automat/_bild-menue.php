<?php
use MeinSlip\Http\Formularschutz;
/**
 * Profilbild mit Menue: antippen, dann hochladen, ersetzen oder loeschen.
 * Steht nie in einem anderen Formular, es bringt eigene mit.
 *
 * @var array{bild:?string,anfang:string,hoch:string,weg:string,klasse?:string,zurueck?:string} $bm
 */
$bmHat = $bm['bild'] !== null;
?>
<div class="bildmenue-feld">
  <details class="bildmenue" data-menue>
    <summary class="profil__bild<?= e($bm['klasse'] ?? '') ?>" aria-label="<?= te('automatprofil.bild_aendern') ?>"><?php if ($bmHat): ?><img src="<?= e((string) $bm['bild']) ?>" alt=""><?php else: ?><b aria-hidden="true"><?= e($bm['anfang']) ?></b><?php endif; ?></summary>
    <div class="plus__blatt bildmenue__blatt" role="menu">
      <form method="post" action="<?= e($bm['hoch']) ?>" enctype="multipart/form-data" data-sofort data-zuschnitt>
        <?= Formularschutz::feld() ?><input type="hidden" name="zurueck" value="<?= e($bm['zurueck'] ?? '') ?>">
        <label class="plus__punkt" role="menuitem"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h3l1.5-2h7L17 8h3v11H4zM12 16.5a3.5 3.5 0 100-7 3.5 3.5 0 000 7z"/></svg><span><?= te($bmHat ? 'automatprofil.bild_ersetzen' : 'automatprofil.bild_hochladen') ?></span><input type="file" name="profilbild" accept="image/jpeg,image/png,image/webp"></label>
        <noscript><button class="plus__punkt" type="submit"><?= te('automatshop.speichern') ?></button></noscript>
      </form>
      <?php if ($bmHat): ?>
      <form method="post" action="<?= e($bm['weg']) ?>">
        <?= Formularschutz::feld() ?><input type="hidden" name="zurueck" value="<?= e($bm['zurueck'] ?? '') ?>">
        <button class="plus__punkt plus__punkt--rot" type="submit" role="menuitem"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13"/></svg><span><?= te('automatprofil.bild_loeschen') ?></span></button>
      </form>
      <?php endif; ?>
    </div>
  </details>
  <span class="bildmenue__kamera" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 8h3l1.5-2h7L17 8h3v11H4zM12 16.5a3.5 3.5 0 100-7 3.5 3.5 0 000 7z"/></svg></span>
</div>
<dialog class="blatt zuschnitt" id="zuschnitt" aria-labelledby="zuschnitt-titel">
  <header class="blatt__kopf">
    <button type="button" class="blatt__zu" data-zuschnitt-zu><?= te('automatprofil.abbrechen') ?></button>
    <h2 id="zuschnitt-titel"><?= te('automatprofil.zuschnitt_titel') ?></h2>
    <button type="button" class="knopf klein" data-zuschnitt-fertig><?= te('automatprofil.zuschnitt_fertig') ?></button>
  </header>
  <div class="zuschnitt__buehne" data-zuschnitt-buehne><img alt="" draggable="false"><span class="zuschnitt__maske" aria-hidden="true"></span></div>
  <label class="zuschnitt__zoom"><span class="versteckt"><?= te('automatprofil.zuschnitt_zoom') ?></span><input type="range" min="1" max="4" step="0.01" value="1" data-zuschnitt-zoom></label>
  <p class="zuschnitt__hinweis"><?= te('automatprofil.zuschnitt_hinweis') ?></p>
</dialog>
