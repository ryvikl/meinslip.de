<?php
use MeinSlip\Domain\Automat\Wuensche;
use MeinSlip\Http\Formularschutz;
/** @var array $ich @var list<array<string,mixed>> $wuensche @var ?array $meldung */
$an = (int) ($ich['wuensche_an'] ?? 1) === 1;
?>
<p><a href="/mein-bereich">← <?= te('automatshop.zurueck_zum_bereich') ?></a></p>
<section class="nachricht-kopf"><h1><?= te('automatwunsch.titel') ?></h1><p class="leise"><?= te('automatwunsch.erklaerung') ?></p></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<form method="post" action="/mein-bereich/wuensche/schalter" class="karte wunsch-schalter"><?= Formularschutz::feld() ?>
  <input type="hidden" name="an" value="<?= $an ? '0' : '1' ?>">
  <p><strong><?= te($an ? 'automatwunsch.schalter_an' : 'automatwunsch.schalter_aus') ?></strong></p>
  <button class="knopf klein zweit" type="submit"><?= te($an ? 'automatwunsch.abschalten' : 'automatwunsch.anschalten') ?></button>
</form>
<?php if ($wuensche === []): ?><p class="leer"><?= te('automatwunsch.keine_anbieterin') ?></p><?php endif; ?>
<ul class="wunschliste">
  <?php foreach ($wuensche as $w): $name = trim((string) ($w['kaeufer_name'] ?? '')) ?: t('automatshop.kaeufer_nr', ['nr' => (string) (int) $w['kaeufer_id']]); ?>
  <li class="karte">
    <p class="wunschliste__kopf"><strong><?= e($name) ?></strong><?= haken($w['kaeufer_verifiziert'] ?? null) ?>
      <span class="marke-klein stand stand--wunsch-<?= e((string) $w['status']) ?>"><?= te('automatwunsch.status_' . $w['status']) ?></span></p>
    <p class="mehrzeilig"><?= e((string) $w['text']) ?></p>
    <p class="leise"><?php if ($w['tragedauer'] !== null): ?><?= te('automatwunsch.tragedauer') ?>: <?= e((string) $w['tragedauer']) ?> · <?php endif; ?><?php if ($w['budget_cent'] !== null): ?><?= te('automatwunsch.budget') ?>: <?= e(geld((int) $w['budget_cent'])) ?><?php endif; ?><?php if ($w['preis_cent'] !== null): ?> · <?= te('automatwunsch.preis') ?>: <?= e(geld((int) $w['preis_cent'])) ?><?php endif; ?></p>
    <?php if ($w['status'] === Wuensche::OFFEN): ?>
    <form method="post" action="/mein-bereich/wuensche/<?= (int) $w['id'] ?>" class="wunsch-antwort"><?= Formularschutz::feld() ?>
      <div class="standort__zeile standort__zeile--zwei">
        <div><label for="preis-<?= (int) $w['id'] ?>"><?= te('automatwunsch.dein_preis') ?></label><input id="preis-<?= (int) $w['id'] ?>" name="preis" type="text" inputmode="decimal" maxlength="8" value="<?= $w['budget_cent'] !== null ? e(number_format((int) $w['budget_cent'] / 100, 0, ',', '')) : '' ?>"></div>
        <div><label for="antwort-<?= (int) $w['id'] ?>"><?= te('automatwunsch.antwort') ?></label><input id="antwort-<?= (int) $w['id'] ?>" name="antwort" type="text" maxlength="500"></div>
      </div>
      <div class="zeile-knoepfe"><button class="knopf klein" type="submit" name="aktion" value="annehmen"><?= te('automatwunsch.annehmen') ?></button><button class="knopf klein zweit" type="submit" name="aktion" value="ablehnen"><?= te('automatwunsch.ablehnen') ?></button></div>
    </form>
    <?php elseif ($w['status'] === Wuensche::ANGENOMMEN): ?>
    <form method="post" action="/mein-bereich/wuensche/<?= (int) $w['id'] ?>" class="zeile-knoepfe"><?= Formularschutz::feld() ?>
      <button class="knopf klein" type="submit" name="aktion" value="erledigen"><?= te('automatwunsch.erledigt_melden') ?></button>
      <?php if ($w['unterhaltung_id'] !== null): ?><a class="knopf klein zweit" href="/mein-bereich/nachrichten/<?= (int) $w['unterhaltung_id'] ?>"><?= te('automatwunsch.zum_chat') ?></a><?php endif; ?>
    </form>
    <?php elseif ($w['unterhaltung_id'] !== null): ?><p><a href="/mein-bereich/nachrichten/<?= (int) $w['unterhaltung_id'] ?>"><?= te('automatwunsch.zum_chat') ?></a></p>
    <?php endif; ?>
  </li>
  <?php endforeach; ?>
</ul>
