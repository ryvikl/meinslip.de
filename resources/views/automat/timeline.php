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
  <?php if (!empty($stories)): ?>
  <ul class="story-leiste" aria-label="<?= te('automatstory.stories') ?>">
    <?php foreach ($stories as $x): ?>
    <li><a href="<?= e('/story/' . $x['shop_slug']) ?>"<?= $x['offen'] ? '' : ' class="gesehen"' ?>>
      <span class="profil__bild"><?php if (!empty($x['profilbild'])): ?><img src="/shop/bild/profil/<?= (int) $x['id'] ?>" alt="" loading="lazy"><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $x['pseudonym'], 0, 1))) ?></b><?php endif; ?></span>
      <span class="story-leiste__name"><?= e((string) $x['pseudonym']) ?></span>
    </a></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <?php if ($beitraege === []): ?>
  <p class="leer"><?= te($nurFolge ? 'automatprofil.timeline_leer_folge' : 'automatprofil.timeline_leer') ?> <a href="/shops"><?= te('automatprofil.shops_ansehen') ?></a></p>
  <?php endif; ?>
  <div class="strom">
    <?php foreach ($beitraege as $b): $bildBasis = '/shop/bild/beitrag/'; $profilbildUrl = !empty($b['profilbild']) ? '/shop/bild/profil/' . (int) $b['anbieterin_id'] : null; $zurueck = $nurFolge ? '/timeline?nur=folge' : '/timeline'; $eigen = false; require __DIR__ . '/_beitrag.php'; endforeach; ?>
  </div>
  <?php if ($mehr): ?><p class="strom-mehr"><a class="knopf zweit" href="/timeline?vor=<?= $letzte ?><?= $nurFolge ? '&amp;nur=folge' : '' ?>"><?= te('automatprofil.aeltere') ?></a></p><?php endif; ?>
</section>
