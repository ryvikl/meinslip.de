<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $konto @var array $stuecke @var int $ungelesen @var ?array $meldung */
?>
<section class="nachricht-kopf">
  <h1><?= te('automatshop.mein_konto') ?></h1>
  <?php if (trim((string) ($konto['name'] ?? '')) !== ''): ?><p class="konto-name"><strong><?= e((string) $konto['name']) ?><?= haken($konto['verifiziert_am'] ?? null) ?></strong></p><?php endif; ?>
  <p class="leise"><?= te('automat.konto_angemeldet_als') ?> <?= e((string) $konto['email']) ?></p>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<a class="karte" href="/konto/nachrichten" style="display:block;text-decoration:none;color:inherit">
  <strong><?= te('automatshop.nachrichten') ?></strong>
  <?php if ($ungelesen > 0): ?><span class="marke-klein warn"><?= te('automatshop.neu_anzahl', ['anzahl' => (string) $ungelesen]) ?></span><?php endif; ?>
</a>
<h2><?= te('automat.code_meine_stuecke') ?></h2>
<?php if ($stuecke === []): ?>
<div class="karte"><p style="margin:0"><?= te('automat.konto_du_hast_noch_kein') ?></p></div>
<?php endif; ?>
<?php foreach ($stuecke as $s): ?>
<a class="karte" href="/s/<?= e((string) $s['code']) ?>" style="display:block;text-decoration:none;color:inherit">
  <strong><?= te('automat.konto_nachricht_von') ?> <?= e((string) $s['pseudonym']) ?></strong>
  <div class="leise"><?= e((string) $s['artikelnummer']) ?> <?= te('automat.konto_freigeschaltet_am') ?> <?= e(Zeit::anzeigen((string) $s['eingeloest_am'])) ?></div>
</a>
<?php endforeach; ?>
<?php if (($gefolgt ?? []) !== []): ?>
<h2><?= te('automatprofil.folge_liste') ?></h2>
<ul class="folge-liste">
  <?php foreach ($gefolgt as $g): ?>
  <li><a href="<?= e('/shop/' . $g['shop_slug']) ?>">
    <span class="profil__bild profil__bild--klein"><?php if (!empty($g['profilbild'])): ?><img src="/shop/bild/profil/<?= (int) $g['id'] ?>" alt="" loading="lazy"><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $g['pseudonym'], 0, 1))) ?></b><?php endif; ?></span>
    <span><strong><?= e((string) $g['pseudonym']) ?></strong><?php if (!empty($g['status_text'])): ?><small><?= e((string) $g['status_text']) ?></small><?php endif; ?></span>
  </a></li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
<h2 id="merkliste"><?= te('automatprofil.merkliste') ?></h2>
<?php if (($merkliste ?? []) === []): ?>
<div class="karte"><p style="margin:0"><?= te('automatprofil.merkliste_leer') ?></p></div>
<?php else: ?>
<ul class="kacheln-drei">
  <?php foreach ($merkliste as $r): ?>
  <li<?= $r['status'] === 'verkauft' ? ' class="weg"' : '' ?>><a href="<?= e('/shop/' . $r['shop_slug'] . '/' . (int) $r['id']) ?>">
    <?php if ($r['titelbild'] !== null): ?><img src="/shop/bild/<?= (int) $r['titelbild'] ?>" alt="<?= e((string) $r['titel']) ?>" loading="lazy"><?php else: ?><span><?= e((string) $r['titel']) ?></span><?php endif; ?>
    <em class="stand stand--<?= e((string) $r['status']) ?>"><?= te('automatshop.status_' . $r['status']) ?></em>
    <b><?= e(geld((int) $r['preis_cent'])) ?></b>
  </a></li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
<p><a class="knopf klein zweit" href="/konto/wuensche"><?= te('automatwunsch.meine') ?></a></p>
<h2 id="profil"><?= te('automatprofil.dein_profil') ?></h2>
<form method="post" action="/konto/profil" enctype="multipart/form-data" class="karte profil-form">
  <?= Formularschutz::feld() ?>
  <div class="bild-wahl">
    <span class="profil__bild"><?php if (!empty($konto['profilbild'])): ?><img src="/kaeufer/bild/<?= (int) $konto['id'] ?>?v=<?= e(substr((string) $konto['profilbild'], 0, 8)) ?>" alt=""><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) (($konto['name'] ?? '') ?: '?'), 0, 1))) ?></b><?php endif; ?></span>
    <div>
      <label for="profilbild"><?= te('automatprofil.profilbild') ?></label>
      <input id="profilbild" name="profilbild" type="file" accept="image/jpeg,image/png,image/webp">
      <p class="leise"><?= te('automatprofil.kaeufer_bild_hinweis') ?></p>
    </div>
  </div>
  <label for="benutzername"><?= te('automatprofil.benutzername') ?></label>
  <input id="benutzername" name="benutzername" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" minlength="3" maxlength="24" required value="<?= e((string) ($konto['name'] ?? '')) ?>">
  <p class="leise"><?= te('automatprofil.benutzername_hinweis') ?></p>

  <fieldset class="standort">
    <legend><?= te('automatprofil.privat') ?></legend>
    <p class="leise standort__hinweis"><?= te('automatprofil.privat_hinweis') ?></p>
    <div class="standort__zeile standort__zeile--zwei">
      <div><label for="vorname"><?= te('automatprofil.vorname') ?></label><input id="vorname" name="vorname" type="text" autocomplete="given-name" maxlength="60" value="<?= e((string) ($konto['vorname'] ?? '')) ?>"></div>
      <div><label for="nachname"><?= te('automatprofil.nachname') ?></label><input id="nachname" name="nachname" type="text" autocomplete="family-name" maxlength="60" value="<?= e((string) ($konto['nachname'] ?? '')) ?>"></div>
    </div>
    <label for="geburtstag"><?= te('automatprofil.geburtstag') ?></label>
    <input id="geburtstag" name="geburtstag" type="date" autocomplete="bday" max="<?= e(gmdate('Y-m-d', strtotime('-18 years'))) ?>" value="<?= e((string) ($konto['geburtstag'] ?? '')) ?>">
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
  <button class="knopf" type="submit"><?= te('automatshop.speichern') ?></button>
</form>
<?php if (!empty($konto['profilbild'])): ?>
<form method="post" action="/konto/bild/loeschen" class="inline"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit"><?= te('automatprofil.bild_entfernen') ?></button></form>
<?php endif; ?>
<?php $v = ['am' => $konto['verifiziert_am'] ?? null, 'angefragt' => $konto['verifizierung_angefragt_am'] ?? null, 'aktion' => '/konto/verifizierung', 'text' => 'automatprofil.verifizierung_kaeufer']; require __DIR__ . '/_verifizierung.php'; ?>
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
<form method="post" action="/konto/abmelden" class="knoepfe"><?= Formularschutz::feld() ?><button class="knopf zweit" type="submit"><?= te('automat.konto_abmelden') ?></button></form>
