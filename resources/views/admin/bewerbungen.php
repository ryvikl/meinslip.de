<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $liste */
?>
<h1>Bewerbungen</h1>
<p class="leise">Eingänge über „Anbieterin werden“. Vor dem ersten Stück: Volljährigkeit persönlich prüfen und bei der Anbieterin vermerken.</p>
<div class="tabelle-huelle"><table>
<thead><tr><th>Datum</th><th>Name</th><th>Kontakt</th><th>Stadt</th><th>Nachricht</th><th></th></tr></thead>
<tbody>
<?php foreach ($liste as $b): ?>
<tr<?= (int) $b['erledigt'] ? ' style="opacity:.6"' : '' ?>>
  <td><?= e(Zeit::anzeigen((string) $b['angelegt_am'])) ?></td>
  <td><?= e((string) $b['pseudonym']) ?></td>
  <td><?= e((string) $b['kontakt']) ?></td>
  <td><?= e((string) ($b['stadt'] ?? '')) ?></td>
  <td class="mehrzeilig"><?= e((string) $b['nachricht']) ?></td>
  <td><form method="post" action="/admin/bewerbungen/<?= (int) $b['id'] ?>" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="erledigt" value="<?= (int) $b['erledigt'] ? '0' : '1' ?>"><button class="knopf klein zweit" type="submit"><?= (int) $b['erledigt'] ? 'Wieder öffnen' : 'Erledigt' ?></button></form></td>
</tr>
<?php endforeach; ?>
<?php if ($liste === []): ?><tr><td colspan="6" class="leise">Noch keine Bewerbungen.</td></tr><?php endif; ?>
</tbody></table></div>
