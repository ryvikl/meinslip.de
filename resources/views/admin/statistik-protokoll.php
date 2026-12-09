<?php
/** @var int $tage @var ?string $besucher @var list<array> $sitzungen */
$zone = new DateTimeZone('Europe/Berlin');
$wann = static fn (string $utc): string => (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone($zone)->format('d.m. H:i');
$dauer = static function (int $ms): string {
    $sek = intdiv($ms, 1000);

    return $sek >= 60 ? intdiv($sek, 60) . ':' . str_pad((string) ($sek % 60), 2, '0', STR_PAD_LEFT) . ' min' : $sek . ' s';
};
$geraet = static fn (?string $n): string => te('automatadmin.stat_geraet_' . (in_array($n, ['handy', 'tablet', 'desktop'], true) ? $n : 'unbekannt'));
$reiter = 'protokoll';
require __DIR__ . '/_statistik-kopf.php';
?>
<?php if ($besucher !== null): ?>
<p class="s-filter"><?= te('automatadmin.stat_nur_besucher') ?> <code><?= e(substr($besucher, 0, 8)) ?></code> · <a href="/admin/statistik/protokoll?tage=<?= $tage ?>"><?= te('automatadmin.stat_alle_zeigen') ?></a></p>
<?php endif; ?>
<?php if ($sitzungen === []): ?>
<section class="karte"><p class="d-leer"><?= te('automatadmin.stat_protokoll_leer') ?></p></section>
<?php else: ?>
<div class="tabelle-huelle"><table class="s-protokoll">
  <thead><tr>
    <th><?= te('automatadmin.stat_wann') ?></th><th><?= te('automatadmin.stat_wer') ?></th><th><?= te('automatadmin.stat_weg') ?></th>
    <th><?= te('automatadmin.stat_woher') ?></th><th><?= te('automatadmin.stat_geraet') ?></th><th><?= te('automatadmin.stat_aufrufe') ?></th><th><?= te('automatadmin.stat_dauer') ?></th>
  </tr></thead>
  <tbody>
  <?php foreach ($sitzungen as $z): ?>
  <tr>
    <td><a href="/admin/statistik/sitzung/<?= e($z['kennung']) ?>"><?= e($wann((string) $z['begonnen_am'])) ?></a></td>
    <td>
      <?php if (!empty($z['anbieterin'])): ?><span class="marke-klein gut"><?= e($z['anbieterin']) ?></span>
      <?php elseif (!empty($z['kaeufer'])): ?><span class="marke-klein"><?= e($z['kaeufer']) ?></span>
      <?php else: ?><a class="s-kennung" href="/admin/statistik/protokoll?besucher=<?= e($z['besucher']) ?>"><?= e(substr((string) $z['besucher'], 0, 8)) ?></a><?php endif; ?>
      <?php if ((int) $z['besuche'] > 1): ?><small><?= te('automatadmin.stat_besuch_nr', ['anzahl' => (int) $z['besuche']]) ?></small><?php endif; ?>
    </td>
    <td><?= e($z['einstieg'] ?? '–') ?><?php if (($z['ausstieg'] ?? null) !== null && $z['ausstieg'] !== $z['einstieg']): ?> <span class="leise">→ <?= e($z['ausstieg']) ?></span><?php endif; ?></td>
    <td><?= ($z['utm_quelle'] ?? $z['herkunft'] ?? null) === null ? te('automatadmin.stat_direkt') : e($z['utm_quelle'] ?? $z['herkunft']) ?></td>
    <td><?= $geraet($z['geraet']) ?></td>
    <td><?= (int) $z['seitenaufrufe'] ?></td>
    <td><?= e($dauer((int) $z['aktiv_ms'])) ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
