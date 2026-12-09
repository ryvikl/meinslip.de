<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var list<array<string,mixed>> $offen @var list<array<string,mixed>> $bestaetigt */
$zeile = static function (array $z, bool $istOffen): void { ?>
<tr>
  <td><strong><?= e(trim((string) ($z['name'] ?? '')) !== '' ? (string) $z['name'] : '–') ?></strong><?php if ($z['seite'] === 'kaeufer'): ?><br><span class="leise"><?= e(trim(($z['vorname'] ?? '') . ' ' . ($z['nachname'] ?? ''))) ?><?php if (!empty($z['geburtstag'])): ?> · <?= e(date('d.m.Y', (int) strtotime((string) $z['geburtstag']))) ?><?php endif; ?><?php if (!empty($z['plz'])): ?> · <?= e($z['plz'] . ' ' . $z['ort']) ?><?php endif; ?></span><?php endif; ?></td>
  <td><?= te('automatprofil.v_' . $z['seite']) ?></td>
  <td><?= e((string) ($z['email'] ?? '')) ?></td>
  <td><?= e(Zeit::anzeigen((string) ($istOffen ? $z['verifizierung_angefragt_am'] : $z['verifiziert_am']))) ?></td>
  <td>
    <form method="post" action="/admin/verifizierung/<?= e((string) $z['seite']) ?>/<?= (int) $z['id'] ?>" class="zeile"><?= Formularschutz::feld() ?>
      <?php if ($istOffen): ?><button class="knopf klein" type="submit" name="aktion" value="ja"><?= te('automatprofil.v_bestaetigen') ?></button><?php endif; ?>
      <button class="knopf klein zweit" type="submit" name="aktion" value="nein"><?= te($istOffen ? 'automatprofil.v_ablehnen' : 'automatprofil.v_entziehen') ?></button>
    </form>
  </td>
</tr>
<?php };
$kopf = static function (string $zeit): void { ?>
<thead><tr><th><?= te('automatprofil.v_name') ?></th><th><?= te('automatprofil.v_art') ?></th><th><?= te('automatprofil.v_email') ?></th><th><?= e($zeit) ?></th><th></th></tr></thead>
<?php }; ?>
<h1><?= te('automatprofil.verifizierung') ?></h1>
<p class="leise"><?= te('automatprofil.v_hinweis') ?></p>
<h2><?= te('automatprofil.v_offen') ?></h2>
<div class="tabelle-huelle"><table>
<?php $kopf(t('automatprofil.v_seit')); ?>
<tbody>
<?php foreach ($offen as $z) { $zeile($z, true); } ?>
<?php if ($offen === []): ?><tr><td colspan="5" class="leise"><?= te('automatprofil.v_keine_offen') ?></td></tr><?php endif; ?>
</tbody></table></div>
<h2><?= te('automatprofil.v_bestaetigt') ?></h2>
<div class="tabelle-huelle"><table>
<?php $kopf(t('automatprofil.v_seit')); ?>
<tbody>
<?php foreach ($bestaetigt as $z) { $zeile($z, false); } ?>
<?php if ($bestaetigt === []): ?><tr><td colspan="5" class="leise"><?= te('automatprofil.v_keine') ?></td></tr><?php endif; ?>
</tbody></table></div>
