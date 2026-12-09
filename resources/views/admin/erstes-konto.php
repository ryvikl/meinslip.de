<?php use MeinSlip\Http\Formularschutz; /** @var ?string $fehler @var string $token */ ?>
<div style="max-width:420px;margin:0 auto">
<h1>Ersten Admin-Zugang anlegen</h1>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/admin/erstes-konto">
  <?= Formularschutz::feld() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <label for="email">E-Mail</label>
  <input id="email" name="email" type="email" autocomplete="username" required>
  <label for="passwort">Passwort <span class="leise">(mindestens 12 Zeichen)</span></label>
  <input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="12" required>
  <div class="knoepfe"><button class="knopf" type="submit">Anlegen</button></div>
</form>
<p class="leise">Danach EINRICHTUNG_TOKEN in der .env wieder leeren.</p>
</div>
