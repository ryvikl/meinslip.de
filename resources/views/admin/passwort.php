<?php use MeinSlip\Http\Formularschutz; ?>
<div style="max-width:420px">
<h1>Passwort ändern</h1>
<form method="post" action="/admin/passwort">
  <?= Formularschutz::feld() ?>
  <label for="alt">Bisheriges Passwort</label>
  <input id="alt" name="alt" type="password" autocomplete="current-password" required>
  <label for="neu">Neues Passwort <span class="leise">(mindestens 12 Zeichen)</span></label>
  <input id="neu" name="neu" type="password" autocomplete="new-password" minlength="12" required>
  <label for="neu2">Neues Passwort wiederholen</label>
  <input id="neu2" name="neu2" type="password" autocomplete="new-password" minlength="12" required>
  <div class="knoepfe"><button class="knopf" type="submit">Ändern</button></div>
</form>
</div>
