<?php
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Http\Formularschutz;
/** @var array $stueck @var array $medien @var bool $bearbeitbar @var ?string $fehler @var ?array $meldung */
$id = (int) $stueck['id'];
?>
<p><a href="/mein-bereich"><?= te('automatbereich.zurueck') ?></a></p>
<section class="nachricht-kopf">
  <div class="vorzeile"><?= e(Stuecke::STATUS[$stueck['status']] ?? $stueck['status']) ?><?= $stueck['standort_name'] ? ' · ' . e((string) $stueck['standort_name']) : '' ?></div>
  <h1><?= te('automatadmin.stueck_titel', ['nummer' => (string) $stueck['artikelnummer']]) ?></h1>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>

<?php if (!empty($stueck['artikel_id'])): ?>
<div class="karte">
  <p><strong><?= e((string) ($stueck['artikel_titel'] ?? '')) ?></strong><br><span class="leise"><?= te('automatbereich.stueck_hinweis_' . $stueck['status']) ?></span></p>
  <div class="zeile-knoepfe">
    <a class="knopf klein zweit" href="/mein-bereich/stuecke/<?= $id ?>/etikett" target="_blank" rel="noopener"><?= te('automatbereich.automat_etikett') ?></a>
    <a class="knopf klein zweit" href="/mein-bereich/artikel/<?= (int) $stueck['artikel_id'] ?>#automat"><?= te('automatbereich.automat_zum_artikel') ?></a>
  </div>
</div>
<?php endif; ?>
<?php if ($bearbeitbar): ?>
<p class="leise"><?= te('automatbereich.bearbeiten_hinweis') ?></p>
<form method="post" enctype="multipart/form-data" action="/mein-bereich/stuecke/<?= $id ?>" class="karte" data-sichern>
  <?= Formularschutz::feld() ?>
  <label for="nachricht_text"><?= te('automatbereich.deine_nachricht') ?></label>
  <textarea id="nachricht_text" name="nachricht_text" maxlength="5000" style="min-height:200px"><?= e((string) $stueck['nachricht_text']) ?></textarea>
  <label for="audio"><?= te('automatadmin.stueck_sprachnachricht') ?> <span class="leise"><?= te('automatadmin.stueck_mp3_m4a_aac_ogg') ?></span></label>
  <input id="audio" name="audio" type="file" accept="audio/*,.m4a,.mp3,.wav,.ogg,.webm,.aac">
  <label for="bilder"><?= te('automatadmin.stueck_fotos') ?> <span class="leise"><?= te('automatadmin.stueck_jpeg_png_webp_mehrere') ?></span></label>
  <input id="bilder" name="bilder[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
  <label for="video"><?= te('automatadmin.stueck_video') ?> <span class="leise"><?= te('automatadmin.stueck_mp4_mov_webm_max') ?></span></label>
  <input id="video" name="video" type="file" accept="video/mp4,video/quicktime,video/webm">
  <p class="leise"><?= te('automatbereich.fotos_hinweis') ?></p>
  <div class="knoepfe"><button class="knopf" type="submit" data-sichern-knopf><?= te('automatbereich.speichern') ?></button></div>
</form>
<?php else: ?>
<section class="karte">
  <h2><?= te('automatbereich.deine_nachricht') ?></h2>
  <?php if (trim((string) $stueck['nachricht_text']) !== ''): ?><p class="mehrzeilig"><?= e((string) $stueck['nachricht_text']) ?></p><?php endif; ?>
  <p class="leise" style="margin:0"><?= te('automatbereich.gesperrt_hinweis') ?></p>
</section>
<?php endif; ?>

<?php if ($stueck['audio_datei']): ?>
<section class="karte">
  <h2><?= te('automatadmin.stueck_sprachnachricht') ?></h2>
  <audio controls preload="metadata" src="/mein-bereich/stuecke/<?= $id ?>/audio" style="width:100%"></audio>
  <?php if ($bearbeitbar): ?>
  <form method="post" action="/mein-bereich/stuecke/<?= $id ?>/audio-loeschen" style="margin-top:10px"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit" data-frage="<?= te('automatadmin.frage_audio_weg') ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatadmin.stueck_audiodatei_entfernen') ?></button></form>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($medien !== []): ?>
<section class="karte">
  <h2><?= te('automatadmin.stueck_bilder_und_videos') ?></h2>
  <div class="admin-medien">
  <?php foreach ($medien as $m): ?>
    <div>
      <?php if ($m['art'] === 'bild'): ?>
      <img src="/mein-bereich/medien/<?= (int) $m['id'] ?>" alt="<?= te('automatadmin.stueck_bild') ?>" loading="lazy">
      <?php else: ?>
      <video controls preload="metadata" src="/mein-bereich/medien/<?= (int) $m['id'] ?>"></video>
      <?php endif; ?>
      <?php if ($bearbeitbar): ?>
      <form method="post" action="/mein-bereich/medien/<?= (int) $m['id'] ?>/loeschen"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit" data-frage="<?= te('automatadmin.frage_datei_weg') ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatadmin.stueck_entfernen') ?></button></form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
