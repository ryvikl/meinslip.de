<?php
use MeinSlip\Http\Formularschutz;
/** @var ?array $signatur @var array $w @var ?string $fehler */
?>
<p><a href="/admin/mail/signaturen">← <?= te('automatmail.signaturen') ?></a></p>
<h1><?= $signatur === null ? te('automatmail.neue_signatur') : e((string) $signatur['name']) ?></h1>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/admin/mail/signaturen/<?= $signatur === null ? 'neu' : (int) $signatur['id'] ?>" class="karte"<?= $signatur === null ? '' : ' data-sichern' ?>>
  <?= Formularschutz::feld() ?>
  <label for="name"><?= te('automatmail.name') ?></label>
  <input id="name" name="name" type="text" maxlength="80" required value="<?= e((string) ($w['name'] ?? '')) ?>">
  <label for="text"><?= te('automatmail.text') ?></label>
  <textarea id="text" name="text" maxlength="2000" style="min-height:180px"><?= e((string) ($w['text'] ?? '')) ?></textarea>
  <label class="haken"><input type="checkbox" name="ist_standard" value="1" <?= !empty($w['ist_standard']) ? 'checked' : '' ?>><span><?= te('automatmail.als_standard') ?></span></label>
  <button class="knopf" type="submit" style="max-width:320px"<?= $signatur === null ? '' : ' data-sichern-knopf' ?>><?= te('automatmail.speichern') ?></button>
</form>
<?php if ($signatur !== null): ?>
<form method="post" action="/admin/mail/signaturen/<?= (int) $signatur['id'] ?>/loeschen" style="margin-top:12px"><?= Formularschutz::feld() ?>
  <button class="knopf klein zweit" type="submit" data-frage="<?= te('automatmail.frage_signatur_weg') ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatmail.signatur_loeschen') ?></button>
</form>
<?php endif; ?>
