<?php
use MeinSlip\Http\Formularschutz;
/** @var ?string $fehler @var bool $gesendet @var array $eingabe @var array $einstellungen */
$w = static fn (string $k): string => e((string) ($eingabe[$k] ?? ''));
?>
<section class="nachricht-kopf">
  <h1>Anbieterin werden</h1>
  <p>Du willst deine getragene Wäsche über MeinSlip anbieten? Wir kümmern uns um Verpackung, Automat und Verkauf. Du bleibst unter deinem Pseudonym und schreibst zu jedem Stück eine persönliche Nachricht, als Text oder Sprachnachricht.</p>
</section>

<section class="karte">
  <h2>So läuft es ab</h2>
  <ol class="schritte">
    <li>Du schickst uns kurz deine Kontaktdaten.</li>
    <li>Wir melden uns und prüfen einmalig deine Volljährigkeit.</li>
    <li>Du gibst uns deine Stücke samt Nachricht, wir bringen sie in den Automaten.</li>
  </ol>
  <p class="leise" style="margin-top:14px">Deine Kontaktdaten sieht nur das MeinSlip-Team. Öffentlich erscheint nur dein Pseudonym.</p>
</section>

<?php if ($gesendet): ?>
  <div class="hinweis ok" role="status">Danke! Wir haben deine Nachricht erhalten und melden uns bei dir.</div>
<?php else: ?>
  <?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
  <form method="post" action="/anbieterin-werden" class="karte">
    <?= Formularschutz::feld() ?>
    <label for="pseudonym">Name oder Pseudonym</label>
    <input id="pseudonym" name="pseudonym" type="text" maxlength="60" required value="<?= $w('pseudonym') ?>" autocomplete="nickname">
    <label for="kontakt">Wie erreichen wir dich? <span class="leise">(E-Mail, Telefon oder Messenger)</span></label>
    <input id="kontakt" name="kontakt" type="text" maxlength="190" required value="<?= $w('kontakt') ?>">
    <label for="stadt">Stadt <span class="leise">(optional)</span></label>
    <input id="stadt" name="stadt" type="text" maxlength="120" value="<?= $w('stadt') ?>">
    <label for="nachricht">Nachricht <span class="leise">(optional)</span></label>
    <textarea id="nachricht" name="nachricht" maxlength="2000"><?= $w('nachricht') ?></textarea>
    <div class="versteckt" aria-hidden="true"><label for="webseite">Webseite</label><input id="webseite" name="webseite" type="text" tabindex="-1" autocomplete="off"></div>
    <label class="haken"><input type="checkbox" name="volljaehrig" value="1" required><span>Ich bin mindestens 18 Jahre alt.</span></label>
    <label class="haken"><input type="checkbox" name="datenschutz" value="1" required><span>Ich bin einverstanden, dass MeinSlip meine Angaben speichert, um mich zu kontaktieren. Mehr in der <a href="/datenschutz">Datenschutzerklärung</a>.</span></label>
    <button class="knopf" type="submit">Absenden</button>
  </form>
<?php endif; ?>
<?php if (($einstellungen['kontakt_email'] ?? '') !== ''): ?>
<p class="leise">Lieber per E-Mail? <a href="mailto:<?= e($einstellungen['kontakt_email']) ?>"><?= e($einstellungen['kontakt_email']) ?></a></p>
<?php endif; ?>
