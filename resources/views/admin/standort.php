<?php
use MeinSlip\Http\Formularschutz;
/** @var ?array $standort @var array $w @var ?string $fehler @var array $stuecke */
$v = static fn (string $k): string => e((string) ($w[$k] ?? ''));
?>
<h1><?= $standort === null ? te('automatbereich.neuer_standort') : e((string) $standort['name']) ?></h1>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/admin/standorte/<?= $standort === null ? 'neu' : (int) $standort['id'] ?>"<?= $standort === null ? '' : ' data-sichern' ?>>
  <?= Formularschutz::feld() ?>
  <div class="zwei-spalten">
    <section class="karte">
      <label for="name"><?= te('automatbereich.name') ?></label>
      <input id="name" name="name" type="text" maxlength="120" required value="<?= $v('name') ?>" placeholder="<?= te('automatadmin.einstellungen_z_b_kiosk_am') ?>">
      <label for="adresse"><?= te('automatbereich.adresse') ?></label>
      <textarea id="adresse" name="adresse" maxlength="300" style="min-height:80px"><?= $v('adresse') ?></textarea>
      <label for="hinweis"><?= te('automatadmin.einstellungen_hinweis_zum_finden') ?> <span class="leise"><?= te('automatadmin.einstellungen_optional') ?></span></label>
      <textarea id="hinweis" name="hinweis" maxlength="600" style="min-height:80px"><?= $v('hinweis') ?></textarea>
    </section>
    <section class="karte">
      <label for="karten_link"><?= te('automatadmin.einstellungen_kartenlink') ?> <span class="leise"><?= te('automatadmin.einstellungen_optional_https') ?></span></label>
      <input id="karten_link" name="karten_link" type="url" value="<?= $v('karten_link') ?>">
      <label for="oeffnungszeiten"><?= te('automatadmin.einstellungen_oeffnungszeiten') ?> <span class="leise"><?= te('automatadmin.einstellungen_leer_lassen_wenn_rund') ?></span></label>
      <textarea id="oeffnungszeiten" name="oeffnungszeiten" maxlength="600" style="min-height:80px" placeholder="<?= te('automatadmin.einstellungen_mosa_822_uhr') ?>"><?= $v('oeffnungszeiten') ?></textarea>
      <label for="reihenfolge"><?= te('automatbereich.reihenfolge') ?> <span class="leise"><?= te('automatbereich.reihenfolge_hinweis') ?></span></label>
      <input id="reihenfolge" name="reihenfolge" type="number" min="0" max="999" value="<?= (int) ($w['reihenfolge'] ?? 0) ?>">
      <label class="haken"><input type="checkbox" name="aktiv" value="1" <?= !empty($w['aktiv']) ? 'checked' : '' ?>><span><?= te('automatbereich.auf_website_zeigen') ?></span></label>
    </section>
  </div>
  <button class="knopf" type="submit" style="max-width:320px"<?= $standort === null ? '' : ' data-sichern-knopf' ?>><?= te('automatadmin.anbieterin_speichern') ?></button>
</form>
<?php if ($standort !== null): ?>
<section class="karte" style="margin-top:24px" id="betreiber">
  <h2><?= te('automatadmin.betreiber_titel') ?></h2>
  <p class="leise"><?= te('automatadmin.betreiber_text') ?></p>
  <?php if ($betreiber === []): ?><p class="leise"><?= te('automatadmin.betreiber_keine') ?></p><?php endif; ?>
  <ul><?php foreach ($betreiber as $b): ?>
    <li><?= e((string) $b['email']) ?><?= trim((string) ($b['name'] ?? '')) !== '' ? ' · ' . e((string) $b['name']) : '' ?>
      <form method="post" action="/admin/standorte/<?= (int) $standort['id'] ?>/betreiber/<?= (int) $b['id'] ?>/entfernen" class="inline"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit"><?= te('automatadmin.betreiber_entfernen') ?></button></form></li>
  <?php endforeach; ?></ul>
  <form method="post" action="/admin/standorte/<?= (int) $standort['id'] ?>/betreiber"><?= Formularschutz::feld() ?>
    <label for="betreiber-email"><?= te('automatadmin.betreiber_email') ?></label>
    <input id="betreiber-email" name="email" type="email" required style="max-width:320px">
    <button class="knopf klein" type="submit"><?= te('automatadmin.betreiber_zuweisen') ?></button>
  </form>
  <p><a href="/mitarbeiter/automat/<?= (int) $standort['id'] ?>"><?= te('automatadmin.befuellen_link') ?></a></p>
</section>
<?php endif; ?>
<?php if ($standort !== null): ?>
<section class="karte" style="margin-top:24px">
  <h2><?= te('automatbereich.gerade_im_automaten') ?></h2>
  <?php if ($stuecke === []): ?><p class="leise"><?= te('automatadmin.stueck_keine') ?></p><?php endif; ?>
  <ul><?php foreach ($stuecke as $s): ?>
    <li><a href="/admin/stuecke/<?= (int) $s['id'] ?>"><?= e((string) $s['artikelnummer']) ?></a> · <?= e((string) $s['pseudonym']) ?><?= $s['fach'] ? ' · ' . te('automatadmin.stuecke_fach') . ' ' . e((string) $s['fach']) : '' ?></li>
  <?php endforeach; ?></ul>
  <form method="post" action="/admin/standorte/<?= (int) $standort['id'] ?>/loeschen" style="margin-top:12px"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit" data-frage="<?= te('automatbereich.frage_standort_weg') ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatbereich.standort_loeschen') ?></button></form>
</section>
<?php endif; ?>
