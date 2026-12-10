<?php use MeinSlip\Http\Formularschutz; /** @var array $e */ ?>
<h1><?= te('automatadmin.einstellungen_einstellungen') ?></h1>
<form method="post" action="/admin/einstellungen" data-sichern>
  <?= Formularschutz::feld() ?>
  <div class="zwei-spalten">
    <section class="karte">
      <h2><?= te('automatadmin.einstellungen_automat') ?></h2>
      <label for="preis"><?= te('automatadmin.einstellungen_preis_pro_stueck') ?></label>
      <input id="preis" name="preis" type="text" inputmode="decimal" required value="<?= e(number_format(((int) $e['preis_cent']) / 100, 2, ',', '')) ?>">
      <p class="leise"><?= te('automatbereich.standorte_verschoben') ?> <a href="/admin/standorte"><?= te('automatbereich.standorte') ?></a>.</p>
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
  <button class="knopf" type="submit" style="max-width:320px" data-sichern-knopf><?= te('automatadmin.anbieterin_speichern') ?></button>
</form>
