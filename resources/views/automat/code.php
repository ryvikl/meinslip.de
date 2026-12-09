<?php
use MeinSlip\Http\Formularschutz;
/** @var string $zustand @var array|null $stueck @var string|null $code */
$name = isset($stueck) ? (string) $stueck['pseudonym'] : '';
$hatAudio = isset($stueck) && !empty($stueck['audio_datei']);
$hatText = isset($stueck) && trim((string) $stueck['nachricht_text']) !== '';
?>
<?php if ($zustand === 'bereit'): ?>
<section class="nachricht-kopf">
  <div class="vorzeile">Dein Stück · <?= e((string) $stueck['artikelnummer']) ?></div>
  <h1>Eine Nachricht von <em><?= e($name) ?></em> zu deinem Stück</h1>
  <p class="leise"><?= $hatText && $hatAudio ? 'Text und Sprachnachricht' : ($hatAudio ? 'Sprachnachricht' : 'Persönlicher Text') ?></p>
</section>
<form method="post" action="/s/<?= e($code) ?>/oeffnen" class="knoepfe">
  <?= Formularschutz::feld() ?>
  <button class="knopf" type="submit">Nachricht öffnen</button>
</form>
<p class="leise">Mit dem Öffnen wird dein Code eingelöst. Danach kannst du die Nachricht in diesem Browser jederzeit wieder aufrufen. Auf anderen Geräten funktioniert der Code dann nicht mehr.</p>
<?php elseif ($zustand === 'eingeloest'): ?>
<div class="symbol-gross" aria-hidden="true">✓</div>
<h1>Dieser Code wurde bereits eingelöst</h1>
<p>Die Nachricht zu diesem Stück wurde schon geöffnet. Sie lässt sich nur in dem Browser wieder aufrufen, in dem sie zuerst geöffnet wurde.</p>
<p class="leise">Warst du das? Öffne den Link auf demselben Gerät und im selben Browser. Im privaten Modus geht die Freischaltung beim Schließen verloren.</p>
<?php elseif ($zustand === 'gesperrt'): ?>
<div class="symbol-gross" aria-hidden="true">…</div>
<h1>Noch nicht freigeschaltet</h1>
<p>Zu diesem Stück gibt es gerade keine Nachricht. Versuch es bitte später noch einmal.</p>
<?php else: ?>
<div class="symbol-gross" aria-hidden="true">?</div>
<h1>Dieser Code ist uns nicht bekannt</h1>
<p>Prüfe bitte, ob du den QR-Code aus deiner Verpackung vollständig gescannt hast.</p>
<?php endif; ?>
<p style="margin-top:28px"><a href="/">← Zur Startseite</a></p>
