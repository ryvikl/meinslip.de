<?php /** @var array $einstellungen @var int $bestand @var array $neueste */
$bestand = (int) ($bestand ?? 0);
?>
<section class="buehne buehne--dunkel held">
  <div class="held__text">
    <p class="vorzeile"><?= te('automat.start_vorzeile') ?></p>
    <h1><?= te('automat.start_titel_1') ?> <em><?= te('automat.start_titel_2') ?></em></h1>
    <p class="einleitung"><?= te('automat.start_unterzeile') ?></p>
    <div class="knoepfe">
      <a class="pille pille--hell" href="/automat"><?= te('automat.finden_automat_finden') ?></a>
      <a class="pfeil" href="/kaufen"><?= te('automat.start_so_gehts') ?></a>
    </div>
    <?php if ($bestand > 0): ?>
    <p class="bestand"><span aria-hidden="true"></span><?= $bestand === 1 ? te('automat.start_bestand_eins') : te('automat.start_bestand_mehr', ['anzahl' => $bestand]) ?></p>
    <?php endif; ?>
  </div>
  <?php require __DIR__ . '/_automat-bild.php'; ?>
</section>

<section class="buehne">
  <h2 class="gross zeig"><?= te('automat.start_packung_titel_1') ?> <span><?= te('automat.start_packung_titel_2') ?></span></h2>
  <div class="kacheln kacheln--drei">
    <?php foreach (['stueck', 'nachricht', 'deins'] as $nr => $teil): ?>
    <article class="kachel zeig">
      <p class="kachel__nr"><?= $nr + 1 ?></p>
      <h3><?= te('automat.start_packung_' . $teil) ?></h3>
      <p><?= te('automat.start_packung_' . $teil . '_text') ?></p>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="buehne buehne--eng">
  <div class="kacheln kacheln--zwei">
    <a class="kachel kachel--weg zeig" href="/kaufen">
      <p class="vorzeile"><?= te('automat.nav_kaufen') ?></p>
      <h2><?= te('automat.start_weg_kaufen_titel') ?></h2>
      <p><?= te('automat.start_weg_kaufen_text') ?></p>
      <span class="pfeil"><?= te('automat.mehr_erfahren') ?></span>
    </a>
    <a class="kachel kachel--weg kachel--dunkel zeig" href="/anbieterin-werden">
      <p class="vorzeile"><?= te('automat.nav_verkaufen') ?></p>
      <h2><?= te('automat.start_weg_verkaufen_titel') ?></h2>
      <p><?= te('automat.start_weg_verkaufen_text') ?></p>
      <span class="pfeil"><?= te('automat.layout_anbieterin_werden') ?></span>
    </a>
  </div>
</section>

<?php if (($neueste ?? []) !== []): ?>
<section class="buehne">
  <h2 class="gross zeig"><?= te('automatshop.neu_in_den_shops') ?></h2>
  <?php $liste = $neueste; require __DIR__ . '/_artikel-raster.php'; ?>
  <div class="knoepfe knoepfe--mitte"><a class="pille" href="/shops"><?= te('automatshop.alle_shops') ?></a></div>
</section>
<?php endif; ?>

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
  <h2 class="gross"><?= te('automat.start_schluss_titel') ?></h2>
  <p class="einleitung"><?= te('automat.start_schluss_text') ?></p>
  <div class="knoepfe knoepfe--mitte">
    <a class="pille pille--hell" href="/automat"><?= te('automat.finden_automat_finden') ?></a>
    <a class="pille pille--linie" href="/anbieterin-werden"><?= te('automat.layout_anbieterin_werden') ?></a>
  </div>
</section>
