<?php
/**
 * Ein Beitrag mit seinen Kommentaren.
 *
 * @var array $b @var bool $eigen @var list<array<string,mixed>> $kommentare @var bool $darfSchreiben
 * @var ?array $meldung @var ?array $konto @var ?array $anbieterinKonto
 */
$zurueck = '/beitrag/' . (int) $b['id'];
$bildBasis = '/shop/bild/beitrag/';
$profilbildUrl = !empty($b['profilbild']) ? '/shop/bild/profil/' . (int) $b['anbieterin_id'] . '?g=160' : null;
$einzeln = true;
?>
<section class="strom-seite">
  <p class="strom-zurueck"><a href="<?= e('/shop/' . $b['shop_slug'] . '?zeige=beitraege') ?>">← <?= e((string) $b['pseudonym']) ?></a></p>
  <?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
  <div class="strom"><?php require __DIR__ . '/_beitrag.php'; ?></div>

  <?php require __DIR__ . '/_kommentare.php'; ?>
</section>
