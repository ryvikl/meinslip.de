<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $liste */
?>
<h1><?= te('automatadmin.bewerbungen_bewerbungen') ?></h1>
<p class="leise"><?= te('automatadmin.bewerbungen_eingaenge_ueber_anbieterin_werden') ?></p>
<div class="tabelle-huelle"><table>
<thead><tr><th><?= te('automatadmin.anfragen_datum') ?></th><th><?= te('automatadmin.bewerbungen_name') ?></th><th><?= te('automatadmin.anbieterin_kontakt') ?></th><th><?= te('automatadmin.bewerbungen_stadt') ?></th><th><?= te('automatadmin.bewerbungen_nachricht') ?></th><th></th></tr></thead>
<tbody>
<?php foreach ($liste as $b): ?>
<tr<?= (int) $b['erledigt'] ? ' style="opacity:.6"' : '' ?>>
  <td><?= e(Zeit::anzeigen((string) $b['angelegt_am'])) ?></td>
  <td><?= e((string) $b['pseudonym']) ?></td>
  <td><?= e((string) $b['kontakt']) ?><?php if (filter_var((string) $b['kontakt'], FILTER_VALIDATE_EMAIL)): ?><br><a href="<?= e('/admin/mail/neu?' . http_build_query(['an' => (string) $b['kontakt']])) ?>"><?= te('automatmail.mail_an') ?></a><?php endif; ?></td>
  <td><?= e((string) ($b['stadt'] ?? '')) ?></td>
  <td class="mehrzeilig"><?= e((string) $b['nachricht']) ?></td>
  <td><form method="post" action="/admin/bewerbungen/<?= (int) $b['id'] ?>" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="erledigt" value="<?= (int) $b['erledigt'] ? '0' : '1' ?>"><button class="knopf klein zweit" type="submit"><?= te((int) $b['erledigt'] ? 'automatadmin.wieder_oeffnen' : 'automatadmin.erledigt') ?></button></form></td>
</tr>
<?php endforeach; ?>
<?php if ($liste === []): ?><tr><td colspan="6" class="leise"><?= te('automatadmin.bewerbungen_noch_keine_bewerbungen') ?></td></tr><?php endif; ?>
</tbody></table></div>
