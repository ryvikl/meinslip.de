<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/**
 * @var array $zahlen @var array $k @var bool $mitTest @var int $anfragenOffen @var int $bewerbungenOffen
 * @var array $markt @var int $offenVerifizierung @var int $offenMeldungen
 * @var array $einstellungen @var ?string $vorschauLink @var int $testdaten @var int $konten @var string $umgebung
 */
$live = $einstellungen['veroeffentlicht'] === '1';
$stueckzahl = static fn (int $n): string => $n === 1 ? te('automatadmin.dash_stueck_eins') : te('automatadmin.dash_stueck_mehr', ['anzahl' => $n]);
$quote = $k['verkauft'] > 0 ? (int) round($k['eingeloest'] / $k['verkauft'] * 100) : null;
$differenz = $k['verkauft_30'] - $k['verkauft_davor'];
$hoch = max(1, max(array_column($k['tage'], 'anzahl')));
$tagKurz = static fn (string $t): string => (new DateTimeImmutable($t))->format('d.m.');
$aufgaben = array_values(array_filter([
    [$markt['shops_offen'], te('automatadmin.dash_aufgabe_shops'), '/admin/anbieterinnen'],
    [$offenVerifizierung, te('automatadmin.dash_aufgabe_verifizierung'), '/admin/verifizierung'],
    [$offenMeldungen, te('automatadmin.dash_aufgabe_meldungen'), '/admin/meldungen'],
    [$anfragenOffen, te('automatadmin.dash_aufgabe_anfragen'), '/admin/anfragen'],
    [$bewerbungenOffen, te('automatadmin.dash_aufgabe_bewerbungen'), '/admin/bewerbungen'],
    [$zahlen['eingegangen'] ?? 0, te('automatadmin.dash_aufgabe_eingegangen'), '/admin/stuecke?status=eingegangen'],
    [$k['entwurf'], te('automatadmin.dash_aufgabe_entwuerfe'), '/admin/stuecke?status=entwurf'],
    // Neue Shops stehen oben schon, hier nur der Rest.
    [max(0, $k['ungeprueft'] - $markt['shops_offen']), te('automatadmin.dash_aufgabe_ungeprueft'), '/admin/anbieterinnen'],
], static fn (array $a): bool => $a[0] > 0));
$standortHoch = max(1, max(array_merge([0], array_map(static fn (array $o): int => (int) $o['im_automat'], $k['standorte']))));
?>
<header class="v-kopf">
  <div>
    <h1><?= te('automatadmin.dash_hallo') ?></h1>
    <p class="leise"><?= te('automatadmin.dash_unterzeile') ?><?php if ($mitTest): ?> <?= te('automatadmin.dash_test_hinweis') ?><?php endif; ?></p>
  </div>
  <div class="zeile">
    <span class="marke-klein <?= $live ? 'gut' : 'warn' ?>"><?= te($live ? 'automatadmin.marke_live' : 'automatadmin.marke_nicht_live') ?></span>
    <a class="knopf klein" href="/admin/stuecke/neu"><?= te('automatadmin.stuecke_neues_stueck') ?></a>
  </div>
</header>

<h2 class="d-titel"><?= te('automatadmin.dash_markt') ?></h2>
<section class="d-kennzahlen d-kennzahlen--gleich">
  <div class="d-zahl">
    <span><?= te('automatadmin.dash_mitglieder') ?></span>
    <strong><?= (int) $markt['mitglieder'] ?></strong>
    <small><?= te('automatadmin.dash_mitglieder_neu', ['anzahl' => (int) $markt['mitglieder_neu']]) ?></small>
  </div>
  <a class="d-zahl" href="/admin/anbieterinnen">
    <span><?= te('automatadmin.dash_shops') ?></span>
    <strong><?= (int) $markt['shops'] ?></strong>
    <small><?= $markt['shops_offen'] > 0 ? te('automatadmin.dash_shops_offen', ['anzahl' => (int) $markt['shops_offen']]) : te('automatadmin.dash_shops_alle_geprueft') ?></small>
  </a>
  <a class="d-zahl" href="/admin/artikel">
    <span><?= te('automatadmin.dash_artikel_online') ?></span>
    <strong><?= (int) $markt['artikel'] ?></strong>
    <small><?= te('automatadmin.dash_artikel_neu', ['anzahl' => (int) $markt['artikel_neu']]) ?></small>
  </a>
  <div class="d-zahl">
    <span><?= te('automatadmin.dash_unterhaltungen') ?></span>
    <strong><?= (int) $markt['unterhaltungen'] ?></strong>
    <small><?= te('automatadmin.dash_unterhaltungen_aktiv', ['anzahl' => (int) $markt['unterhaltungen_aktiv']]) ?></small>
  </div>
</section>

<h2 class="d-titel"><?= te('automatadmin.dash_automat') ?></h2>
<section class="d-kennzahlen">
  <a class="d-zahl d-zahl--haupt" href="/admin/stuecke?status=verkauft">
    <span><?= te('automatadmin.dash_umsatz') ?></span>
    <strong><?= e(geld_kurz($k['umsatz_cent'])) ?></strong>
    <small><?= te('automatadmin.dash_umsatz_hinweis', ['anzahl' => $k['verkauft']]) ?></small>
  </a>
  <div class="d-zahl">
    <span><?= te('automatadmin.dash_verkauft_30') ?></span>
    <strong><?= $k['verkauft_30'] ?></strong>
    <small><?php if ($differenz !== 0): ?><i class="d-trend d-trend--<?= $differenz > 0 ? 'hoch' : 'runter' ?>"><?= $differenz > 0 ? '▲' : '▼' ?> <?= abs($differenz) ?></i> <?php endif; ?><?= te('automatadmin.dash_davor', ['anzahl' => $k['verkauft_davor']]) ?></small>
  </div>
  <a class="d-zahl" href="/admin/stuecke?status=im_automat">
    <span><?= te('automatadmin.dash_im_automaten') ?></span>
    <strong><?= $k['im_automat'] ?></strong>
    <small><?= te('automatadmin.dash_entwuerfe', ['anzahl' => $k['entwurf']]) ?></small>
  </a>
  <div class="d-zahl">
    <span><?= te('automatadmin.dash_quote') ?></span>
    <strong><?= $quote === null ? '–' : $quote . ' %' ?></strong>
    <small><?= te('automatadmin.dash_quote_hinweis', ['eingeloest' => $k['eingeloest'], 'verkauft' => $k['verkauft']]) ?> · <?= te('automatadmin.dash_kaeuferkonten', ['anzahl' => $konten]) ?></small>
  </div>
</section>

<div class="d-raster">
  <section class="karte d-breit">
    <div class="d-karte-kopf">
      <div><h2><?= te('automatadmin.dash_verlauf') ?></h2><p class="leise"><?= te('automatadmin.dash_verlauf_zeitraum') ?></p></div>
      <p class="d-summe"><?= te('automatadmin.dash_verlauf_summe', ['anzahl' => $k['verkauft_30'], 'betrag' => geld_kurz($k['umsatz_30'])]) ?></p>
    </div>
    <?php if ($k['verkauft_30'] === 0): ?>
    <p class="d-leer"><?= te('automatadmin.dash_verlauf_leer') ?></p>
    <?php else: ?>
    <div class="d-diagramm" role="img" aria-label="<?= te('automatadmin.dash_verlauf') ?>, <?= te('automatadmin.dash_verlauf_zeitraum') ?>">
      <div class="d-achse" aria-hidden="true"><span><?= $hoch ?></span><span>0</span></div>
      <div class="d-balken">
        <?php foreach ($k['tage'] as $t): ?>
        <div class="d-tag" tabindex="0" data-tip="<?= e($tagKurz($t['tag']) . ' · ' . $stueckzahl($t['anzahl']) . ($t['anzahl'] > 0 ? ' · ' . geld_kurz($t['cent']) : '')) ?>">
          <i style="height:<?= $t['anzahl'] === 0 ? '0' : max(3, round($t['anzahl'] / $hoch * 100, 1)) . '%' ?>"></i>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="d-zeitachse" aria-hidden="true"><span><?= e($tagKurz($k['tage'][0]['tag'])) ?></span><span><?= e($tagKurz($k['tage'][intdiv(count($k['tage']), 2)]['tag'])) ?></span><span><?= e($tagKurz($k['tage'][count($k['tage']) - 1]['tag'])) ?></span></div>
    <details class="d-tabelle">
      <summary><?= te('automatadmin.dash_verlauf_tabelle') ?></summary>
      <div class="tabelle-huelle"><table>
        <thead><tr><th><?= te('automatadmin.dash_tag') ?></th><th><?= te('automatadmin.dash_stuecke') ?></th><th><?= te('automatadmin.dash_betrag') ?></th></tr></thead>
        <tbody>
        <?php foreach (array_reverse($k['tage']) as $t): if ($t['anzahl'] === 0) { continue; } ?>
        <tr><td><?= e($tagKurz($t['tag'])) ?></td><td><?= $t['anzahl'] ?></td><td><?= e(geld_kurz($t['cent'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </details>
    <?php endif; ?>
  </section>

  <section class="karte">
    <h2><?= te('automatadmin.dash_aufgaben') ?></h2>
    <?php if ($aufgaben === []): ?>
    <p class="d-leer"><?= te('automatadmin.dash_aufgaben_leer') ?></p>
    <?php else: ?>
    <ul class="d-liste">
      <?php foreach ($aufgaben as [$zahl, $text, $ziel]): ?>
      <li><a href="<?= e($ziel) ?>"><b class="d-plakette"><?= (int) $zahl ?></b><span><?= $text ?></span><i aria-hidden="true">›</i></a></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>

  <section class="karte">
    <div class="d-karte-kopf"><h2><?= te('automatadmin.dash_standorte') ?></h2><a class="d-mehr" href="/admin/standorte"><?= te('automatadmin.dash_alle') ?></a></div>
    <?php if ($k['standorte'] === []): ?>
    <p class="d-leer"><?= te('automatadmin.dash_standorte_leer') ?></p>
    <?php else: ?>
    <ul class="d-standorte">
      <?php foreach ($k['standorte'] as $o): ?>
      <li>
        <div><a href="/admin/stuecke?standort=<?= (int) $o['id'] ?>"><?= e((string) $o['name']) ?></a><span><b><?= (int) $o['im_automat'] ?></b> <?= te('automatadmin.dash_im_automaten_kurz') ?> · <?= (int) $o['verkauft'] ?> <?= te('automatadmin.dash_verkauft_kurz') ?></span></div>
        <div class="d-leiste" aria-hidden="true"><i style="width:<?= round((int) $o['im_automat'] / $standortHoch * 100, 1) ?>%"></i></div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>

  <section class="karte">
    <div class="d-karte-kopf"><h2><?= te('automatadmin.dash_letzte') ?></h2><a class="d-mehr" href="/admin/stuecke?status=verkauft"><?= te('automatadmin.dash_alle') ?></a></div>
    <?php if ($k['letzte'] === []): ?>
    <p class="d-leer"><?= te('automatadmin.dash_letzte_leer') ?></p>
    <?php else: ?>
    <ul class="d-liste d-liste--zeilen">
      <?php foreach ($k['letzte'] as $s): ?>
      <li><a href="/admin/stuecke/<?= (int) $s['id'] ?>">
        <span><b><?= e((string) $s['pseudonym']) ?></b> · <?= e((string) $s['artikelnummer']) ?><small><?= e(Zeit::anzeigen((string) $s['verkauft_am'])) ?> · <?= te($s['eingeloest_am'] ? 'automatadmin.dash_geoeffnet' : 'automatadmin.dash_nicht_geoeffnet') ?></small></span>
        <em><?= e(geld_kurz((int) $s['preis_cent'])) ?></em>
      </a></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </section>

  <section class="karte">
    <div class="d-karte-kopf"><h2><?= te('automatadmin.dash_anbieterinnen') ?></h2><a class="d-mehr" href="/admin/anbieterinnen"><?= te('automatadmin.dash_alle') ?></a></div>
    <?php if ($k['anbieterinnen'] === []): ?>
    <p class="d-leer"><?= te('automatadmin.dash_anbieterinnen_leer') ?></p>
    <?php else: ?>
    <ol class="d-liste d-liste--zeilen d-liste--rang">
      <?php foreach ($k['anbieterinnen'] as $a): ?>
      <li><a href="/admin/anbieterinnen/<?= (int) $a['id'] ?>"><span><b><?= e((string) $a['pseudonym']) ?></b><small><?= $stueckzahl((int) $a['verkauft']) ?></small></span><em><?= e(geld_kurz((int) $a['cent'])) ?></em></a></li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
  </section>

  <section class="karte d-breit d-website">
    <div class="d-karte-kopf">
      <div><h2><?= te('automatadmin.uebersicht_website_veroeffentlichen') ?></h2><p class="leise"><?= te($live ? 'automatadmin.live_ja' : 'automatadmin.live_nein') ?></p></div>
      <form method="post" action="/admin/veroeffentlichen">
        <?= Formularschutz::feld() ?>
        <input type="hidden" name="veroeffentlicht" value="<?= $live ? '0' : '1' ?>">
        <button class="knopf klein <?= $live ? 'zweit' : '' ?>" type="submit"
          data-frage="<?= te($live ? 'automatadmin.frage_offline' : 'automatadmin.frage_online') ?>" onclick="return confirm(this.dataset.frage)">
          <?= te($live ? 'automatadmin.knopf_offline' : 'automatadmin.knopf_online') ?>
        </button>
      </form>
    </div>
    <?php if ($vorschauLink !== null): ?>
    <p class="leise"><?= te('automatadmin.uebersicht_vorschau_link_fuers_handy') ?><br><span class="code"><?= e($vorschauLink) ?></span></p>
    <?php endif; ?>
  </section>

  <section class="karte d-breit">
    <h2><?= te('automatadmin.dash_werkzeuge') ?></h2>
    <div class="zeile">
      <a class="knopf klein zweit" href="/admin/anbieterinnen/neu"><?= te('automatadmin.anbieterinnen_neue_anbieterin') ?></a>
      <a class="knopf klein zweit" href="/admin/einstellungen"><?= te('automatadmin.uebersicht_preis_standort_zeiten') ?></a>
      <?php if ($testdaten > 0): ?>
      <a class="knopf klein zweit" href="/admin<?= $mitTest ? '' : '?test=1' ?>"><?= te($mitTest ? 'automatadmin.dash_ohne_test' : 'automatadmin.dash_mit_test') ?></a>
      <?php endif; ?>
      <?php if ($umgebung !== 'produktion'): ?>
      <form method="post" action="/admin/testdaten" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="aktion" value="anlegen"><button class="knopf klein zweit" type="submit"><?= te('automatadmin.uebersicht_testdaten_anlegen') ?></button></form>
      <?php endif; ?>
      <?php if ($testdaten > 0): ?>
      <form method="post" action="/admin/testdaten" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="aktion" value="loeschen"><button class="knopf klein zweit" type="submit" data-frage="<?= te('automatadmin.frage_testdaten') ?>" onclick="return confirm(this.dataset.frage)"><?= $testdaten ?> <?= te('automatadmin.uebersicht_testeintraege_loeschen') ?></button></form>
      <?php endif; ?>
    </div>
    <p class="leise"><?= te('automatadmin.uebersicht_testprofile_und_testnachrichten_sind') ?></p>
  </section>
</div>
