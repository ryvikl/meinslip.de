<?php
use MeinSlip\Http\Formularschutz;
/** @var array $beitraege @var bool $mehr @var bool $nurFolge @var ?array $konto @var ?array $anbieterinKonto @var ?array $meldung */
$letzte = $beitraege === [] ? 0 : (int) $beitraege[count($beitraege) - 1]['id'];
// Das Beitrags-Partial belegt $mehr selbst (Drei-Punkte-Menue), darum hier festhalten.
$weitere = (bool) $mehr;
$ich = $anbieterinKonto ?? null;
?>
<section class="strom-seite strom-seite--liste">
  <header class="strom-kopf">
    <h1 class="versteckt"><?= te('automatprofil.timeline') ?></h1>
    <nav class="reiter reiter--pille" aria-label="<?= te('automatprofil.inhalte') ?>">
      <a href="/timeline"<?= !$nurFolge ? ' aria-current="true"' : '' ?>><?= te('automatprofil.fuer_dich') ?></a>
      <a href="<?= ($konto ?? null) === null ? '/konto/anmelden' : '/timeline?nur=folge' ?>"<?= $nurFolge ? ' aria-current="true"' : '' ?>><?= te('automatprofil.folge_ich') ?></a>
    </nav>
  </header>
  <?php if (($meldung ?? null) !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?> strom-hinweis" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
  <?php if (!empty($stories)): ?>
  <ul class="story-leiste" aria-label="<?= te('automatstory.stories') ?>">
    <?php foreach ($stories as $x): ?>
    <li><a href="<?= e('/story/' . $x['shop_slug']) ?>"<?= $x['offen'] ? '' : ' class="gesehen"' ?>>
      <span class="profil__bild"><?php if (!empty($x['profilbild'])): ?><img src="/shop/bild/profil/<?= (int) $x['id'] ?>?g=480" alt="" loading="lazy"><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $x['pseudonym'], 0, 1))) ?></b><?php endif; ?></span>
      <span class="story-leiste__name"><?= e((string) $x['pseudonym']) ?></span>
    </a></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <?php if ($ich !== null): $postenZurueck = '/timeline'; require __DIR__ . '/_neuer-beitrag.php'; endif; ?>
  <?php if (!empty($gast)): ?>
  <div class="leer strom-gast">
    <p><strong><?= te('automatprofil.timeline_gast_titel') ?></strong></p>
    <p><?= te('automatprofil.timeline_gast') ?></p>
    <p class="strom-gast__knoepfe"><a class="knopf" href="/konto/registrieren?weiter=/timeline"><?= te('automatshop.konto_anlegen') ?></a> <a class="knopf zweit" href="/konto/anmelden?weiter=/timeline"><?= te('automatshop.anmelden') ?></a></p>
  </div>
  <?php elseif ($beitraege === []): ?>
  <p class="leer"><?= te($nurFolge ? 'automatprofil.timeline_leer_folge' : 'automatprofil.timeline_leer') ?> <a href="/shops"><?= te('automatprofil.shops_ansehen') ?></a></p>
  <?php endif; ?>
  <?php if ($beitraege !== []): ?>
  <div class="strom">
    <?php foreach ($beitraege as $b): $bildBasis = '/shop/bild/beitrag/'; $profilbildUrl = !empty($b['profilbild']) ? '/shop/bild/profil/' . (int) $b['anbieterin_id'] . '?g=160' : null; $zurueck = $nurFolge ? '/timeline?nur=folge' : '/timeline'; $eigen = false; require __DIR__ . '/_beitrag.php'; endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($weitere): ?><p class="strom-mehr"><a class="knopf zweit" href="/timeline?vor=<?= $letzte ?><?= $nurFolge ? '&amp;nur=folge' : '' ?>"><?= te('automatprofil.aeltere') ?></a></p><?php endif; ?>
</section>
