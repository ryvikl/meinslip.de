<?php use MeinSlip\Http\Formularschutz; /** @var string $weiter @var ?string $fehler @var string $email */ ?>
<section class="nachricht-kopf">
  <h1>Kostenlos registrieren</h1>
  <p>Mit deinem Konto öffnest du die Nachricht, Bilder und Videos zu deinem Stück. Später findest du alles wieder unter „Meine Stücke“, auf jedem Gerät.</p>
</section>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/konto/registrieren" class="karte">
  <?= Formularschutz::feld() ?>
  <input type="hidden" name="weiter" value="<?= e($weiter) ?>">
  <label for="email">E-Mail</label>
  <input id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>">
  <label for="passwort">Passwort <span class="leise">(mindestens 8 Zeichen)</span></label>
  <input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="8" required>
  <label class="haken"><input type="checkbox" name="volljaehrig" value="1" required><span>Ich bin mindestens 18 Jahre alt.</span></label>
  <label class="haken"><input type="checkbox" name="datenschutz" value="1" required><span>Ich habe die <a href="/datenschutz">Datenschutzhinweise</a> gelesen.</span></label>
  <button class="knopf" type="submit">Konto anlegen</button>
  <p class="leise" style="margin:14px 0 0">Kein Klarname, keine Zahlungsdaten. Deine E-Mail sieht nur das MeinSlip-Team, nie die Anbieterin.</p>
</form>
<p>Schon registriert? <a href="/konto/anmelden?weiter=<?= e(rawurlencode($weiter)) ?>">Anmelden</a></p>
