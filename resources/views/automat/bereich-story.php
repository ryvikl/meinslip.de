<?php
use MeinSlip\Http\Formularschutz;
/** @var array $ich @var list<array<string,mixed>> $stories @var ?array $meldung */
?>
<p><a href="/mein-bereich">← <?= te('automatshop.zurueck_zum_bereich') ?></a></p>
<section class="nachricht-kopf"><h1><?= te('automatstory.neue') ?></h1><p class="leise"><?= te('automatstory.erklaerung') ?></p></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<form method="post" action="/mein-bereich/story" enctype="multipart/form-data" class="karte">
  <?= Formularschutz::feld() ?>
  <label for="bild"><?= te('automatstory.foto') ?></label>
  <input id="bild" name="bild" type="file" accept="image/jpeg,image/png,image/webp" required>
  <label for="text"><?= te('automatstory.text') ?> <span class="leise"><?= te('automatstory.text_kurz') ?></span></label>
  <input id="text" name="text" type="text" maxlength="200" placeholder="<?= te('automatstory.text_platzhalter') ?>">
  <button class="knopf" type="submit"><?= te('automatstory.teilen') ?></button>
</form>

<h2><?= te('automatstory.laufend') ?></h2>
<?php if ($stories === []): ?><p class="leer"><?= te('automatstory.keine') ?></p><?php endif; ?>
<ul class="story-eigene">
  <?php foreach ($stories as $s): $rest = max(0, 86400 - (time() - (int) strtotime((string) $s['angelegt_am'] . ' UTC'))); ?>
  <li class="karte">
    <img src="/mein-bereich/bild/story/<?= (int) $s['id'] ?>?g=480" alt="" loading="lazy">
    <div>
      <?php if (!empty($s['text'])): ?><p><?= e((string) $s['text']) ?></p><?php endif; ?>
      <p class="leise"><?= te('automatstory.blicke', ['anzahl' => (int) $s['blicke']]) ?> · <?= te('automatstory.noch', ['anzahl' => max(1, intdiv($rest, 3600))]) ?></p>
      <form method="post" action="/mein-bereich/story/<?= (int) $s['id'] ?>/loeschen"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit"><?= te('automatprofil.loeschen') ?></button></form>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
