<?php
use MeinSlip\Domain\Automat\Stuecke;
/** @var array $automaten @var array $stuecke @var ?array $aktiv @var ?array $meldung */
$mitOrt = true;
?>
<section class="nachricht-kopf"><h1><?= te('automatmitarbeiter.titel') ?></h1><p class="leise"><?= te('automatmitarbeiter.unterzeile') ?></p></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($aktiv !== null): ?><div class="hinweis ok" role="status"><?= te('automatmitarbeiter.aktiv', ['name' => (string) $aktiv['name']]) ?></div><?php endif; ?>
<section class="abschnitt">
  <h2><?= te('automatmitarbeiter.meine_automaten') ?></h2>
  <ul class="blockliste karte">
    <?php foreach ($automaten as $o): ?>
    <li><span><strong><?= e((string) $o['name']) ?></strong><br><span class="leise"><?= te('automatmitarbeiter.drin', ['anzahl' => (string) (int) $o['im_automat']]) ?></span></span>
      <a class="knopf klein zweit" href="/mitarbeiter/automat/<?= (int) $o['id'] ?>"><?= te('automatmitarbeiter.befuellen') ?></a></li>
    <?php endforeach; ?>
  </ul>
</section>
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
<section class="abschnitt"><div class="karte">
  <h2><?= te('automatmitarbeiter.so_gehts') ?></h2>
  <ol class="anleitung">
    <li><?= te('automatmitarbeiter.schritt_1') ?></li>
    <li><?= te('automatmitarbeiter.schritt_2') ?></li>
    <li><?= te('automatmitarbeiter.schritt_3') ?></li>
  </ol>
</div></section>
