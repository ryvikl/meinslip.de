<?php use MeinSlip\Http\Formularschutz; /** @var string $weiter @var ?string $fehler @var string $email */ ?>
<section class="nachricht-kopf"><h1>Anmelden</h1></section>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/konto/anmelden" class="karte">
  <?= Formularschutz::feld() ?>
  <input type="hidden" name="weiter" value="<?= e($weiter) ?>">
  <label for="email">E-Mail</label>
  <input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
  <label for="passwort">Passwort</label>
  <input id="passwort" name="passwort" type="password" autocomplete="current-password" required>
  <div class="knoepfe"><button class="knopf" type="submit">Anmelden</button></div>
</form>
<p>Noch kein Konto? <a href="/konto/registrieren?weiter=<?= e(rawurlencode($weiter)) ?>">Kostenlos registrieren</a></p>
