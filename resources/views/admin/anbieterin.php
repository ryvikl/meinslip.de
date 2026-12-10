<?php
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var ?array $anbieterin @var array $w @var ?string $fehler @var array $stuecke @var ?string $einladung */
$v = static fn (string $k): string => e((string) ($w[$k] ?? ''));
?>
<h1><?= $anbieterin === null ? te('automatadmin.anbieterin_neu') : e((string) $anbieterin['pseudonym']) ?>
<?php if ($anbieterin !== null && (int) $anbieterin['ist_test']): ?><span class="marke-klein test"><?= te('automatadmin.anbieterin_test') ?></span><?php endif; ?></h1>
<?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
<form method="post" action="/admin/anbieterinnen/<?= $anbieterin === null ? 'neu' : (int) $anbieterin['id'] ?>"<?= $anbieterin === null ? '' : ' data-sichern' ?>>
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
  <button class="knopf" type="submit" style="max-width:320px"<?= $anbieterin === null ? '' : ' data-sichern-knopf' ?>><?= te('automatadmin.anbieterin_speichern') ?></button>
</form>
<?php if ($anbieterin !== null): ?>
<section class="karte" style="margin-top:24px" id="zugang">
  <h2><?= te('automatbereich.zugang_titel') ?></h2>
  <?php if ($einladung !== null): ?>
  <div class="hinweis ok" role="status"><?= te('automatbereich.einladung_erzeugt') ?></div>
  <p class="code"><?= e($einladung) ?></p>
  <?php if (!empty($anbieterin['email'])): ?>
  <form method="post" action="/admin/mail/neu" class="inline"><?= Formularschutz::feld() ?>
    <input type="hidden" name="an" value="<?= e((string) $anbieterin['email']) ?>">
    <input type="hidden" name="betreff" value="<?= te('automatmail.einladung_betreff') ?>">
    <input type="hidden" name="text" value="<?= te('automatmail.einladung_text', ['name' => (string) $anbieterin['pseudonym'], 'link' => $einladung, 'anmelden' => (string) preg_replace('#/einladung/.*$#', '/anmelden', $einladung)]) ?>">
    <button class="knopf klein zweit" type="submit"><?= te('automatmail.einladung_per_mail') ?></button>
  </form>
  <?php endif; ?>
  <?php endif; ?>
  <p class="leise">
    <?php if (!empty($anbieterin['passwort_hash'])): ?><?= te('automatbereich.zugang_aktiv', ['email' => (string) $anbieterin['email']]) ?><?= !empty($anbieterin['zuletzt_angemeldet_am']) ? ' ' . te('automatbereich.zuletzt_da', ['zeit' => Zeit::anzeigen((string) $anbieterin['zuletzt_angemeldet_am'])]) : '' ?>
    <?php elseif (!empty($anbieterin['einladung_bis'])): ?><?= te('automatbereich.einladung_offen', ['zeit' => Zeit::anzeigen((string) $anbieterin['einladung_bis'])]) ?>
    <?php else: ?><?= te('automatbereich.kein_zugang_admin') ?><?php endif; ?>
  </p>
  <form method="post" action="/admin/anbieterinnen/<?= (int) $anbieterin['id'] ?>/zugang" class="zeile">
    <?= Formularschutz::feld() ?>
    <label for="zugang_email" class="versteckt"><?= te('automat.anmelden_e_mail') ?></label>
    <input id="zugang_email" name="email" type="email" required value="<?= e((string) ($anbieterin['email'] ?? '')) ?>" placeholder="<?= te('automat.anmelden_e_mail') ?>" style="max-width:320px">
    <button class="knopf klein" type="submit"><?= te('automatbereich.einladung_erzeugen') ?></button>
  </form>
  <?php if (!empty($anbieterin['passwort_hash']) || !empty($anbieterin['einladung_bis'])): ?>
  <form method="post" action="/admin/anbieterinnen/<?= (int) $anbieterin['id'] ?>/zugang-sperren" style="margin-top:10px"><?= Formularschutz::feld() ?><button class="knopf klein zweit" type="submit" data-frage="<?= te('automatbereich.frage_sperren') ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatbereich.zugang_sperren') ?></button></form>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($stuecke !== []): ?>
<section class="karte" style="margin-top:24px">
  <h2><?= te('automatadmin.anbieterin_stuecke') ?></h2>
  <ul><?php foreach ($stuecke as $s): ?>
    <li><a href="/admin/stuecke/<?= (int) $s['id'] ?>"><?= e((string) $s['artikelnummer']) ?></a> · <?= e(Stuecke::STATUS[$s['status']] ?? $s['status']) ?><?= $s['eingeloest_am'] ? ' · eingelöst' : '' ?></li>
  <?php endforeach; ?></ul>
</section>
<?php endif; ?>
