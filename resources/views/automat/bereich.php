<?php
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Http\Formularschutz;
/** @var array $ich @var array $stuecke @var ?array $meldung */
$verkauft = count(array_filter($stuecke, static fn (array $s): bool => $s['eingeloest_am'] !== null));
$imAutomat = count(array_filter($stuecke, static fn (array $s): bool => $s['status'] === Stuecke::IM_AUTOMAT));
?>
<section class="nachricht-kopf">
  <div class="vorzeile"><?= te('automatbereich.mein_bereich') ?></div>
  <h1><?= te('automatbereich.hallo', ['name' => (string) $ich['pseudonym']]) ?></h1>
  <form method="post" action="/mein-bereich/abmelden" class="inline"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit"><?= te('automatbereich.abmelden') ?></button></form>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($ich['alter_status'] !== Anbieterinnen::ALTER_GEPRUEFT): ?>
<div class="hinweis" role="status"><?= te('automatbereich.noch_nicht_geprueft') ?></div>
<?php endif; ?>

<section class="karte">
  <div class="zeile-knoepfe">
    <a class="knopf klein" href="/mein-bereich/shop"><?= te('automatshop.mein_shop') ?></a>
    <a class="knopf klein zweit" href="/mein-bereich/nachrichten"><?= te('automatshop.nachrichten') ?><?= ($ungelesen ?? 0) > 0 ? ' (' . (int) $ungelesen . ')' : '' ?></a>
  </div>
</section>

<section class="karte">
  <div class="zahlen-reihe">
    <div><strong><?= count($stuecke) ?></strong><span><?= te('automatbereich.stuecke_gesamt') ?></span></div>
    <div><strong><?= $imAutomat ?></strong><span><?= te('automatbereich.im_automaten') ?></span></div>
    <div><strong><?= $verkauft ?></strong><span><?= te('automatbereich.verkauft') ?></span></div>
  </div>
</section>

<section class="abschnitt">
  <h2><?= te('automatbereich.deine_stuecke') ?></h2>
  <?php if ($stuecke === []): ?><p class="leise"><?= te('automatbereich.keine_stuecke') ?></p><?php endif; ?>
  <ul class="liste-stuecke">
  <?php foreach ($stuecke as $s): ?>
    <li class="karte">
      <a href="/mein-bereich/stuecke/<?= (int) $s['id'] ?>"><strong><?= e((string) $s['artikelnummer']) ?></strong></a>
      <span class="leise"> · <?= e(Stuecke::STATUS[$s['status']] ?? $s['status']) ?><?= $s['standort_name'] ? ' · ' . e((string) $s['standort_name']) : '' ?></span>
      <br>
      <?php if ($s['eingeloest_am'] !== null): ?><span class="marke-klein gut"><?= te('automatbereich.nachricht_geoeffnet') ?></span>
      <?php elseif ($s['status'] === Stuecke::ENTWURF && !Stuecke::hatInhalt($s)): ?><span class="marke-klein warn"><?= te('automatbereich.nachricht_fehlt') ?></span>
      <?php elseif ($s['status'] === Stuecke::ENTWURF): ?><span class="marke-klein"><?= te('automatbereich.wartet_auf_pruefung') ?></span><?php endif; ?>
      <?php if ((int) $s['anfragen'] > 0): ?><span class="marke-klein"><?= te('automatbereich.anfragen_anzahl', ['anzahl' => (string) (int) $s['anfragen']]) ?></span><?php endif; ?>
    </li>
  <?php endforeach; ?>
  </ul>
</section>

<section class="abschnitt">
  <h2><?= te('automatbereich.dein_profil') ?></h2>
  <form method="post" action="/mein-bereich/profil" class="karte">
    <?= Formularschutz::feld() ?>
    <label for="pseudonym"><?= te('automatbereich.pseudonym') ?></label>
    <input id="pseudonym" type="text" value="<?= e((string) $ich['pseudonym']) ?>" disabled>
    <p class="leise" style="margin-top:4px"><?= te('automatbereich.pseudonym_hinweis') ?></p>
    <label for="vorstellung"><?= te('automatbereich.vorstellung') ?> <span class="leise"><?= te('automatbereich.vorstellung_hinweis') ?></span></label>
    <textarea id="vorstellung" name="vorstellung" maxlength="2000"><?= e((string) $ich['vorstellung']) ?></textarea>
    <label for="kontakt"><?= te('automatbereich.kontakt') ?> <span class="leise"><?= te('automatbereich.kontakt_hinweis') ?></span></label>
    <textarea id="kontakt" name="kontakt" maxlength="2000" style="min-height:80px"><?= e((string) $ich['kontakt_intern']) ?></textarea>
    <div class="knoepfe"><button class="knopf" type="submit"><?= te('automatbereich.speichern') ?></button></div>
  </form>
</section>

<section class="abschnitt" id="passwort">
  <h2><?= te('automatbereich.passwort_aendern') ?></h2>
  <form method="post" action="/mein-bereich/passwort" class="karte">
    <?= Formularschutz::feld() ?>
    <input type="email" name="email" autocomplete="username" value="<?= e((string) $ich['email']) ?>" hidden>
    <label for="alt"><?= te('automatbereich.passwort_bisher') ?></label>
    <input id="alt" name="alt" type="password" autocomplete="current-password" required>
    <label for="neu"><?= te('automatbereich.neues_passwort') ?> <span class="leise"><?= te('automatbereich.min_zeichen') ?></span></label>
    <input id="neu" name="neu" type="password" autocomplete="new-password" minlength="10" required>
    <label for="neu2"><?= te('automatbereich.wiederholen') ?></label>
    <input id="neu2" name="neu2" type="password" autocomplete="new-password" minlength="10" required>
    <div class="knoepfe"><button class="knopf zweit" type="submit"><?= te('automatbereich.passwort_aendern') ?></button></div>
  </form>
</section>
