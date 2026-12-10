<?php
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Http\Formularschutz;
/** @var array $ich @var string $slug @var string $basis @var array $artikel @var int $ungelesen @var ?array $meldung */
$adresse = '/shop/' . $slug;
// Die Adresse so, wie man sie weitergibt: mit Domain, ohne https://.
$ganz = preg_replace('#^https?://#', '', $basis) . $adresse;
?>
<?php /* Kein Kopf: Hierher kommt nur, wer angemeldet ist, und die Leiste unten führt zurück. */ ?>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>

<section class="karte">
  <p class="leise"><?= te('automatshop.shop_adresse') ?></p>
  <p class="shop-adresse">
    <a class="shop-adresse__link" href="<?= e($adresse) ?>"><?= e($ganz) ?></a>
    <a class="shop-adresse__teilen" href="<?= e($adresse) ?>" data-teilen data-titel="<?= e((string) $ich['pseudonym']) ?> · MeinSlip" data-kopiert="<?= te('automatprofil.link_kopiert') ?>" aria-label="<?= te('automatshop.adresse_teilen') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V3.5M8 7l4-4 4 4M8 11H6v9.5h12V11h-2"/></svg></a>
  </p>
  <?php if ($ich['alter_status'] !== Anbieterinnen::ALTER_GEPRUEFT): ?><p class="leise"><?= te('automatshop.shop_noch_unsichtbar') ?></p><?php endif; ?>
  <div class="zeile-knoepfe">
    <a class="knopf klein" href="/mein-bereich/artikel/neu"><?= te('automatshop.neuer_artikel') ?></a>
    <a class="knopf klein zweit" href="<?= e($adresse) ?>" target="_blank" rel="noopener"><?= te('automatshop.shop_ansehen') ?></a>
    <a class="knopf klein zweit" href="/mein-bereich/nachrichten"><?= te('automatshop.nachrichten') ?><?= $ungelesen > 0 ? ' (' . $ungelesen . ')' : '' ?></a>
  </div>
</section>

<?php if ($artikel === []): ?>
<div class="karte"><p><?= te('automatshop.keine_artikel') ?></p></div>
<?php endif; ?>
<ul class="liste-stuecke">
  <?php foreach ($artikel as $r): ?>
  <li class="karte artikel-zeile">
    <a class="artikel-zeile__bild" href="/mein-bereich/artikel/<?= (int) $r['id'] ?>"><?php if ($r['titelbild'] !== null): ?><img src="/mein-bereich/artikel-bild/<?= (int) $r['titelbild'] ?>?g=480" alt=""><?php endif; ?></a>
    <div>
      <a href="/mein-bereich/artikel/<?= (int) $r['id'] ?>"><strong><?= e((string) $r['titel']) ?></strong></a>
      <div class="leise"><?= e(geld((int) $r['preis_cent'])) ?></div>
      <span class="marke-klein stand stand--<?= e((string) $r['status']) ?>"><?= te('automatshop.status_' . $r['status']) ?></span>
      <?php if (isset($automat[(int) $r['id']])): $st = $automat[(int) $r['id']]; ?><a class="marke-klein automat-marke" href="/mein-bereich/stuecke/<?= (int) $st['id'] ?>"><?= te('automatbereich.automat_marke') ?> · <?= te('automatbereich.stueck_status_' . $st['status']) ?></a><?php endif; ?>
      <form method="post" action="/mein-bereich/artikel/<?= (int) $r['id'] ?>/status" class="inline artikel-zeile__knoepfe"><?= Formularschutz::feld() ?>
        <?php if ($r['status'] === Shop::ONLINE): ?>
        <button class="knopf klein zweit" name="status" value="<?= Shop::RESERVIERT ?>"><?= te('automatshop.als_reserviert') ?></button>
        <button class="knopf klein zweit" name="status" value="<?= Shop::VERKAUFT ?>"><?= te('automatshop.als_verkauft') ?></button>
        <?php elseif ($r['status'] === Shop::ENTWURF): ?>
        <button class="knopf klein zweit" name="status" value="<?= Shop::ONLINE ?>"><?= te('automatshop.online_stellen') ?></button>
        <?php else: ?>
        <button class="knopf klein zweit" name="status" value="<?= Shop::ONLINE ?>"><?= te('automatshop.wieder_online') ?></button>
        <?php endif; ?>
      </form>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
