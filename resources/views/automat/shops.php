<?php /** @var array $shops @var array $neueste */ ?>
<section class="nachricht-kopf nur-browser">
  <p class="vorzeile"><?= te('automatshop.shops') ?></p>
  <h1><?= te('automatshop.shops_titel_1') ?> <em><?= te('automatshop.shops_titel_2') ?></em></h1>
  <p class="leise"><?= te('automatshop.shops_einleitung') ?></p>
</section>
<?php $text = ''; $wo = ''; $kategorie = ''; $umkreis = 50; $umkreise = [10, 25, 50, 100, 250]; $uebergabe = false; require __DIR__ . '/_suchfeld.php'; ?>
<?php if ($shops === []): ?>
<div class="karte"><p><?= te('automatshop.shops_leer') ?></p></div>
<?php else: ?>
<ul class="shop-raster">
  <?php foreach ($shops as $s): ?>
  <li><a class="shop-karte" href="<?= e('/shop/' . $s['shop_slug']) ?>">
    <span class="shop-karte__bild"><?php if ($s['titelbild'] !== null): ?><img src="/shop/bild/<?= (int) $s['titelbild'] ?>?g=480" alt="" loading="lazy"><?php endif; ?></span>
    <span class="shop-karte__text<?= !empty($s['profilbild']) ? ' shop-karte__text--bild' : '' ?>">
      <?php if (!empty($s['profilbild'])): ?><span class="profil__bild profil__bild--klein"><img src="/shop/bild/profil/<?= (int) $s['id'] ?>?g=160" alt="" loading="lazy"></span><?php endif; ?>
      <strong><?= e((string) $s['pseudonym']) ?><?= haken($s['verifiziert_am'] ?? null) ?></strong>
      <span class="leise"><?= te('automatshop.artikel_anzahl', ['anzahl' => (string) (int) $s['online']]) ?></span>
    </span>
  </a></li>
  <?php endforeach; ?>
</ul>
<?php if ($neueste !== []): ?>
<h2><?= te('automatshop.neu_in_den_shops') ?></h2>
<?php $liste = $neueste; require __DIR__ . '/_artikel-raster.php'; ?>
<?php endif; ?>
<?php endif; ?>
