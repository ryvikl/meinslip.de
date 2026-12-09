<?php
use MeinSlip\Http\Formularschutz;
/** @var array $medien @var array $stueck @var string $code @var int $weitere @var bool $mehrGezeigt @var bool $antwortGesendet @var ?string $fehler */
$name = (string) $stueck['pseudonym'];
$text = trim((string) $stueck['nachricht_text']);
?>
<section class="nachricht-kopf">
  <div class="vorzeile"><?= te('automat.code_dein_stueck') ?> <?= e((string) $stueck['artikelnummer']) ?></div>
  <h1><em><?= e($name) ?></em> <?= te('automat.nachricht_schreibt_dir') ?></h1>
</section>

<?php if ($text !== ''): ?>
<div class="brief"><?= e($text) ?></div>
<?php endif; ?>
<?php if (!empty($stueck['audio_datei'])): ?>
<div class="karte">
  <strong><?= te('automat.nachricht_sprachnachricht_von') ?> <?= e($name) ?></strong>
  <audio controls preload="metadata" controlslist="nodownload" src="/s/<?= e($code) ?>/audio"></audio>
</div>
<?php endif; ?>

<?php $bilder = array_values(array_filter($medien, fn ($m) => $m['art'] === 'bild')); $videos = array_values(array_filter($medien, fn ($m) => $m['art'] === 'video')); ?>
<?php if ($bilder !== []): ?>
<div class="galerie">
  <?php foreach ($bilder as $i => $m): ?>
  <a href="/s/<?= e($code) ?>/medien/<?= (int) $m['id'] ?>" target="_blank" rel="noopener"><img src="/s/<?= e($code) ?>/medien/<?= (int) $m['id'] ?>" alt="Bild <?= $i + 1 ?> von <?= e($name) ?>" loading="lazy"></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php foreach ($videos as $m): ?>
<div class="karte" style="padding:10px">
  <video controls playsinline preload="metadata" controlslist="nodownload" src="/s/<?= e($code) ?>/medien/<?= (int) $m['id'] ?>"></video>
</div>
<?php endforeach; ?>

<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>

<section class="abschnitt" id="mehr">
  <?php if ($mehrGezeigt): ?>
  <div class="karte">
    <h2><?= te('automat.nachricht_mehr_von') ?> <?= e($name) ?></h2>
    <?php if (trim((string) $stueck['vorstellung']) !== ''): ?><p class="mehrzeilig"><?= e((string) $stueck['vorstellung']) ?></p><?php endif; ?>
    <p><?= te($weitere === 0 ? 'automat.weitere_keins' : ($weitere === 1 ? 'automat.weitere_eins' : 'automat.weitere_mehr'), ['name' => $name, 'anzahl' => (string) $weitere]) ?></p>
    <p class="leise" style="margin:0"><?= te('automat.nachricht_wir_haben_dein_interesse') ?></p>
  </div>
  <?php else: ?>
  <form method="post" action="/s/<?= e($code) ?>/mehr">
    <?= Formularschutz::feld() ?>
    <button class="knopf zweit" type="submit"><?= te('automat.nachricht_mehr_von') ?> <?= e($name) ?></button>
  </form>
  <?php endif; ?>
</section>

<section class="abschnitt" id="antwort">
  <?php if ($antwortGesendet): ?>
  <div class="hinweis ok" role="status"><?= te('automat.nachricht_danke_deine_anfrage_ist') ?></div>
  <?php else: ?>
  <details class="karte">
    <summary style="cursor:pointer;font-weight:600;font-size:18px"><?= te('automat.nachricht_persoenliche_antwort_anfragen') ?></summary>
    <form method="post" action="/s/<?= e($code) ?>/antwort">
      <?= Formularschutz::feld() ?>
      <p class="leise" style="margin-top:12px"><?= te('automat.nachricht_wuenschst_du_dir_eine') ?> <?= e($name) ?><?= te('automat.nachricht_wir_leiten_deine_anfrage') ?></p>
      <label for="nachricht"><?= te('automat.nachricht_deine_nachricht') ?> <span class="leise"><?= te('automat.anbieterin_optional') ?></span></label>
      <textarea id="nachricht" name="nachricht" maxlength="1000"></textarea>
      <div class="knoepfe"><button class="knopf" type="submit"><?= te('automat.nachricht_anfrage_senden') ?></button></div>
    </form>
  </details>
  <?php endif; ?>
</section>
<p class="leise"><?= te('automat.nachricht_du_findest_dieses_stueck') ?> <a href="/konto"><?= te('automat.code_meine_stuecke') ?></a>.</p>
