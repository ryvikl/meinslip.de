<?php /** @var array $einstellungen */ ?>
<section class="held">
  <h1>Mein<span>Slip</span></h1>
  <p class="unterzeile">Getragene Unterwäsche aus dem Automaten.</p>
  <p class="zusatz">Mit einer persönlichen Nachricht zu jedem Stück.</p>
</section>

<section class="karte" aria-label="Preis und Standort">
  <div class="preis"><strong><?= e(geld_kurz((int) $einstellungen['preis_cent'])) ?></strong><span>pro Stück, bezahlt am Automaten</span></div>
  <?php require __DIR__ . '/_standort.php'; ?>
</section>

<div class="knoepfe nebeneinander">
  <a class="knopf" href="/automat">Automat finden</a>
  <a class="knopf zweit" href="/anbieterin-werden">Anbieterin werden</a>
</div>

<section class="abschnitt">
  <h2>So funktioniert’s</h2>
  <ol class="schritte">
    <li>Stück am Automaten kaufen.</li>
    <li>Verpackung öffnen und QR-Code scannen.</li>
    <li>Kostenlos registrieren und die persönliche Nachricht lesen, anhören oder ansehen.</li>
  </ol>
</section>

<section class="abschnitt">
  <h2>Diskret von Anfang an</h2>
  <p>Jedes Stück steckt in einer neutralen Verpackung. Von außen sieht niemand, was drin ist.</p>
  <p>Für die Nachricht reicht ein Konto mit E-Mail und Passwort. Kein Klarname, keine Zahlungsdaten. Der QR-Code in deiner Packung gehört nur zu deinem Stück und lässt sich genau einmal freischalten.</p>
  <p class="leise">Alle Anbieterinnen sind volljährig. Wir prüfen das, bevor ihr erstes Stück in den Automaten kommt.</p>
</section>
