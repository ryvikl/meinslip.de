<?php
use MeinSlip\Http\Formularschutz;
/** @var ?string $fehler @var bool $gesendet @var array $eingabe @var array $einstellungen */
$w = static fn (string $k): string => e((string) ($eingabe[$k] ?? ''));
$preis = geld_kurz((int) $einstellungen['preis_cent']);
$verguetung = trim((string) ($einstellungen['anbieterin_verguetung'] ?? ''));
?>
<section class="held">
  <p class="vorzeile-akzent"><?= te('automat.anbieterin_fuer_anbieterinnen') ?></p>
  <h1 style="font-size:38px"><?= te('automat.anbieterin_deine_getragene_waesche') ?> <span><?= te('automat.anbieterin_dein_pseudonym') ?></span></h1>
  <p class="unterzeile"><?= te('automat.anbieterin_wir_verkaufen_sie_fuer') ?></p>
  <p class="zusatz"><?= te('automat.anbieterin_kein_versand_keine_adresse') ?></p>
</section>
<div class="knoepfe nebeneinander">
  <a class="knopf" href="#formular"><?= te('automat.anbieterin_jetzt_unverbindlich_melden') ?></a>
  <a class="knopf zweit" href="#ablauf"><?= te('automat.anbieterin_so_funktionierts') ?></a>
</div>

<section class="abschnitt">
  <div class="vorteile">
    <div class="karte"><strong><?= te('automat.anbieterin_anonym') ?></strong><p><?= te('automat.anbieterin_kaeufer_sehen_nur_dein') ?></p></div>
    <div class="karte"><strong><?= te('automat.anbieterin_kein_versand') ?></strong><p><?= te('automat.anbieterin_du_packst_nichts_ein') ?></p></div>
    <div class="karte"><strong><?= te('automat.anbieterin_kein_chat') ?></strong><p><?= te('automat.anbieterin_niemand_schreibt_dir_direkt') ?></p></div>
    <div class="karte"><strong><?= te('automat.anbieterin_deine_regeln') ?></strong><p><?= te('automat.anbieterin_du_bestimmst_was_du') ?></p></div>
  </div>
</section>

<section class="abschnitt" id="ablauf">
  <h2><?= te('automat.anbieterin_so_laeuft_es_ab') ?></h2>
  <ol class="schritte">
    <li><?= te('automat.anbieterin_du_meldest_dich_ueber') ?></li>
    <li><?= te('automat.anbieterin_wir_lernen_uns_kurz') ?></li>
    <li><?= te('automat.anbieterin_du_bringst_uns_deine') ?></li>
    <li><?= te('automat.anbieterin_zu_jedem_stueck_gibst') ?></li>
    <li><?= te('automat.anbieterin_wir_verpacken_alles_neutral') ?></li>
    <li><?= te('automat.anbieterin_kauft_jemand_dein_stueck') ?></li>
  </ol>
</section>

<section class="karte abschnitt">
  <h2><?= te('automat.anbieterin_was_du_verdienst') ?></h2>
  <p><?= te('automat.anbieterin_ein_stueck_kostet_am') ?> <strong><?= e($preis) ?></strong>.</p>
  <?php if ($verguetung !== ''): ?>
  <p class="mehrzeilig"><?= e($verguetung) ?></p>
  <?php else: ?>
  <p><?= te('automat.anbieterin_fuer_jedes_verkaufte_stueck') ?></p>
  <?php endif; ?>
  <p class="leise" style="margin:0"><?= te('automat.anbieterin_du_siehst_bei_uns') ?></p>
</section>

<section class="abschnitt">
  <h2><?= te('automat.anbieterin_deine_nachricht_macht_den') ?></h2>
  <p><?= te('automat.anbieterin_kaeufer_bekommen_nicht_nur') ?></p>
  <ul class="fakten">
    <li><span class="zeichen" aria-hidden="true">✎</span><div><strong><?= te('automat.anbieterin_text') ?></strong><small><?= te('automat.anbieterin_ein_paar_zeilen_wann') ?></small></div></li>
    <li><span class="zeichen" aria-hidden="true">♪</span><div><strong><?= te('automat.anbieterin_sprachnachricht') ?></strong><small><?= te('automat.anbieterin_deine_stimme_wirkt_persoenlicher') ?></small></div></li>
    <li><span class="zeichen" aria-hidden="true">▣</span><div><strong><?= te('automat.anbieterin_fotos_und_video') ?></strong><small><?= te('automat.anbieterin_zum_beispiel_das_stueck') ?></small></div></li>
  </ul>
  <div class="karte">
    <strong><?= te('automat.anbieterin_was_nicht_geht') ?></strong>
    <ul class="liste">
      <li><?= te('automat.anbieterin_pornografische_inhalte_erotisch_ja') ?></li>
      <li><?= te('automat.anbieterin_andere_personen_im_bild') ?></li>
      <li><?= te('automat.anbieterin_hinweise_auf_deinen_wohnort') ?></li>
    </ul>
    <p class="leise" style="margin:10px 0 0"><?= te('automat.anbieterin_bei_fotos_entfernen_wir') ?></p>
  </div>
</section>

<section class="abschnitt">
  <h2><?= te('automat.anbieterin_sicherheit_und_diskretion') ?></h2>
  <p><?= te('automat.anbieterin_deine_kontaktdaten_stehen_nur') ?></p>
  <p><?= te('automat.anbieterin_du_willst_aufhoeren_sag') ?></p>
</section>

<section class="abschnitt">
  <h2><?= te('automat.anbieterin_haeufige_fragen') ?></h2>
  <details class="karte frage"><summary><?= te('automat.anbieterin_muss_ich_mein_gesicht') ?></summary><p><?= te('automat.anbieterin_nein_viele_zeigen_nur') ?></p></details>
  <details class="karte frage"><summary><?= te('automat.anbieterin_erfahren_kaeufer_wer_ich') ?></summary><p><?= te('automat.anbieterin_nein_sie_sehen_dein') ?></p></details>
  <details class="karte frage"><summary><?= te('automat.anbieterin_wie_viele_stuecke_muss') ?></summary><p><?= te('automat.anbieterin_es_gibt_keine_mindestmenge') ?></p></details>
  <details class="karte frage"><summary><?= te('automat.anbieterin_was_passiert_mit_stuecken') ?></summary><p><?= te('automat.anbieterin_du_bekommst_sie_auf') ?></p></details>
  <details class="karte frage"><summary><?= te('automat.anbieterin_koennen_kaeufer_mich_kontaktieren') ?></summary><p><?= te('automat.anbieterin_nicht_direkt_kaeufer_koennen') ?></p></details>
  <details class="karte frage"><summary><?= te('automat.anbieterin_muss_ich_meine_einnahmen') ?></summary><p><?= te('automat.anbieterin_das_kann_sein_je') ?></p></details>
  <details class="karte frage"><summary><?= te('automat.anbieterin_wer_kann_mitmachen') ?></summary><p><?= te('automat.anbieterin_jede_frau_ab_18') ?></p></details>
</section>

<section class="abschnitt" id="formular">
  <h2><?= te('automat.anbieterin_unverbindlich_melden') ?></h2>
  <p class="leise"><?= te('automat.anbieterin_wir_melden_uns_innerhalb') ?></p>
<?php if ($gesendet): ?>
  <div class="hinweis ok" role="status"><?= te('automat.anbieterin_danke_wir_haben_deine') ?></div>
<?php else: ?>
  <?php if ($fehler !== null): ?><div class="hinweis fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
  <form method="post" action="/anbieterin-werden#formular" class="karte">
    <?= Formularschutz::feld() ?>
    <label for="pseudonym"><?= te('automat.anbieterin_name_oder_pseudonym') ?></label>
    <input id="pseudonym" name="pseudonym" type="text" maxlength="60" required value="<?= $w('pseudonym') ?>" autocomplete="nickname">
    <label for="kontakt"><?= te('automat.anbieterin_wie_erreichen_wir_dich') ?> <span class="leise"><?= te('automat.anbieterin_e_mail_telefon_oder') ?></span></label>
    <input id="kontakt" name="kontakt" type="text" maxlength="190" required value="<?= $w('kontakt') ?>">
    <label for="stadt"><?= te('automat.anbieterin_stadt') ?> <span class="leise"><?= te('automat.anbieterin_optional') ?></span></label>
    <input id="stadt" name="stadt" type="text" maxlength="120" value="<?= $w('stadt') ?>">
    <label for="nachricht"><?= te('automat.anbieterin_nachricht') ?> <span class="leise"><?= te('automat.anbieterin_optional') ?></span></label>
    <textarea id="nachricht" name="nachricht" maxlength="2000"><?= $w('nachricht') ?></textarea>
    <div class="versteckt" aria-hidden="true"><label for="webseite"><?= te('automat.anbieterin_webseite') ?></label><input id="webseite" name="webseite" type="text" tabindex="-1" autocomplete="off"></div>
    <label class="haken"><input type="checkbox" name="volljaehrig" value="1" required><span><?= te('automat.anbieterin_ich_bin_mindestens_18') ?></span></label>
    <label class="haken"><input type="checkbox" name="datenschutz" value="1" required><span><?= te('automat.anbieterin_ich_bin_einverstanden_dass') ?> <a href="/datenschutz"><?= te('automat.anbieterin_datenschutzerklaerung') ?></a>.</span></label>
    <button class="knopf" type="submit"><?= te('automat.anbieterin_absenden') ?></button>
  </form>
  <p class="leise"><?= te('automatbereich.schon_dabei') ?> <a href="/mein-bereich/anmelden"><?= te('automatbereich.zum_bereich') ?></a></p>
<?php endif; ?>
<?php if (($einstellungen['kontakt_email'] ?? '') !== ''): ?>
  <p class="leise"><?= te('automat.anbieterin_lieber_per_e_mail') ?> <a href="mailto:<?= e($einstellungen['kontakt_email']) ?>"><?= e($einstellungen['kontakt_email']) ?></a></p>
<?php endif; ?>
</section>
