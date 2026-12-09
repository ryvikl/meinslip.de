<?php
use MeinSlip\Http\Formularschutz;
/** @var array $medien @var array $stueck @var string $code @var int $weitere @var bool $mehrGezeigt @var bool $antwortGesendet @var ?string $fehler */
$name = (string) $stueck['pseudonym'];
$text = trim((string) $stueck['nachricht_text']);
?>
<section class="nachricht-kopf">
  <div class="vorzeile">Dein Stück · <?= e((string) $stueck['artikelnummer']) ?></div>
  <h1><em><?= e($name) ?></em> schreibt dir</h1>
</section>

<?php if ($text !== ''): ?>
<div class="brief"><?= e($text) ?></div>
<?php endif; ?>
<?php if (!empty($stueck['audio_datei'])): ?>
<div class="karte">
  <strong>Sprachnachricht von <?= e($name) ?></strong>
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
    <h2>Mehr von <?= e($name) ?></h2>
    <?php if (trim((string) $stueck['vorstellung']) !== ''): ?><p class="mehrzeilig"><?= e((string) $stueck['vorstellung']) ?></p><?php endif; ?>
    <p><?= $weitere > 0
        ? 'Gerade ' . ($weitere === 1 ? 'liegt noch ein weiteres Stück' : 'liegen noch ' . $weitere . ' weitere Stücke') . ' von ' . e($name) . ' im Automaten.'
        : 'Gerade liegt kein weiteres Stück von ' . e($name) . ' im Automaten. Schau bald wieder vorbei.' ?></p>
    <p class="leise" style="margin:0">Wir haben dein Interesse notiert.</p>
  </div>
  <?php else: ?>
  <form method="post" action="/s/<?= e($code) ?>/mehr">
    <?= Formularschutz::feld() ?>
    <button class="knopf zweit" type="submit">Mehr von <?= e($name) ?></button>
  </form>
  <?php endif; ?>
</section>

<section class="abschnitt" id="antwort">
  <?php if ($antwortGesendet): ?>
  <div class="hinweis ok" role="status">Danke! Deine Anfrage ist angekommen. Wir melden uns über die E-Mail-Adresse deines Kontos.</div>
  <?php else: ?>
  <details class="karte">
    <summary style="cursor:pointer;font-weight:600;font-size:18px">Persönliche Antwort anfragen</summary>
    <form method="post" action="/s/<?= e($code) ?>/antwort">
      <?= Formularschutz::feld() ?>
      <p class="leise" style="margin-top:12px">Wünschst du dir eine persönliche Antwort von <?= e($name) ?>? Wir leiten deine Anfrage weiter. Es gibt noch keinen Chat und keine Zahlung online.</p>
      <label for="nachricht">Deine Nachricht <span class="leise">(optional)</span></label>
      <textarea id="nachricht" name="nachricht" maxlength="1000"></textarea>
      <div class="knoepfe"><button class="knopf" type="submit">Anfrage senden</button></div>
    </form>
  </details>
  <?php endif; ?>
</section>
<p class="leise">Du findest dieses Stück jederzeit unter <a href="/konto">Meine Stücke</a>.</p>
