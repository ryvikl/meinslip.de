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
      <form method="post" action="<?= e($bm['hoch']) ?>" enctype="multipart/form-data" data-sofort>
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
  <?php if (!empty($bm['zahn'])): ?><a class="bildmenue__zahn" href="<?= e((string) $bm['zahn']) ?>" aria-label="<?= te('automatprofil.einstellungen') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 11-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 11-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 112.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 112.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg></a><?php endif; ?>
</div>
