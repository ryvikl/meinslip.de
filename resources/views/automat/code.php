<?php
use MeinSlip\Http\Formularschutz;
/** @var string $zustand @var array|null $stueck @var string|null $code @var array|null $konto */
$name = isset($stueck) ? (string) $stueck['pseudonym'] : '';
$weiter = isset($code) ? rawurlencode('/s/' . $code) : '';
?>
<?php if ($zustand === 'gesperrt'): ?>
<div class="symbol-gross" aria-hidden="true">…</div>
<h1><?= te('automat.code_noch_nicht_freigeschaltet') ?></h1>
<p><?= te('automat.code_zu_diesem_stueck_gibt') ?></p>
<?php else: ?>
<div class="symbol-gross" aria-hidden="true">?</div>
<h1><?= te('automat.code_dieser_code_ist_uns') ?></h1>
<p><?= te('automat.code_pruefe_bitte_ob_du') ?></p>
<?php endif; ?>
<p style="margin-top:28px"><a href="/"><?= te('automat.code_zur_startseite') ?></a></p>
