<?php
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $stueck @var ?array $aktiv @var array $automaten @var array $verlauf @var ?array $meldung */
$id = (int) $stueck['id'];
$status = (string) $stueck['status'];
$offen = in_array($status, [Stuecke::ENTWURF, Stuecke::EINGEGANGEN], true);
$ziel = $aktiv ?? null;
if ($ziel === null && count($automaten) === 1) { $ziel = $automaten[0]; }
?>
<p><a href="/mitarbeiter">← <?= te('automatmitarbeiter.titel') ?></a></p>
<section class="nachricht-kopf">
  <div class="vorzeile"><?= e((string) $stueck['artikelnummer']) ?> · <?= te('automatbereich.stueck_status_' . $status) ?><?= $stueck['standort_name'] ? ' · ' . e((string) $stueck['standort_name']) : '' ?></div>
  <h1><?= e(trim((string) ($stueck['artikel_titel'] ?? '')) !== '' ? (string) $stueck['artikel_titel'] : t('automatmitarbeiter.ohne_artikel')) ?></h1>
  <p class="leise"><?= e((string) $stueck['pseudonym']) ?> · <?= e(geld((int) $stueck['preis_cent'])) ?></p>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($offen && $stueck['alter_status'] !== 'geprueft'): ?><div class="hinweis fehler" role="alert"><?= te('automatmitarbeiter.ungeprueft') ?></div>
<?php elseif ($offen && !Stuecke::hatInhalt($stueck)): ?><div class="hinweis fehler" role="alert"><?= te('automatmitarbeiter.ohne_inhalt') ?></div><?php endif; ?>

<?php if ($status === Stuecke::ENTWURF): ?>
<form method="post" action="/mitarbeiter/scan/<?= $id ?>/eingang"><?= Formularschutz::feld() ?>
  <button class="knopf scan-knopf" type="submit"><?= te('automatmitarbeiter.eingang') ?></button>
</form>
<?php endif; ?>

<?php if ($offen || $status === Stuecke::IM_AUTOMAT): ?>
<form method="post" action="/mitarbeiter/scan/<?= $id ?>/einlegen" class="<?= $status === Stuecke::IM_AUTOMAT || $ziel === null ? 'karte' : '' ?>"><?= Formularschutz::feld() ?>
  <?php if ($ziel !== null && $status !== Stuecke::IM_AUTOMAT): ?>
  <input type="hidden" name="standort_id" value="<?= (int) $ziel['id'] ?>">
  <button class="knopf <?= $status === Stuecke::ENTWURF ? 'zweit' : '' ?> scan-knopf" type="submit"><?= te('automatmitarbeiter.einlegen_in', ['name' => (string) $ziel['name']]) ?></button>
  <?php elseif (count($automaten) > 1 || $status !== Stuecke::IM_AUTOMAT): ?>
  <label for="standort_id"><?= te($status === Stuecke::IM_AUTOMAT ? 'automatmitarbeiter.umlegen' : 'automatmitarbeiter.automat') ?></label>
  <select id="standort_id" name="standort_id" required>
    <?php foreach ($automaten as $o): ?><option value="<?= (int) $o['id'] ?>"<?= (int) ($stueck['standort_id'] ?? 0) === (int) $o['id'] ? ' selected' : '' ?>><?= e((string) $o['name']) ?></option><?php endforeach; ?>
  </select>
  <div class="knoepfe"><button class="knopf <?= $status === Stuecke::IM_AUTOMAT ? 'zweit' : '' ?>" type="submit"><?= te($status === Stuecke::IM_AUTOMAT ? 'automatmitarbeiter.umlegen_knopf' : 'automatmitarbeiter.einlegen') ?></button></div>
  <?php if ($status !== Stuecke::IM_AUTOMAT): ?><p class="leise"><?= te('automatmitarbeiter.tipp') ?></p><?php endif; ?>
  <?php else: ?>
  <p style="margin:0"><?= te('automatmitarbeiter.liegt_drin', ['name' => (string) $stueck['standort_name']]) ?></p>
  <?php endif; ?>
</form>
<?php endif; ?>

<?php if ($status === Stuecke::VERKAUFT): ?>
<div class="karte"><p style="margin:0"><?= te('automatmitarbeiter.verkauft', ['wann' => $stueck['verkauft_am'] ? Zeit::anzeigen((string) $stueck['verkauft_am']) : '–']) ?></p></div>
<?php elseif ($status === Stuecke::ARCHIVIERT): ?>
<div class="karte"><p style="margin:0"><?= te('automatbereich.stueck_hinweis_archiviert') ?></p></div>
<?php endif; ?>

<p class="zeile-knoepfe"><a class="knopf klein zweit" href="/s/<?= e((string) $stueck['code']) ?>?ansehen=1"><?= te('automatmitarbeiter.ansehen') ?></a></p>
<?php if ($verlauf !== []): ?>
<section class="abschnitt">
  <h2><?= te('automatmitarbeiter.verlauf') ?></h2>
  <ul class="seitenliste karte">
    <?php foreach ($verlauf as $e): ?><li><?= e(Zeit::anzeigen((string) $e['angelegt_am'])) ?> · <?= te('automatmitarbeiter.ereignis_' . (in_array($e['art'], ['eingegangen', 'eingelegt', 'verkauft', 'eingeloest', 'zurueckgezogen', 'aufgerufen', 'erneut_geoeffnet'], true) ? $e['art'] : 'sonst')) ?></li><?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
