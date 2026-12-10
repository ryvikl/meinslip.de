<?php
use MeinSlip\Http\Formularschutz;
/** @var array $stapel @var ?array $konto */
$angemeldet = ($konto ?? null) !== null;
?>
<section class="wisch" data-wisch data-angemeldet="<?= $angemeldet ? '1' : '0' ?>">
  <header class="wisch__kopf">
    <h1><?= te('automatprofil.entdecken') ?></h1>
    <p><?= te('automatprofil.entdecken_unter') ?></p>
  </header>
  <div class="wisch__stapel">
    <?php foreach (array_reverse($stapel) as $r): ?>
    <article class="wisch__karte" data-karte data-id="<?= (int) $r['id'] ?>">
      <?php if ($r['titelbild'] !== null): ?><img <?= bild_quellen('/shop/bild/' . (int) $r['titelbild'], '(max-width: 560px) 92vw, 440px') ?> alt="" draggable="false"><?php endif; ?>
      <span class="wisch__marke wisch__marke--ja" aria-hidden="true"><?= te('automatprofil.merken') ?></span>
      <span class="wisch__marke wisch__marke--nein" aria-hidden="true"><?= te('automatprofil.weiter') ?></span>
      <div class="wisch__text">
        <h2><?= e((string) $r['titel']) ?></h2>
        <p><b><?= e(geld((int) $r['preis_cent'])) ?></b> · <?= e((string) $r['pseudonym']) ?><?= haken($r['verifiziert_am'] ?? null) ?></p>
        <?php if (!empty($r['ort']) || !empty($r['uebergabe'])): ?>
        <ul class="wisch__tags">
          <?php if (!empty($r['ort'])): ?><li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0113 0c0 5-6.5 11-6.5 11zM12 12.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z"/></svg><span class="versteckt"><?= te('automatsuche.ort') ?>: </span><?= e((string) $r['ort']) ?></li><?php endif; ?>
          <?php if (!empty($r['uebergabe'])): ?><li class="gut"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg><?= te('automatsuche.uebergabe_tag') ?></li><?php endif; ?>
        </ul>
        <?php endif; ?>
        <a href="<?= e('/shop/' . $r['shop_slug'] . '/' . (int) $r['id']) ?>"><?= te('automatprofil.ansehen') ?></a>
      </div>
    </article>
    <?php endforeach; ?>
    <div class="wisch__ende">
      <p><strong><?= te('automatprofil.stapel_leer') ?></strong><?= te('automatprofil.stapel_leer_text') ?></p>
      <?php if ($angemeldet): ?>
      <form method="post" action="/entdecken/neu"><?= Formularschutz::feld() ?><button class="knopf" type="submit"><?= te('automatprofil.nochmal') ?></button></form>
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
</section>
