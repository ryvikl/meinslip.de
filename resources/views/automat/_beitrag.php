<?php
use MeinSlip\Http\Formularschutz;
/**
 * Ein Beitrag in Timeline oder Profil.
 *
 * @var array $b Beitrag samt pseudonym, shop_slug, profilbild, herzen, meins
 * @var string $bildBasis Pfad zum Foto ohne ID @var ?string $profilbildUrl
 * @var string $zurueck @var bool $eigen
 * @var bool $einzeln nur auf der Einzelseite gesetzt: dort verlinkt die Karte nicht auf sich selbst
 */
$sek = max(0, time() - (int) strtotime((string) $b['angelegt_am'] . ' UTC'));
$wann = $sek < 3600 ? te('automatprofil.vor_min', ['anzahl' => max(1, intdiv($sek, 60))])
    : ($sek < 86400 ? te('automatprofil.vor_std', ['anzahl' => intdiv($sek, 3600)])
    : ($sek < 7 * 86400 ? te('automatprofil.vor_tagen', ['anzahl' => intdiv($sek, 86400)])
    : e(gmdate('d.m.Y', (int) strtotime((string) $b['angelegt_am'] . ' UTC')))));
$zumShop = '/shop/' . $b['shop_slug'];
$zumBeitrag = '/beitrag/' . (int) $b['id'];
$alsListe = empty($einzeln);
$angemeldet = ($konto ?? null) !== null || ($anbieterinKonto ?? null) !== null;
// Die Anbieterin sieht ihren eigenen Follower-Beitrag auch in der Timeline offen.
$meiner = $eigen || (($anbieterinKonto ?? null) !== null && (int) $anbieterinKonto['id'] === (int) ($b['anbieterin_id'] ?? 0));
$zu = !$meiner && !empty($b['nur_follower']) && (int) ($b['folge'] ?? 0) === 0;
$kommentarZeichen = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5a8.5 8.5 0 00-7.4 12.7L3.5 20.5l4.4-1.1A8.5 8.5 0 1012 3.5z"/></svg>';
?>
<article class="beitrag<?= $alsListe ? ' beitrag--link' : '' ?>" id="beitrag-<?= (int) $b['id'] ?>">
  <a class="beitrag__gesicht" href="<?= e($zumShop) ?>" tabindex="-1" aria-hidden="true"><span class="profil__bild profil__bild--klein"><?php if ($profilbildUrl !== null): ?><img src="<?= e($profilbildUrl) ?>" alt="" loading="lazy"><?php else: ?><b><?= e(mb_strtoupper(mb_substr((string) $b['pseudonym'], 0, 1))) ?></b><?php endif; ?></span></a>
  <div class="beitrag__inhalt">
    <header class="beitrag__kopf">
      <a class="beitrag__wer" href="<?= e($zumShop) ?>"><strong><?= e((string) $b['pseudonym']) ?><?= haken($b['verifiziert_am'] ?? null) ?></strong></a>
      <?php if ($alsListe): ?><a class="beitrag__ziel" href="<?= e($zumBeitrag) ?>"><time><?= $wann ?></time></a><?php else: ?><time><?= $wann ?></time><?php endif; ?>
      <?php if (!$eigen): $mehr = ['art' => 'beitrag', 'id' => (int) $b['id'], 'zurueck' => $zurueck]; require __DIR__ . '/_mehr.php'; endif; ?>
    </header>
    <?php if (!$zu && trim((string) $b['text']) !== ''): ?><p class="beitrag__text"><?= nl2br(e((string) $b['text'])) ?></p><?php endif; ?>
    <?php if ($zu): ?>
    <div class="beitrag__zu<?= !empty($b['bild']) ? ' beitrag__zu--bild' : '' ?>">
      <?php if (!empty($b['bild'])): ?><img src="<?= e($bildBasis . (int) $b['id'] . '?g=480') ?>" alt="" loading="lazy"><?php endif; ?>
      <p><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 11V8a5 5 0 0110 0v3M5 11h14v10H5z"/></svg><strong><?= te('automatmedien.nur_follower') ?></strong><span><?= te('automatmedien.nur_follower_hinweis') ?></span><a class="pille pille--klein" href="<?= e($zumShop) ?>"><?= te('automatmedien.zum_profil') ?></a></p>
    </div>
    <?php elseif (!empty($b['video'])): ?>
    <div class="beitrag__bild beitrag__bild--video">
      <?php if ($angemeldet): ?><video src="/shop/video/<?= (int) $b['id'] ?>" controls playsinline preload="metadata" controlslist="nodownload"></video>
      <?php else: ?><p class="beitrag__video-gast"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg><a href="<?= e('/konto/registrieren?weiter=' . rawurlencode($zumBeitrag)) ?>"><?= te('automatmedien.video_mit_konto') ?></a></p><?php endif; ?>
    </div>
    <?php elseif (!empty($b['bild'])): ?>
    <div class="beitrag__bild"<?= $alsListe ? '' : ' data-herz-flaeche' ?>><img <?= bild_quellen($bildBasis . (int) $b['id'], '(max-width: 559px) calc(100vw - 84px), 440px') ?> alt="" loading="lazy"><span class="beitrag__puls" aria-hidden="true"></span></div>
    <?php endif; ?>
    <?php if (!empty($b['nur_follower']) && !$zu): ?><p class="beitrag__marke"><span class="marke-klein"><?= te('automatmedien.nur_follower') ?></span></p><?php endif; ?>
    <div class="beitrag__fuss">
      <?php if ($eigen): ?>
      <span class="beitrag__herz beitrag__herz--zahl"><i aria-hidden="true"></i><b><?= (int) $b['herzen'] ?></b></span>
      <?php else: ?>
      <form method="post" action="<?= e($zumBeitrag) ?>/herz" data-herz>
        <?= Formularschutz::feld() ?><input type="hidden" name="zurueck" value="<?= e($zurueck) ?>">
        <button class="beitrag__herz<?= (int) $b['meins'] > 0 ? ' beitrag__herz--an' : '' ?>" type="submit" aria-label="<?= te('automatprofil.herz') ?>" aria-pressed="<?= (int) $b['meins'] > 0 ? 'true' : 'false' ?>"><i aria-hidden="true"></i><b><?= (int) $b['herzen'] ?></b></button>
      </form>
      <?php endif; ?>
      <a class="beitrag__kommentare" href="<?= e($zumBeitrag) ?>#kommentare" aria-label="<?= te('automatgemeinschaft.kommentare') ?>"><?= $kommentarZeichen ?><b><?= (int) ($b['kommentare'] ?? 0) ?></b></a>
      <?php if ($eigen): ?><form method="post" action="/mein-bereich/beitraege/<?= (int) $b['id'] ?>/loeschen" class="beitrag__loeschen"><?= Formularschutz::feld() ?><button class="beitrag__weg" type="submit"><?= te('automatprofil.loeschen') ?></button></form><?php endif; ?>
    </div>
  </div>
</article>
