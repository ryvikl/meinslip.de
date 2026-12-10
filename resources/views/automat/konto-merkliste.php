<?php /** @var list<array<string,mixed>> $merkliste */ ?>
<section class="nachricht-kopf">
  <h1><?= te('automatprofil.merkliste') ?></h1>
  <p class="leise"><?= te('automatprofil.merkliste_einleitung') ?></p>
</section>
<?php if (($merkliste ?? []) === []): ?>
<p class="leer"><?= te('automatprofil.merkliste_leer') ?> <a href="/entdecken"><?= te('automatprofil.entdecken') ?></a></p>
<?php else: ?>
<ul class="kacheln-drei">
  <?php foreach ($merkliste as $r): ?>
  <li<?= $r['status'] === 'verkauft' ? ' class="weg"' : '' ?>><a href="<?= e('/shop/' . $r['shop_slug'] . '/' . (int) $r['id']) ?>">
    <?php if ($r['titelbild'] !== null): ?><img src="/shop/bild/<?= (int) $r['titelbild'] ?>?g=480" alt="<?= e((string) $r['titel']) ?>" loading="lazy"><?php else: ?><span><?= e((string) $r['titel']) ?></span><?php endif; ?>
    <em class="stand stand--<?= e((string) $r['status']) ?>"><?= te('automatshop.status_' . $r['status']) ?></em>
    <b><?= e(geld((int) $r['preis_cent'])) ?></b>
  </a></li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
