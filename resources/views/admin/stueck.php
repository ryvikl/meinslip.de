<?php
use MeinSlip\Domain\Automat\Anfragen;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $medien @var ?string $kaeufer @var ?array $stueck @var array $w @var array $anbieterinnen @var ?string $fehler @var array $ereignisse @var array $anfragen @var ?string $url */
$v = static fn (string $k): string => e((string) ($w[$k] ?? ''));
$preis = isset($w['preis']) ? (string) $w['preis'] : (isset($w['preis_cent']) && is_numeric($w['preis_cent']) ? number_format(((int) $w['preis_cent']) / 100, 2, ',', '') : '');
$ereignisText = ['aufgerufen' => 'Seite aufgerufen (nicht eingelöst)', 'eingeloest' => 'Code eingelöst', 'erneut_geoeffnet' => 'Nachricht erneut geöffnet', 'bereits_eingeloest' => 'Aufruf von anderem Gerät, abgewiesen'];
?>
<h1><?= $stueck === null ? 'Neues Stück' : 'Stück ' . e((string) $stueck['artikelnummer']) ?>
<?php if ($stueck !== null && (int) $stueck['ist_test']): ?><span class="marke-klein test">Test</span><?php endif; ?></h1>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>

<?php if ($stueck !== null): ?>
<section class="karte">
  <div class="zeile" style="justify-content:space-between">
    <div>
      <strong>Status: <?= e(Stuecke::STATUS[$stueck['status']] ?? $stueck['status']) ?></strong>
      <p class="leise" style="margin:4px 0 0">
        <?= $stueck['eingeloest_am'] ? 'Code eingelöst am ' . e(Zeit::anzeigen((string) $stueck['eingeloest_am'])) . ($kaeufer ? ' von ' . e((string) $kaeufer) : '') : 'Code noch nicht eingelöst' ?>
        <?= $stueck['im_automat_am'] ? ' · im Automaten seit ' . e(Zeit::anzeigen((string) $stueck['im_automat_am'])) : '' ?>
      </p>
    </div>
    <div class="zeile">
      <?php foreach (Stuecke::STATUS as $wert => $text): if ($wert === $stueck['status']) continue; ?>
      <form method="post" action="/admin/stuecke/<?= (int) $stueck['id'] ?>/status" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="status" value="<?= e($wert) ?>"><button class="knopf klein zweit" type="submit"><?= e($text) ?></button></form>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="karte">
  <h2>QR-Code</h2>
  <p class="code"><?= e((string) $url) ?></p>
  <div class="zeile">
    <a class="knopf klein" href="/admin/etiketten?ids=<?= (int) $stueck['id'] ?>" target="_blank" rel="noopener">Etikett drucken</a>
    <a class="knopf klein zweit" href="/s/<?= e((string) $stueck['code']) ?>" target="_blank" rel="noopener">Kundenseite ansehen</a>
    <?php if (!$stueck['eingeloest_am']): ?>
    <form method="post" action="/admin/stuecke/<?= (int) $stueck['id'] ?>/code" class="inline"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit" onclick="return confirm('Neuen Code erzeugen? Das alte Etikett wird ungültig.')">Neuen Code erzeugen</button></form>
    <?php endif; ?>
  </div>
  <p class="leise" style="margin:10px 0 0">Das Ansehen der Kundenseite löst den Code nicht ein. Eingelöst wird nur mit „Nachricht öffnen“.</p>
</section>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" action="/admin/stuecke/<?= $stueck === null ? 'neu' : (int) $stueck['id'] ?>">
  <?= Formularschutz::feld() ?>
  <div class="zwei-spalten">
    <section class="karte">
      <h2>Angaben</h2>
      <label for="anbieterin_id">Anbieterin</label>
      <select id="anbieterin_id" name="anbieterin_id" required>
        <option value="">Bitte wählen</option>
        <?php foreach ($anbieterinnen as $a): ?>
        <option value="<?= (int) $a['id'] ?>" <?= (int) ($w['anbieterin_id'] ?? 0) === (int) $a['id'] ? 'selected' : '' ?>><?= e((string) $a['pseudonym']) ?><?= $a['alter_status'] !== 'geprueft' ? ' (nicht geprüft)' : '' ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($anbieterinnen === []): ?><p class="leise">Lege zuerst eine <a href="/admin/anbieterinnen/neu">Anbieterin</a> an.</p><?php endif; ?>
      <label for="artikelnummer">Artikelnummer</label>
      <input id="artikelnummer" name="artikelnummer" type="text" maxlength="30" value="<?= $v('artikelnummer') ?>">
      <label for="preis">Preis (€)</label>
      <input id="preis" name="preis" type="text" inputmode="decimal" required value="<?= e((string) $preis) ?>">
      <label for="fach">Fach im Automaten <span class="leise">(optional)</span></label>
      <input id="fach" name="fach" type="text" maxlength="20" value="<?= $v('fach') ?>">
      <label for="notiz_intern">Interne Notiz</label>
      <textarea id="notiz_intern" name="notiz_intern" maxlength="2000" style="min-height:80px"><?= $v('notiz_intern') ?></textarea>
    </section>
    <section class="karte">
      <h2>Nachricht</h2>
      <label for="nachricht_text">Text <span class="leise">(optional, wenn Audio vorhanden)</span></label>
      <textarea id="nachricht_text" name="nachricht_text" maxlength="5000" style="min-height:200px"><?= $v('nachricht_text') ?></textarea>
      <label for="audio">Sprachnachricht <span class="leise">(MP3, M4A, AAC, OGG, WebM, WAV · max. 25 MB)</span></label>
      <input id="audio" name="audio" type="file" accept="audio/*,.m4a,.mp3,.wav,.ogg,.webm,.aac">
      <label for="bilder">Fotos <span class="leise">(JPEG, PNG, WebP · mehrere möglich · Standortdaten werden entfernt)</span></label>
      <input id="bilder" name="bilder[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
      <label for="video">Video <span class="leise">(MP4, MOV, WebM · max. 200 MB · Metadaten bleiben erhalten, Ortung vorher ausschalten)</span></label>
      <input id="video" name="video" type="file" accept="video/mp4,video/quicktime,video/webm">
      <?php if ($stueck !== null && $stueck['audio_datei']): ?>
      <audio controls preload="metadata" src="/admin/stuecke/<?= (int) $stueck['id'] ?>/audio"></audio>
      <p class="leise">Eine neue Datei ersetzt die vorhandene.</p>
      <?php endif; ?>
    </section>
  </div>
  <button class="knopf" type="submit" style="max-width:320px">Speichern</button>
</form>
<?php if ($stueck !== null && $stueck['audio_datei']): ?>
<form method="post" action="/admin/stuecke/<?= (int) $stueck['id'] ?>/audio-loeschen" style="margin-top:10px"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit" onclick="return confirm('Audiodatei entfernen?')">Audiodatei entfernen</button></form>
<?php endif; ?>

<?php if ($medien !== []): ?>
<section class="karte" style="margin-top:24px">
  <h2>Bilder und Videos</h2>
  <div class="admin-medien">
  <?php foreach ($medien as $m): ?>
    <div>
      <?php if ($m['art'] === 'bild'): ?>
      <img src="/admin/medien/<?= (int) $m['id'] ?>" alt="Bild" loading="lazy">
      <?php else: ?>
      <video controls preload="metadata" src="/admin/medien/<?= (int) $m['id'] ?>"></video>
      <?php endif; ?>
      <form method="post" action="/admin/medien/<?= (int) $m['id'] ?>/loeschen"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit" onclick="return confirm('Datei entfernen?')">Entfernen</button></form>
    </div>
  <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php if ($stueck !== null): ?>
<div class="zwei-spalten" style="margin-top:24px">
  <section class="karte">
    <h2>Anfragen zu diesem Stück</h2>
    <?php if ($anfragen === []): ?><p class="leise">Keine.</p><?php endif; ?>
    <?php foreach ($anfragen as $q): ?>
    <p><strong><?= e(Anfragen::ARTEN[$q['art']] ?? $q['art']) ?></strong> · <?= e(Zeit::anzeigen((string) $q['angelegt_am'])) ?><?= (int) $q['erledigt'] ? ' · erledigt' : '' ?><br>
      <?php if (trim((string) $q['nachricht']) !== ''): ?><span class="mehrzeilig"><?= e((string) $q['nachricht']) ?></span><br><?php endif; ?>
      <?php if ($q['konto_email'] ?? $q['kontakt']): ?><span class="leise">Kontakt: <?= e((string) ($q['konto_email'] ?? $q['kontakt'])) ?></span><?php endif; ?></p>
    <?php endforeach; ?>
  </section>
  <section class="karte">
    <h2>Protokoll</h2>
    <?php if ($ereignisse === []): ?><p class="leise">Noch keine Aufrufe.</p><?php endif; ?>
    <ul style="padding-left:18px;margin:0">
    <?php foreach ($ereignisse as $ev): ?><li><?= e(Zeit::anzeigen((string) $ev['angelegt_am'])) ?> · <?= e($ereignisText[$ev['art']] ?? $ev['art']) ?></li><?php endforeach; ?>
    </ul>
  </section>
</div>
<?php endif; ?>
