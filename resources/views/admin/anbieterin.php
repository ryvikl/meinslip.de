<?php
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var ?array $anbieterin @var array $w @var ?string $fehler @var array $stuecke */
$v = static fn (string $k): string => e((string) ($w[$k] ?? ''));
?>
<h1><?= $anbieterin === null ? te('automatadmin.anbieterin_neu') : e((string) $anbieterin['pseudonym']) ?>
<?php if ($anbieterin !== null && (int) $anbieterin['ist_test']): ?><span class="marke-klein test"><?= te('automatadmin.anbieterin_test') ?></span><?php endif; ?></h1>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/admin/anbieterinnen/<?= $anbieterin === null ? 'neu' : (int) $anbieterin['id'] ?>">
  <?= Formularschutz::feld() ?>
  <div class="zwei-spalten">
    <section class="karte">
      <h2><?= te('automatadmin.anbieterin_oeffentlich') ?></h2>
      <label for="pseudonym"><?= te('automatadmin.anbieterin_pseudonym') ?></label>
      <input id="pseudonym" name="pseudonym" type="text" maxlength="40" required value="<?= $v('pseudonym') ?>">
      <label for="vorstellung"><?= te('automatadmin.anbieterin_kurze_vorstellung') ?> <span class="leise"><?= te('automatadmin.anbieterin_erscheint_unter_mehr_von') ?></span></label>
      <textarea id="vorstellung" name="vorstellung" maxlength="2000"><?= $v('vorstellung') ?></textarea>
      <label class="haken"><input type="checkbox" name="aktiv" value="1" <?= !empty($w['aktiv']) ? 'checked' : '' ?>><span><?= te('automatadmin.anbieterin_aktiv') ?></span></label>
    </section>
    <section class="karte">
      <h2><?= te('automatadmin.anbieterin_intern') ?></h2>
      <label for="alter_status"><?= te('automatadmin.anbieterin_volljaehrigkeit') ?></label>
      <select id="alter_status" name="alter_status">
        <?php foreach (Anbieterinnen::ALTER_STATUS as $wert => $text): ?>
        <option value="<?= e($wert) ?>" <?= ($w['alter_status'] ?? '') === $wert ? 'selected' : '' ?>><?= e($text) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!empty($anbieterin['alter_geprueft_am'])): ?><p class="leise"><?= te('automatadmin.anbieterin_geprueft_am') ?> <?= e(Zeit::anzeigen((string) $anbieterin['alter_geprueft_am'])) ?></p><?php endif; ?>
      <label for="alter_notiz"><?= te('automatadmin.anbieterin_pruefnotiz') ?> <span class="leise"><?= te('automatadmin.anbieterin_z_b_ausweis_gesehen') ?></span></label>
      <textarea id="alter_notiz" name="alter_notiz" maxlength="2000"><?= $v('alter_notiz') ?></textarea>
      <label for="kontakt_intern"><?= te('automatadmin.anbieterin_kontakt') ?> <span class="leise"><?= te('automatadmin.anbieterin_nur_intern_nie_oeffentlich') ?></span></label>
      <textarea id="kontakt_intern" name="kontakt_intern" maxlength="2000"><?= $v('kontakt_intern') ?></textarea>
    </section>
  </div>
  <button class="knopf" type="submit" style="max-width:320px"><?= te('automatadmin.anbieterin_speichern') ?></button>
</form>
<?php if ($stuecke !== []): ?>
<section class="karte" style="margin-top:24px">
  <h2><?= te('automatadmin.anbieterin_stuecke') ?></h2>
  <ul><?php foreach ($stuecke as $s): ?>
    <li><a href="/admin/stuecke/<?= (int) $s['id'] ?>"><?= e((string) $s['artikelnummer']) ?></a> · <?= e(Stuecke::STATUS[$s['status']] ?? $s['status']) ?><?= $s['eingeloest_am'] ? ' · eingelöst' : '' ?></li>
  <?php endforeach; ?></ul>
</section>
<?php endif; ?>
