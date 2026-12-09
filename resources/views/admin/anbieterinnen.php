<?php use MeinSlip\Domain\Automat\Anbieterinnen; /** @var array $liste */ ?>
<div class="zeile" style="justify-content:space-between"><h1><?= te('automatadmin.anbieterinnen_anbieterinnen') ?></h1><a class="knopf klein" href="/admin/anbieterinnen/neu"><?= te('automatadmin.anbieterinnen_neue_anbieterin') ?></a></div>
<div class="tabelle-huelle"><table>
<thead><tr><th><?= te('automatadmin.anbieterin_pseudonym') ?></th><th><?= te('automatadmin.anbieterin_volljaehrigkeit') ?></th><th><?= te('automatadmin.anbieterin_stuecke') ?></th><th><?= te('automatadmin.anbieterin_aktiv') ?></th></tr></thead>
<tbody>
<?php foreach ($liste as $a): ?>
<tr>
  <td><a href="/admin/anbieterinnen/<?= (int) $a['id'] ?>"><?= e((string) $a['pseudonym']) ?></a> <?php if ((int) $a['ist_test']): ?><span class="marke-klein test"><?= te('automatadmin.anbieterin_test') ?></span><?php endif; ?></td>
  <td><span class="marke-klein <?= $a['alter_status'] === 'geprueft' ? 'gut' : ($a['alter_status'] === 'abgelehnt' ? 'schlecht' : 'warn') ?>"><?= e(Anbieterinnen::ALTER_STATUS[$a['alter_status']] ?? $a['alter_status']) ?></span></td>
  <td><?= (int) $a['stueckzahl'] ?></td>
  <td><?= (int) $a['aktiv'] ? 'ja' : 'nein' ?></td>
</tr>
<?php endforeach; ?>
<?php if ($liste === []): ?><tr><td colspan="4" class="leise"><?= te('automatadmin.anbieterinnen_noch_keine_anbieterinnen') ?></td></tr><?php endif; ?>
</tbody></table></div>
