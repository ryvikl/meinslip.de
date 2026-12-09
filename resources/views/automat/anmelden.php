<?php use MeinSlip\Http\Formularschutz; /** @var string $weiter @var ?string $fehler @var string $email */ ?>
<section class="nachricht-kopf"><h1><?= te('automat.anmelden_anmelden') ?></h1></section>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/konto/anmelden" class="karte">
  <?= Formularschutz::feld() ?>
  <input type="hidden" name="weiter" value="<?= e($weiter) ?>">
  <label for="email"><?= te('automat.anmelden_e_mail') ?></label>
  <input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
  <label for="passwort"><?= te('automat.anmelden_passwort') ?></label>
  <input id="passwort" name="passwort" type="password" autocomplete="current-password" required>
  <div class="knoepfe"><button class="knopf" type="submit"><?= te('automat.anmelden_anmelden') ?></button></div>
</form>
<p><?= te('automat.anmelden_noch_kein_konto') ?> <a href="/konto/registrieren?weiter=<?= e(rawurlencode($weiter)) ?>"><?= te('automat.anmelden_kostenlos_registrieren') ?></a></p>
