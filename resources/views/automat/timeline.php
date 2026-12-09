<?php
/** @var array $beitraege @var bool $mehr @var bool $nurFolge @var ?array $konto */
$letzte = $beitraege === [] ? 0 : (int) $beitraege[count($beitraege) - 1]['id'];
?>
<section class="strom-seite">
  <header class="strom-kopf">
    <h1><?= te('automatprofil.timeline') ?></h1>
    <nav class="reiter reiter--pille" aria-label="<?= te('automatprofil.inhalte') ?>">
      <a href="/timeline"<?= !$nurFolge ? ' aria-current="true"' : '' ?>><?= te('automatprofil.fuer_dich') ?></a>
      <a href="<?= ($konto ?? null) === null ? '/konto/anmelden' : '/timeline?nur=folge' ?>"<?= $nurFolge ? ' aria-current="true"' : '' ?>><?= te('automatprofil.folge_ich') ?></a>
    </nav>
  </header>
  <?php if ($beitraege === []): ?>
  <p class="leer"><?= te($nurFolge ? 'automatprofil.timeline_leer_folge' : 'automatprofil.timeline_leer') ?> <a href="/shops"><?= te('automatprofil.shops_ansehen') ?></a></p>
  <?php endif; ?>
  <div class="strom">
    <?php foreach ($beitraege as $b): $bildBasis = '/shop/bild/beitrag/'; $profilbildUrl = !empty($b['profilbild']) ? '/shop/bild/profil/' . (int) $b['anbieterin_id'] : null; $zurueck = $nurFolge ? '/timeline?nur=folge' : '/timeline'; $eigen = false; require __DIR__ . '/_beitrag.php'; endforeach; ?>
  </div>
  <?php if ($mehr): ?><p class="strom-mehr"><a class="knopf zweit" href="/timeline?vor=<?= $letzte ?><?= $nurFolge ? '&amp;nur=folge' : '' ?>"><?= te('automatprofil.aeltere') ?></a></p><?php endif; ?>
</section>
