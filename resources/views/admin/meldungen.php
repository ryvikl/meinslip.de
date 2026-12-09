<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var list<array<string,mixed>> $offen @var list<array<string,mixed>> $erledigt */
$zeile = static function (array $m, bool $istOffen): void { $z = $m['ziel']; ?>
<tr>
  <td><strong><?= te('automatgemeinschaft.ziel_' . $m['ziel_art']) ?></strong><?php if ($z !== null): ?> · <?= e($z['wer']) ?><?php if ($z['link'] !== null): ?> · <a href="<?= e($z['link']) ?>" target="_blank" rel="noopener"><?= te('automatgemeinschaft.m_ansehen') ?></a><?php endif; ?><br><span class="leise"><?= e($z['text']) ?></span><?php else: ?> <span class="leise"><?= te('automatgemeinschaft.m_weg') ?></span><?php endif; ?></td>
  <td><?= te('automatgemeinschaft.grund_' . $m['grund']) ?></td>
  <td><?= e((string) $m['melder']) ?> <span class="leise">(<?= te('automatprofil.v_' . $m['melder_art']) ?>)</span></td>
  <td><?= e(Zeit::anzeigen((string) $m['angelegt_am'])) ?></td>
  <td>
    <?php if ($istOffen): ?>
    <form method="post" action="/admin/meldungen/<?= (int) $m['id'] ?>" class="zeile"><?= Formularschutz::feld() ?>
      <button class="knopf klein zweit" type="submit" name="aktion" value="ok"><?= te('automatgemeinschaft.m_ok') ?></button>
      <?php if (in_array($m['ziel_art'], ['beitrag', 'kommentar', 'artikel', 'bewertung'], true) && $z !== null): ?><button class="knopf klein" type="submit" name="aktion" value="entfernen"><?= te('automatgemeinschaft.m_entfernen') ?></button><?php endif; ?>
    </form>
    <?php else: ?><?= te('automatgemeinschaft.m_ergebnis_' . ($m['ergebnis'] === 'entfernt' ? 'entfernt' : 'ok')) ?><?php endif; ?>
  </td>
</tr>
<?php };
$kopf = static function (): void { ?>
<thead><tr><th><?= te('automatgemeinschaft.m_was') ?></th><th><?= te('automatgemeinschaft.m_grund') ?></th><th><?= te('automatgemeinschaft.m_von') ?></th><th><?= te('automatgemeinschaft.m_wann') ?></th><th></th></tr></thead>
<?php }; ?>
<h1><?= te('automatgemeinschaft.meldungen') ?></h1>
<p class="leise"><?= te('automatgemeinschaft.m_hinweis') ?></p>
<h2><?= te('automatgemeinschaft.m_offen') ?></h2>
<div class="tabelle-huelle"><table>
<?php $kopf(); ?>
<tbody>
<?php foreach ($offen as $m) { $zeile($m, true); } ?>
<?php if ($offen === []): ?><tr><td colspan="5" class="leise"><?= te('automatgemeinschaft.m_keine') ?></td></tr><?php endif; ?>
</tbody></table></div>
<?php if ($erledigt !== []): ?>
<h2><?= te('automatgemeinschaft.m_erledigt') ?></h2>
<div class="tabelle-huelle"><table>
<?php $kopf(); ?>
<tbody><?php foreach ($erledigt as $m) { $zeile($m, false); } ?></tbody></table></div>
<?php endif; ?>
