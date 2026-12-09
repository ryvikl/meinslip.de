<?php
use MeinSlip\Http\Formularschutz;
/** @var array $zahlen @var int $anfragenOffen @var int $bewerbungenOffen @var array $einstellungen @var ?string $vorschauLink @var int $testdaten @var int $konten @var string $umgebung */
$live = $einstellungen['veroeffentlicht'] === '1';
?>
<h1><?= te('automatadmin.layout_uebersicht') ?></h1>

<section class="karte">
  <div class="zeile" style="justify-content:space-between">
    <div>
      <h2 style="margin:0"><?= te('automatadmin.uebersicht_website_veroeffentlichen') ?></h2>
      <p class="leise" style="margin:4px 0 0"><?= te($live ? 'automatadmin.live_ja' : 'automatadmin.live_nein') ?></p>
    </div>
    <span class="marke-klein <?= $live ? 'gut' : 'warn' ?>"><?= te($live ? 'automatadmin.marke_live' : 'automatadmin.marke_nicht_live') ?></span>
  </div>
  <form method="post" action="/admin/veroeffentlichen" style="margin-top:14px">
    <?= Formularschutz::feld() ?>
    <input type="hidden" name="veroeffentlicht" value="<?= $live ? '0' : '1' ?>">
    <button class="knopf klein <?= $live ? 'zweit' : '' ?>" type="submit"
      data-frage="<?= te($live ? 'automatadmin.frage_offline' : 'automatadmin.frage_online') ?>" onclick="return confirm(this.dataset.frage)">
      <?= te($live ? 'automatadmin.knopf_offline' : 'automatadmin.knopf_online') ?>
    </button>
  </form>
  <?php if ($vorschauLink !== null): ?>
  <p style="margin:16px 0 0" class="leise"><?= te('automatadmin.uebersicht_vorschau_link_fuers_handy') ?><br><span class="code"><?= e($vorschauLink) ?></span></p>
  <?php endif; ?>
</section>

<div class="raster">
  <a class="zahl" href="/admin/stuecke?status=entwurf" style="text-decoration:none"><strong><?= (int) $zahlen['entwurf'] ?></strong><span><?= te('automatadmin.uebersicht_entwuerfe') ?></span></a>
  <a class="zahl" href="/admin/stuecke?status=im_automat" style="text-decoration:none"><strong><?= (int) $zahlen['im_automat'] ?></strong><span><?= te('automatadmin.uebersicht_im_automaten') ?></span></a>
  <a class="zahl" href="/admin/stuecke?status=verkauft" style="text-decoration:none"><strong><?= (int) $zahlen['verkauft'] ?></strong><span><?= te('automatadmin.uebersicht_verkauft') ?></span></a>
  <div class="zahl"><strong><?= (int) $zahlen['eingeloest'] ?></strong><span><?= te('automatadmin.uebersicht_codes_eingeloest') ?></span></div>
  <div class="zahl"><strong><?= $konten ?></strong><span><?= te('automatadmin.uebersicht_kaeuferkonten') ?></span></div>
  <a class="zahl" href="/admin/anfragen" style="text-decoration:none"><strong><?= $anfragenOffen ?></strong><span><?= te('automatadmin.uebersicht_offene_anfragen') ?></span></a>
  <a class="zahl" href="/admin/bewerbungen" style="text-decoration:none"><strong><?= $bewerbungenOffen ?></strong><span><?= te('automatadmin.uebersicht_neue_bewerbungen') ?></span></a>
</div>

<section class="karte">
  <h2><?= te('automatadmin.uebersicht_schnellzugriff') ?></h2>
  <div class="zeile">
    <a class="knopf klein" href="/admin/stuecke/neu"><?= te('automatadmin.stuecke_neues_stueck') ?></a>
    <a class="knopf klein zweit" href="/admin/anbieterinnen/neu"><?= te('automatadmin.anbieterinnen_neue_anbieterin') ?></a>
    <a class="knopf klein zweit" href="/admin/einstellungen"><?= te('automatadmin.uebersicht_preis_standort_zeiten') ?></a>
    <a class="knopf klein zweit" href="/admin/passwort"><?= te('automatadmin.passwort_passwort_aendern') ?></a>
  </div>
</section>

<section class="karte">
  <h2><?= te('automatadmin.uebersicht_testdaten') ?></h2>
  <p class="leise"><?= te('automatadmin.uebersicht_testprofile_und_testnachrichten_sind') ?></p>
  <div class="zeile">
    <?php if ($umgebung !== 'produktion'): ?>
    <form method="post" action="/admin/testdaten" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="aktion" value="anlegen"><button class="knopf klein zweit" type="submit"><?= te('automatadmin.uebersicht_testdaten_anlegen') ?></button></form>
    <?php endif; ?>
    <?php if ($testdaten > 0): ?>
    <form method="post" action="/admin/testdaten" class="inline"><?= Formularschutz::feld() ?><input type="hidden" name="aktion" value="loeschen"><button class="knopf klein zweit" type="submit" data-frage="<?= te('automatadmin.frage_testdaten') ?>" onclick="return confirm(this.dataset.frage)"><?= $testdaten ?> <?= te('automatadmin.uebersicht_testeintraege_loeschen') ?></button></form>
    <?php else: ?>
    <span class="leise"><?= te('automatadmin.uebersicht_keine_testdaten_vorhanden') ?></span>
    <?php endif; ?>
  </div>
</section>
