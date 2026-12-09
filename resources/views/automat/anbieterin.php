<?php
use MeinSlip\Http\Formularschutz;
/** @var ?string $fehler @var bool $gesendet @var array $eingabe @var array $einstellungen */
$w = static fn (string $k): string => e((string) ($eingabe[$k] ?? ''));
$preis = geld_kurz((int) $einstellungen['preis_cent']);
$verguetung = trim((string) ($einstellungen['anbieterin_verguetung'] ?? ''));
?>
<section class="held">
  <p class="vorzeile-akzent">Für Anbieterinnen</p>
  <h1 style="font-size:38px">Deine getragene Wäsche. <span>Dein Pseudonym.</span></h1>
  <p class="unterzeile">Wir verkaufen sie für dich am Automaten.</p>
  <p class="zusatz">Kein Versand, keine Adresse, kein Chat-Zwang. Du gibst uns deine Stücke mit einer persönlichen Nachricht, um den Rest kümmern wir uns.</p>
</section>
<div class="knoepfe nebeneinander">
  <a class="knopf" href="#formular">Jetzt unverbindlich melden</a>
  <a class="knopf zweit" href="#ablauf">So funktioniert’s</a>
</div>

<section class="abschnitt">
  <div class="vorteile">
    <div class="karte"><strong>Anonym</strong><p>Käufer sehen nur dein Pseudonym. Name, Adresse und Kontakt bleiben bei uns.</p></div>
    <div class="karte"><strong>Kein Versand</strong><p>Du packst nichts ein und schickst nichts weg. Verkauft wird direkt am Automaten.</p></div>
    <div class="karte"><strong>Kein Chat</strong><p>Niemand schreibt dir direkt. Wünsche von Käufern laufen über uns, du entscheidest.</p></div>
    <div class="karte"><strong>Deine Regeln</strong><p>Du bestimmst, was du gibst, was du schreibst und wann du aufhörst.</p></div>
  </div>
</section>

<section class="abschnitt" id="ablauf">
  <h2>So läuft es ab</h2>
  <ol class="schritte">
    <li>Du meldest dich über das Formular unten.</li>
    <li>Wir lernen uns kurz kennen. Einmal zeigst du uns deinen Ausweis, damit wir deine Volljährigkeit bestätigen. Wir machen keine Kopie.</li>
    <li>Du bringst uns deine getragenen Stücke, jedes in einem eigenen Beutel.</li>
    <li>Zu jedem Stück gibst du uns eine persönliche Nachricht: Text, Sprachnachricht, Fotos oder ein kurzes Video.</li>
    <li>Wir verpacken alles neutral, kleben einen eigenen QR-Code hinein und legen es in den Automaten.</li>
    <li>Kauft jemand dein Stück, scannt er den Code und sieht nach der Registrierung deine Nachricht. Du bekommst deinen Anteil.</li>
  </ol>
</section>

<section class="karte abschnitt">
  <h2>Was du verdienst</h2>
  <p>Ein Stück kostet am Automaten aktuell <strong><?= e($preis) ?></strong>.</p>
  <?php if ($verguetung !== ''): ?>
  <p class="mehrzeilig"><?= e($verguetung) ?></p>
  <?php else: ?>
  <p>Für jedes verkaufte Stück bekommst du einen festen Anteil. Die genauen Konditionen und wann wir auszahlen, besprechen wir im ersten Gespräch.</p>
  <?php endif; ?>
  <p class="leise" style="margin:0">Du siehst bei uns jederzeit, welche deiner Stücke im Automaten liegen und welche verkauft sind.</p>
</section>

<section class="abschnitt">
  <h2>Deine Nachricht macht den Unterschied</h2>
  <p>Käufer bekommen nicht nur ein Stück, sondern ein bisschen von dir. Das kann ganz kurz sein.</p>
  <ul class="fakten">
    <li><span class="zeichen" aria-hidden="true">✎</span><div><strong>Text</strong><small>Ein paar Zeilen: wann du es getragen hast, was du dabei gemacht hast.</small></div></li>
    <li><span class="zeichen" aria-hidden="true">♪</span><div><strong>Sprachnachricht</strong><small>Deine Stimme wirkt persönlicher als jeder Text. Eine halbe Minute reicht.</small></div></li>
    <li><span class="zeichen" aria-hidden="true">▣</span><div><strong>Fotos und Video</strong><small>Zum Beispiel das Stück, getragen oder daneben. Dein Gesicht musst du nie zeigen.</small></div></li>
  </ul>
  <div class="karte">
    <strong>Was nicht geht</strong>
    <ul class="liste">
      <li>Pornografische Inhalte. Erotisch ja, explizit nein.</li>
      <li>Andere Personen im Bild, ohne deren Zustimmung.</li>
      <li>Hinweise auf deinen Wohnort, deinen Namen oder deinen Arbeitsplatz.</li>
    </ul>
    <p class="leise" style="margin:10px 0 0">Bei Fotos entfernen wir automatisch Standort- und Kameradaten. Für Videos schalte am besten die Ortung in der Kamera-App aus.</p>
  </div>
</section>

<section class="abschnitt">
  <h2>Sicherheit und Diskretion</h2>
  <p>Deine Kontaktdaten stehen nur in unserem internen Bereich und erscheinen nirgends öffentlich. Käufer brauchen ein Konto, um deine Nachricht zu sehen. Jeder Code lässt sich nur einmal einlösen, deine Inhalte liegen nicht offen im Netz.</p>
  <p>Du willst aufhören? Sag Bescheid. Wir nehmen deine Stücke aus dem Automaten und löschen deine Daten, soweit wir sie nicht für die Abrechnung aufbewahren müssen.</p>
</section>

<section class="abschnitt">
  <h2>Häufige Fragen</h2>
  <details class="karte frage"><summary>Muss ich mein Gesicht zeigen?</summary><p>Nein. Viele zeigen nur das Stück oder schicken nur Text und Stimme.</p></details>
  <details class="karte frage"><summary>Erfahren Käufer, wer ich bin?</summary><p>Nein. Sie sehen dein Pseudonym und das, was du in deine Nachricht packst. Mehr nicht.</p></details>
  <details class="karte frage"><summary>Wie viele Stücke muss ich abgeben?</summary><p>Es gibt keine Mindestmenge. Du kannst mit einem einzigen Stück anfangen.</p></details>
  <details class="karte frage"><summary>Was passiert mit Stücken, die nicht verkauft werden?</summary><p>Du bekommst sie auf Wunsch zurück, oder wir vernichten sie diskret.</p></details>
  <details class="karte frage"><summary>Können Käufer mich kontaktieren?</summary><p>Nicht direkt. Käufer können über uns um eine persönliche Antwort bitten. Wir fragen dich, und nur wenn du willst, geht es weiter.</p></details>
  <details class="karte frage"><summary>Muss ich meine Einnahmen versteuern?</summary><p>Das kann sein, je nach deiner Situation. Wir geben dir eine Übersicht deiner verkauften Stücke. Im Zweifel frag eine Steuerberatung.</p></details>
  <details class="karte frage"><summary>Wer kann mitmachen?</summary><p>Jede Frau ab 18. Wir prüfen das persönlich, bevor dein erstes Stück in den Automaten kommt.</p></details>
</section>

<section class="abschnitt" id="formular">
  <h2>Unverbindlich melden</h2>
  <p class="leise">Wir melden uns innerhalb weniger Tage. Deine Angaben sieht nur das MeinSlip-Team.</p>
<?php if ($gesendet): ?>
  <div class="hinweis ok" role="status">Danke! Wir haben deine Nachricht erhalten und melden uns bei dir.</div>
<?php else: ?>
  <?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
  <form method="post" action="/anbieterin-werden#formular" class="karte">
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
</section>
