<?php
use MeinSlip\Http\Formularschutz;
/** @var array $ich @var ?array $meldung */
$bildUrl = !empty($ich['profilbild']) ? '/mein-bereich/bild/profil?v=' . substr((string) $ich['profilbild'], 0, 8) : null;
?>
<p><a href="/mein-bereich">← <?= te('automatshop.zurueck_zum_bereich') ?></a></p>
<section class="nachricht-kopf"><h1><?= te('automatprofil.profil_bearbeiten') ?></h1></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>

<form method="post" action="/mein-bereich/profil" enctype="multipart/form-data" class="karte">
  <?= Formularschutz::feld() ?>
  <div class="bild-wahl">
    <span class="profil__bild"><?php if ($bildUrl !== null): ?><img src="<?= e($bildUrl) ?>" alt=""><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $ich['pseudonym'], 0, 1))) ?></b><?php endif; ?></span>
    <div>
      <label for="profilbild"><?= te('automatprofil.profilbild') ?></label>
      <input id="profilbild" name="profilbild" type="file" accept="image/jpeg,image/png,image/webp">
      <p class="leise"><?= te('automatprofil.profilbild_hinweis') ?></p>
    </div>
  </div>
  <label for="pseudonym"><?= te('automatbereich.pseudonym') ?></label>
  <input id="pseudonym" type="text" value="<?= e((string) $ich['pseudonym']) ?>" disabled>
  <p class="leise"><?= te('automatbereich.pseudonym_hinweis') ?></p>
  <label for="status"><?= te('automatprofil.status') ?> <span class="leise"><?= te('automatprofil.status_hinweis') ?></span></label>
  <input id="status" name="status" type="text" maxlength="140" value="<?= e((string) ($ich['status_text'] ?? '')) ?>" placeholder="<?= te('automatprofil.status_platzhalter') ?>">
  <label for="vorstellung"><?= te('automatprofil.bio') ?> <span class="leise"><?= te('automatbereich.vorstellung_hinweis') ?></span></label>
  <textarea id="vorstellung" name="vorstellung" maxlength="2000"><?= e((string) $ich['vorstellung']) ?></textarea>
  <label for="ort"><?= te('automatprofil.ort') ?> <span class="leise"><?= te('automatprofil.ort_hinweis') ?></span></label>
  <input id="ort" name="ort" type="text" maxlength="60" value="<?= e((string) ($ich['ort'] ?? '')) ?>">
  <label for="schlagworte"><?= te('automatprofil.schlagworte') ?> <span class="leise"><?= te('automatprofil.schlagworte_hinweis') ?></span></label>
  <input id="schlagworte" name="schlagworte" type="text" maxlength="200" value="<?= e((string) ($ich['schlagworte'] ?? '')) ?>">
  <label class="haken"><input type="checkbox" name="pause" value="1"<?= !empty($ich['pause']) ? ' checked' : '' ?>><span><?= te('automatprofil.pause') ?></span></label>
  <label for="kontakt"><?= te('automatbereich.kontakt') ?> <span class="leise"><?= te('automatbereich.kontakt_hinweis') ?></span></label>
  <textarea id="kontakt" name="kontakt" maxlength="2000" style="min-height:80px"><?= e((string) $ich['kontakt_intern']) ?></textarea>
  <div class="knoepfe"><button class="knopf" type="submit"><?= te('automatbereich.speichern') ?></button></div>
</form>
<?php $v = ['am' => $ich['verifiziert_am'] ?? null, 'angefragt' => $ich['verifizierung_angefragt_am'] ?? null, 'aktion' => '/mein-bereich/verifizierung', 'text' => 'automatprofil.verifizierung_anbieterin']; require __DIR__ . '/_verifizierung.php'; ?>
<?php if ($bildUrl !== null): ?>
<form method="post" action="/mein-bereich/profilbild/loeschen" class="inline"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit"><?= te('automatprofil.bild_entfernen') ?></button></form>
<?php endif; ?>
