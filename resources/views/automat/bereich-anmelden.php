<?php use MeinSlip\Http\Formularschutz; /** @var ?string $fehler */ ?>
<section class="nachricht-kopf">
  <div class="vorzeile"><?= te('automatbereich.fuer_anbieterinnen') ?></div>
  <h1><?= te('automatbereich.mein_bereich') ?></h1>
</section>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/mein-bereich/anmelden" class="karte">
  <?= Formularschutz::feld() ?>
  <label for="email"><?= te('automat.anmelden_e_mail') ?></label>
  <input id="email" name="email" type="email" autocomplete="username" required>
  <label for="passwort"><?= te('automat.anmelden_passwort') ?></label>
  <input id="passwort" name="passwort" type="password" autocomplete="current-password" required>
  <div class="knoepfe"><button class="knopf" type="submit"><?= te('automat.anmelden_anmelden') ?></button></div>
</form>
<p class="leise"><?= te('automatbereich.kein_zugang') ?> <a href="/anbieterin-werden"><?= te('automatbereich.anbieterin_werden') ?></a></p>
