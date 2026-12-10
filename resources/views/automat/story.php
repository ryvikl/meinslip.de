<?php
/**
 * Eine Story, bildschirmfuellend. Links und rechts tippen blaettert, in der
 * Mitte tippen haelt sie zehn Sekunden an; jeder weitere Tipp legt zehn drauf.
 *
 * @var array $shop @var array $s @var int $n @var int $anzahl
 */
$slug = (string) $shop['shop_slug'];
$zurueck = $n > 1 ? '/story/' . $slug . '?n=' . ($n - 1) : null;
$weiter = $n < $anzahl ? '/story/' . $slug . '?n=' . ($n + 1) : '/timeline';
$sek = max(0, time() - (int) strtotime((string) $s['angelegt_am'] . ' UTC'));
$wann = $sek < 3600 ? te('automatprofil.vor_min', ['anzahl' => max(1, intdiv($sek, 60))]) : te('automatprofil.vor_std', ['anzahl' => intdiv($sek, 3600)]);
?>
<section class="story" data-story data-weiter="<?= e($weiter) ?>">
  <img class="story__bild" <?= bild_quellen('/shop/bild/story/' . (int) $s['id'], '(max-width: 560px) 100vw, 480px') ?> alt="">
  <ol class="story__balken" aria-label="<?= te('automatstory.fortschritt', ['n' => $n, 'anzahl' => $anzahl]) ?>">
    <?php for ($i = 1; $i <= $anzahl; $i++): ?><li<?= $i < $n ? ' class="voll"' : ($i === $n ? ' class="laeuft"' : '') ?>><i></i></li><?php endfor; ?>
  </ol>
  <header class="story__kopf">
    <a href="<?= e('/shop/' . $slug) ?>">
      <span class="profil__bild profil__bild--klein"><?php if (!empty($shop['profilbild'])): ?><img src="/shop/bild/profil/<?= (int) $shop['id'] ?>?g=160" alt=""><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $shop['pseudonym'], 0, 1))) ?></b><?php endif; ?></span>
      <strong><?= e((string) $shop['pseudonym']) ?><?= haken($shop['verifiziert_am'] ?? null) ?></strong>
    </a>
    <time><?= $wann ?></time>
    <a class="story__zu" href="/timeline" aria-label="<?= te('automatstory.schliessen') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a>
  </header>
  <?php if ($zurueck !== null): ?><a class="story__seite story__seite--links" href="<?= e($zurueck) ?>" aria-label="<?= te('automatstory.zurueck') ?>"></a><?php endif; ?>
  <a class="story__seite story__seite--rechts" href="<?= e($weiter) ?>" aria-label="<?= te('automatstory.weiter') ?>"></a>
  <button type="button" class="story__seite story__seite--mitte" data-story-halt aria-label="<?= te('automatstory.anhalten') ?>" hidden></button>
  <button type="button" class="story__uhr" data-story-uhr aria-label="<?= te('automatstory.laenger') ?>" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6v12M15 6v12"/></svg><span data-story-rest></span></button>
  <?php if (!empty($s['text'])): ?><p class="story__text"><?= e((string) $s['text']) ?></p><?php endif; ?>
  <?php if (($konto ?? null) === null && ($anbieterinKonto ?? null) === null): ?><p class="story__gast"><a href="<?= e('/konto/registrieren?weiter=/story/' . $slug) ?>"><?= te('automatstory.scharf_mit_konto') ?></a></p><?php endif; ?>
</section>
