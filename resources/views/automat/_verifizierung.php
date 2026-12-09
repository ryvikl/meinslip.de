<?php
use MeinSlip\Http\Formularschutz;
/**
 * Karte zur Verifizierung, fuer Kaeufer und Anbieterin gleich.
 *
 * @var array{am:mixed,angefragt:mixed,aktion:string,text:string} $v
 */
?>
<section class="karte verifizierung" id="verifizierung">
  <h2><?= te('automatprofil.verifizierung_titel') ?><?= haken(true) ?></h2>
  <?php if ($v['am'] !== null): ?>
  <p class="verifizierung__stand"><?= te('automatprofil.verifizierung_da') ?></p>
  <?php elseif ($v['angefragt'] !== null): ?>
  <p><?= te($v['text']) ?></p>
  <p class="verifizierung__stand"><?= te('automatprofil.verifizierung_laeuft') ?></p>
  <?php else: ?>
  <p><?= te($v['text']) ?></p>
  <p class="leise"><?= te('automatprofil.verifizierung_ablauf') ?></p>
  <form method="post" action="<?= e($v['aktion']) ?>"><?= Formularschutz::feld() ?><button class="knopf" type="submit"><?= te('automatprofil.verifizierung_anfragen') ?></button></form>
  <?php endif; ?>
</section>
