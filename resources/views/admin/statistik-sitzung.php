<?php
/** @var array $sitzung @var list<array> $ereignisse */
$zone = new DateTimeZone('Europe/Berlin');
$zeit = static fn (string $utc, string $format): string => (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($zone)->format($format);
$geraet = te('automatadmin.stat_geraet_' . (in_array($sitzung['geraet'], ['handy', 'tablet', 'desktop'], true) ? $sitzung['geraet'] : 'unbekannt'));
$sek = intdiv((int) $sitzung['aktiv_ms'], 1000);
$wer = $sitzung['anbieterin'] ?? $sitzung['kaeufer'] ?? null;
$beschreibung = static function (array $e): string {
    $d = $e['daten'];

    return match ($e['art']) {
        'seite' => te('automatadmin.stat_e_seite'),
        'klick' => te('automatadmin.stat_e_klick') . ' <b>' . e((string) (($d['text'] ?? '') !== '' ? $d['text'] : ($d['tag'] ?? ''))) . '</b>' . (($d['ziel'] ?? '') !== '' ? ' <span class="leise">→ ' . e((string) $d['ziel']) . '</span>' : ''),
        'scroll' => te('automatadmin.stat_e_scroll', ['pct' => (int) ($d['pct'] ?? 0)]),
        'aktiv' => te('automatadmin.stat_e_aktiv', ['sekunden' => intdiv((int) ($d['ms'] ?? 0), 1000)]),
        'wut' => te('automatadmin.stat_e_wut'),
        default => e((string) $e['art']),
    };
};
?>
<header class="v-kopf">
  <div>
    <p class="leise"><a href="/admin/statistik/protokoll"><?= te('automatadmin.stat_zurueck') ?></a></p>
    <h1><?= te('automatadmin.stat_besuch_vom', ['datum' => $zeit((string) $sitzung['begonnen_am'], 'd.m.Y'), 'uhrzeit' => $zeit((string) $sitzung['begonnen_am'], 'H:i')]) ?></h1>
  </div>
  <a class="knopf klein zweit" href="/admin/statistik/protokoll?besucher=<?= e($sitzung['besucher']) ?>"><?= te('automatadmin.stat_alle_besuche', ['anzahl' => (int) $sitzung['besuche']]) ?></a>
</header>

<section class="karte">
  <dl class="s-fakten">
    <div><dt><?= te('automatadmin.stat_wer') ?></dt><dd><?= $wer !== null ? e((string) $wer) : te('automatadmin.stat_unbekannt', ['kennung' => e(substr((string) $sitzung['besucher'], 0, 8))]) ?></dd></div>
    <div><dt><?= te('automatadmin.stat_woher') ?></dt><dd><?= ($sitzung['utm_quelle'] ?? $sitzung['herkunft'] ?? null) === null ? te('automatadmin.stat_direkt') : e($sitzung['utm_quelle'] ?? $sitzung['herkunft']) ?></dd></div>
    <?php if (($sitzung['utm_kampagne'] ?? null) !== null): ?><div><dt><?= te('automatadmin.stat_kampagne') ?></dt><dd><?= e($sitzung['utm_kampagne']) ?></dd></div><?php endif; ?>
    <div><dt><?= te('automatadmin.stat_geraet') ?></dt><dd><?= $geraet ?><?= ($sitzung['sprache'] ?? null) !== null ? ' · ' . e($sitzung['sprache']) : '' ?></dd></div>
    <div><dt><?= te('automatadmin.stat_aufrufe') ?></dt><dd><?= (int) $sitzung['seitenaufrufe'] ?></dd></div>
    <div><dt><?= te('automatadmin.stat_klicks') ?></dt><dd><?= (int) $sitzung['klicks'] ?></dd></div>
    <div><dt><?= te('automatadmin.stat_dauer') ?></dt><dd><?= $sek >= 60 ? intdiv($sek, 60) . ':' . str_pad((string) ($sek % 60), 2, '0', STR_PAD_LEFT) . ' min' : $sek . ' s' ?></dd></div>
  </dl>
</section>

<section class="karte">
  <h2><?= te('automatadmin.stat_ablauf') ?></h2>
  <ol class="s-ablauf">
    <?php foreach ($ereignisse as $e): ?>
    <li class="s-ablauf__<?= e($e['art']) ?>">
      <time><?= e($zeit((string) $e['zeit'], 'H:i:s')) ?></time>
      <span><?= $beschreibung($e) ?></span>
      <code><?= e($e['pfad']) ?></code>
    </li>
    <?php endforeach; ?>
  </ol>
</section>
