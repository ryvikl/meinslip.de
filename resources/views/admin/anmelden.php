<?php use MeinSlip\Http\Formularschutz; /** @var ?string $fehler @var bool $ohneKonto */ ?>
<div style="max-width:420px;margin:0 auto">
<h1><?= te('automatadmin.anmelden_anmelden') ?></h1>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<?php if ($ohneKonto): ?>
<div class="hinweis fehler"><?= te('automatadmin.anmelden_es_gibt_noch_keinen') ?> <code><?= te('automatadmin.anmelden_php_bin_admin_anlegen') ?></code></div>
<?php endif; ?>
<form method="post" action="/admin/anmelden">
  <?= Formularschutz::feld() ?>
  <label for="email"><?= te('automatadmin.anmelden_e_mail') ?></label>
  <input id="email" name="email" type="email" autocomplete="username" required>
  <label for="passwort"><?= te('automatadmin.anmelden_passwort') ?></label>
  <input id="passwort" name="passwort" type="password" autocomplete="current-password" required>
  <div class="knoepfe"><button class="knopf" type="submit"><?= te('automatadmin.anmelden_anmelden') ?></button></div>
</form>
</div>
