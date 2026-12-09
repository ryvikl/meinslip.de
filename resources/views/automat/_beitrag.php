<?php
use MeinSlip\Http\Formularschutz;
/**
 * Ein Beitrag in Timeline oder Profil.
 *
 * @var array $b Beitrag samt pseudonym, shop_slug, profilbild, herzen, meins
 * @var string $bildBasis Pfad zum Foto ohne ID @var ?string $profilbildUrl
 * @var string $zurueck @var bool $eigen
 */
$sek = max(0, time() - (int) strtotime((string) $b['angelegt_am'] . ' UTC'));
$wann = $sek < 3600 ? te('automatprofil.vor_min', ['anzahl' => max(1, intdiv($sek, 60))])
    : ($sek < 86400 ? te('automatprofil.vor_std', ['anzahl' => intdiv($sek, 3600)])
    : ($sek < 7 * 86400 ? te('automatprofil.vor_tagen', ['anzahl' => intdiv($sek, 86400)])
    : e(gmdate('d.m.Y', (int) strtotime((string) $b['angelegt_am'] . ' UTC')))));
$zumShop = '/shop/' . $b['shop_slug'];
?>
<article class="beitrag" id="beitrag-<?= (int) $b['id'] ?>">
  <header class="beitrag__kopf">
    <a class="beitrag__wer" href="<?= e($zumShop) ?>">
      <span class="profil__bild profil__bild--klein"><?php if ($profilbildUrl !== null): ?><img src="<?= e($profilbildUrl) ?>" alt="" loading="lazy"><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $b['pseudonym'], 0, 1))) ?></b><?php endif; ?></span>
      <strong><?= e((string) $b['pseudonym']) ?><?= haken($b['verifiziert_am'] ?? null) ?></strong>
    </a>
    <time><?= $wann ?></time>
    <?php if (!$eigen): $mehr = ['art' => 'beitrag', 'id' => (int) $b['id'], 'zurueck' => $zurueck]; require __DIR__ . '/_mehr.php'; endif; ?>
  </header>
  <?php
  $angemeldet = ($konto ?? null) !== null || ($anbieterinKonto ?? null) !== null;
  $zu = !$eigen && !empty($b['nur_follower']) && (int) ($b['folge'] ?? 0) === 0;
  ?>
  <?php if ($zu): ?>
  <div class="beitrag__zu<?= !empty($b['bild']) ? ' beitrag__zu--bild' : '' ?>">
    <?php if (!empty($b['bild'])): ?><img src="<?= e($bildBasis . (int) $b['id']) ?>" alt="" loading="lazy"><?php endif; ?>
    <p><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 11V8a5 5 0 0110 0v3M5 11h14v10H5z"/></svg><strong><?= te('automatmedien.nur_follower') ?></strong><span><?= te('automatmedien.nur_follower_hinweis') ?></span><a class="pille pille--klein" href="<?= e($zumShop) ?>"><?= te('automatmedien.zum_profil') ?></a></p>
  </div>
  <?php elseif (!empty($b['video'])): ?>
  <div class="beitrag__bild beitrag__bild--video">
    <?php if ($angemeldet): ?><video src="/shop/video/<?= (int) $b['id'] ?>" controls playsinline preload="metadata" controlslist="nodownload"></video>
    <?php else: ?><p class="beitrag__video-gast"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg><a href="<?= e('/konto/registrieren?weiter=' . rawurlencode('/beitrag/' . (int) $b['id'])) ?>"><?= te('automatmedien.video_mit_konto') ?></a></p><?php endif; ?>
  </div>
  <?php elseif (!empty($b['bild'])): ?>
  <div class="beitrag__bild" data-herz-flaeche><img src="<?= e($bildBasis . (int) $b['id']) ?>" alt="" loading="lazy"><span class="beitrag__puls" aria-hidden="true"></span></div>
  <?php endif; ?>
  <?php if (!empty($b['nur_follower']) && !$zu): ?><p class="beitrag__marke"><span class="marke-klein"><?= te('automatmedien.nur_follower') ?></span></p><?php endif; ?>
  <div class="beitrag__fuss">
    <?php if ($eigen): ?>
    <span class="beitrag__herz beitrag__herz--zahl"><i aria-hidden="true"></i><b><?= (int) $b['herzen'] ?></b></span>
    <a class="beitrag__kommentare" href="/beitrag/<?= (int) $b['id'] ?>#kommentare" aria-label="<?= te('automatgemeinschaft.kommentare') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg><b><?= (int) ($b['kommentare'] ?? 0) ?></b></a>
    <form method="post" action="/mein-bereich/beitraege/<?= (int) $b['id'] ?>/loeschen"><?= Formularschutz::feld() ?><button class="beitrag__weg" type="submit"><?= te('automatprofil.loeschen') ?></button></form>
    <?php else: ?>
    <form method="post" action="/beitrag/<?= (int) $b['id'] ?>/herz" data-herz>
      <?= Formularschutz::feld() ?><input type="hidden" name="zurueck" value="<?= e($zurueck) ?>">
      <button class="beitrag__herz<?= (int) $b['meins'] > 0 ? ' beitrag__herz--an' : '' ?>" type="submit" aria-label="<?= te('automatprofil.herz') ?>" aria-pressed="<?= (int) $b['meins'] > 0 ? 'true' : 'false' ?>"><i aria-hidden="true"></i><b><?= (int) $b['herzen'] ?></b></button>
    </form>
    <a class="beitrag__kommentare" href="/beitrag/<?= (int) $b['id'] ?>#kommentare" aria-label="<?= te('automatgemeinschaft.kommentare') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg><b><?= (int) ($b['kommentare'] ?? 0) ?></b></a>
    <a class="beitrag__zum" href="<?= e($zumShop) ?>"><?= te('automatprofil.zum_shop') ?></a>
    <?php endif; ?>
  </div>
  <?php if (!$zu && trim((string) $b['text']) !== ''): ?><p class="beitrag__text"><a href="<?= e($zumShop) ?>"><?= e((string) $b['pseudonym']) ?></a> <?= nl2br(e((string) $b['text'])) ?></p><?php endif; ?>
  <?php if (empty($einzeln) && (int) ($b['kommentare'] ?? 0) > 0): ?><p class="beitrag__alle"><a href="/beitrag/<?= (int) $b['id'] ?>#kommentare"><?= te((int) $b['kommentare'] === 1 ? 'automatgemeinschaft.ein_kommentar' : 'automatgemeinschaft.alle_kommentare', ['anzahl' => (int) $b['kommentare']]) ?></a></p><?php endif; ?>
</article>
