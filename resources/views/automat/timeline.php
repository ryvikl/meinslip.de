<?php
use MeinSlip\Http\Formularschutz;
/** @var array $beitraege @var bool $mehr @var bool $nurFolge @var ?array $konto @var ?array $anbieterinKonto @var ?array $meldung */
$letzte = $beitraege === [] ? 0 : (int) $beitraege[count($beitraege) - 1]['id'];
// Das Beitrags-Partial belegt $mehr selbst (Drei-Punkte-Menue), darum hier festhalten.
$weitere = (bool) $mehr;
$ich = $anbieterinKonto ?? null;
$ichBild = '';
if ($ich !== null) {
    $ichBild = '<span class="profil__bild profil__bild--klein">' . (!empty($ich['profilbild'])
        ? '<img src="/mein-bereich/bild/profil?v=' . e(substr(md5((string) $ich['profilbild']), 0, 8)) . '&amp;g=160" alt="">'
        : '<b aria-hidden="true">' . e(mb_strtoupper(mb_substr((string) $ich['pseudonym'], 0, 1))) . '</b>') . '</span>';
}
?>
<section class="strom-seite strom-seite--liste">
  <header class="strom-kopf">
    <h1 class="versteckt"><?= te('automatprofil.timeline') ?></h1>
    <nav class="reiter reiter--pille" aria-label="<?= te('automatprofil.inhalte') ?>">
      <a href="/timeline"<?= !$nurFolge ? ' aria-current="true"' : '' ?>><?= te('automatprofil.fuer_dich') ?></a>
      <a href="<?= ($konto ?? null) === null ? '/konto/anmelden' : '/timeline?nur=folge' ?>"<?= $nurFolge ? ' aria-current="true"' : '' ?>><?= te('automatprofil.folge_ich') ?></a>
    </nav>
  </header>
  <?php if (($meldung ?? null) !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?> strom-hinweis" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
  <?php if (!empty($stories)): ?>
  <ul class="story-leiste" aria-label="<?= te('automatstory.stories') ?>">
    <?php foreach ($stories as $x): ?>
    <li><a href="<?= e('/story/' . $x['shop_slug']) ?>"<?= $x['offen'] ? '' : ' class="gesehen"' ?>>
      <span class="profil__bild"><?php if (!empty($x['profilbild'])): ?><img src="/shop/bild/profil/<?= (int) $x['id'] ?>?g=480" alt="" loading="lazy"><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $x['pseudonym'], 0, 1))) ?></b><?php endif; ?></span>
      <span class="story-leiste__name"><?= e((string) $x['pseudonym']) ?></span>
    </a></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <?php if ($ich !== null): ?>
  <a class="posten-zeile" href="/mein-bereich#neu" data-blatt-auf="neuer-beitrag">
    <?= $ichBild ?>
    <span><strong><?= e((string) $ich['pseudonym']) ?></strong><em><?= te('automatprofil.was_gibts_neues') ?></em></span>
  </a>
  <dialog class="blatt" id="neuer-beitrag" aria-labelledby="neuer-beitrag-titel">
    <form method="post" action="/mein-bereich/beitraege" enctype="multipart/form-data" class="blatt__form">
      <?= Formularschutz::feld() ?><input type="hidden" name="zurueck" value="/timeline">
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
  <?php endif; ?>
  <?php if (!empty($gast)): ?>
  <div class="leer strom-gast">
    <p><strong><?= te('automatprofil.timeline_gast_titel') ?></strong></p>
    <p><?= te('automatprofil.timeline_gast') ?></p>
    <p class="strom-gast__knoepfe"><a class="knopf" href="/konto/registrieren?weiter=/timeline"><?= te('automatshop.konto_anlegen') ?></a> <a class="knopf zweit" href="/konto/anmelden?weiter=/timeline"><?= te('automatshop.anmelden') ?></a></p>
  </div>
  <?php elseif ($beitraege === []): ?>
  <p class="leer"><?= te($nurFolge ? 'automatprofil.timeline_leer_folge' : 'automatprofil.timeline_leer') ?> <a href="/shops"><?= te('automatprofil.shops_ansehen') ?></a></p>
  <?php endif; ?>
  <?php if ($beitraege !== []): ?>
  <div class="strom">
    <?php foreach ($beitraege as $b): $bildBasis = '/shop/bild/beitrag/'; $profilbildUrl = !empty($b['profilbild']) ? '/shop/bild/profil/' . (int) $b['anbieterin_id'] . '?g=160' : null; $zurueck = $nurFolge ? '/timeline?nur=folge' : '/timeline'; $eigen = false; require __DIR__ . '/_beitrag.php'; endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($weitere): ?><p class="strom-mehr"><a class="knopf zweit" href="/timeline?vor=<?= $letzte ?><?= $nurFolge ? '&amp;nur=folge' : '' ?>"><?= te('automatprofil.aeltere') ?></a></p><?php endif; ?>
</section>
