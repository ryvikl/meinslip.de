<?php
use MeinSlip\Domain\Automat\Anfragen;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $medien @var ?string $kaeufer @var ?array $stueck @var array $w @var array $anbieterinnen @var array $standorte @var ?string $fehler @var array $ereignisse @var array $anfragen @var ?string $url */
$v = static fn (string $k): string => e((string) ($w[$k] ?? ''));
$preis = isset($w['preis']) ? (string) $w['preis'] : (isset($w['preis_cent']) && is_numeric($w['preis_cent']) ? number_format(((int) $w['preis_cent']) / 100, 2, ',', '') : '');
$ereignisText = ['aufgerufen' => t('automatadmin.ev_aufgerufen'), 'eingeloest' => t('automatadmin.ev_eingeloest'), 'erneut_geoeffnet' => t('automatadmin.ev_erneut'), 'bereits_eingeloest' => t('automatadmin.ev_abgewiesen')];
?>
<h1><?= $stueck === null ? te('automatadmin.stueck_neu') : te('automatadmin.stueck_titel', ['nummer' => (string) $stueck['artikelnummer']]) ?>
<?php if ($stueck !== null && (int) $stueck['ist_test']): ?><span class="marke-klein test"><?= te('automatadmin.anbieterin_test') ?></span><?php endif; ?></h1>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>

<?php if ($stueck !== null): ?>
<section class="karte">
  <div class="zeile" style="justify-content:space-between">
    <div>
      <strong><?= te('automatadmin.stueck_status') ?> <?= e(Stuecke::STATUS[$stueck['status']] ?? $stueck['status']) ?></strong>
      <p class="leise" style="margin:4px 0 0">
        <?= $stueck['eingeloest_am'] ? te('automatadmin.eingeloest_am', ['zeit' => Zeit::anzeigen((string) $stueck['eingeloest_am'])]) . ($kaeufer ? te('automatadmin.eingeloest_von', ['konto' => (string) $kaeufer]) : '') : te('automatadmin.nicht_eingeloest') ?>
        <?= $stueck['standort_name'] ? ' · ' . e((string) $stueck['standort_name']) : '' ?>
        <?= $stueck['im_automat_am'] ? te('automatadmin.im_automat_seit', ['zeit' => Zeit::anzeigen((string) $stueck['im_automat_am'])]) : '' ?>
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
  <h2><?= te('automatadmin.etiketten_qr_code') ?></h2>
  <p class="code"><?= e((string) $url) ?></p>
  <div class="zeile">
    <a class="knopf klein" href="/admin/etiketten?ids=<?= (int) $stueck['id'] ?>" target="_blank" rel="noopener"><?= te('automatadmin.stueck_etikett_drucken') ?></a>
    <a class="knopf klein zweit" href="/s/<?= e((string) $stueck['code']) ?>" target="_blank" rel="noopener"><?= te('automatadmin.stueck_kundenseite_ansehen') ?></a>
    <?php if (!$stueck['eingeloest_am']): ?>
    <form method="post" action="/admin/stuecke/<?= (int) $stueck['id'] ?>/code" class="inline"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit" data-frage="<?= te('automatadmin.frage_code_neu') ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatadmin.stueck_neuen_code_erzeugen') ?></button></form>
    <?php endif; ?>
  </div>
  <p class="leise" style="margin:10px 0 0"><?= te('automatadmin.stueck_das_ansehen_der_kundenseite') ?></p>
</section>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" action="/admin/stuecke/<?= $stueck === null ? 'neu' : (int) $stueck['id'] ?>"<?= $stueck === null ? '' : ' data-sichern' ?>>
  <?= Formularschutz::feld() ?>
  <div class="zwei-spalten">
    <section class="karte">
      <h2><?= te('automatadmin.stueck_angaben') ?></h2>
      <label for="anbieterin_id"><?= te('automatadmin.anfragen_anbieterin') ?></label>
      <select id="anbieterin_id" name="anbieterin_id" required>
        <option value=""><?= te('automatadmin.stueck_bitte_waehlen') ?></option>
        <?php foreach ($anbieterinnen as $a): ?>
        <option value="<?= (int) $a['id'] ?>" <?= (int) ($w['anbieterin_id'] ?? 0) === (int) $a['id'] ? 'selected' : '' ?>><?= e((string) $a['pseudonym']) ?><?= $a['alter_status'] !== 'geprueft' ? ' (nicht geprüft)' : '' ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($anbieterinnen === []): ?><p class="leise"><?= te('automatadmin.stueck_lege_zuerst_eine') ?> <a href="/admin/anbieterinnen/neu"><?= te('automatadmin.anfragen_anbieterin') ?></a> <?= te('automatadmin.stueck_an') ?></p><?php endif; ?>
      <label for="standort_id"><?= te('automatbereich.automat_label') ?></label>
      <select id="standort_id" name="standort_id">
        <option value="0"><?= te('automatbereich.noch_offen') ?></option>
        <?php foreach ($standorte as $o): ?>
        <option value="<?= (int) $o['id'] ?>" <?= (int) ($w['standort_id'] ?? 0) === (int) $o['id'] ? 'selected' : '' ?>><?= e((string) $o['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <label for="artikelnummer"><?= te('automatadmin.stueck_artikelnummer') ?></label>
      <input id="artikelnummer" name="artikelnummer" type="text" maxlength="30" value="<?= $v('artikelnummer') ?>">
      <label for="preis"><?= te('automatadmin.stueck_preis') ?></label>
      <input id="preis" name="preis" type="text" inputmode="decimal" required value="<?= e((string) $preis) ?>">
      <label for="fach"><?= te('automatadmin.stueck_fach_im_automaten') ?> <span class="leise"><?= te('automatadmin.einstellungen_optional') ?></span></label>
      <input id="fach" name="fach" type="text" maxlength="20" value="<?= $v('fach') ?>">
      <label for="notiz_intern"><?= te('automatadmin.stueck_interne_notiz') ?></label>
      <textarea id="notiz_intern" name="notiz_intern" maxlength="2000" style="min-height:80px"><?= $v('notiz_intern') ?></textarea>
    </section>
    <section class="karte">
      <h2><?= te('automatadmin.bewerbungen_nachricht') ?></h2>
      <label for="nachricht_text"><?= te('automatadmin.stueck_text') ?> <span class="leise"><?= te('automatadmin.stueck_optional_wenn_audio_vorhanden') ?></span></label>
      <textarea id="nachricht_text" name="nachricht_text" maxlength="5000" style="min-height:200px"><?= $v('nachricht_text') ?></textarea>
      <label for="audio"><?= te('automatadmin.stueck_sprachnachricht') ?> <span class="leise"><?= te('automatadmin.stueck_mp3_m4a_aac_ogg') ?></span></label>
      <input id="audio" name="audio" type="file" accept="audio/*,.m4a,.mp3,.wav,.ogg,.webm,.aac">
      <label for="bilder"><?= te('automatadmin.stueck_fotos') ?> <span class="leise"><?= te('automatadmin.stueck_jpeg_png_webp_mehrere') ?></span></label>
      <input id="bilder" name="bilder[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
      <label for="video"><?= te('automatadmin.stueck_video') ?> <span class="leise"><?= te('automatadmin.stueck_mp4_mov_webm_max') ?></span></label>
      <input id="video" name="video" type="file" accept="video/mp4,video/quicktime,video/webm">
      <?php if ($stueck !== null && $stueck['audio_datei']): ?>
      <audio controls preload="metadata" src="/admin/stuecke/<?= (int) $stueck['id'] ?>/audio"></audio>
      <p class="leise"><?= te('automatadmin.stueck_eine_neue_datei_ersetzt') ?></p>
      <?php endif; ?>
    </section>
  </div>
  <button class="knopf" type="submit" style="max-width:320px"<?= $stueck === null ? '' : ' data-sichern-knopf' ?>><?= te('automatadmin.anbieterin_speichern') ?></button>
</form>
<?php if ($stueck !== null && $stueck['audio_datei']): ?>
<form method="post" action="/admin/stuecke/<?= (int) $stueck['id'] ?>/audio-loeschen" style="margin-top:10px"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit" data-frage="<?= te('automatadmin.frage_audio_weg') ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatadmin.stueck_audiodatei_entfernen') ?></button></form>
<?php endif; ?>

<?php if ($medien !== []): ?>
<section class="karte" style="margin-top:24px">
  <h2><?= te('automatadmin.stueck_bilder_und_videos') ?></h2>
  <div class="admin-medien">
  <?php foreach ($medien as $m): ?>
    <div>
      <?php if ($m['art'] === 'bild'): ?>
      <img src="/admin/medien/<?= (int) $m['id'] ?>" alt="<?= te('automatadmin.stueck_bild') ?>" loading="lazy">
      <?php else: ?>
      <video controls preload="metadata" src="/admin/medien/<?= (int) $m['id'] ?>"></video>
      <?php endif; ?>
      <form method="post" action="/admin/medien/<?= (int) $m['id'] ?>/loeschen"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit" data-frage="<?= te('automatadmin.frage_datei_weg') ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatadmin.stueck_entfernen') ?></button></form>
    </div>
  <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php if ($stueck !== null): ?>
<div class="zwei-spalten" style="margin-top:24px">
  <section class="karte">
    <h2><?= te('automatadmin.stueck_anfragen_zu_diesem_stueck') ?></h2>
    <?php if ($anfragen === []): ?><p class="leise"><?= te('automatadmin.stueck_keine') ?></p><?php endif; ?>
    <?php foreach ($anfragen as $q): ?>
    <p><strong><?= e(Anfragen::ARTEN[$q['art']] ?? $q['art']) ?></strong> · <?= e(Zeit::anzeigen((string) $q['angelegt_am'])) ?><?= (int) $q['erledigt'] ? ' · erledigt' : '' ?><br>
      <?php if (trim((string) $q['nachricht']) !== ''): ?><span class="mehrzeilig"><?= e((string) $q['nachricht']) ?></span><br><?php endif; ?>
      <?php if ($q['konto_email'] ?? $q['kontakt']): ?><span class="leise"><?= te('automatadmin.anfragen_kontakt') ?> <?= e((string) ($q['konto_email'] ?? $q['kontakt'])) ?></span><?php endif; ?></p>
    <?php endforeach; ?>
  </section>
  <section class="karte">
    <h2><?= te('automatadmin.stueck_protokoll') ?></h2>
    <?php if ($ereignisse === []): ?><p class="leise"><?= te('automatadmin.stueck_noch_keine_aufrufe') ?></p><?php endif; ?>
    <ul style="padding-left:18px;margin:0">
    <?php foreach ($ereignisse as $ev): ?><li><?= e(Zeit::anzeigen((string) $ev['angelegt_am'])) ?> · <?= e($ereignisText[$ev['art']] ?? $ev['art']) ?></li><?php endforeach; ?>
    </ul>
  </section>
</div>
<?php endif; ?>
