<?php /** Seite fuer Kaeufer. @var array $einstellungen @var int $bestand */
$bestand = (int) ($bestand ?? 0);
$preis = geld_kurz((int) $einstellungen['preis_cent']);
?>
<section class="buehne buehne--dunkel held">
  <div class="held__text">
    <p class="vorzeile"><?= te('automat.nav_kaufen') ?></p>
    <h1><?= te('automat.kaufen_titel_1') ?> <em><?= te('automat.kaufen_titel_2') ?></em></h1>
    <p class="einleitung"><?= te('automat.kaufen_unterzeile') ?></p>
    <div class="knoepfe">
      <a class="pille pille--hell" href="/automat"><?= te('automat.finden_automat_finden') ?></a>
    </div>
    <?php if ($bestand > 0): ?>
    <p class="bestand"><span aria-hidden="true"></span><?= $bestand === 1 ? te('automat.start_bestand_eins') : te('automat.start_bestand_mehr', ['anzahl' => $bestand]) ?></p>
    <?php endif; ?>
  </div>
  <?php require __DIR__ . '/_automat-bild.php'; ?>
</section>

<section class="buehne">
  <h2 class="gross zeig"><?= te('automat.kaufen_schritte_titel') ?></h2>
  <div class="kacheln kacheln--drei">
    <?php foreach ([1, 2, 3] as $nr): ?>
    <article class="kachel zeig">
      <p class="kachel__nr"><?= $nr ?></p>
      <h3><?= te('automat.kaufen_schritt_' . $nr) ?></h3>
      <p><?= te('automat.kaufen_schritt_' . $nr . '_text') ?></p>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="buehne buehne--dunkel">
  <h2 class="gross zeig"><?= te('automat.kaufen_nachricht_titel_1') ?> <span><?= te('automat.kaufen_nachricht_titel_2') ?></span></h2>
  <div class="kacheln kacheln--drei">
    <?php foreach (['text', 'stimme', 'bilder'] as $art): ?>
    <article class="kachel zeig">
      <span class="sinnbild sinnbild--<?= $art ?>" aria-hidden="true"></span>
      <h3><?= te('automat.kaufen_' . $art) ?></h3>
      <p><?= te('automat.kaufen_' . $art . '_text') ?></p>
    </article>
    <?php endforeach; ?>
  </div>
  <p class="fussnote zeig"><?= te('automat.kaufen_nachricht_hinweis') ?></p>
</section>

<section class="buehne buehne--knapp">
  <div class="kacheln kacheln--zwei">
    <article class="kachel kachel--weg zeig">
      <p class="preis"><b><?= e($preis) ?></b><span><?= te('automat.start_pro_stueck_bezahlt_am') ?></span></p>
      <h2><?= te('automat.kaufen_standort_titel') ?></h2>
      <?php require __DIR__ . '/_schild.php'; ?>
      <a class="pille" href="/automat"><?= te('automat.finden_automat_finden') ?></a>
    </article>
    <article class="kachel kachel--weg kachel--farbe zeig">
      <h2><?= te('automat.kaufen_mehr_titel') ?></h2>
      <p><?= te('automat.kaufen_mehr_text') ?></p>
    </article>
  </div>
</section>

<section class="buehne">
  <h2 class="gross zeig"><?= te('automat.start_diskret_titel_1') ?> <span><?= te('automat.start_diskret_titel_2') ?></span></h2>
  <div class="kacheln kacheln--vier">
    <?php foreach (['verpackt', 'name', 'zahlung', 'alter'] as $punkt): ?>
    <article class="kachel kachel--klein zeig">
      <h3><?= te('automat.start_diskret_' . $punkt) ?></h3>
      <p><?= te('automat.start_diskret_' . $punkt . '_text') ?></p>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="buehne buehne--schmal">
  <h2 class="gross zeig"><?= te('automat.start_fragen_titel') ?></h2>
  <div class="fragen zeig">
    <?php foreach (['konto', 'anonym', 'antwort', 'wieder'] as $frage): ?>
    <details><summary><?= te('automat.start_frage_' . $frage) ?></summary><p><?= te('automat.start_antwort_' . $frage) ?></p></details>
    <?php endforeach; ?>
  </div>
</section>

<section class="buehne buehne--dunkel schluss">
  <h2 class="gross"><?= te('automat.kaufen_schluss_titel') ?></h2>
  <p class="einleitung"><?= te('automat.kaufen_schluss_text') ?></p>
  <div class="knoepfe knoepfe--mitte">
    <a class="pille pille--hell" href="/anbieterin-werden"><?= te('automat.layout_anbieterin_werden') ?></a>
  </div>
</section>
