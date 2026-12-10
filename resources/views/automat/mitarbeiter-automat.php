<?php
use MeinSlip\Domain\Automat\Stuecke;
/** @var array $ort @var string $url @var array $stuecke @var int $minuten @var ?array $meldung */
?>
<p><a href="/mitarbeiter">← <?= te('automatmitarbeiter.titel') ?></a></p>
<section class="nachricht-kopf"><div class="vorzeile"><?= te('automatmitarbeiter.befuellen') ?></div><h1><?= e((string) $ort['name']) ?></h1></section>
<div class="hinweis ok" role="status"><?= te('automatmitarbeiter.automat_gewaehlt', ['minuten' => (string) $minuten]) ?></div>
<?php foreach ([Stuecke::EINGEGANGEN => 'gruppe_eingegangen', Stuecke::ENTWURF => 'gruppe_unterwegs', Stuecke::IM_AUTOMAT => 'gruppe_drin'] as $status => $schluessel):
  $teil = array_values(array_filter($stuecke, static fn (array $s): bool => $s['status'] === $status)); ?>
<section class="abschnitt">
  <h2><?= te('automatmitarbeiter.' . $schluessel, ['anzahl' => (string) count($teil)]) ?></h2>
  <?php if ($teil === []): ?><p class="leise"><?= te('automatmitarbeiter.nichts') ?></p><?php endif; ?>
  <ul class="liste-stuecke">
  <?php foreach ($teil as $s): ?>
  <li class="karte"><a href="/mitarbeiter/scan/<?= (int) $s['id'] ?>"><strong><?= e((string) $s['artikelnummer']) ?></strong></a> <?= e((string) ($s['artikel_titel'] ?? '')) ?>
    <br><span class="leise"><?= e((string) $s['pseudonym']) ?> · <?= e(geld((int) $s['preis_cent'])) ?><?= isset($mitOrt) ? ' · ' . e((string) $s['standort_name']) : '' ?></span></li>
  <?php endforeach; ?>
  </ul>
</section>
<?php endforeach; ?>
<section class="abschnitt nicht-drucken-rest">
  <h2><?= te('automatmitarbeiter.code_titel') ?></h2>
  <div class="karte">
    <p class="leise"><?= te('automatmitarbeiter.code_text') ?></p>
    <div class="automat-qr" data-url="<?= e($url) ?>" role="img" aria-label="<?= te('automatmitarbeiter.code_titel') ?>"></div>
    <div class="knoepfe"><button class="knopf zweit" type="button" data-drucken><?= te('automatmitarbeiter.code_drucken') ?></button></div>
  </div>
</section>
<script src="/assets/js/qrcode.js" defer></script>
<script src="/assets/js/automat-qr.js?v=1" defer></script>
