<?php
use MeinSlip\Domain\Automat\Anfragen;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $liste */
?>
<h1><?= te('automatadmin.anfragen_anfragen') ?></h1>
<p class="leise"><?= te('automatadmin.anfragen_interesse_von_kaeufern_nach') ?></p>
<div class="tabelle-huelle"><table>
<thead><tr><th><?= te('automatadmin.anfragen_datum') ?></th><th><?= te('automatadmin.anfragen_stueck') ?></th><th><?= te('automatadmin.anfragen_anbieterin') ?></th><th><?= te('automatadmin.anfragen_art') ?></th><th><?= te('automatadmin.anfragen_nachricht_kontakt') ?></th><th></th></tr></thead>
<tbody>
<?php foreach ($liste as $q): ?>
<tr<?= (int) $q['erledigt'] ? ' style="opacity:.6"' : '' ?>>
  <td><?= e(Zeit::anzeigen((string) $q['angelegt_am'])) ?></td>
  <td><a href="/admin/stuecke/<?= (int) $q['stueck_id'] ?>"><?= e((string) $q['artikelnummer']) ?></a><?php if ((int) $q['ist_test']): ?> <span class="marke-klein test"><?= te('automatadmin.anbieterin_test') ?></span><?php endif; ?></td>
  <td><?= e((string) $q['pseudonym']) ?></td>
  <td><?= e(Anfragen::ARTEN[$q['art']] ?? $q['art']) ?></td>
  <td><span class="mehrzeilig"><?= e((string) $q['nachricht']) ?></span><?php if ($q['konto_email'] ?? null): ?><br><span class="leise"><?= te('automatadmin.anfragen_konto') ?> <?= e((string) $q['konto_email']) ?></span> <a href="<?= e('/admin/mail/neu?' . http_build_query(['an' => (string) $q['konto_email'], 'betreff' => (string) $q['artikelnummer']])) ?>"><?= te('automatmail.mail_an') ?></a><?php elseif ($q['kontakt']): ?><br><span class="leise"><?= te('automatadmin.anfragen_kontakt') ?> <?= e((string) $q['kontakt']) ?></span><?php if (filter_var((string) $q['kontakt'], FILTER_VALIDATE_EMAIL)): ?> <a href="<?= e('/admin/mail/neu?' . http_build_query(['an' => (string) $q['kontakt'], 'betreff' => (string) $q['artikelnummer']])) ?>"><?= te('automatmail.mail_an') ?></a><?php endif; ?><?php endif; ?></td>
  <td><form method="post" action="/admin/anfragen/<?= (int) $q['id'] ?>" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="erledigt" value="<?= (int) $q['erledigt'] ? '0' : '1' ?>"><button class="knopf klein zweit" type="submit"><?= te((int) $q['erledigt'] ? 'automatadmin.wieder_oeffnen' : 'automatadmin.erledigt') ?></button></form></td>
</tr>
<?php endforeach; ?>
<?php if ($liste === []): ?><tr><td colspan="6" class="leise"><?= te('automatadmin.anfragen_noch_keine_anfragen') ?></td></tr><?php endif; ?>
</tbody></table></div>
