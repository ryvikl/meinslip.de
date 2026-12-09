<?php /** Der gezeichnete Automat. Reine Zierde, deshalb aria-hidden. @var int $bestand */
// Liegt echter Bestand vor, sind genau so viele Faecher gefuellt; sonst ein festes Muster.
$reihenfolge = [0, 4, 2, 7, 3, 8, 1, 5, 6];
$gefuellt = array_slice($reihenfolge, 0, $bestand > 0 ? min($bestand, 9) : 6);
?>
<div class="automat" aria-hidden="true">
  <div class="automat__glas">
    <?php foreach (range(0, 8) as $i): ?>
    <div class="fach"><?php if (in_array($i, $gefuellt, true)): ?><span class="paeckchen"></span><?php endif; ?></div>
    <?php endforeach; ?>
  </div>
  <div class="automat__pult">
    <div class="automat__anzeige"><b><?= te('automat.automat_anzeige_gross') ?></b><span><?= te('automat.automat_anzeige_klein') ?></span></div>
    <div class="automat__schlitz"></div>
  </div>
  <div class="automat__klappe"></div>
</div>
