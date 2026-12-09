<?php
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $liste @var array $chat */
?>
<h1><?= te('automatshop.shop_artikel') ?></h1>
<p class="leise"><?= te('automatshop.admin_artikel_hinweis') ?><br><?= te('automatshop.admin_chat_zahlen', ['unterhaltungen' => (string) $chat['unterhaltungen'], 'nachrichten' => (string) $chat['nachrichten']]) ?></p>
<div class="tabelle-huelle"><table>
<thead><tr><th><?= te('automatshop.spalte_artikel') ?></th><th><?= te('automatshop.spalte_anbieterin') ?></th><th><?= te('automatshop.spalte_preis') ?></th><th><?= te('automatshop.spalte_status') ?></th><th><?= te('automatshop.spalte_angelegt') ?></th><th></th></tr></thead>
<tbody>
<?php foreach ($liste as $r): ?>
<tr>
  <td><?= e((string) $r['titel']) ?><?php if ((int) $r['ist_test']): ?> <span class="marke-klein test"><?= te('automatadmin.anbieterin_test') ?></span><?php endif; ?></td>
  <td><a href="/admin/anbieterinnen/<?= (int) $r['anbieterin_id'] ?>"><?= e((string) $r['pseudonym']) ?></a></td>
  <td><?= e(geld((int) $r['preis_cent'])) ?></td>
  <td><span class="marke-klein <?= $r['status'] === Shop::ONLINE ? 'gut' : '' ?>"><?= te('automatshop.status_' . $r['status']) ?></span></td>
  <td><?= e(Zeit::anzeigen((string) $r['angelegt_am'])) ?></td>
  <td><?php if ($r['status'] !== Shop::ENTWURF): ?>
    <form method="post" action="/admin/artikel/<?= (int) $r['id'] ?>/status" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="status" value="<?= Shop::ENTWURF ?>"><button class="knopf klein zweit" type="submit"><?= te('automatshop.offline_nehmen') ?></button></form>
  <?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if ($liste === []): ?><tr><td colspan="6" class="leise"><?= te('automatshop.admin_keine_artikel') ?></td></tr><?php endif; ?>
</tbody></table></div>
