<?php /** @var array $liste */ ?>
<div class="zeile" style="justify-content:space-between"><h1><?= te('automatbereich.standorte') ?></h1><a class="knopf klein" href="/admin/standorte/neu"><?= te('automatbereich.neuer_standort') ?></a></div>
<p class="leise"><?= te('automatbereich.standorte_hinweis') ?></p>
<div class="tabelle-huelle"><table>
<thead><tr><th><?= te('automatbereich.name') ?></th><th><?= te('automatbereich.adresse') ?></th><th><?= te('automatbereich.im_automaten_spalte') ?></th><th><?= te('automatbereich.sichtbar') ?></th></tr></thead>
<tbody>
<?php foreach ($liste as $o): ?>
<tr>
  <td><a href="/admin/standorte/<?= (int) $o['id'] ?>"><?= e((string) $o['name']) ?></a><?php if ((int) $o['ist_test']): ?> <span class="marke-klein test"><?= te('automatadmin.anbieterin_test') ?></span><?php endif; ?></td>
  <td class="mehrzeilig"><?= e((string) $o['adresse']) ?></td>
  <td><a href="/admin/stuecke?status=im_automat&amp;standort=<?= (int) $o['id'] ?>"><?= (int) $o['im_automat'] ?></a> · <a href="/mitarbeiter/automat/<?= (int) $o['id'] ?>"><?= te('automatadmin.befuellen_link') ?></a></td>
  <td><span class="marke-klein <?= (int) $o['aktiv'] ? 'gut' : '' ?>"><?= te((int) $o['aktiv'] ? 'automatbereich.ja' : 'automatbereich.nein') ?></span></td>
</tr>
<?php endforeach; ?>
<?php if ($liste === []): ?><tr><td colspan="4" class="leise"><?= te('automatbereich.keine_standorte') ?></td></tr><?php endif; ?>
</tbody></table></div>
