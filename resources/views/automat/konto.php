<?php
use MeinSlip\Http\Formularschutz;
/** @var array $konto @var ?array $meldung */
// Ein Konto fuer alles: Mit Shop gelten dessen Name und Bild.
$mitShop = ($anbieterinKonto ?? null) !== null && (int) ($anbieterinKonto['kaeufer_id'] ?? 0) === (int) $konto['id'];
?>
<?php if ($mitShop): ?><p><a href="/mein-bereich">← <?= te('automatshop.zurueck_zum_bereich') ?></a></p><?php endif; ?>
<section class="nachricht-kopf">
  <h1><?= te('automatshop.mein_konto') ?></h1>
  <?php if (trim((string) ($konto['name'] ?? '')) !== ''): ?><p class="konto-name"><strong><?= e((string) $konto['name']) ?><?= haken($konto['verifiziert_am'] ?? null) ?></strong></p><?php endif; ?>
  <p class="leise"><?= te('automat.konto_angemeldet_als') ?> <?= e((string) $konto['email']) ?></p>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<p class="zeile-knoepfe"><a class="knopf klein zweit" href="/konto/folge-ich"><?= te('automatprofil.folge_liste') ?></a><a class="knopf klein zweit" href="/konto/wuensche"><?= te('automatwunsch.meine') ?></a><a class="knopf klein zweit" href="/mein-bereich/verbindungen"><?= te('automatapi.titel') ?></a><?php if (!empty($mitarbeiter)): ?><a class="knopf klein zweit" href="/mitarbeiter"><?= te('automatmitarbeiter.konto_link') ?></a><?php endif; ?><?php if (!$mitShop): ?><a class="knopf klein zweit" href="#verkaufen"><?= te('automatshop.eroeffnen_knopf') ?></a><?php endif; ?></p>
<h2 id="profil"><?= te('automatprofil.dein_profil') ?></h2>
<?php if ($mitShop): ?>
<p class="hinweis"><?= te('automatprofil.aus_shop') ?> <a href="/mein-bereich/profil"><?= te('automatprofil.aus_shop_link') ?></a></p>
<?php else: ?>
<div class="bild-wahl">
  <?php $bm = ['bild' => !empty($konto['profilbild']) ? '/kaeufer/bild/' . (int) $konto['id'] . '?v=' . substr((string) $konto['profilbild'], 0, 8) . '&g=480' : null, 'anfang' => mb_strtoupper(mb_substr((string) (($konto['name'] ?? '') ?: '?'), 0, 1)), 'hoch' => '/konto/bild', 'weg' => '/konto/bild/loeschen']; require __DIR__ . '/_bild-menue.php'; ?>
  <div><strong><?= te('automatprofil.profilbild') ?></strong><p class="leise"><?= te('automatprofil.kaeufer_bild_hinweis') ?></p></div>
</div>
<?php endif; ?>
<form method="post" action="/konto/profil" class="karte profil-form" data-sichern>
  <?= Formularschutz::feld() ?>
  <?php if (!$mitShop): ?>
  <label for="benutzername"><?= te('automatprofil.benutzername') ?></label>
  <input id="benutzername" name="benutzername" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" minlength="3" maxlength="24" required value="<?= e((string) ($konto['name'] ?? '')) ?>">
  <p class="leise"><?= te('automatprofil.benutzername_hinweis') ?></p>
  <?php endif; ?>

  <fieldset class="standort">
    <legend><?= te('automatprofil.privat') ?></legend>
    <p class="leise standort__hinweis"><?= te('automatprofil.privat_hinweis') ?></p>
    <div class="standort__zeile standort__zeile--namen">
      <div><label for="vorname"><?= te('automatprofil.vorname') ?></label><input id="vorname" name="vorname" type="text" autocomplete="given-name" maxlength="60" value="<?= e((string) ($konto['vorname'] ?? '')) ?>"></div>
      <div><label for="nachname"><?= te('automatprofil.nachname') ?></label><input id="nachname" name="nachname" type="text" autocomplete="family-name" maxlength="60" value="<?= e((string) ($konto['nachname'] ?? '')) ?>"></div>
    </div>
    <?php $geb = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) ($konto['geburtstag'] ?? ''), $gt) ? [(int) $gt[1], (int) $gt[2], (int) $gt[3]] : [0, 0, 0]; $jahrBis = (int) gmdate('Y') - 18; ?>
    <fieldset class="geburtstag">
      <legend><?= te('automatprofil.geburtstag') ?></legend>
      <div class="geburtstag__zeile">
        <div><label for="geb_tag"><?= te('automatprofil.tag') ?></label>
          <select id="geb_tag" name="geb_tag" autocomplete="bday-day"><option value=""><?= te('automatprofil.tag') ?></option><?php for ($i = 1; $i <= 31; $i++): ?><option value="<?= $i ?>"<?= $geb[2] === $i ? ' selected' : '' ?>><?= $i ?>.</option><?php endfor; ?></select></div>
        <div><label for="geb_monat"><?= te('automatprofil.monat') ?></label>
          <select id="geb_monat" name="geb_monat" autocomplete="bday-month"><option value=""><?= te('automatprofil.monat') ?></option><?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>"<?= $geb[1] === $i ? ' selected' : '' ?>><?= te('automatprofil.monat_' . $i) ?></option><?php endfor; ?></select></div>
        <div><label for="geb_jahr"><?= te('automatprofil.jahr') ?></label>
          <select id="geb_jahr" name="geb_jahr" autocomplete="bday-year"><option value=""><?= te('automatprofil.jahr') ?></option><?php for ($i = $jahrBis; $i >= $jahrBis - 82; $i--): ?><option value="<?= $i ?>"<?= $geb[0] === $i ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></div>
      </div>
    </fieldset>
  </fieldset>

  <fieldset class="standort" data-standort>
    <legend><?= te('automatprofil.wohnort') ?></legend>
    <p class="leise standort__hinweis"><?= te('automatprofil.wohnort_hinweis') ?></p>
    <div class="standort__zeile">
      <div>
        <label for="land"><?= te('automatsuche.land') ?></label>
        <select id="land" name="land"><?php foreach (\MeinSlip\Domain\Automat\Postleitzahlen::LAENDER as $l): ?><option value="<?= $l ?>"<?= (($konto['land'] ?? 'DE') ?: 'DE') === $l ? ' selected' : '' ?>><?= te('automatsuche.land_' . strtolower($l)) ?></option><?php endforeach; ?></select>
      </div>
      <div>
        <label for="plz"><?= te('automatsuche.plz') ?></label>
        <input id="plz" name="plz" type="text" inputmode="numeric" maxlength="5" autocomplete="postal-code" list="plz-liste" value="<?= e((string) ($konto['plz'] ?? '')) ?>">
        <datalist id="plz-liste"></datalist>
      </div>
      <div class="standort__ort">
        <label for="ort"><?= te('automatsuche.ort') ?></label>
        <select id="ort" name="ort"><?php if (($konto['ort'] ?? '') !== '' && $konto['ort'] !== null): ?><option selected><?= e((string) $konto['ort']) ?></option><?php else: ?><option value=""><?= te('automatsuche.ort_leer') ?></option><?php endif; ?></select>
      </div>
    </div>
  </fieldset>
  <button class="knopf" type="submit" data-sichern-knopf><?= te('automatshop.speichern') ?></button>
</form>
<?php if (!$mitShop): ?><?php $v = ['am' => $konto['verifiziert_am'] ?? null, 'angefragt' => $konto['verifizierung_angefragt_am'] ?? null, 'aktion' => '/konto/verifizierung', 'text' => 'automatprofil.verifizierung_kaeufer']; require __DIR__ . '/_verifizierung.php'; ?><?php endif; ?>
<?php if (!$mitShop): $nutzername = trim((string) ($konto['name'] ?? '')); ?>
<h2 id="verkaufen"><?= te('automatshop.eroeffnen_titel') ?></h2>
<form method="post" action="/konto/shop" class="karte">
  <?= Formularschutz::feld() ?>
  <p><?= $nutzername !== '' ? te('automatshop.eroeffnen_text', ['name' => $nutzername]) : te('automatshop.eroeffnen_ohne_name') ?></p>
  <p class="leise"><?= te('automatshop.eroeffnen_pruefung') ?></p>
  <?php if ($nutzername !== ''): ?>
  <label class="haken"><input type="checkbox" name="volljaehrig" value="1" required><span><?= te('automatshop.eroeffnen_haken') ?></span></label>
  <button class="knopf" type="submit"><?= te('automatshop.eroeffnen_knopf') ?></button>
  <?php endif; ?>
</form>
<?php endif; ?>
<?php if (!empty($blockiert)): ?>
<h2 id="blockiert"><?= te('automatgemeinschaft.blockiert_titel') ?></h2>
<ul class="blockliste karte">
  <?php foreach ($blockiert as $x): ?>
  <li><span><?= e((string) $x['pseudonym']) ?></span>
    <form method="post" action="<?= e('/shop/' . $x['shop_slug'] . '/blockieren') ?>"><?= Formularschutz::feld() ?><input type="hidden" name="an" value="0"><input type="hidden" name="zurueck" value="/konto">
      <button class="knopf klein zweit" type="submit"><?= te('automatgemeinschaft.freigeben') ?></button></form></li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php require __DIR__ . '/_seiten-liste.php'; ?>
<form method="post" action="/konto/abmelden" class="knoepfe"><?= Formularschutz::feld() ?><button class="knopf zweit" type="submit"><?= te('automat.konto_abmelden') ?></button></form>
