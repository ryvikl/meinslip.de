<?php
use MeinSlip\Http\Formularschutz;
/**
 * Status groß: das Profilbild in der Mitte, darüber die Sprechblase.
 * Im eigenen Bereich ist die Blase ein Textfeld, sonst nur zum Lesen.
 *
 * @var array $p @var ?string $bildUrl @var string $anfang @var string $statusText @var bool $statusMeins
 */
?>
<dialog class="blatt status-blatt" id="status-blatt" aria-label="<?= te('automatprofil.status') ?>">
  <?php if ($statusMeins): ?><form method="post" action="/mein-bereich/status" class="status-blatt__form"><?= Formularschutz::feld() ?><?php else: ?><div class="status-blatt__form"><?php endif; ?>
    <button type="button" class="status-blatt__zu" data-blatt-zu aria-label="<?= te('automatstory.schliessen') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    <div class="status-blatt__mitte">
      <div class="status-blatt__blase">
        <?php if ($statusMeins): ?>
        <label for="status-text" class="versteckt"><?= te('automatprofil.status') ?></label>
        <textarea id="status-text" name="status" rows="1" maxlength="140" data-waechst placeholder="<?= te('automatprofil.status_gedanken') ?>"><?= e($statusText) ?></textarea>
        <?php else: ?><p><?= e($statusText) ?></p><?php endif; ?>
      </div>
      <span class="profil__bild status-blatt__bild"><?php if ($bildUrl !== null): ?><img src="<?= e($bildUrl) ?>" alt=""><?php else: ?><b aria-hidden="true"><?= e($anfang) ?></b><?php endif; ?></span>
      <?php if (!$statusMeins): ?><p class="status-blatt__name"><?= e((string) $p['pseudonym']) ?></p><?php endif; ?>
    </div>
    <?php if ($statusMeins): ?>
    <div class="status-blatt__fuss">
      <?php if ($statusText !== ''): ?><button type="submit" class="status-blatt__weg" form="status-weg"><?= te('automatprofil.status_loeschen') ?></button><?php else: ?><span></span><?php endif; ?>
      <button type="submit" class="knopf"><?= te('automatprofil.status_teilen') ?></button>
    </div>
    <?php endif; ?>
  <?php if ($statusMeins): ?></form><form method="post" action="/mein-bereich/status" id="status-weg"><?= Formularschutz::feld() ?><input type="hidden" name="status" value=""></form><?php else: ?></div><?php endif; ?>
</dialog>
