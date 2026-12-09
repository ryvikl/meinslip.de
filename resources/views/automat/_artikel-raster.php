<?php
/**
 * Raster aus Artikelkarten. Erwartet $liste; $slug, falls die Artikel aus
 * einem einzelnen Shop stammen. Fotos laufen ueber /shop/bild: Gaeste
 * bekommen die unscharfe Vorschau.
 *
 * @var array $liste @var ?string $slug
 */
?>
<ul class="artikel-raster">
  <?php foreach ($liste as $r): $s = (string) ($r['shop_slug'] ?? $slug ?? ''); ?>
  <li class="artikel-karte<?= $r['status'] === 'verkauft' ? ' artikel-karte--weg' : '' ?>">
    <a href="<?= e('/shop/' . $s . '/' . (int) $r['id']) ?>">
      <span class="artikel-karte__bild">
        <?php if ($r['titelbild'] !== null): ?><img src="/shop/bild/<?= (int) $r['titelbild'] ?>" alt="" loading="lazy"><?php endif; ?>
        <?php if ($r['status'] !== 'online'): ?><span class="artikel-karte__status"><?= te('automatshop.status_' . $r['status']) ?></span><?php endif; ?>
      </span>
      <span class="artikel-karte__titel"><?= e((string) $r['titel']) ?></span>
      <?php if (($r['ort'] ?? null) !== null): ?><span class="artikel-karte__ort"><?= e((string) $r['ort']) ?><?php if (isset($r['entfernung'])): ?> · <?= te('automatsuche.km', ['anzahl' => (string) max(1, (int) round($r['entfernung']))]) ?><?php endif; ?><?php if (!empty($r['uebergabe'])): ?> · <?= te('automatsuche.uebergabe_kurz') ?><?php endif; ?></span><?php endif; ?>
      <span class="artikel-karte__fuss">
        <b><?= e(geld((int) $r['preis_cent'])) ?></b>
        <?php if (isset($r['pseudonym'])): ?><span><?= e((string) $r['pseudonym']) ?><?= haken($r['verifiziert_am'] ?? null) ?></span><?php endif; ?>
      </span>
    </a>
  </li>
  <?php endforeach; ?>
</ul>
