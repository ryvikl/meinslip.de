<?php
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $liste @var ?string $filter @var array $standorte @var int $standortFilter */
$klasse = ['entwurf' => 'warn', 'eingegangen' => 'warn', 'im_automat' => 'gut', 'verkauft' => '', 'archiviert' => ''];
?>
<div class="zeile" style="justify-content:space-between"><h1><?= te('automatadmin.anbieterin_stuecke') ?></h1><a class="knopf klein" href="/admin/stuecke/neu"><?= te('automatadmin.stuecke_neues_stueck') ?></a></div>
<nav class="zeile" aria-label="<?= te('automatadmin.stuecke_filter') ?>" style="margin-bottom:12px">
  <a href="/admin/stuecke"<?= $filter ? '' : ' aria-current="page" style="font-weight:700"' ?>><?= te('automatadmin.stuecke_alle') ?></a>
  <?php foreach (Stuecke::STATUS as $wert => $text): ?>
  <a href="/admin/stuecke?status=<?= e($wert) ?>"<?= $filter === $wert ? ' aria-current="page" style="font-weight:700"' : '' ?>><?= e($text) ?></a>
  <?php endforeach; ?>
</nav>
<?php if (count($standorte) > 1): ?>
<nav class="zeile" aria-label="<?= te('automatbereich.standort_filter') ?>" style="margin-bottom:12px">
  <a href="/admin/stuecke<?= $filter ? '?status=' . e($filter) : '' ?>"<?= $standortFilter ? '' : ' style="font-weight:700"' ?>><?= te('automatbereich.alle_standorte') ?></a>
  <?php foreach ($standorte as $o): ?>
  <a href="/admin/stuecke?standort=<?= (int) $o['id'] ?><?= $filter ? '&amp;status=' . e($filter) : '' ?>"<?= $standortFilter === (int) $o['id'] ? ' style="font-weight:700"' : '' ?>><?= e((string) $o['name']) ?></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
<form method="get" action="/admin/etiketten" target="_blank" id="druck"></form>
<div class="tabelle-huelle"><table>
<thead><tr><th><span class="versteckt"><?= te('automatadmin.stuecke_auswahl') ?></span></th><th><?= te('automatadmin.stuecke_artikel') ?></th><th><?= te('automatadmin.anfragen_anbieterin') ?></th><th><?= te('automatadmin.stuecke_inhalt') ?></th><th><?= te('automatadmin.stuecke_status') ?></th><th><?= te('automatadmin.stuecke_eingeloest') ?></th><th><?= te('automatadmin.anfragen_anfragen') ?></th><th><?= te('automatadmin.stuecke_aktion') ?></th></tr></thead>
<tbody>
<?php foreach ($liste as $s): ?>
<tr>
  <td><input type="checkbox" name="i[]" value="<?= (int) $s['id'] ?>" form="druck" aria-label="<?= te('automatadmin.etikett_drucken_label', ['nummer' => (string) $s['artikelnummer']]) ?>" style="width:20px;height:20px"></td>
  <td><a href="/admin/stuecke/<?= (int) $s['id'] ?>"><?= e((string) $s['artikelnummer']) ?></a><?php if ((int) $s['ist_test']): ?> <span class="marke-klein test"><?= te('automatadmin.anbieterin_test') ?></span><?php endif; ?><?php if ($s['standort_name'] || $s['fach']): ?><br><span class="leise"><?= e((string) ($s['standort_name'] ?? '')) ?><?php if ($s['fach']): ?> · <?= te('automatadmin.stuecke_fach') ?> <?= e((string) $s['fach']) ?><?php endif; ?></span><?php endif; ?></td>
  <td><?= e((string) $s['pseudonym']) ?><?php if (!empty($s['artikel_titel'])): ?><br><a class="leise" href="/mitarbeiter/scan/<?= (int) $s['id'] ?>"><?= e((string) $s['artikel_titel']) ?></a><?php endif; ?><?php if ($s['alter_status'] !== 'geprueft'): ?><br><span class="marke-klein schlecht"><?= te('automatadmin.stuecke_nicht_geprueft') ?></span><?php endif; ?></td>
  <td><?= trim((string) $s['nachricht_text']) !== '' ? 'Text' : '' ?><?= trim((string) $s['nachricht_text']) !== '' && $s['audio_datei'] ? ' + ' : '' ?><?= $s['audio_datei'] ? 'Audio' : '' ?><?= !Stuecke::hatInhalt($s) ? '<span class="marke-klein schlecht">leer</span>' : '' ?></td>
  <td><span class="marke-klein <?= $klasse[$s['status']] ?? '' ?>"><?= e(Stuecke::STATUS[$s['status']] ?? $s['status']) ?></span></td>
  <td><?= $s['eingeloest_am'] ? e(Zeit::anzeigen((string) $s['eingeloest_am'])) : '–' ?></td>
  <td><?= (int) $s['anfragen'] ?><?= (int) $s['anfragen_offen'] > 0 ? ' <span class="marke-klein warn">' . (int) $s['anfragen_offen'] . ' offen</span>' : '' ?></td>
  <td>
    <?php if ($s['status'] === 'entwurf'): ?>
    <form method="post" action="/admin/stuecke/<?= (int) $s['id'] ?>/status" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="zurueck" value="liste"><input type="hidden" name="status" value="im_automat"><button class="knopf klein zweit" type="submit"><?= te('automatadmin.stuecke_im_automaten') ?></button></form>
    <?php elseif ($s['status'] === 'im_automat'): ?>
    <form method="post" action="/admin/stuecke/<?= (int) $s['id'] ?>/status" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="zurueck" value="liste"><input type="hidden" name="status" value="verkauft"><button class="knopf klein zweit" type="submit"><?= te('automatadmin.stuecke_verkauft') ?></button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
<?php if ($liste === []): ?><tr><td colspan="8" class="leise"><?= te('automatadmin.stuecke_keine_stuecke') ?></td></tr><?php endif; ?>
</tbody></table></div>
<?php if ($liste !== []): ?>
<p><button class="knopf klein" type="submit" form="druck"><?= te('automatadmin.stuecke_etiketten_der_markierten_stuecke') ?></button></p>
<?php endif; ?>
