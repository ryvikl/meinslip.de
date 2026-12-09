<?php
use MeinSlip\Http\Formularschutz;
/**
 * @var array $shop @var array $artikel @var ?array $meldung @var ?array $konto
 * @var array $beitraege @var array $zahlen @var bool $folgt @var string $reiter
 */
$slug = (string) $shop['shop_slug'];
$p = $shop;
$bildUrl = !empty($shop['profilbild']) ? '/shop/bild/profil/' . (int) $shop['id'] : null;
?>
<div class="mein">
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php $storyLink = !empty($hatStory) ? '/story/' . $slug : null; require __DIR__ . '/_profil-kopf.php'; ?>

<div class="profil__knoepfe">
  <form method="post" action="<?= e('/shop/' . $slug . '/folgen') ?>"><?= Formularschutz::feld() ?>
    <button class="knopf klein<?= $folgt ? ' zweit' : '' ?>" type="submit"><?= te($folgt ? 'automatprofil.folge_ich' : 'automatprofil.folgen') ?></button>
  </form>
  <a class="knopf klein zweit" href="<?= $konto === null ? e('/konto/anmelden?weiter=/shop/' . $slug) : '#schreiben' ?>"><?= te('automatprofil.nachricht') ?></a>
  <?php $mehr = ['art' => 'shop', 'id' => (int) $shop['id'], 'zurueck' => '/shop/' . $slug, 'block' => $konto !== null ? ['aktion' => '/shop/' . $slug . '/blockieren', 'an' => !empty($blockiert)] : null]; require __DIR__ . '/_mehr.php'; ?>
</div>

<nav class="reiter" aria-label="<?= te('automatprofil.inhalte') ?>">
  <a href="<?= e('/shop/' . $slug) ?>"<?= $reiter === 'artikel' ? ' aria-current="true"' : '' ?>><?= te('automatprofil.artikel') ?></a>
  <a href="<?= e('/shop/' . $slug . '?zeige=beitraege') ?>"<?= $reiter === 'beitraege' ? ' aria-current="true"' : '' ?>><?= te('automatprofil.beitraege') ?></a>
</nav>

<?php if ($konto === null): ?><p class="leer leer--klein"><?= te('automatshop.fotos_nur_mit_konto') ?> <a href="<?= e('/konto/registrieren?weiter=/shop/' . $slug) ?>"><?= te('automatshop.konto_anlegen') ?></a></p><?php endif; ?>

<?php if ($reiter === 'artikel'): ?>
<?php if ($artikel === []): ?><p class="leer"><?= te('automatshop.shop_leer') ?></p><?php endif; ?>
<ul class="kacheln-drei">
  <?php foreach ($artikel as $r): ?>
  <li<?= $r['status'] === 'verkauft' ? ' class="weg"' : '' ?>><a href="<?= e('/shop/' . $slug . '/' . (int) $r['id']) ?>">
    <?php if ($r['titelbild'] !== null): ?><img src="/shop/bild/<?= (int) $r['titelbild'] ?>" alt="<?= e((string) $r['titel']) ?>" loading="lazy"><?php else: ?><span><?= e((string) $r['titel']) ?></span><?php endif; ?>
    <em class="stand stand--<?= e((string) $r['status']) ?>"><?= te('automatshop.status_' . $r['status']) ?></em>
    <b><?= e(geld((int) $r['preis_cent'])) ?></b>
  </a></li>
  <?php endforeach; ?>
</ul>
<?php else: ?>
<?php if ($beitraege === []): ?><p class="leer"><?= te('automatprofil.keine_beitraege') ?></p><?php endif; ?>
<div class="strom">
  <?php foreach ($beitraege as $b): $b += ['pseudonym' => $shop['pseudonym'], 'shop_slug' => $slug]; $bildBasis = '/shop/bild/beitrag/'; $profilbildUrl = $bildUrl; $zurueck = '/shop/' . $slug; $eigen = false; require __DIR__ . '/_beitrag.php'; endforeach; ?>
</div>
<?php endif; ?>

<?php if ($konto !== null): ?>
<form method="post" action="<?= e('/shop/' . $slug . '/nachricht') ?>" class="karte" id="schreiben">
  <?= Formularschutz::feld() ?>
  <label for="text"><?= te('automatshop.nachricht_an', ['name' => (string) $shop['pseudonym']]) ?></label>
  <textarea id="text" name="text" maxlength="4000" required placeholder="<?= te('automatshop.nachricht_platzhalter') ?>"></textarea>
  <button class="knopf" type="submit"><?= te('automatshop.senden') ?></button>
</form>
<?php endif; ?>
</div>
