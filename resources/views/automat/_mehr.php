<?php
use MeinSlip\Domain\Automat\Meldestelle;
use MeinSlip\Http\Formularschutz;
/**
 * Das Drei-Punkte-Menü: melden und, wo es passt, blockieren.
 *
 * @var array{art:string,id:int,zurueck:string,block?:?array{aktion:string,an:bool}} $mehr
 */
if (($konto ?? null) === null && ($anbieterinKonto ?? null) === null) {
    return;
}
$block = $mehr['block'] ?? null;
?>
<details class="mehr">
  <summary aria-label="<?= te('automatgemeinschaft.mehr') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg></summary>
  <div class="mehr__blatt">
    <?php if ($block !== null): ?>
    <form method="post" action="<?= e($block['aktion']) ?>"><?= Formularschutz::feld() ?>
      <input type="hidden" name="zurueck" value="<?= e($mehr['zurueck']) ?>"><input type="hidden" name="an" value="<?= $block['an'] ? '0' : '1' ?>">
      <button class="mehr__knopf<?= $block['an'] ? '' : ' mehr__knopf--rot' ?>" type="submit"><?= te($block['an'] ? 'automatgemeinschaft.freigeben' : 'automatgemeinschaft.blockieren') ?></button>
    </form>
    <?php endif; ?>
    <form method="post" action="/melden" class="mehr__melden"><?= Formularschutz::feld() ?>
      <input type="hidden" name="art" value="<?= e($mehr['art']) ?>"><input type="hidden" name="id" value="<?= (int) $mehr['id'] ?>"><input type="hidden" name="zurueck" value="<?= e($mehr['zurueck']) ?>">
      <label><span><?= te('automatgemeinschaft.melden_weil') ?></span>
        <select name="grund" required><?php foreach (Meldestelle::GRUENDE as $g): ?><option value="<?= $g ?>"><?= te('automatgemeinschaft.grund_' . $g) ?></option><?php endforeach; ?></select>
      </label>
      <button class="mehr__knopf mehr__knopf--rot" type="submit"><?= te('automatgemeinschaft.melden') ?></button>
    </form>
  </div>
</details>
