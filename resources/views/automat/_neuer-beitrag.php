<?php
use MeinSlip\Http\Formularschutz;
/**
 * »Was gibt's Neues?«: die Zeile zum Antippen und das Blatt zum Schreiben.
 * Steht in der Timeline und im eigenen Profil.
 *
 * @var array $ich die angemeldete Anbieterin
 * @var ?string $postenZurueck wohin es nach dem Posten geht, null = Mein Bereich
 * @var ?string $postenOhneSkript Ziel der Zeile, wenn kein Skript das Blatt öffnet
 */
$ichBild = '<span class="profil__bild profil__bild--klein">' . (!empty($ich['profilbild'])
    ? '<img src="/mein-bereich/bild/profil?v=' . e(substr(md5((string) $ich['profilbild']), 0, 8)) . '&amp;g=160" alt="">'
    : '<b aria-hidden="true">' . e(mb_strtoupper(mb_substr((string) $ich['pseudonym'], 0, 1))) . '</b>') . '</span>';
?>
<a class="posten-zeile" href="<?= e($postenOhneSkript ?? '/mein-bereich#neu') ?>" data-blatt-auf="neuer-beitrag">
  <?= $ichBild ?>
  <span><strong><?= e((string) $ich['pseudonym']) ?></strong><em><?= te('automatprofil.was_gibts_neues') ?></em></span>
</a>
<dialog class="blatt" id="neuer-beitrag" aria-labelledby="neuer-beitrag-titel">
  <form method="post" action="/mein-bereich/beitraege" enctype="multipart/form-data" class="blatt__form">
    <?= Formularschutz::feld() ?><?php if (($postenZurueck ?? null) !== null): ?><input type="hidden" name="zurueck" value="<?= e($postenZurueck) ?>"><?php endif; ?>
    <header class="blatt__kopf">
      <button type="button" class="blatt__zu" data-blatt-zu><?= te('automatprofil.abbrechen') ?></button>
      <h2 id="neuer-beitrag-titel"><?= te('automatprofil.neuer_beitrag') ?></h2>
      <button class="knopf klein" type="submit"><?= te('automatprofil.posten') ?></button>
    </header>
    <div class="blatt__feld">
      <?= $ichBild ?>
      <div>
        <strong><?= e((string) $ich['pseudonym']) ?></strong>
        <label for="blatt-text" class="versteckt"><?= te('automatprofil.neuer_beitrag') ?></label>
        <textarea id="blatt-text" name="text" maxlength="1000" rows="3" placeholder="<?= te('automatprofil.was_gibts_neues') ?>"></textarea>
        <div class="blatt__werkzeug">
          <label class="datei-knopf"><input type="file" name="bild" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"><span><?= te('automatmedien.foto_oder_video') ?></span></label>
          <label class="haekchen"><input type="checkbox" name="nur_follower" value="1"> <?= te('automatmedien.nur_follower') ?></label>
        </div>
      </div>
    </div>
  </form>
</dialog>
