<?php use MeinSlip\Http\Formularschutz; /** @var array $e */ ?>
<h1><?= te('automatadmin.einstellungen_einstellungen') ?></h1>
<form method="post" action="/admin/einstellungen">
  <?= Formularschutz::feld() ?>
  <div class="zwei-spalten">
    <section class="karte">
      <h2><?= te('automatadmin.einstellungen_automat') ?></h2>
      <label for="preis"><?= te('automatadmin.einstellungen_preis_pro_stueck') ?></label>
      <input id="preis" name="preis" type="text" inputmode="decimal" required value="<?= e(number_format(((int) $e['preis_cent']) / 100, 2, ',', '')) ?>">
      <label for="standort_name"><?= te('automatadmin.einstellungen_standort_name') ?></label>
      <input id="standort_name" name="standort_name" type="text" maxlength="120" value="<?= e($e['standort_name']) ?>" placeholder="<?= te('automatadmin.einstellungen_z_b_kiosk_am') ?>">
      <label for="standort_adresse"><?= te('automatadmin.einstellungen_adresse') ?></label>
      <textarea id="standort_adresse" name="standort_adresse" maxlength="300" style="min-height:80px"><?= e($e['standort_adresse']) ?></textarea>
      <label for="standort_hinweis"><?= te('automatadmin.einstellungen_hinweis_zum_finden') ?> <span class="leise"><?= te('automatadmin.einstellungen_optional') ?></span></label>
      <textarea id="standort_hinweis" name="standort_hinweis" maxlength="600" style="min-height:80px"><?= e($e['standort_hinweis']) ?></textarea>
      <label for="karten_link"><?= te('automatadmin.einstellungen_kartenlink') ?> <span class="leise"><?= te('automatadmin.einstellungen_optional_https') ?></span></label>
      <input id="karten_link" name="karten_link" type="url" value="<?= e($e['karten_link']) ?>">
      <label for="oeffnungszeiten"><?= te('automatadmin.einstellungen_oeffnungszeiten') ?> <span class="leise"><?= te('automatadmin.einstellungen_leer_lassen_wenn_rund') ?></span></label>
      <textarea id="oeffnungszeiten" name="oeffnungszeiten" maxlength="600" style="min-height:80px" placeholder="<?= te('automatadmin.einstellungen_mosa_822_uhr') ?>"><?= e($e['oeffnungszeiten']) ?></textarea>
      <label for="kontakt_email"><?= te('automatadmin.einstellungen_oeffentliche_kontaktadresse') ?> <span class="leise"><?= te('automatadmin.einstellungen_optional_z_b_fuer') ?></span></label>
      <input id="kontakt_email" name="kontakt_email" type="email" value="<?= e($e['kontakt_email']) ?>">
      <label for="anbieterin_verguetung"><?= te('automatadmin.einstellungen_verguetung_fuer_anbieterinnen') ?> <span class="leise"><?= te('automatadmin.einstellungen_erscheint_auf_anbieterin_werden') ?></span></label>
      <textarea id="anbieterin_verguetung" name="anbieterin_verguetung" maxlength="2000" style="min-height:80px" placeholder="<?= te('automatadmin.einstellungen_pro_verkauftem_stueck_bekommst') ?>"><?= e($e['anbieterin_verguetung']) ?></textarea>
    </section>
    <section class="karte">
      <h2><?= te('automatadmin.einstellungen_rechtstexte') ?></h2>
      <p class="leise"><?= te('automatadmin.einstellungen_pflicht_vor_der_veroeffentlichung') ?></p>
      <label for="impressum"><?= te('automatadmin.einstellungen_impressum') ?></label>
      <textarea id="impressum" name="impressum" style="min-height:200px"><?= e($e['impressum']) ?></textarea>
      <label for="datenschutz"><?= te('automatadmin.einstellungen_datenschutzerklaerung') ?></label>
      <textarea id="datenschutz" name="datenschutz" style="min-height:260px"><?= e($e['datenschutz']) ?></textarea>
    </section>
  </div>
  <button class="knopf" type="submit" style="max-width:320px"><?= te('automatadmin.anbieterin_speichern') ?></button>
</form>
