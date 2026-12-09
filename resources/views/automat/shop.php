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
  <a href="<?= e('/shop/' . $slug . '?zeige=bewertungen') ?>"<?= $reiter === 'bewertungen' ? ' aria-current="true"' : '' ?>><?= te('automatwunsch.bewertungen') ?><?= (int) $sterne['anzahl'] > 0 ? ' ' . (int) $sterne['anzahl'] : '' ?></a>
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
<?php elseif ($reiter === 'beitraege'): ?>
<?php if ($beitraege === []): ?><p class="leer"><?= te('automatprofil.keine_beitraege') ?></p><?php endif; ?>
<div class="strom">
  <?php foreach ($beitraege as $b): $b += ['pseudonym' => $shop['pseudonym'], 'shop_slug' => $slug]; $bildBasis = '/shop/bild/beitrag/'; $profilbildUrl = $bildUrl; $zurueck = '/shop/' . $slug; $eigen = false; require __DIR__ . '/_beitrag.php'; endforeach; ?>
</div>
<?php endif; ?>

<?php if ($reiter === 'bewertungen'): ?>
<?php if ($bewertbar !== []): ?>
<form method="post" action="<?= e('/shop/' . $slug . '/bewertung') ?>" class="karte bewerten">
  <?= Formularschutz::feld() ?>
  <h2><?= te('automatwunsch.bewerten') ?></h2>
  <?php if (count($bewertbar) > 1): ?>
  <label for="fuer"><?= te('automatwunsch.wofuer') ?></label>
  <select id="fuer" name="fuer"><?php foreach ($bewertbar as $o): ?><option value="<?= e($o['art'] . '-' . $o['id']) ?>"><?= e($o['titel']) ?></option><?php endforeach; ?></select>
  <?php else: ?><input type="hidden" name="fuer" value="<?= e($bewertbar[0]['art'] . '-' . $bewertbar[0]['id']) ?>"><p class="leise"><?= e($bewertbar[0]['titel']) ?></p><?php endif; ?>
  <fieldset class="sterne-wahl"><legend class="versteckt"><?= te('automatwunsch.sterne') ?></legend>
    <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" name="sterne" id="stern-<?= $i ?>" value="<?= $i ?>"<?= $i === 5 ? ' checked' : '' ?>><label for="stern-<?= $i ?>" aria-label="<?= te('automatwunsch.sterne_zahl', ['anzahl' => $i]) ?>">★</label><?php endfor; ?>
  </fieldset>
  <label for="bewertung-text" class="versteckt"><?= te('automatwunsch.dein_text') ?></label>
  <textarea id="bewertung-text" name="text" maxlength="500" placeholder="<?= te('automatwunsch.text_platzhalter') ?>"></textarea>
  <button class="knopf" type="submit"><?= te('automatwunsch.abschicken') ?></button>
</form>
<?php endif; ?>
<?php if ($bewertungen === []): ?><p class="leer"><?= te('automatwunsch.noch_keine') ?></p><?php endif; ?>
<ul class="bewertungen">
  <?php foreach ($bewertungen as $w): ?>
  <li class="karte">
    <div class="bewertungen__kopf"><span class="sterne" style="--wert:<?= (int) $w['sterne'] ?>" role="img" aria-label="<?= te('automatwunsch.sterne_zahl', ['anzahl' => (int) $w['sterne']]) ?>"></span> <strong><?= e((string) ($w['name'] ?? '')) ?><?= haken($w['verifiziert_am'] ?? null) ?></strong>
      <span class="marke-klein gut"><?= te($w['wunsch_id'] !== null ? 'automatwunsch.nach_wunsch' : 'automatwunsch.nach_kauf') ?></span>
      <?php $mehr = ['art' => 'bewertung', 'id' => (int) $w['id'], 'zurueck' => '/shop/' . $slug]; require __DIR__ . '/_mehr.php'; ?></div>
    <?php if (!empty($w['text'])): ?><p><?= e((string) $w['text']) ?></p><?php endif; ?>
    <p class="leise"><?= e(gmdate('d.m.Y', (int) strtotime((string) $w['angelegt_am'] . ' UTC'))) ?></p>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>

<?php if ($konto !== null && !empty($shop['wuensche_an']) && empty($shop['pause'])): ?>
<details class="karte wunsch" id="wunsch">
  <summary><strong><?= te('automatwunsch.anfragen') ?></strong><span class="leise"><?= te('automatwunsch.anfragen_kurz', ['name' => (string) $shop['pseudonym']]) ?></span></summary>
  <form method="post" action="<?= e('/shop/' . $slug . '/wunsch') ?>">
    <?= Formularschutz::feld() ?>
    <label for="wunsch-text"><?= te('automatwunsch.was') ?></label>
    <textarea id="wunsch-text" name="text" minlength="10" maxlength="1500" required placeholder="<?= te('automatwunsch.was_platzhalter') ?>"></textarea>
    <div class="standort__zeile standort__zeile--zwei">
      <div><label for="tragedauer"><?= te('automatwunsch.tragedauer') ?></label>
        <select id="tragedauer" name="tragedauer"><?php foreach (\MeinSlip\Domain\Automat\Wuensche::TRAGEDAUER as $t): ?><option><?= e($t) ?></option><?php endforeach; ?></select></div>
      <div><label for="budget"><?= te('automatwunsch.budget') ?></label>
        <input id="budget" name="budget" type="text" inputmode="decimal" maxlength="8" placeholder="40"></div>
    </div>
    <button class="knopf" type="submit"><?= te('automatwunsch.absenden') ?></button>
    <p class="leise"><?= te('automatwunsch.hinweis') ?></p>
  </form>
</details>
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
