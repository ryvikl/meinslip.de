<?php
use MeinSlip\Domain\Automat\Wuensche;
use MeinSlip\Http\Formularschutz;
/** @var list<array<string,mixed>> $wuensche @var ?array $meldung */
?>
<p><a href="/konto">← <?= te('automatwunsch.zum_konto') ?></a></p>
<section class="nachricht-kopf"><h1><?= te('automatwunsch.meine') ?></h1></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($wuensche === []): ?><p class="leer"><?= te('automatwunsch.keine_kaeufer') ?> <a href="/shops"><?= te('automatprofil.shops_ansehen') ?></a></p><?php endif; ?>
<ul class="wunschliste">
  <?php foreach ($wuensche as $w): ?>
  <li class="karte">
    <p class="wunschliste__kopf"><a href="<?= e('/shop/' . $w['shop_slug']) ?>"><strong><?= e((string) $w['pseudonym']) ?></strong></a><?= haken($w['verifiziert_am'] ?? null) ?>
      <span class="marke-klein stand stand--wunsch-<?= e((string) $w['status']) ?>"><?= te('automatwunsch.status_' . $w['status']) ?></span></p>
    <p class="mehrzeilig"><?= e((string) $w['text']) ?></p>
    <p class="leise"><?php if ($w['tragedauer'] !== null): ?><?= te('automatwunsch.tragedauer') ?>: <?= e((string) $w['tragedauer']) ?> · <?php endif; ?><?php if ($w['preis_cent'] !== null): ?><?= te('automatwunsch.preis') ?>: <?= e(geld((int) $w['preis_cent'])) ?><?php elseif ($w['budget_cent'] !== null): ?><?= te('automatwunsch.budget') ?>: <?= e(geld((int) $w['budget_cent'])) ?><?php endif; ?></p>
    <?php if (!empty($w['antwort'])): ?><p><em><?= e((string) $w['antwort']) ?></em></p><?php endif; ?>
    <div class="zeile-knoepfe">
      <?php if ($w['unterhaltung_id'] !== null): ?><a class="knopf klein zweit" href="/konto/nachrichten/<?= (int) $w['unterhaltung_id'] ?>"><?= te('automatwunsch.zum_chat') ?></a><?php endif; ?>
      <?php if ($w['status'] === Wuensche::OFFEN): ?><form method="post" action="/konto/wuensche/<?= (int) $w['id'] ?>/zurueck"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit"><?= te('automatwunsch.zurueckziehen') ?></button></form><?php endif; ?>
      <?php if ($w['status'] === Wuensche::ERLEDIGT && $w['bewertung_id'] === null): ?><a class="knopf klein" href="<?= e('/shop/' . $w['shop_slug'] . '?zeige=bewertungen') ?>"><?= te('automatwunsch.bewerten') ?></a><?php endif; ?>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
