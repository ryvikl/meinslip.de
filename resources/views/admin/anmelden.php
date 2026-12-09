<?php use MeinSlip\Http\Formularschutz; /** @var ?string $fehler @var bool $ohneKonto */ ?>
<div style="max-width:420px;margin:0 auto">
<h1>Anmelden</h1>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<?php if ($ohneKonto): ?>
<div class="hinweis fehler">Es gibt noch keinen Admin-Zugang. Lege ihn per SSH an: <code>php bin/admin anlegen deine@adresse.de</code></div>
<?php endif; ?>
<form method="post" action="/admin/anmelden">
  <?= Formularschutz::feld() ?>
  <label for="email">E-Mail</label>
  <input id="email" name="email" type="email" autocomplete="username" required>
  <label for="passwort">Passwort</label>
  <input id="passwort" name="passwort" type="password" autocomplete="current-password" required>
  <div class="knoepfe"><button class="knopf" type="submit">Anmelden</button></div>
</form>
</div>
