<?php use MeinSlip\Http\Formularschutz; /** @var array $e */ ?>
<h1>Einstellungen</h1>
<form method="post" action="/admin/einstellungen">
  <?= Formularschutz::feld() ?>
  <div class="zwei-spalten">
    <section class="karte">
      <h2>Automat</h2>
      <label for="preis">Preis pro Stück (€)</label>
      <input id="preis" name="preis" type="text" inputmode="decimal" required value="<?= e(number_format(((int) $e['preis_cent']) / 100, 2, ',', '')) ?>">
      <label for="standort_name">Standort, Name</label>
      <input id="standort_name" name="standort_name" type="text" maxlength="120" value="<?= e($e['standort_name']) ?>" placeholder="z. B. Kiosk am Bahnhof">
      <label for="standort_adresse">Adresse</label>
      <textarea id="standort_adresse" name="standort_adresse" maxlength="300" style="min-height:80px"><?= e($e['standort_adresse']) ?></textarea>
      <label for="standort_hinweis">Hinweis zum Finden <span class="leise">(optional)</span></label>
      <textarea id="standort_hinweis" name="standort_hinweis" maxlength="600" style="min-height:80px"><?= e($e['standort_hinweis']) ?></textarea>
      <label for="karten_link">Kartenlink <span class="leise">(optional, https://…)</span></label>
      <input id="karten_link" name="karten_link" type="url" value="<?= e($e['karten_link']) ?>">
      <label for="oeffnungszeiten">Öffnungszeiten <span class="leise">(leer lassen, wenn rund um die Uhr)</span></label>
      <textarea id="oeffnungszeiten" name="oeffnungszeiten" maxlength="600" style="min-height:80px" placeholder="Mo–Sa 8–22 Uhr"><?= e($e['oeffnungszeiten']) ?></textarea>
      <label for="kontakt_email">Öffentliche Kontaktadresse <span class="leise">(optional, z. B. für Bewerbungen)</span></label>
      <input id="kontakt_email" name="kontakt_email" type="email" value="<?= e($e['kontakt_email']) ?>">
      <label for="anbieterin_verguetung">Vergütung für Anbieterinnen <span class="leise">(erscheint auf „Anbieterin werden“; leer = „besprechen wir persönlich“)</span></label>
      <textarea id="anbieterin_verguetung" name="anbieterin_verguetung" maxlength="2000" style="min-height:80px" placeholder="Pro verkauftem Stück bekommst du 20 €. Ausgezahlt wird einmal im Monat."><?= e($e['anbieterin_verguetung']) ?></textarea>
    </section>
    <section class="karte">
      <h2>Rechtstexte</h2>
      <p class="leise">Pflicht vor der Veröffentlichung. Bitte von einer fachkundigen Stelle prüfen lassen.</p>
      <label for="impressum">Impressum</label>
      <textarea id="impressum" name="impressum" style="min-height:200px"><?= e($e['impressum']) ?></textarea>
      <label for="datenschutz">Datenschutzerklärung</label>
      <textarea id="datenschutz" name="datenschutz" style="min-height:260px"><?= e($e['datenschutz']) ?></textarea>
    </section>
  </div>
  <button class="knopf" type="submit" style="max-width:320px">Speichern</button>
</form>
