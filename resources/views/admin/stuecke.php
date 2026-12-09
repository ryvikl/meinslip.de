<?php
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $liste @var ?string $filter */
$klasse = ['entwurf' => 'warn', 'im_automat' => 'gut', 'verkauft' => '', 'archiviert' => ''];
?>
<div class="zeile" style="justify-content:space-between"><h1>Stücke</h1><a class="knopf klein" href="/admin/stuecke/neu">Neues Stück</a></div>
<nav class="zeile" aria-label="Filter" style="margin-bottom:12px">
  <a href="/admin/stuecke"<?= $filter ? '' : ' aria-current="page" style="font-weight:700"' ?>>Alle</a>
  <?php foreach (Stuecke::STATUS as $wert => $text): ?>
  <a href="/admin/stuecke?status=<?= e($wert) ?>"<?= $filter === $wert ? ' aria-current="page" style="font-weight:700"' : '' ?>><?= e($text) ?></a>
  <?php endforeach; ?>
</nav>
<form method="get" action="/admin/etiketten" target="_blank" id="druck"></form>
<div class="tabelle-huelle"><table>
<thead><tr><th><span class="versteckt">Auswahl</span></th><th>Artikel</th><th>Anbieterin</th><th>Inhalt</th><th>Status</th><th>Eingelöst</th><th>Anfragen</th><th>Aktion</th></tr></thead>
<tbody>
<?php foreach ($liste as $s): ?>
<tr>
  <td><input type="checkbox" name="i[]" value="<?= (int) $s['id'] ?>" form="druck" aria-label="Etikett <?= e((string) $s['artikelnummer']) ?> drucken" style="width:20px;height:20px"></td>
  <td><a href="/admin/stuecke/<?= (int) $s['id'] ?>"><?= e((string) $s['artikelnummer']) ?></a><?php if ((int) $s['ist_test']): ?> <span class="marke-klein test">Test</span><?php endif; ?><?php if ($s['fach']): ?><br><span class="leise">Fach <?= e((string) $s['fach']) ?></span><?php endif; ?></td>
  <td><?= e((string) $s['pseudonym']) ?><?php if ($s['alter_status'] !== 'geprueft'): ?><br><span class="marke-klein schlecht">nicht geprüft</span><?php endif; ?></td>
  <td><?= trim((string) $s['nachricht_text']) !== '' ? 'Text' : '' ?><?= trim((string) $s['nachricht_text']) !== '' && $s['audio_datei'] ? ' + ' : '' ?><?= $s['audio_datei'] ? 'Audio' : '' ?><?= !Stuecke::hatInhalt($s) ? '<span class="marke-klein schlecht">leer</span>' : '' ?></td>
  <td><span class="marke-klein <?= $klasse[$s['status']] ?? '' ?>"><?= e(Stuecke::STATUS[$s['status']] ?? $s['status']) ?></span></td>
  <td><?= $s['eingeloest_am'] ? e(Zeit::anzeigen((string) $s['eingeloest_am'])) : '–' ?></td>
  <td><?= (int) $s['anfragen'] ?><?= (int) $s['anfragen_offen'] > 0 ? ' <span class="marke-klein warn">' . (int) $s['anfragen_offen'] . ' offen</span>' : '' ?></td>
  <td>
    <?php if ($s['status'] === 'entwurf'): ?>
    <form method="post" action="/admin/stuecke/<?= (int) $s['id'] ?>/status" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="zurueck" value="liste"><input type="hidden" name="status" value="im_automat"><button class="knopf klein zweit" type="submit">→ Im Automaten</button></form>
    <?php elseif ($s['status'] === 'im_automat'): ?>
    <form method="post" action="/admin/stuecke/<?= (int) $s['id'] ?>/status" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="zurueck" value="liste"><input type="hidden" name="status" value="verkauft"><button class="knopf klein zweit" type="submit">→ Verkauft</button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
<?php if ($liste === []): ?><tr><td colspan="8" class="leise">Keine Stücke.</td></tr><?php endif; ?>
</tbody></table></div>
<?php if ($liste !== []): ?>
<p><button class="knopf klein" type="submit" form="druck">Etiketten der markierten Stücke drucken</button></p>
<?php endif; ?>
