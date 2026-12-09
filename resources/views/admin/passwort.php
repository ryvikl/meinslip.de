<?php use MeinSlip\Http\Formularschutz; ?>
<div style="max-width:420px">
<h1><?= te('automatadmin.passwort_passwort_aendern') ?></h1>
<form method="post" action="/admin/passwort">
  <?= Formularschutz::feld() ?>
  <label for="alt"><?= te('automatadmin.passwort_bisheriges_passwort') ?></label>
  <input id="alt" name="alt" type="password" autocomplete="current-password" required>
  <label for="neu"><?= te('automatadmin.passwort_neues_passwort') ?> <span class="leise"><?= te('automatadmin.erstes_konto_mindestens_12_zeichen') ?></span></label>
  <input id="neu" name="neu" type="password" autocomplete="new-password" minlength="12" required>
  <label for="neu2"><?= te('automatadmin.passwort_neues_passwort_wiederholen') ?></label>
  <input id="neu2" name="neu2" type="password" autocomplete="new-password" minlength="12" required>
  <div class="knoepfe"><button class="knopf" type="submit"><?= te('automatadmin.passwort_aendern') ?></button></div>
</form>
</div>
