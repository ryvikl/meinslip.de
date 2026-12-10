<?php
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Zeit;
/** @var list<array<string,mixed>> $follower */
?>
<p><a href="/mein-bereich">← <?= te('automatshop.zurueck_zum_bereich') ?></a></p>
<section class="nachricht-kopf">
  <h1><?= te('automatprofil.follower') ?></h1>
  <p class="leise"><?= te('automatprofil.follower_einleitung') ?></p>
</section>
<?php if ($follower === []): ?>
<p class="leer"><?= te('automatprofil.follower_leer') ?></p>
<?php else: ?>
<ul class="folge-liste">
  <?php foreach ($follower as $f): $fn = Chat::kaeuferName(['kaeufer_name' => $f['name'], 'kaeufer_id' => $f['id']]); ?>
  <li><div class="folge-liste__zeile">
    <span class="profil__bild profil__bild--klein"><?php if (!empty($f['profilbild'])): ?><img src="/kaeufer/bild/<?= (int) $f['id'] ?>?g=160" alt="" loading="lazy"><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr($fn, 0, 1))) ?></b><?php endif; ?></span>
    <span><strong><?= e($fn) ?><?= haken($f['verifiziert_am'] ?? null) ?></strong><small><?= te('automatprofil.follower_seit', ['datum' => Zeit::anzeigen((string) $f['angelegt_am'])]) ?></small></span>
  </div></li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
