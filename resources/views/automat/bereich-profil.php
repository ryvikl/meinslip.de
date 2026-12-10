<?php
use MeinSlip\Http\Formularschutz;
/** @var array $ich @var ?array $meldung */
$bildUrl = !empty($ich['profilbild']) ? '/mein-bereich/bild/profil?v=' . substr((string) $ich['profilbild'], 0, 8) . '&g=480' : null;
?>
<p><a href="/mein-bereich">← <?= te('automatshop.zurueck_zum_bereich') ?></a></p>
<section class="nachricht-kopf"><h1><?= te('automatprofil.profil_bearbeiten') ?></h1></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>

<div class="bild-wahl">
  <?php $bm = ['bild' => $bildUrl, 'anfang' => mb_strtoupper(mb_substr((string) $ich['pseudonym'], 0, 1)), 'hoch' => '/mein-bereich/profilbild', 'weg' => '/mein-bereich/profilbild/loeschen', 'zurueck' => 'profil']; require __DIR__ . '/_bild-menue.php'; ?>
  <div><strong><?= te('automatprofil.profilbild') ?></strong><p class="leise"><?= te('automatprofil.profilbild_hinweis') ?></p></div>
</div>
<form method="post" action="/mein-bereich/profil" class="karte" data-sichern>
  <?= Formularschutz::feld() ?>
  <label for="pseudonym"><?= te('automatbereich.pseudonym') ?></label>
  <input id="pseudonym" type="text" value="<?= e((string) $ich['pseudonym']) ?>" disabled>
  <p class="leise"><?= te('automatbereich.pseudonym_hinweis') ?></p>
  <label for="status"><?= te('automatprofil.status') ?> <span class="leise"><?= te('automatprofil.status_hinweis') ?></span></label>
  <input id="status" name="status" type="text" maxlength="140" value="<?= e((string) ($ich['status_text'] ?? '')) ?>" placeholder="<?= te('automatprofil.status_platzhalter') ?>">
  <label for="vorstellung"><?= te('automatprofil.bio') ?> <span class="leise"><?= te('automatbereich.vorstellung_hinweis') ?></span></label>
  <textarea id="vorstellung" name="vorstellung" maxlength="2000"><?= e((string) $ich['vorstellung']) ?></textarea>
  <fieldset class="standort" data-standort>
    <legend><?= te('automatprofil.ort') ?></legend>
    <p class="leise standort__hinweis"><?= te('automatprofil.region_hinweis') ?></p>
    <div class="standort__zeile">
      <div>
        <label for="land"><?= te('automatsuche.land') ?></label>
        <select id="land" name="land"><?php foreach (\MeinSlip\Domain\Automat\Postleitzahlen::LAENDER as $l): ?><option value="<?= $l ?>"<?= (($ich['land'] ?? 'DE') ?: 'DE') === $l ? ' selected' : '' ?>><?= te('automatsuche.land_' . strtolower($l)) ?></option><?php endforeach; ?></select>
      </div>
      <div>
        <label for="plz"><?= te('automatsuche.plz') ?></label>
        <input id="plz" name="plz" type="text" inputmode="numeric" maxlength="5" autocomplete="postal-code" list="plz-liste" value="<?= e((string) ($ich['plz'] ?? '')) ?>" placeholder="50667">
        <datalist id="plz-liste"></datalist>
      </div>
      <div class="standort__ort">
        <label for="ort"><?= te('automatsuche.ort') ?></label>
        <select id="ort" name="ort"><?php if (($ich['ort'] ?? '') !== '' && $ich['ort'] !== null): ?><option selected><?= e((string) $ich['ort']) ?></option><?php else: ?><option value=""><?= te('automatsuche.ort_leer') ?></option><?php endif; ?></select>
      </div>
    </div>
  </fieldset>
  <label for="schlagworte"><?= te('automatprofil.schlagworte') ?> <span class="leise"><?= te('automatprofil.schlagworte_hinweis') ?></span></label>
  <div class="worte" data-worte data-max="<?= \MeinSlip\Domain\Automat\Profil::MAX_SCHLAGWORTE ?>" data-weg="<?= te('automatprofil.wort_entfernen') ?>">
    <ul class="worte__liste" hidden></ul>
    <input id="schlagworte" name="schlagworte" type="text" maxlength="200" autocapitalize="none" enterkeyhint="done" value="<?= e((string) ($ich['schlagworte'] ?? '')) ?>" placeholder="<?= te('automatprofil.schlagworte_platzhalter') ?>">
  </div>
  <p class="leise"><?= te('automatprofil.schlagworte_tipp') ?></p>
  <label class="haken"><input type="checkbox" name="pause" value="1"<?= !empty($ich['pause']) ? ' checked' : '' ?>><span><?= te('automatprofil.pause') ?></span></label>
  <label for="kontakt"><?= te('automatbereich.kontakt') ?> <span class="leise"><?= te('automatbereich.kontakt_hinweis') ?></span></label>
  <textarea id="kontakt" name="kontakt" maxlength="2000" style="min-height:80px"><?= e((string) $ich['kontakt_intern']) ?></textarea>
  <div class="knoepfe"><button class="knopf" type="submit" data-sichern-knopf><?= te('automatbereich.speichern') ?></button></div>
</form>
<?php $v = ['am' => $ich['verifiziert_am'] ?? null, 'angefragt' => $ich['verifizierung_angefragt_am'] ?? null, 'aktion' => '/mein-bereich/verifizierung', 'text' => 'automatprofil.verifizierung_anbieterin']; require __DIR__ . '/_verifizierung.php'; ?>
