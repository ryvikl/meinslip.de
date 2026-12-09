<?php use MeinSlip\Http\Formularschutz; /** @var ?string $fehler @var string $token */ ?>
<div style="max-width:420px;margin:0 auto">
<h1><?= te('automatadmin.erstes_konto_ersten_admin_zugang_anlegen') ?></h1>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/admin/erstes-konto">
  <?= Formularschutz::feld() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <label for="email"><?= te('automatadmin.anmelden_e_mail') ?></label>
  <input id="email" name="email" type="email" autocomplete="username" required>
  <label for="passwort"><?= te('automatadmin.anmelden_passwort') ?> <span class="leise"><?= te('automatadmin.erstes_konto_mindestens_12_zeichen') ?></span></label>
  <input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="12" required>
  <div class="knoepfe"><button class="knopf" type="submit"><?= te('automatadmin.erstes_konto_anlegen') ?></button></div>
</form>
<p class="leise"><?= te('automatadmin.erstes_konto_danach_einrichtung_token_in') ?></p>
</div>
