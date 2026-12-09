<?php
use MeinSlip\Http\Formularschutz;
/** @var string $weiter @var ?string $fehler @var string $email */
?>
<section class="tor tor--zwei">
  <div class="tor__licht" aria-hidden="true"></div>
  <div class="tor__seite">
    <p class="tor__ueber"><?= te('automat.reg_ueber') ?></p>
    <h1><?= te('automat.reg_titel') ?></h1>
    <ul class="tor__punkte">
      <li><?= te('automat.reg_punkt_1') ?></li>
      <li><?= te('automat.reg_punkt_2') ?></li>
      <li><?= te('automat.reg_punkt_3') ?></li>
    </ul>
  </div>
  <div class="tor__karte">
    <p class="tor__marke"><?= marke() ?></p>
    <h2><?= te('automat.registrieren_konto_anlegen') ?></h2>
    <p class="tor__unter"><?= te('automat.reg_unter') ?></p>
    <?php if ($fehler !== null): ?><div class="tor__fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
    <form method="post" action="/konto/registrieren" class="tor__form">
      <?= Formularschutz::feld() ?>
      <input type="hidden" name="weiter" value="<?= e($weiter) ?>">
      <label for="email"><?= te('automat.anmelden_e_mail') ?></label>
      <input id="email" name="email" type="email" autocomplete="email" inputmode="email" required value="<?= e($email) ?>">
      <label for="benutzername"><?= te('automatprofil.benutzername') ?> <span><?= te('automatprofil.benutzername_kurz') ?></span></label>
      <input id="benutzername" name="benutzername" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" minlength="3" maxlength="24" required value="<?= e((string) ($_POST['benutzername'] ?? '')) ?>">
      <label for="passwort"><?= te('automat.anmelden_passwort') ?> <span><?= te('automat.registrieren_mindestens_8_zeichen') ?></span></label>
      <input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="8" required>
      <label class="tor__haken"><input type="checkbox" name="volljaehrig" value="1" required><span><?= te('automat.anbieterin_ich_bin_mindestens_18') ?></span></label>
      <label class="tor__haken"><input type="checkbox" name="datenschutz" value="1" required><span><?= te('automat.registrieren_ich_habe_die') ?> <a href="/datenschutz"><?= te('automat.registrieren_datenschutzhinweise') ?></a> <?= te('automat.registrieren_gelesen') ?></span></label>
      <button class="tor__knopf" type="submit"><?= te('automat.registrieren_konto_anlegen') ?></button>
      <p class="tor__klein"><?= te('automat.registrieren_kein_klarname_keine_zahlungsdaten') ?></p>
    </form>
    <p class="tor__fuss"><?= te('automat.registrieren_schon_registriert') ?> <a href="/konto/anmelden?weiter=<?= e(rawurlencode($weiter)) ?>"><?= te('automat.anmelden_anmelden') ?></a></p>
  </div>
</section>
