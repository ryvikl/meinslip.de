<?php use MeinSlip\Http\Formularschutz; /** @var string $weiter @var ?string $fehler @var string $email */ ?>
<section class="nachricht-kopf">
  <h1><?= te('automat.anmelden_kostenlos_registrieren') ?></h1>
  <p><?= te('automat.registrieren_mit_deinem_konto_oeffnest') ?></p>
</section>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/konto/registrieren" class="karte">
  <?= Formularschutz::feld() ?>
  <input type="hidden" name="weiter" value="<?= e($weiter) ?>">
  <label for="email"><?= te('automat.anmelden_e_mail') ?></label>
  <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>">
  <label for="passwort"><?= te('automat.anmelden_passwort') ?> <span class="leise"><?= te('automat.registrieren_mindestens_8_zeichen') ?></span></label>
  <input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="8" required>
  <label class="haken"><input type="checkbox" name="volljaehrig" value="1" required><span><?= te('automat.anbieterin_ich_bin_mindestens_18') ?></span></label>
  <label class="haken"><input type="checkbox" name="datenschutz" value="1" required><span><?= te('automat.registrieren_ich_habe_die') ?> <a href="/datenschutz"><?= te('automat.registrieren_datenschutzhinweise') ?></a> <?= te('automat.registrieren_gelesen') ?></span></label>
  <button class="knopf" type="submit"><?= te('automat.registrieren_konto_anlegen') ?></button>
  <p class="leise" style="margin:14px 0 0"><?= te('automat.registrieren_kein_klarname_keine_zahlungsdaten') ?></p>
</form>
<p><?= te('automat.registrieren_schon_registriert') ?> <a href="/konto/anmelden?weiter=<?= e(rawurlencode($weiter)) ?>"><?= te('automat.anmelden_anmelden') ?></a></p>
