<?php
use MeinSlip\Domain\Automat\Anfragen;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $liste */
?>
<h1>Anfragen</h1>
<p class="leise">Interesse von Käufern nach dem Öffnen einer Nachricht. Keine Onlinezahlung, kein Chat: Antworten laufen über dich.</p>
<div class="tabelle-huelle"><table>
<thead><tr><th>Datum</th><th>Stück</th><th>Anbieterin</th><th>Art</th><th>Nachricht / Kontakt</th><th></th></tr></thead>
<tbody>
<?php foreach ($liste as $q): ?>
<tr<?= (int) $q['erledigt'] ? ' style="opacity:.6"' : '' ?>>
  <td><?= e(Zeit::anzeigen((string) $q['angelegt_am'])) ?></td>
  <td><a href="/admin/stuecke/<?= (int) $q['stueck_id'] ?>"><?= e((string) $q['artikelnummer']) ?></a><?php if ((int) $q['ist_test']): ?> <span class="marke-klein test">Test</span><?php endif; ?></td>
  <td><?= e((string) $q['pseudonym']) ?></td>
  <td><?= e(Anfragen::ARTEN[$q['art']] ?? $q['art']) ?></td>
  <td><span class="mehrzeilig"><?= e((string) $q['nachricht']) ?></span><?php if ($q['konto_email'] ?? null): ?><br><span class="leise">Konto: <?= e((string) $q['konto_email']) ?></span><?php elseif ($q['kontakt']): ?><br><span class="leise">Kontakt: <?= e((string) $q['kontakt']) ?></span><?php endif; ?></td>
  <td><form method="post" action="/admin/anfragen/<?= (int) $q['id'] ?>" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="erledigt" value="<?= (int) $q['erledigt'] ? '0' : '1' ?>"><button class="knopf klein zweit" type="submit"><?= (int) $q['erledigt'] ? 'Wieder öffnen' : 'Erledigt' ?></button></form></td>
</tr>
<?php endforeach; ?>
<?php if ($liste === []): ?><tr><td colspan="6" class="leise">Noch keine Anfragen.</td></tr><?php endif; ?>
</tbody></table></div>
