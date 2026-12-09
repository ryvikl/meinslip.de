<?php
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Http\Formularschutz;
/** @var array $ich @var string $slug @var array $artikel @var int $ungelesen @var ?array $meldung */
$adresse = '/shop/' . $slug;
?>
<p><a href="/mein-bereich">← <?= te('automatshop.zurueck_zum_bereich') ?></a></p>
<section class="nachricht-kopf">
  <div class="vorzeile"><?= te('automatbereich.mein_bereich') ?></div>
  <h1><?= te('automatshop.mein_shop') ?></h1>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>

<section class="karte">
  <p class="leise"><?= te('automatshop.shop_adresse') ?></p>
  <p><strong class="code"><?= e($adresse) ?></strong></p>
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
    <a class="artikel-zeile__bild" href="/mein-bereich/artikel/<?= (int) $r['id'] ?>"><?php if ($r['titelbild'] !== null): ?><img src="/mein-bereich/artikel-bild/<?= (int) $r['titelbild'] ?>" alt=""><?php endif; ?></a>
    <div>
      <a href="/mein-bereich/artikel/<?= (int) $r['id'] ?>"><strong><?= e((string) $r['titel']) ?></strong></a>
      <div class="leise"><?= e(geld((int) $r['preis_cent'])) ?></div>
      <span class="marke-klein <?= $r['status'] === Shop::ONLINE ? 'gut' : ($r['status'] === Shop::ENTWURF ? '' : 'warn') ?>"><?= te('automatshop.status_' . $r['status']) ?></span>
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
