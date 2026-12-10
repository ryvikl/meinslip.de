<?php
/**
 * Seiten und Rechtliches als Liste für die Einstellungen. In der App gibt es
 * keinen Fuß, hier findet man alles wieder.
 */
require __DIR__ . '/_seiten.php';
?>
<section class="abschnitt" id="seiten">
  <h2><?= te('automat.menue_mehr') ?></h2>
  <ul class="seitenliste karte">
    <?php foreach (array_merge($seitenWeb, $seitenRecht) as [$sZiel, $sName, $sPfad, $sZusatz]): ?>
    <li<?= $sZusatz === 'browser' ? ' class="nur-browser"' : '' ?>><a href="<?= e($sZiel) ?>"<?= $sZusatz === 'einwilligung' ? ' data-einwilligung-oeffnen' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $sPfad ?>"/></svg><span><?= $sName ?></span></a></li>
    <?php endforeach; ?>
  </ul>
  <p class="leise"><?= te('automat.layout_nur_fuer_volljaehrige') ?></p>
</section>
