<?php
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Zeit;
/** Liste der Unterhaltungen. @var array $liste @var string $basis @var string $seite */
// Im gemeinsamen Postfach bringt jede Zeile ihre Seite und ihr Ziel selbst mit.
[$alleBasis, $alleSeite] = [$basis, $seite];
?>
<ul class="unterhaltungen">
  <?php foreach ($liste as $u): $basis = (string) ($u['basis'] ?? $alleBasis); $seite = (string) ($u['seite'] ?? $alleSeite); $neu = (int) $u['ungelesen']; $ub = Chat::gegenueberBild($u, $seite); ?>
  <li><a class="karte unterhaltung<?= $neu > 0 ? ' unterhaltung--neu' : '' ?>" href="<?= e($basis . '/' . (int) $u['id']) ?>">
    <?php $bz = $u['bezug'] ?? null; $avatar = $ub['url'] !== null ? '<img src="' . e($ub['url']) . '" alt="" loading="lazy">' : '<b aria-hidden="true">' . e($ub['buchstabe']) . '</b>'; ?>
    <?php if ($bz !== null && $bz['bild'] !== null): ?>
    <span class="unterhaltung__bild unterhaltung__bild--artikel"><img src="<?= e($bz['bild']) ?>" alt="" loading="lazy"><span class="profil__bild"><?= $avatar ?></span></span>
    <?php else: ?>
    <span class="profil__bild profil__bild--klein unterhaltung__bild"><?= $avatar ?></span>
    <?php endif; ?>
    <span class="unterhaltung__kopf">
      <strong><?= e($seite === Chat::KAEUFER ? (string) $u['pseudonym'] : Chat::kaeuferName($u)) ?><?= haken($seite === Chat::KAEUFER ? ($u['shop_verifiziert'] ?? null) : ($u['kaeufer_verifiziert'] ?? null)) ?></strong>
      <span class="leise"><?= e(Zeit::anzeigen((string) $u['letzte_am'])) ?></span>
    </span>
    <?php if ($bz !== null): ?><span class="unterhaltung__artikel"><?= e($bz['titel']) ?><?php if (!$bz['da']): ?> · <?= te('automatshop.archiv_artikel_weg') ?><?php endif; ?></span><?php endif; ?>
    <span class="unterhaltung__text"><?= e(mb_strimwidth((string) $u['letzte_text'], 0, 110, '…')) ?></span>
    <?php if ($neu > 0): ?><span class="marke-klein warn"><?= te('automatshop.neu_anzahl', ['anzahl' => (string) $neu]) ?></span><?php endif; ?>
  </a></li>
  <?php endforeach; ?>
</ul>
