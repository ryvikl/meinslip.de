<?php
use MeinSlip\Http\Formularschutz;
/** @var string $weiter @var ?string $fehler @var string $email @var string $weg @var string $code @var bool $gesendet */
$mit = '&weiter=' . rawurlencode($weiter) . ($email !== '' ? '&email=' . rawurlencode($email) : '');
?>
<section class="tor">
  <div class="tor__licht" aria-hidden="true"></div>
  <div class="tor__karte">
    <p class="tor__marke"><?= marke() ?></p>
    <?php if ($gesendet): ?>
    <h1><?= te('automat.code_titel') ?></h1>
    <p class="tor__unter"><?= te('automat.code_unter', ['email' => e($email)]) ?></p>
    <?php if ($fehler !== null): ?><div class="tor__fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
    <form method="post" action="/konto/anmelden/code/pruefen" class="tor__form">
      <?= Formularschutz::feld() ?>
      <input type="hidden" name="weiter" value="<?= e($weiter) ?>">
      <input type="hidden" name="email" value="<?= e($email) ?>">
      <label for="code"><?= te('automat.code_feld') ?></label>
      <input id="code" class="tor__code" name="code" type="text" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" required autofocus value="<?= e($code) ?>">
      <button class="tor__knopf" type="submit"><?= te('automat.anmelden_anmelden') ?></button>
    </form>
    <form method="post" action="/konto/anmelden/code" class="tor__neben">
      <?= Formularschutz::feld() ?>
      <input type="hidden" name="weiter" value="<?= e($weiter) ?>">
      <input type="hidden" name="email" value="<?= e($email) ?>">
      <button type="submit"><?= te('automat.code_neu') ?></button>
      <a href="/konto/anmelden?weg=passwort<?= $mit ?>"><?= te('automat.code_doch_passwort') ?></a>
    </form>
    <?php else: ?>
    <h1><?= te('automat.tor_titel') ?></h1>
    <p class="tor__unter"><?= te('automat.tor_unter') ?></p>
    <nav class="tor__wahl" aria-label="<?= te('automat.tor_wahl') ?>">
      <a href="/konto/anmelden?weg=passwort<?= $mit ?>"<?= $weg === 'passwort' ? ' aria-current="true"' : '' ?>><?= te('automat.anmelden_passwort') ?></a>
      <a href="/konto/anmelden?weg=code<?= $mit ?>"<?= $weg === 'code' ? ' aria-current="true"' : '' ?>><?= te('automat.tor_code') ?></a>
    </nav>
    <?php if ($fehler !== null): ?><div class="tor__fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
    <?php if ($weg === 'code'): ?>
    <form method="post" action="/konto/anmelden/code" class="tor__form">
      <?= Formularschutz::feld() ?>
      <input type="hidden" name="weiter" value="<?= e($weiter) ?>">
      <label for="email"><?= te('automat.anmelden_e_mail') ?></label>
      <input id="email" name="email" type="email" autocomplete="username" inputmode="email" required value="<?= e($email) ?>">
      <button class="tor__knopf" type="submit"><?= te('automat.tor_code_senden') ?></button>
      <p class="tor__klein"><?= te('automat.tor_code_hinweis') ?></p>
    </form>
    <?php else: ?>
    <form method="post" action="/konto/anmelden" class="tor__form">
      <?= Formularschutz::feld() ?>
      <input type="hidden" name="weiter" value="<?= e($weiter) ?>">
      <label for="email"><?= te('automat.anmelden_e_mail') ?></label>
      <input id="email" name="email" type="email" autocomplete="username" inputmode="email" required value="<?= e($email) ?>">
      <label for="passwort"><?= te('automat.anmelden_passwort') ?></label>
      <input id="passwort" name="passwort" type="password" autocomplete="current-password" required>
      <button class="tor__knopf" type="submit"><?= te('automat.anmelden_anmelden') ?></button>
      <p class="tor__klein"><a href="/konto/anmelden?weg=code<?= $mit ?>"><?= te('automat.tor_vergessen') ?></a></p>
    </form>
    <?php endif; ?>
    <?php endif; ?>
    <p class="tor__fuss"><?= te('automat.anmelden_noch_kein_konto') ?> <a href="/konto/registrieren?weiter=<?= e(rawurlencode($weiter)) ?>"><?= te('automat.anmelden_kostenlos_registrieren') ?></a></p>
  </div>
</section>
