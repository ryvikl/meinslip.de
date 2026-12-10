<?php
use MeinSlip\Domain\Automat\Statistik;
/** @var int $tage @var array $s @var list<array> $live */
$j = $s['jetzt'];
$d = $s['davor'];
$zahl = static fn (mixed $w): int => (int) $w;
$dauer = static function (int $ms): string {
    $sek = intdiv($ms, 1000);

    return $sek >= 60 ? intdiv($sek, 60) . ':' . str_pad((string) ($sek % 60), 2, '0', STR_PAD_LEFT) . ' min' : $sek . ' s';
};
$trend = static function (int $jetzt, int $davor): string {
    if ($davor === 0 && $jetzt === 0) {
        return '';
    }
    $diff = $jetzt - $davor;
    if ($diff === 0) {
        return '';
    }
    $text = $davor > 0 ? abs((int) round($diff / $davor * 100)) . ' %' : (string) abs($diff);

    return '<i class="d-trend d-trend--' . ($diff > 0 ? 'hoch' : 'runter') . '">' . ($diff > 0 ? '▲' : '▼') . ' ' . $text . '</i> ';
};
$schnitt = $zahl($j['sitzungen']) > 0 ? intdiv($zahl($j['aktiv_ms']), $zahl($j['sitzungen'])) : 0;
$absprung = $zahl($j['sitzungen']) > 0 ? (int) round($zahl($j['absprung']) / $zahl($j['sitzungen']) * 100) : null;
$hoch = max(1, max(array_column($s['verlauf'], 'aufrufe')));
$tagKurz = static fn (string $t): string => (new DateTimeImmutable($t))->format('d.m.');
$stundeHoch = max(1, max($s['stunden']));
$quelle = static fn (?string $n): string => $n === null || $n === 'direkt' ? te('automatadmin.stat_direkt') : e($n);
$geraet = static fn (?string $n): string => te('automatadmin.stat_geraet_' . (in_array($n, ['handy', 'tablet', 'desktop'], true) ? $n : 'unbekannt'));
/** Rangliste mit Balken: Name, Zahl, optional Zusatz. */
$rang = static function (array $zeilen, callable $name, ?callable $zusatz = null): void {
    if ($zeilen === []) {
        echo '<p class="d-leer">' . te('automatadmin.stat_leer') . '</p>';

        return;
    }
    $max = max(1, max(array_map(static fn (array $z): int => (int) $z['n'], $zeilen)));
    echo '<ul class="s-rang">';
    foreach ($zeilen as $z) {
        $breite = round((int) $z['n'] / $max * 100, 1);
        echo '<li><div><span>' . $name($z) . '</span><b>' . (int) $z['n'] . '</b></div>';
        echo '<div class="d-leiste"><i style="width:' . $breite . '%"></i></div>';
        if ($zusatz !== null) {
            echo '<small>' . $zusatz($z) . '</small>';
        }
        echo '</li>';
    }
    echo '</ul>';
};
$t = $s['trichter'];
$stationen = [
    [te('automatadmin.stat_trichter_start'), $t['start']],
    [te('automatadmin.stat_trichter_stoebern'), $t['stoebern']],
    [te('automatadmin.stat_trichter_shop'), $t['shop']],
    [te('automatadmin.stat_trichter_registrieren'), $t['registrieren']],
    [te('automatadmin.stat_trichter_konto'), $t['konto']],
];
$trichterHoch = max(1, max(array_column($stationen, 1)));
$scrollBasis = max(1, $zahl($j['aufrufe']));
$reiter = 'uebersicht';
require __DIR__ . '/_statistik-kopf.php';
?>
<section class="s-live<?= $live === [] ? ' s-live--leer' : '' ?>">
  <p><i aria-hidden="true"></i><strong><?= count($live) ?></strong> <?= te(count($live) === 1 ? 'automatadmin.stat_live_eins' : 'automatadmin.stat_live_mehr') ?></p>
  <?php if ($live !== []): ?>
  <ul>
    <?php foreach (array_slice($live, 0, 8) as $l): ?>
    <li><a href="/admin/statistik/sitzung/<?= e($l['kennung']) ?>"><?= e($l['ausstieg'] ?? '/') ?></a> <span><?= $geraet($l['geraet']) ?></span></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>

<section class="d-kennzahlen s-kennzahlen">
  <div class="d-zahl d-zahl--haupt">
    <span><?= te('automatadmin.stat_besucher') ?></span>
    <strong><?= $zahl($j['besucher']) ?></strong>
    <small><?= $trend($zahl($j['besucher']), $zahl($d['besucher'])) ?><?= te('automatadmin.dash_davor', ['anzahl' => $zahl($d['besucher'])]) ?></small>
  </div>
  <div class="d-zahl">
    <span><?= te('automatadmin.stat_besuche') ?></span>
    <strong><?= $zahl($j['sitzungen']) ?></strong>
    <small><?= $trend($zahl($j['sitzungen']), $zahl($d['sitzungen'])) ?><?= te('automatadmin.dash_davor', ['anzahl' => $zahl($d['sitzungen'])]) ?></small>
  </div>
  <div class="d-zahl">
    <span><?= te('automatadmin.stat_aufrufe') ?></span>
    <strong><?= $zahl($j['aufrufe']) ?></strong>
    <small><?= $trend($zahl($j['aufrufe']), $zahl($d['aufrufe'])) ?><?= te('automatadmin.dash_davor', ['anzahl' => $zahl($d['aufrufe'])]) ?></small>
  </div>
  <div class="d-zahl">
    <span><?= te('automatadmin.stat_klicks') ?></span>
    <strong><?= $zahl($j['klicks']) ?></strong>
    <small><?= te('automatadmin.dash_davor', ['anzahl' => $zahl($d['klicks'])]) ?></small>
  </div>
  <div class="d-zahl">
    <span><?= te('automatadmin.stat_dauer') ?></span>
    <strong><?= e($dauer($schnitt)) ?></strong>
    <small><?= te('automatadmin.stat_dauer_hinweis') ?></small>
  </div>
  <div class="d-zahl">
    <span><?= te('automatadmin.stat_absprung') ?></span>
    <strong><?= $absprung === null ? '–' : $absprung . ' %' ?></strong>
    <small><?= te('automatadmin.stat_absprung_hinweis') ?></small>
  </div>
</section>

<div class="d-raster">
  <section class="karte d-breit">
    <div class="d-karte-kopf">
      <div><h2><?= te('automatadmin.stat_verlauf') ?></h2><p class="leise"><?= te('automatadmin.stat_verlauf_hinweis') ?></p></div>
      <p class="d-summe"><?= te('automatadmin.stat_reichweite_summe', ['anzahl' => $s['reichweite']]) ?></p>
    </div>
    <?php if ($zahl($j['aufrufe']) === 0): ?>
    <p class="d-leer"><?= te('automatadmin.stat_verlauf_leer') ?></p>
    <?php else: ?>
    <div class="d-diagramm" role="img" aria-label="<?= te('automatadmin.stat_verlauf') ?>">
      <div class="d-achse" aria-hidden="true"><span><?= $hoch ?></span><span>0</span></div>
      <div class="d-balken">
        <?php foreach ($s['verlauf'] as $v): ?>
        <div class="d-tag" tabindex="0" data-tip="<?= e($tagKurz($v['tag']) . ' · ' . t('automatadmin.stat_tipp', ['aufrufe' => $v['aufrufe'], 'besucher' => $v['besucher']])) ?>">
          <i style="height:<?= $v['aufrufe'] === 0 ? '0' : max(3, round($v['aufrufe'] / $hoch * 100, 1)) . '%' ?>"></i>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="d-zeitachse" aria-hidden="true"><span><?= e($tagKurz($s['verlauf'][0]['tag'])) ?></span><span><?= e($tagKurz($s['verlauf'][count($s['verlauf']) - 1]['tag'])) ?></span></div>
    <details class="d-tabelle">
      <summary><?= te('automatadmin.dash_verlauf_tabelle') ?></summary>
      <div class="tabelle-huelle"><table>
        <thead><tr><th><?= te('automatadmin.dash_tag') ?></th><th><?= te('automatadmin.stat_besucher') ?></th><th><?= te('automatadmin.stat_besuche') ?></th><th><?= te('automatadmin.stat_aufrufe') ?></th></tr></thead>
        <tbody>
        <?php foreach (array_reverse($s['verlauf']) as $v): ?>
        <tr><td><?= e($tagKurz($v['tag'])) ?></td><td><?= $v['besucher'] ?></td><td><?= $v['sitzungen'] ?></td><td><?= $v['aufrufe'] ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </details>
    <?php endif; ?>
  </section>

  <section class="karte">
    <h2><?= te('automatadmin.stat_trichter') ?></h2>
    <p class="leise"><?= te('automatadmin.stat_trichter_hinweis') ?></p>
    <ul class="s-rang s-rang--trichter">
      <?php foreach ($stationen as [$name, $n]): ?>
      <li><div><span><?= $name ?></span><b><?= (int) $n ?></b></div><div class="d-leiste"><i style="width:<?= round($n / $trichterHoch * 100, 1) ?>%"></i></div></li>
      <?php endforeach; ?>
    </ul>
    <p class="leise s-fuss"><?= te('automatadmin.stat_trichter_automat', ['kaufen' => (int) $t['kaufen'], 'code' => (int) $t['code']]) ?> <?= te('automatadmin.stat_trichter_anbieterin', ['anzahl' => (int) $t['anbieterin']]) ?></p>
  </section>

  <section class="karte">
    <h2><?= te('automatadmin.stat_seiten') ?></h2>
    <?php $rang($s['seiten'], static fn (array $z): string => e((string) $z['name']), static fn (array $z): string => te('automatadmin.stat_besucher_zahl', ['anzahl' => (int) $z['besucher']])); ?>
  </section>

  <section class="karte">
    <h2><?= te('automatadmin.stat_quellen') ?></h2>
    <?php $rang($s['quellen'], static fn (array $z): string => $quelle($z['name'])); ?>
  </section>

  <section class="karte">
    <h2><?= te('automatadmin.stat_geraete') ?></h2>
    <?php $rang($s['geraete'], static fn (array $z): string => $geraet($z['name'])); ?>
  </section>

  <section class="karte">
    <h2><?= te('automatadmin.stat_einstiege') ?></h2>
    <?php $rang($s['einstiege'], static fn (array $z): string => e((string) $z['name'])); ?>
  </section>

  <section class="karte">
    <h2><?= te('automatadmin.stat_ausstiege') ?></h2>
    <?php $rang($s['ausstiege'], static fn (array $z): string => e((string) $z['name'])); ?>
  </section>

  <section class="karte">
    <h2><?= te('automatadmin.stat_klickliste') ?></h2>
    <?php $rang($s['klicks'], static fn (array $z): string => e((string) $z['name']), static fn (array $z): string => e((string) $z['pfad'])); ?>
  </section>

  <section class="karte">
    <h2><?= te('automatadmin.stat_scroll') ?></h2>
    <p class="leise"><?= te('automatadmin.stat_scroll_hinweis') ?></p>
    <ul class="s-rang">
      <?php foreach ($s['scroll'] as $stufe => $n): ?>
      <li><div><span><?= (int) $stufe ?> %</span><b><?= (int) $n ?></b></div><div class="d-leiste"><i style="width:<?= min(100, round($n / $scrollBasis * 100, 1)) ?>%"></i></div></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="karte">
    <h2><?= te('automatadmin.stat_stunden') ?></h2>
    <p class="leise"><?= te('automatadmin.stat_stunden_hinweis') ?></p>
    <div class="d-diagramm s-stunden" role="img" aria-label="<?= te('automatadmin.stat_stunden') ?>">
      <div class="d-achse" aria-hidden="true"><span><?= $stundeHoch ?></span><span>0</span></div>
      <div class="d-balken">
        <?php foreach ($s['stunden'] as $stunde => $n): ?>
        <div class="d-tag" tabindex="0" data-tip="<?= e(t('automatadmin.stat_stunde_tipp', ['stunde' => $stunde, 'anzahl' => $n])) ?>"><i style="height:<?= $n === 0 ? '0' : max(3, round($n / $stundeHoch * 100, 1)) . '%' ?>"></i></div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="d-zeitachse" aria-hidden="true"><span>0</span><span>6</span><span>12</span><span>18</span><span>23</span></div>
  </section>

  <?php if ($s['kampagnen'] !== []): ?>
  <section class="karte">
    <h2><?= te('automatadmin.stat_kampagnen') ?></h2>
    <?php $rang($s['kampagnen'], static fn (array $z): string => e((string) $z['name'])); ?>
  </section>
  <?php endif; ?>

  <?php if ($s['wut'] !== []): ?>
  <section class="karte">
    <h2><?= te('automatadmin.stat_wut') ?></h2>
    <p class="leise"><?= te('automatadmin.stat_wut_hinweis') ?></p>
    <?php $rang($s['wut'], static fn (array $z): string => e((string) $z['name'])); ?>
  </section>
  <?php endif; ?>

  <section class="karte d-breit">
    <h2><?= te('automatadmin.stat_reichweite') ?></h2>
    <p class="leise"><?= te('automatadmin.stat_reichweite_hinweis', ['tage' => Statistik::AUFBEWAHRUNG_TAGE]) ?></p>
    <?php $rang($s['reichweite_seiten'], static fn (array $z): string => e((string) $z['name'])); ?>
  </section>
</div>
