<?php
use MeinSlip\Http\Formularschutz;
/** @var string $zustand @var array|null $stueck @var string|null $code @var array|null $konto */
$name = isset($stueck) ? (string) $stueck['pseudonym'] : '';
$teile = [];
if (isset($stueck)) {
    if (trim((string) $stueck['nachricht_text']) !== '') { $teile[] = 'Text'; }
    if (!empty($stueck['audio_datei'])) { $teile[] = 'Sprachnachricht'; }
    if ((int) ($stueck['medien_anzahl'] ?? 0) > 0) { $teile[] = 'Bilder/Video'; }
}
$weiter = isset($code) ? rawurlencode('/s/' . $code) : '';
?>
<?php if ($zustand === 'bereit'): ?>
<section class="nachricht-kopf">
  <div class="vorzeile">Dein Stück · <?= e((string) $stueck['artikelnummer']) ?></div>
  <h1>Eine Nachricht von <em><?= e($name) ?></em> zu deinem Stück</h1>
  <p class="leise"><?= e(implode(' · ', $teile)) ?></p>
</section>
<?php if ($konto !== null): ?>
<form method="post" action="/s/<?= e($code) ?>/oeffnen" class="knoepfe">
  <?= Formularschutz::feld() ?>
  <button class="knopf" type="submit">Nachricht öffnen</button>
</form>
<p class="leise">Mit dem Öffnen wird dein Code für dein Konto eingelöst. Danach findest du alles unter „Meine Stücke“, auf jedem Gerät. Für andere funktioniert der Code dann nicht mehr.</p>
<?php else: ?>
<div class="karte">
  <p style="margin:0 0 6px"><strong>Nur für registrierte Käufer</strong></p>
  <p class="leise" style="margin:0">Die Inhalte siehst du nach einer kurzen, kostenlosen Registrierung. Nur E-Mail und Passwort, kein Klarname.</p>
</div>
<div class="knoepfe">
  <a class="knopf" href="/konto/registrieren?weiter=<?= e($weiter) ?>">Kostenlos registrieren</a>
  <a class="knopf zweit" href="/konto/anmelden?weiter=<?= e($weiter) ?>">Ich habe schon ein Konto</a>
</div>
<?php endif; ?>
<?php elseif ($zustand === 'eingeloest'): ?>
<div class="symbol-gross" aria-hidden="true">✓</div>
<h1>Dieser Code wurde bereits eingelöst</h1>
<p>Die Nachricht zu diesem Stück wurde schon freigeschaltet. Sie gehört zu dem Konto, mit dem sie geöffnet wurde.</p>
<?php if ($konto === null): ?>
<p>Warst du das? Melde dich mit deinem Konto an.</p>
<div class="knoepfe"><a class="knopf" href="/konto/anmelden?weiter=<?= e($weiter) ?>">Anmelden</a></div>
<?php else: ?>
<p class="leise">Du bist mit einem anderen Konto angemeldet. Deine eigenen Stücke findest du unter <a href="/konto">Meine Stücke</a>.</p>
<?php endif; ?>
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
