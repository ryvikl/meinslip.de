<?php
use MeinSlip\Http\Formularschutz;
/** @var array $w @var string $art @var string $bezugOrdner @var int $bezugUid @var string $zitat @var array $weiterAnhaenge @var array $signaturen @var string $absender @var ?string $fehler */
$v = static fn (string $k): string => e((string) ($w[$k] ?? ''));
$titel = match ($art) { 'antworten' => 'automatmail.antworten', 'allen' => 'automatmail.allen_antworten', 'weiter' => 'automatmail.weiterleiten', default => 'automatmail.neue_mail' };
$mitKopie = ($w['cc'] ?? '') !== '' || ($w['bcc'] ?? '') !== '';
?>
<p style="margin-top:20px"><a href="/admin/mail">← <?= te('automatmail.postfach') ?></a></p>
<h1><?= te($titel) ?></h1>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/admin/mail/senden" enctype="multipart/form-data" class="karte post-schreiben">
  <?= Formularschutz::feld() ?>
  <input type="hidden" name="art" value="<?= e($art) ?>">
  <input type="hidden" name="bezug_ordner" value="<?= e($bezugOrdner) ?>">
  <input type="hidden" name="bezug_uid" value="<?= $bezugUid ?>">
  <p class="leise" style="margin:0"><?= te('automatmail.absender_info', ['absender' => $absender]) ?></p>

  <label for="an"><?= te('automatmail.feld_an') ?></label>
  <input id="an" name="an" type="text" required value="<?= $v('an') ?>" autocomplete="off" aria-describedby="an-hinweis">
  <p class="leise" id="an-hinweis" style="margin:4px 0 0"><?= te('automatmail.adressen_hinweis') ?></p>
  <details<?= $mitKopie ? ' open' : '' ?>><summary class="leise" style="margin-top:10px;cursor:pointer"><?= te('automatmail.cc_bcc') ?></summary>
    <label for="cc"><?= te('automatmail.feld_cc') ?></label>
    <input id="cc" name="cc" type="text" value="<?= $v('cc') ?>" autocomplete="off">
    <label for="bcc"><?= te('automatmail.feld_bcc') ?></label>
    <input id="bcc" name="bcc" type="text" value="<?= $v('bcc') ?>" autocomplete="off">
  </details>

  <label for="betreff"><?= te('automatmail.feld_betreff') ?></label>
  <input id="betreff" name="betreff" type="text" required maxlength="200" value="<?= $v('betreff') ?>">

  <label for="text"><?= te('automatmail.nachricht') ?></label>
  <textarea id="text" name="text"<?= $art !== '' ? ' autofocus' : '' ?>><?= $v('text') ?></textarea>

  <label for="signatur_id"><?= te('automatmail.signatur') ?></label>
  <select id="signatur_id" name="signatur_id" style="max-width:320px">
    <option value=""><?= te('automatmail.keine_signatur') ?></option>
    <?php foreach ($signaturen as $s): ?>
    <option value="<?= (int) $s['id'] ?>"<?= (string) $s['id'] === (string) ($w['signatur_id'] ?? '') ? ' selected' : '' ?>><?= e((string) $s['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <?php foreach ($signaturen as $s): ?>
  <pre class="post-zitat" data-signatur="<?= (int) $s['id'] ?>"<?= (string) $s['id'] === (string) ($w['signatur_id'] ?? '') ? '' : ' hidden' ?>>-- 
<?= e((string) $s['text']) ?></pre>
  <?php endforeach; ?>

  <?php if ($zitat !== ''): ?>
    <?php if ($art === 'weiter'): ?>
    <p class="leise" style="margin:16px 0 0"><?= te('automatmail.vorschau_zitat') ?></p>
    <?php else: ?>
    <label class="haken"><input type="checkbox" name="zitat" value="1" <?= ($w['zitat'] ?? '1') === '1' ? 'checked' : '' ?>><span><?= te('automatmail.zitat_anhaengen') ?></span></label>
    <?php endif; ?>
    <pre class="post-zitat"><?= e($zitat) ?></pre>
  <?php endif; ?>

  <?php if ($weiterAnhaenge !== []): ?>
  <p style="margin:16px 0 0"><?= te('automatmail.weiter_anhaenge') ?></p>
  <?php foreach ($weiterAnhaenge as $i => $a): ?>
  <label class="haken"><input type="checkbox" name="weiter_anhang[]" value="<?= (int) $i ?>" checked><span><?= e((string) $a['name']) ?></span></label>
  <?php endforeach; ?>
  <?php endif; ?>

  <label for="anhaenge"><?= te('automatmail.dateien_anhaengen') ?> <span class="leise"><?= te('automatmail.dateien_hinweis') ?></span></label>
  <input id="anhaenge" name="anhaenge[]" type="file" multiple>

  <div class="zeile" style="margin-top:20px">
    <button class="knopf" type="submit" style="max-width:220px"><?= te('automatmail.senden') ?></button>
    <a class="knopf zweit" href="/admin/mail" style="max-width:220px"><?= te('automatmail.verwerfen') ?></a>
  </div>
</form>
<script>
document.getElementById('signatur_id').addEventListener('change', function (e) {
  document.querySelectorAll('[data-signatur]').forEach(function (el) { el.hidden = el.dataset.signatur !== e.target.value; });
});
</script>
