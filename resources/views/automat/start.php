<?php /** @var array $einstellungen */ ?>
<section class="held">
  <h1><?= marke() ?></h1>
  <p class="unterzeile"><?= te('automat.start_getragene_unterwaesche_aus_dem') ?></p>
  <p class="zusatz"><?= te('automat.start_mit_einer_persoenlichen_nachricht') ?></p>
</section>

<section class="karte" aria-label="<?= te('automat.start_preis_und_standort') ?>">
  <div class="preis"><strong><?= e(geld_kurz((int) $einstellungen['preis_cent'])) ?></strong><span><?= te('automat.start_pro_stueck_bezahlt_am') ?></span></div>
  <?php require __DIR__ . '/_standort.php'; ?>
</section>

<div class="knoepfe nebeneinander">
  <a class="knopf" href="/automat"><?= te('automat.finden_automat_finden') ?></a>
  <a class="knopf zweit" href="/anbieterin-werden"><?= te('automat.layout_anbieterin_werden') ?></a>
</div>

<section class="abschnitt">
  <h2><?= te('automat.anbieterin_so_funktionierts') ?></h2>
  <ol class="schritte">
    <li><?= te('automat.start_stueck_am_automaten_kaufen') ?></li>
    <li><?= te('automat.start_verpackung_oeffnen_und_qr') ?></li>
    <li><?= te('automat.start_kostenlos_registrieren_und_die') ?></li>
  </ol>
</section>

<section class="abschnitt">
  <h2><?= te('automat.start_diskret_von_anfang_an') ?></h2>
  <p><?= te('automat.start_jedes_stueck_steckt_in') ?></p>
  <p><?= te('automat.start_fuer_die_nachricht_reicht') ?></p>
  <p class="leise"><?= te('automat.start_alle_anbieterinnen_sind_volljaehrig') ?></p>
</section>
