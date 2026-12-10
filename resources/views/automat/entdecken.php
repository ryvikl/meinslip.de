<?php
use MeinSlip\Http\Formularschutz;
use MeinSlip\Domain\Automat\Profil;
/**
 * @var array $stapel @var ?array $konto @var ?array $meldung
 * @var string $wo @var int $umkreis @var ?array $mitte @var string $woVorschlag
 */
$angemeldet = ($konto ?? null) !== null;
$imUmkreis = $mitte !== null;
?>
<section class="wisch" data-wisch data-angemeldet="<?= $angemeldet ? '1' : '0' ?>">
  <header class="wisch__kopf">
    <h1><?= te('automatprofil.entdecken') ?></h1>
    <a class="wisch__umkreis<?= $imUmkreis ? ' wisch__umkreis--an' : '' ?>" href="/suche" data-blatt-auf="umkreis-blatt"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0113 0c0 5-6.5 11-6.5 11zM12 12.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z"/></svg><span><?= $imUmkreis ? te('automatprofil.umkreis_aktiv', ['km' => (string) $umkreis, 'ort' => (string) $mitte['ort']]) : te('automatsuche.umkreis') ?></span></a>
    <p><?= te('automatprofil.entdecken_unter') ?></p>
  </header>
  <?php if (($meldung ?? null) !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?> wisch__meldung" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
  <div class="wisch__stapel">
    <?php foreach (array_reverse($stapel) as $r): ?>
    <article class="wisch__karte" data-karte data-id="<?= (int) $r['id'] ?>">
      <?php if ($r['titelbild'] !== null): ?><img <?= bild_quellen('/shop/bild/' . (int) $r['titelbild'], '(max-width: 560px) 92vw, 440px') ?> alt="" draggable="false"><?php endif; ?>
      <span class="wisch__marke wisch__marke--ja" aria-hidden="true"><?= te('automatprofil.merken') ?></span>
      <span class="wisch__marke wisch__marke--nein" aria-hidden="true"><?= te('automatprofil.weiter') ?></span>
      <div class="wisch__text">
        <h2><?= e((string) $r['titel']) ?></h2>
        <p class="wisch__von"><span class="profil__bild"><?php if (!empty($r['profilbild'])): ?><img src="/shop/bild/profil/<?= (int) $r['anbieterin_id'] ?>?g=160" alt="" draggable="false"><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $r['pseudonym'], 0, 1))) ?></b><?php endif; ?></span><span><b><?= e(geld((int) $r['preis_cent'])) ?></b> · <?= e((string) $r['pseudonym']) ?><?= haken($r['verifiziert_am'] ?? null) ?></span></p>
        <?php if (!empty($r['ort']) || !empty($r['uebergabe'])): ?>
        <ul class="wisch__tags">
          <?php if (!empty($r['ort'])): ?><li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0113 0c0 5-6.5 11-6.5 11zM12 12.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z"/></svg><span class="versteckt"><?= te('automatsuche.ort') ?>: </span><?= e((string) $r['ort']) ?><?php if (isset($r['entfernung']) && round((float) $r['entfernung']) >= 1): ?> · <?= te('automatsuche.km', ['anzahl' => (string) (int) round((float) $r['entfernung'])]) ?><?php endif; ?></li><?php endif; ?>
          <?php if (!empty($r['uebergabe'])): ?><li class="gut"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg><?= te('automatsuche.uebergabe_tag') ?></li><?php endif; ?>
        </ul>
        <?php endif; ?>
        <a href="<?= e('/shop/' . $r['shop_slug'] . '/' . (int) $r['id']) ?>"><?= te('automatprofil.ansehen') ?></a>
      </div>
    </article>
    <?php endforeach; ?>
    <div class="wisch__ende">
      <p><strong><?= te('automatprofil.stapel_leer') ?></strong><?= te($imUmkreis ? 'automatprofil.stapel_leer_umkreis' : 'automatprofil.stapel_leer_text') ?></p>
      <?php if ($imUmkreis): ?><a class="knopf" href="/suche" data-blatt-auf="umkreis-blatt"><?= te('automatprofil.umkreis_aendern') ?></a><?php endif; ?>
      <?php if ($angemeldet): ?>
      <form method="post" action="/entdecken/neu"><?= Formularschutz::feld() ?><button class="knopf<?= $imUmkreis ? ' zweit' : '' ?>" type="submit"><?= te('automatprofil.nochmal') ?></button></form>
      <a class="knopf zweit" href="/konto/merkliste"><?= te('automatprofil.merkliste') ?></a>
      <?php else: ?>
      <a class="knopf" href="/konto/registrieren"><?= te('automatshop.konto_anlegen') ?></a>
      <?php endif; ?>
    </div>
  </div>
  <form class="wisch__knoepfe" data-wisch-form><?= Formularschutz::feld() ?>
    <button type="button" class="wisch__knopf wisch__knopf--nein" data-wisch-knopf="nein" aria-label="<?= te('automatprofil.weiter') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    <button type="button" class="wisch__knopf wisch__knopf--ja" data-wisch-knopf="ja" aria-label="<?= te('automatprofil.merken') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.6-7 10-7 10z"/></svg></button>
  </form>
  <?php if (!$angemeldet): ?><p class="wisch__hinweis"><?= te('automatprofil.wisch_gast') ?> <a href="/konto/anmelden?weiter=/konto"><?= te('automat.nav_anmelden') ?></a></p><?php endif; ?>
  <dialog class="blatt blatt--klein" id="umkreis-blatt" aria-labelledby="umkreis-titel">
    <form class="umkreis-form" method="<?= $angemeldet ? 'post' : 'get' ?>" action="<?= $angemeldet ? '/entdecken/umkreis' : '/entdecken' ?>" data-suchfeld>
      <?php if ($angemeldet): ?><?= Formularschutz::feld() ?><?php endif; ?>
      <header class="blatt__kopf">
        <button type="button" class="blatt__zu" data-blatt-zu><?= te('automatprofil.abbrechen') ?></button>
        <h2 id="umkreis-titel"><?= te('automatprofil.umkreis_titel') ?></h2>
        <button class="knopf klein" type="submit"><?= te('automatprofil.umkreis_anwenden') ?></button>
      </header>
      <div class="umkreis-form__felder">
        <p class="leise"><?= te('automatprofil.umkreis_text') ?></p>
        <label class="suchfeld__feld"><span><?= te('automatsuche.wo') ?></span><input type="text" name="wo" maxlength="80" autocomplete="off" list="umkreis-liste" value="<?= e($wo !== '' ? $wo : $woVorschlag) ?>" placeholder="<?= te('automatsuche.wo_platzhalter') ?>"></label>
        <datalist id="umkreis-liste"></datalist>
        <label class="suchfeld__feld"><span><?= te('automatsuche.umkreis') ?></span><select name="umkreis"><?php foreach (Profil::UMKREISE as $u): ?><option value="<?= $u ?>"<?= $u === $umkreis ? ' selected' : '' ?>><?= te('automatsuche.km', ['anzahl' => (string) $u]) ?></option><?php endforeach; ?></select></label>
        <?php if ($wo !== ''): ?><button class="umkreis-form__aus" type="submit" name="aus" value="1" formnovalidate><?= te('automatprofil.umkreis_aus') ?></button><?php endif; ?>
      </div>
    </form>
  </dialog>
</section>
