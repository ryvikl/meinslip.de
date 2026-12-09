<?php
use MeinSlip\Http\Formularschutz;
/** @var array $zahlen @var int $anfragenOffen @var int $bewerbungenOffen @var array $einstellungen @var ?string $vorschauLink @var int $testdaten @var int $konten @var string $umgebung */
$live = $einstellungen['veroeffentlicht'] === '1';
?>
<h1>Übersicht</h1>

<section class="karte">
  <div class="zeile" style="justify-content:space-between">
    <div>
      <h2 style="margin:0">Website veröffentlichen</h2>
      <p class="leise" style="margin:4px 0 0"><?= $live
        ? 'Die Website ist öffentlich erreichbar.'
        : 'Besucher sehen „Bald verfügbar“. Du siehst die echte Seite, solange du angemeldet bist.' ?></p>
    </div>
    <span class="marke-klein <?= $live ? 'gut' : 'warn' ?>"><?= $live ? 'Öffentlich' : 'Nicht veröffentlicht' ?></span>
  </div>
  <form method="post" action="/admin/veroeffentlichen" style="margin-top:14px">
    <?= Formularschutz::feld() ?>
    <input type="hidden" name="veroeffentlicht" value="<?= $live ? '0' : '1' ?>">
    <button class="knopf klein <?= $live ? 'zweit' : '' ?>" type="submit"
      onclick="return confirm('<?= $live ? 'Website wieder auf „Bald verfügbar“ stellen?' : 'Website jetzt für alle veröffentlichen?' ?>')">
      <?= $live ? 'Veröffentlichung zurücknehmen' : 'Website jetzt veröffentlichen' ?>
    </button>
  </form>
  <?php if ($vorschauLink !== null): ?>
  <p style="margin:16px 0 0" class="leise">Vorschau-Link fürs Handy (ohne Anmeldung, zeigt auch Testdaten):<br><span class="code"><?= e($vorschauLink) ?></span></p>
  <?php endif; ?>
</section>

<div class="raster">
  <a class="zahl" href="/admin/stuecke?status=entwurf" style="text-decoration:none"><strong><?= (int) $zahlen['entwurf'] ?></strong><span>Entwürfe</span></a>
  <a class="zahl" href="/admin/stuecke?status=im_automat" style="text-decoration:none"><strong><?= (int) $zahlen['im_automat'] ?></strong><span>Im Automaten</span></a>
  <a class="zahl" href="/admin/stuecke?status=verkauft" style="text-decoration:none"><strong><?= (int) $zahlen['verkauft'] ?></strong><span>Verkauft</span></a>
  <div class="zahl"><strong><?= (int) $zahlen['eingeloest'] ?></strong><span>Codes eingelöst</span></div>
  <div class="zahl"><strong><?= $konten ?></strong><span>Käuferkonten</span></div>
  <a class="zahl" href="/admin/anfragen" style="text-decoration:none"><strong><?= $anfragenOffen ?></strong><span>Offene Anfragen</span></a>
  <a class="zahl" href="/admin/bewerbungen" style="text-decoration:none"><strong><?= $bewerbungenOffen ?></strong><span>Neue Bewerbungen</span></a>
</div>

<section class="karte">
  <h2>Schnellzugriff</h2>
  <div class="zeile">
    <a class="knopf klein" href="/admin/stuecke/neu">Neues Stück</a>
    <a class="knopf klein zweit" href="/admin/anbieterinnen/neu">Neue Anbieterin</a>
    <a class="knopf klein zweit" href="/admin/einstellungen">Preis, Standort, Zeiten</a>
    <a class="knopf klein zweit" href="/admin/passwort">Passwort ändern</a>
  </div>
</section>

<section class="karte">
  <h2>Testdaten</h2>
  <p class="leise">Testprofile und Testnachrichten sind nur in der Vorschau sichtbar. Für Besucher verhalten sich ihre QR-Codes wie unbekannte Codes. Vor dem Start trotzdem löschen.</p>
  <div class="zeile">
    <?php if ($umgebung !== 'produktion'): ?>
    <form method="post" action="/admin/testdaten" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="aktion" value="anlegen"><button class="knopf klein zweit" type="submit">Testdaten anlegen</button></form>
    <?php endif; ?>
    <?php if ($testdaten > 0): ?>
    <form method="post" action="/admin/testdaten" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="aktion" value="loeschen"><button class="knopf klein zweit" type="submit" onclick="return confirm('Alle Testdaten löschen?')"><?= $testdaten ?> Testeinträge löschen</button></form>
    <?php else: ?>
    <span class="leise">Keine Testdaten vorhanden.</span>
    <?php endif; ?>
  </div>
</section>
