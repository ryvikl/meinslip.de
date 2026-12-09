<?php
use MeinSlip\Http\Formularschutz;
/** @var array $ich @var ?array $meldung */
?>
<p><a href="/mein-bereich">← <?= te('automatshop.zurueck_zum_bereich') ?></a></p>
<section class="nachricht-kopf"><h1><?= te('automatprofil.einstellungen') ?></h1></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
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
<form method="post" action="/mein-bereich/abmelden" class="inline"><?= Formularschutz::feld() ?><button class="knopf zweit" type="submit"><?= te('automatbereich.abmelden') ?></button></form>
