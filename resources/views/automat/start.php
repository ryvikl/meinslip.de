<?php
/**
 * Startseite: was MeinSlip ist, gezeigt an Bildern aus der App.
 * Die Bildschirmfotos liegen unter /assets/start, siehe docs/startseite.
 *
 * @var array $einstellungen @var int $bestand @var array $neueste
 * @var ?array $konto @var ?array $anbieterinKonto
 */
$bestand = (int) ($bestand ?? 0);
$hatShop = ($anbieterinKonto ?? null) !== null;
$drin = $hatShop || ($konto ?? null) !== null;

/** Ein Bildschirmfoto im Handy-Rahmen. Das erste Bild der Seite lädt sofort. */
$handy = static function (string $name, string $klasse = '', bool $sofort = false): string {
    return '<figure class="handy' . ($klasse === '' ? '' : ' ' . $klasse) . '"><div class="handy__rahmen"><div class="handy__glas">'
        . '<img src="/assets/start/' . $name . '.webp?v=1" width="786" height="1600" alt="' . te('automatstart.bild_' . $name) . '"'
        . ($sofort ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async">'
        . '</div></div></figure>';
};
$haken = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';

// Vier Abschnitte, abwechselnd Bild links und rechts.
$zuege = [
    ['entdecken', ['entdecken'], '/entdecken'],
    ['shops', ['shop'], '/shops'],
    ['timeline', ['timeline'], '/timeline'],
    ['chat', ['chat', 'wunsch'], null],
];
?>
<section class="buehne buehne--dunkel held held--start">
  <div class="held__innen">
  <div class="held__text">
    <p class="vorzeile"><?= te('automatstart.held_vorzeile') ?></p>
    <h1><?= te('automatstart.held_titel_1') ?> <em><?= te('automatstart.held_titel_2') ?></em></h1>
    <p class="einleitung"><?= te('automatstart.held_text') ?></p>
    <div class="knoepfe">
      <?php if ($drin): ?>
      <a class="pille pille--hell" href="/entdecken"><?= te('automatstart.entdecken') ?></a>
      <a class="pfeil" href="/timeline"><?= te('automatstart.zur_timeline') ?></a>
      <?php else: ?>
      <a class="pille pille--hell" href="/konto/registrieren"><?= te('automatstart.registrieren') ?></a>
      <a class="pfeil" href="/shops"><?= te('automatstart.shops_ansehen') ?></a>
      <?php endif; ?>
    </div>
    <p class="held__hinweis"><?= te('automatstart.held_hinweis') ?></p>
  </div>
  <div class="held__handys">
    <?= $handy('shop', 'handy--hinten') ?>
    <?= $handy('entdecken', 'handy--vorn', true) ?>
  </div>
  </div>
</section>

<?php foreach ($zuege as $nr => [$teil, $bilder, $ziel]): ?>
<section class="buehne zug<?= $nr % 2 === 1 ? ' zug--gedreht buehne--grau' : '' ?>">
  <div class="zug__innen">
    <div class="zug__bild<?= count($bilder) > 1 ? ' zug__bild--paar' : '' ?> zeig">
      <?php foreach ($bilder as $i => $bild): ?>
      <?= $handy($bild, count($bilder) > 1 ? ($i === 0 ? 'handy--vorn' : 'handy--hinten') : '') ?>
      <?php endforeach; ?>
    </div>
    <div class="zug__text zeig">
      <p class="vorzeile"><?= te('automatstart.' . $teil . '_vorzeile') ?></p>
      <h2 class="gross"><?= te('automatstart.' . $teil . '_titel_1') ?> <span><?= te('automatstart.' . $teil . '_titel_2') ?></span></h2>
      <p class="einleitung"><?= te('automatstart.' . $teil . '_text') ?></p>
      <ul class="punkte">
        <?php foreach ([1, 2, 3] as $p): ?>
        <li><?= $haken ?><?= te('automatstart.' . $teil . '_punkt_' . $p) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($ziel !== null): ?>
      <a class="pfeil" href="<?= e($ziel) ?>"><?= te('automatstart.' . $teil . '_link') ?></a>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($nr === count($zuege) - 1): ?><p class="beispiel"><?= te('automatstart.beispiel') ?></p><?php endif; ?>
</section>
<?php endforeach; ?>

<section class="buehne buehne--dunkel held held--automat">
  <div class="held__innen">
  <div class="held__text zeig">
    <p class="vorzeile"><?= te('automatstart.automat_vorzeile') ?></p>
    <h2 class="gross"><?= te('automatstart.automat_titel_1') ?> <span><?= te('automatstart.automat_titel_2') ?></span></h2>
    <p class="einleitung"><?= te('automatstart.automat_text') ?></p>
    <div class="knoepfe">
      <a class="pille pille--hell" href="/automat"><?= te('automat.finden_automat_finden') ?></a>
      <a class="pfeil" href="/kaufen"><?= te('automat.start_so_gehts') ?></a>
    </div>
    <?php if ($bestand > 0): ?>
    <p class="bestand"><span aria-hidden="true"></span><?= $bestand === 1 ? te('automat.start_bestand_eins') : te('automat.start_bestand_mehr', ['anzahl' => $bestand]) ?></p>
    <?php endif; ?>
  </div>
  <?php require __DIR__ . '/_automat-bild.php'; ?>
  </div>
</section>

<?php if (($neueste ?? []) !== []): ?>
<section class="buehne">
  <h2 class="gross zeig"><?= te('automatshop.neu_in_den_shops') ?></h2>
  <?php $liste = $neueste; require __DIR__ . '/_artikel-raster.php'; ?>
  <div class="knoepfe knoepfe--mitte"><a class="pille" href="/shops"><?= te('automatshop.alle_shops') ?></a></div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/_shop-eroeffnen.php'; ?>

<section class="buehne">
  <h2 class="gross zeig"><?= te('automatstart.sicher_titel_1') ?> <span><?= te('automatstart.sicher_titel_2') ?></span></h2>
  <div class="kacheln kacheln--vier">
    <?php foreach (['alter', 'name', 'geld', 'melden'] as $punkt): ?>
    <article class="kachel kachel--klein zeig">
      <h3><?= te('automatstart.sicher_' . $punkt) ?></h3>
      <p><?= te('automatstart.sicher_' . $punkt . '_text') ?></p>
    </article>
    <?php endforeach; ?>
  </div>
  <a class="streifen zeig nur-browser" href="/app">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10v18H7zM12 8v7M9 12.5l3 3 3-3"/></svg>
    <span><b><?= te('automatstart.app_titel') ?></b> <?= te('automatstart.app_text') ?></span>
    <i class="pfeil"><?= te('automatstart.app_link') ?></i>
  </a>
</section>

<section class="buehne buehne--schmal buehne--grau">
  <h2 class="gross zeig"><?= te('automatstart.fragen_titel') ?></h2>
  <div class="fragen zeig">
    <?php foreach (['kosten', 'fotos', 'anonym', 'zahlen', 'verkaufen', 'app'] as $frage): ?>
    <details><summary><?= te('automatstart.frage_' . $frage) ?></summary><p><?= te('automatstart.antwort_' . $frage) ?></p></details>
    <?php endforeach; ?>
  </div>
</section>

<section class="buehne buehne--dunkel schluss">
  <h2 class="gross"><?= te('automatstart.schluss_titel') ?></h2>
  <p class="einleitung"><?= te('automatstart.schluss_text') ?></p>
  <div class="knoepfe knoepfe--mitte">
    <?php if ($drin): ?>
    <a class="pille pille--hell" href="/entdecken"><?= te('automatstart.entdecken') ?></a>
    <?php else: ?>
    <a class="pille pille--hell" href="/konto/registrieren"><?= te('automatstart.registrieren') ?></a>
    <?php endif; ?>
    <a class="pille pille--linie" href="/shops"><?= te('automatstart.shops_ansehen') ?></a>
  </div>
</section>
