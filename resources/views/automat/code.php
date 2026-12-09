<?php
use MeinSlip\Http\Formularschutz;
/** @var string $zustand @var array|null $stueck @var string|null $code @var array|null $konto */
$name = isset($stueck) ? (string) $stueck['pseudonym'] : '';
$teile = [];
if (isset($stueck)) {
    if (trim((string) $stueck['nachricht_text']) !== '') { $teile[] = 'Text'; }
    if (!empty($stueck['audio_datei'])) { $teile[] = 'Sprachnachricht'; }
    if ((int) ($stueck['medien_anzahl'] ?? 0) > 0) { $teile[] = 'Bilder/Video'; }
}
$weiter = isset($code) ? rawurlencode('/s/' . $code) : '';
?>
<?php if ($zustand === 'bereit'): ?>
<section class="nachricht-kopf">
  <div class="vorzeile"><?= te('automat.code_dein_stueck') ?> <?= e((string) $stueck['artikelnummer']) ?></div>
  <h1><?= te('automat.code_eine_nachricht_von') ?> <em><?= e($name) ?></em> <?= te('automat.code_zu_deinem_stueck') ?></h1>
  <p class="leise"><?= e(implode(' · ', $teile)) ?></p>
</section>
<?php if ($konto !== null): ?>
<form method="post" action="/s/<?= e($code) ?>/oeffnen" class="knoepfe">
  <?= Formularschutz::feld() ?>
  <button class="knopf" type="submit"><?= te('automat.code_nachricht_oeffnen') ?></button>
</form>
<p class="leise"><?= te('automat.code_mit_dem_oeffnen_wird') ?></p>
<?php else: ?>
<div class="karte">
  <p style="margin:0 0 6px"><strong><?= te('automat.code_nur_fuer_registrierte_kaeufer') ?></strong></p>
  <p class="leise" style="margin:0"><?= te('automat.code_die_inhalte_siehst_du') ?></p>
</div>
<div class="knoepfe">
  <a class="knopf" href="/konto/registrieren?weiter=<?= e($weiter) ?>"><?= te('automat.anmelden_kostenlos_registrieren') ?></a>
  <a class="knopf zweit" href="/konto/anmelden?weiter=<?= e($weiter) ?>"><?= te('automat.code_ich_habe_schon_ein') ?></a>
</div>
<?php endif; ?>
<?php elseif ($zustand === 'eingeloest'): ?>
<div class="symbol-gross" aria-hidden="true">✓</div>
<h1><?= te('automat.code_dieser_code_wurde_bereits') ?></h1>
<p><?= te('automat.code_die_nachricht_zu_diesem') ?></p>
<?php if ($konto === null): ?>
<p><?= te('automat.code_warst_du_das_melde') ?></p>
<div class="knoepfe"><a class="knopf" href="/konto/anmelden?weiter=<?= e($weiter) ?>"><?= te('automat.anmelden_anmelden') ?></a></div>
<?php else: ?>
<p class="leise"><?= te('automat.code_du_bist_mit_einem') ?> <a href="/konto"><?= te('automat.code_meine_stuecke') ?></a>.</p>
<?php endif; ?>
<?php elseif ($zustand === 'gesperrt'): ?>
<div class="symbol-gross" aria-hidden="true">…</div>
<h1><?= te('automat.code_noch_nicht_freigeschaltet') ?></h1>
<p><?= te('automat.code_zu_diesem_stueck_gibt') ?></p>
<?php else: ?>
<div class="symbol-gross" aria-hidden="true">?</div>
<h1><?= te('automat.code_dieser_code_ist_uns') ?></h1>
<p><?= te('automat.code_pruefe_bitte_ob_du') ?></p>
<?php endif; ?>
<p style="margin-top:28px"><a href="/"><?= te('automat.code_zur_startseite') ?></a></p>
