<?php /** @var array $einstellungen @var int $bestand */
$bestand = (int) ($bestand ?? 0);
?>
<section class="held">
  <p class="vorzeile-akzent"><?= te('automat.start_vorzeile') ?></p>
  <h1 class="start-titel"><?= te('automat.start_titel_1') ?> <span><?= te('automat.start_titel_2') ?></span></h1>
  <p class="unterzeile"><?= te('automat.start_unterzeile') ?></p>
</section>

<section class="karte" aria-label="<?= te('automat.start_preis_und_standort') ?>">
  <div class="preis"><strong><?= e(geld_kurz((int) $einstellungen['preis_cent'])) ?></strong><span><?= te('automat.start_pro_stueck_bezahlt_am') ?></span></div>
  <?php if ($bestand > 0): ?>
  <p class="bestand"><span class="bestand-punkt" aria-hidden="true"></span><?= $bestand === 1 ? te('automat.start_bestand_eins') : te('automat.start_bestand_mehr', ['anzahl' => $bestand]) ?></p>
  <?php endif; ?>
  <?php require __DIR__ . '/_standort.php'; ?>
</section>

<div class="knoepfe nebeneinander">
  <a class="knopf" href="/automat"><?= te('automat.finden_automat_finden') ?></a>
  <a class="knopf zweit" href="#verkaufen"><?= te('automat.start_selbst_verkaufen') ?></a>
</div>

<section class="abschnitt">
  <h2><?= te('automat.start_packung_titel') ?></h2>
  <ul class="fakten">
    <li><span class="zeichen" aria-hidden="true">◆</span><div><strong><?= te('automat.start_packung_stueck') ?></strong><small><?= te('automat.start_packung_stueck_text') ?></small></div></li>
    <li><span class="zeichen" aria-hidden="true">✎</span><div><strong><?= te('automat.start_packung_nachricht') ?></strong><small><?= te('automat.start_packung_nachricht_text') ?></small></div></li>
    <li><span class="zeichen" aria-hidden="true">◉</span><div><strong><?= te('automat.start_packung_deins') ?></strong><small><?= te('automat.start_packung_deins_text') ?></small></div></li>
  </ul>
</section>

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
  <div class="vorteile">
    <?php foreach (['verpackt', 'name', 'zahlung', 'alter'] as $punkt): ?>
    <div class="karte"><strong><?= te('automat.start_diskret_' . $punkt) ?></strong><p><?= te('automat.start_diskret_' . $punkt . '_text') ?></p></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="karte verkaufen" id="verkaufen">
  <p class="vorzeile-akzent"><?= te('automat.anbieterin_fuer_anbieterinnen') ?></p>
  <h2><?= te('automat.start_verkaufen_titel') ?></h2>
  <p><?= te('automat.start_verkaufen_text') ?></p>
  <ul class="haken-liste">
    <?php foreach ([1, 2, 3, 4] as $nr): ?>
    <li><?= te('automat.start_verkaufen_punkt_' . $nr) ?></li>
    <?php endforeach; ?>
  </ul>
  <a class="knopf" href="/anbieterin-werden"><?= te('automat.start_verkaufen_knopf') ?></a>
  <p class="leise verkaufen-hinweis"><?= te('automat.start_verkaufen_hinweis') ?></p>
</section>

<section class="abschnitt">
  <h2><?= te('automat.start_fragen_titel') ?></h2>
  <?php foreach (['konto', 'anonym', 'antwort', 'wieder'] as $frage): ?>
  <details class="karte frage"><summary><?= te('automat.start_frage_' . $frage) ?></summary><p><?= te('automat.start_antwort_' . $frage) ?></p></details>
  <?php endforeach; ?>
</section>

<div class="knoepfe nebeneinander">
  <a class="knopf" href="/automat"><?= te('automat.finden_automat_finden') ?></a>
  <a class="knopf zweit" href="/anbieterin-werden"><?= te('automat.layout_anbieterin_werden') ?></a>
</div>
