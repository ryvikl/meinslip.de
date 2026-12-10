<?php
use MeinSlip\Http\Formularschutz;
/** Seite fuer Anbieterinnen. @var ?string $fehler @var bool $gesendet @var array $eingabe @var array $einstellungen */
$w = static fn (string $k): string => e((string) ($eingabe[$k] ?? ''));
$verguetung = trim((string) ($einstellungen['anbieterin_verguetung'] ?? ''));
$hatShop = ($anbieterinKonto ?? null) !== null;
$shopZiel = $hatShop ? '/mein-bereich/shop' : ((($konto ?? null) !== null) ? '/konto#verkaufen' : '/konto/registrieren');
?>
<section class="buehne buehne--dunkel held held--mitte">
  <div class="held__text">
    <p class="vorzeile"><?= te('automat.anbieterin_fuer_anbieterinnen') ?></p>
    <h1><?= te('automat.anbieterin_deine_getragene_waesche') ?> <em><?= te('automat.anbieterin_dein_pseudonym') ?></em></h1>
    <p class="einleitung"><?= te('automat.anbieterin_wir_verkaufen_sie_fuer') ?> <?= te('automat.anbieterin_kein_versand_keine_adresse') ?></p>
    <div class="knoepfe knoepfe--mitte">
      <a class="pille pille--hell" href="<?= e($shopZiel) ?>"><?= te($hatShop ? 'automatstart.verkaufen_knopf_shop' : 'automatstart.verkaufen_knopf') ?></a>
      <a class="pfeil" href="#ablauf"><?= te('automat.anbieterin_am_automaten_verkaufen') ?></a>
    </div>
  </div>
</section>

<?php $ohneMehr = true; require __DIR__ . '/_shop-eroeffnen.php'; ?>

<section class="buehne">
  <div class="kacheln kacheln--vier">
    <article class="kachel kachel--klein zeig"><h3><?= te('automat.anbieterin_anonym') ?></h3><p><?= te('automat.anbieterin_kaeufer_sehen_nur_dein') ?></p></article>
    <article class="kachel kachel--klein zeig"><h3><?= te('automat.anbieterin_kein_versand') ?></h3><p><?= te('automat.anbieterin_du_packst_nichts_ein') ?></p></article>
    <article class="kachel kachel--klein zeig"><h3><?= te('automat.anbieterin_eigener_shop') ?></h3><p><?= te('automat.anbieterin_eigener_shop_text') ?></p></article>
    <article class="kachel kachel--klein zeig"><h3><?= te('automat.anbieterin_deine_regeln') ?></h3><p><?= te('automat.anbieterin_du_bestimmst_was_du') ?></p></article>
  </div>
</section>

<section class="buehne buehne--schmal" id="ablauf">
  <p class="vorzeile zeig"><?= te('automatstart.automat_vorzeile') ?></p>
  <h2 class="gross zeig"><?= te('automat.anbieterin_so_laeuft_es_ab') ?></h2>
  <ol class="ablauf zeig">
    <li><?= te('automat.anbieterin_du_meldest_dich_ueber') ?></li>
    <li><?= te('automat.anbieterin_wir_lernen_uns_kurz') ?></li>
    <li><?= te('automat.anbieterin_du_bringst_uns_deine') ?></li>
    <li><?= te('automat.anbieterin_zu_jedem_stueck_gibst') ?></li>
    <li><?= te('automat.anbieterin_wir_verpacken_alles_neutral') ?></li>
    <li><?= te('automat.anbieterin_kauft_jemand_dein_stueck') ?></li>
  </ol>
</section>

<section class="buehne buehne--eng">
  <div class="kacheln kacheln--zwei">
    <article class="kachel kachel--weg kachel--dunkel zeig">
      <p class="vorzeile"><?= te('automat.anbieterin_was_du_verdienst') ?></p>
      <p><?= te('automat.anbieterin_dein_preis') ?></p>
      <?php if ($verguetung !== ''): ?>
      <p class="mehrzeilig"><?= e($verguetung) ?></p>
      <?php else: ?>
      <p><?= te('automat.anbieterin_fuer_jedes_verkaufte_stueck') ?></p>
      <?php endif; ?>
      <p class="leise"><?= te('automat.anbieterin_du_siehst_bei_uns') ?></p>
    </article>
    <article class="kachel kachel--weg zeig">
      <p class="vorzeile"><?= te('automat.anbieterin_sicherheit_und_diskretion') ?></p>
      <p><?= te('automat.anbieterin_deine_kontaktdaten_stehen_nur') ?></p>
      <p><?= te('automat.anbieterin_du_willst_aufhoeren_sag') ?></p>
    </article>
  </div>
</section>

<section class="buehne buehne--dunkel">
  <h2 class="gross gross--zeilen zeig"><?= te('automat.anbieterin_deine_nachricht_macht_den') ?> <span><?= te('automat.anbieterin_kaeufer_bekommen_nicht_nur') ?></span></h2>
  <div class="kacheln kacheln--drei">
    <article class="kachel zeig"><span class="sinnbild sinnbild--text" aria-hidden="true"></span><h3><?= te('automat.anbieterin_text') ?></h3><p><?= te('automat.anbieterin_ein_paar_zeilen_wann') ?></p></article>
    <article class="kachel zeig"><span class="sinnbild sinnbild--stimme" aria-hidden="true"></span><h3><?= te('automat.anbieterin_sprachnachricht') ?></h3><p><?= te('automat.anbieterin_deine_stimme_wirkt_persoenlicher') ?></p></article>
    <article class="kachel zeig"><span class="sinnbild sinnbild--bilder" aria-hidden="true"></span><h3><?= te('automat.anbieterin_fotos_und_video') ?></h3><p><?= te('automat.anbieterin_zum_beispiel_das_stueck') ?></p></article>
  </div>
  <div class="grenzen zeig">
    <h3><?= te('automat.anbieterin_was_nicht_geht') ?></h3>
    <ul>
      <li><?= te('automat.anbieterin_pornografische_inhalte_erotisch_ja') ?></li>
      <li><?= te('automat.anbieterin_andere_personen_im_bild') ?></li>
      <li><?= te('automat.anbieterin_hinweise_auf_deinen_wohnort') ?></li>
    </ul>
    <p class="leise"><?= te('automat.anbieterin_bei_fotos_entfernen_wir') ?></p>
  </div>
</section>

<section class="buehne buehne--schmal">
  <h2 class="gross zeig"><?= te('automat.anbieterin_haeufige_fragen') ?></h2>
  <div class="fragen zeig">
    <details><summary><?= te('automat.anbieterin_muss_ich_mein_gesicht') ?></summary><p><?= te('automat.anbieterin_nein_viele_zeigen_nur') ?></p></details>
    <details><summary><?= te('automat.anbieterin_erfahren_kaeufer_wer_ich') ?></summary><p><?= te('automat.anbieterin_nein_sie_sehen_dein') ?></p></details>
    <details><summary><?= te('automat.anbieterin_wie_viele_stuecke_muss') ?></summary><p><?= te('automat.anbieterin_es_gibt_keine_mindestmenge') ?></p></details>
    <details><summary><?= te('automat.anbieterin_was_passiert_mit_stuecken') ?></summary><p><?= te('automat.anbieterin_du_bekommst_sie_auf') ?></p></details>
    <details><summary><?= te('automat.anbieterin_koennen_kaeufer_mich_kontaktieren') ?></summary><p><?= te('automat.anbieterin_nicht_direkt_kaeufer_koennen') ?></p></details>
    <details><summary><?= te('automat.anbieterin_muss_ich_meine_einnahmen') ?></summary><p><?= te('automat.anbieterin_das_kann_sein_je') ?></p></details>
    <details><summary><?= te('automat.anbieterin_wer_kann_mitmachen') ?></summary><p><?= te('automat.anbieterin_jede_frau_ab_18') ?></p></details>
  </div>
</section>

<section class="buehne buehne--grau buehne--schmal" id="formular">
  <h2 class="gross"><?= te('automat.anbieterin_unverbindlich_melden') ?></h2>
  <p class="einleitung"><?= te('automat.anbieterin_wir_melden_uns_innerhalb') ?></p>
<?php if ($gesendet): ?>
  <div class="hinweis hinweis--ok" role="status"><?= te('automat.anbieterin_danke_wir_haben_deine') ?></div>
<?php else: ?>
  <?php if ($fehler !== null): ?><div class="hinweis hinweis--fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>
  <form method="post" action="/anbieterin-werden#formular" class="formular">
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
    <button class="pille pille--breit" type="submit"><?= te('automat.anbieterin_absenden') ?></button>
  </form>
  <p class="leise"><?= te('automatbereich.schon_dabei') ?> <a href="/mein-bereich/anmelden"><?= te('automatbereich.zum_bereich') ?></a></p>
<?php endif; ?>
<?php if (($einstellungen['kontakt_email'] ?? '') !== ''): ?>
  <p class="leise"><?= te('automat.anbieterin_lieber_per_e_mail') ?> <a href="mailto:<?= e($einstellungen['kontakt_email']) ?>"><?= e($einstellungen['kontakt_email']) ?></a></p>
<?php endif; ?>
</section>
