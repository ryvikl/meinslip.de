<?php
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Zeit;
/** Liste der Unterhaltungen. @var array $liste @var string $basis @var string $seite */
?>
<ul class="unterhaltungen">
  <?php foreach ($liste as $u): $neu = (int) $u['ungelesen']; ?>
  <li><a class="karte unterhaltung<?= $neu > 0 ? ' unterhaltung--neu' : '' ?>" href="<?= e($basis . '/' . (int) $u['id']) ?>">
    <span class="unterhaltung__kopf">
      <strong><?= e($seite === Chat::KAEUFER ? (string) $u['pseudonym'] : Chat::kaeuferName($u)) ?><?= haken($seite === Chat::KAEUFER ? ($u['shop_verifiziert'] ?? null) : ($u['kaeufer_verifiziert'] ?? null)) ?></strong>
      <span class="leise"><?= e(Zeit::anzeigen((string) $u['letzte_am'])) ?></span>
    </span>
    <span class="unterhaltung__text"><?= e(mb_strimwidth((string) $u['letzte_text'], 0, 110, '…')) ?></span>
    <?php if ($neu > 0): ?><span class="marke-klein warn"><?= te('automatshop.neu_anzahl', ['anzahl' => (string) $neu]) ?></span><?php endif; ?>
  </a></li>
  <?php endforeach; ?>
</ul>
