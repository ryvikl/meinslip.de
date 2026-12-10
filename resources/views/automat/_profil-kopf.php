<?php
use MeinSlip\Domain\Automat\Profil;
/**
 * Kopf eines Profils: Bild, Name, Zahlen, Status, Angaben.
 *
 * @var array $p Zeile der Anbieterin @var array $zahlen @var ?string $bildUrl
 * @var array<string,?string> $zahlLinks Ziele der Zahlen: beitraege, artikel, follower
 */
$worte = Profil::schlagworte($p['schlagworte'] ?? '');
$anfang = mb_strtoupper(mb_substr((string) $p['pseudonym'], 0, 1));
?>
<header class="profil<?= (!empty($statusBearbeiten) || trim((string) ($p['status_text'] ?? '')) !== '') ? ' profil--blase' : '' ?>">
  <div class="profil__oben">
    <?php $mitStory = !empty($storyLink); $statusText = trim((string) ($p['status_text'] ?? '')); $statusMeins = !empty($statusBearbeiten); ?>
    <div class="profil__kopfbild">
    <?php if (!empty($bildMenue)): $bm = $bildMenue + ['bild' => $bildUrl, 'anfang' => $anfang, 'klasse' => !empty($p['status_text']) ? ' profil__bild--ring' : '']; require __DIR__ . '/_bild-menue.php'; else: ?>
    <<?= $mitStory ? 'a href="' . e($storyLink) . '" aria-label="' . te('automatstory.ansehen') . '"' : 'span' ?> class="profil__bild<?= $mitStory ? ' profil__bild--story' : (!empty($p['status_text']) ? ' profil__bild--ring' : '') ?>">
      <?php if ($bildUrl !== null): ?><img src="<?= e($bildUrl) ?>" alt=""><?php else: ?><b aria-hidden="true"><?= e($anfang) ?></b><?php endif; ?>
    </<?= $mitStory ? 'a' : 'span' ?>>
    <?php endif; ?>
    <?php if ($statusMeins): ?>
    <a class="profil__blase<?= $statusText === '' ? ' profil__blase--leer' : '' ?>" href="/mein-bereich/profil" data-blatt-auf="status-blatt" aria-label="<?= te('automatprofil.status_aendern') ?>"><span><?= $statusText === '' ? te('automatprofil.status_platzhalter') : e($statusText) ?></span></a>
    <?php elseif ($statusText !== ''): ?>
    <button type="button" class="profil__blase" data-blatt-auf="status-blatt" aria-label="<?= te('automatprofil.status_lesen') ?>"><span><?= e($statusText) ?></span></button>
    <?php endif; ?>
    </div>
    <div class="profil__rechts">
      <div class="profil__namenszeile">
        <h1 class="profil__name"><?= e((string) $p['pseudonym']) ?><?= haken($p['verifiziert_am'] ?? null) ?></h1>
        <?php if (!empty($p['shop_slug'])): ?><a class="profil__teilen" href="<?= e('/shop/' . $p['shop_slug']) ?>" data-teilen data-titel="<?= e((string) $p['pseudonym']) ?> · MeinSlip" data-kopiert="<?= te('automatprofil.link_kopiert') ?>" aria-label="<?= te('automatprofil.teilen') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V3.5M8 7l4-4 4 4M8 11H6v9.5h12V11h-2"/></svg></a><?php endif; ?>
      </div>
      <ul class="profil__zahlen">
        <?php foreach ([['beitraege', 'automatprofil.beitraege'], ['artikel', 'automatprofil.artikel'], ['follower', 'automatprofil.follower']] as [$zk, $zt]): $zl = ($zahlLinks ?? [])[$zk] ?? null; ?>
        <li><<?= $zl !== null ? 'a href="' . e($zl) . '"' : 'span' ?>><strong><?= (int) $zahlen[$zk] ?></strong><span><?= te($zt) ?></span></<?= $zl !== null ? 'a' : 'span' ?>></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <?php if (!empty($p['ort'])): ?><p class="profil__ort"><?= e((string) $p['ort']) ?><?php if ((int) $zahlen['verkauft'] > 0): ?> · <?= te('automatprofil.verkauft_zahl', ['anzahl' => (int) $zahlen['verkauft']]) ?><?php endif; ?></p><?php endif; ?>
  <?php if (!empty($sterne) && (int) $sterne['anzahl'] > 0): ?><p class="profil__sterne"><a href="<?= e('/shop/' . ($p['shop_slug'] ?? '') . '?zeige=bewertungen') ?>"><span class="sterne" style="--wert:<?= e(number_format((float) $sterne['schnitt'], 1, '.', '')) ?>" aria-hidden="true"></span> <strong><?= e(number_format((float) $sterne['schnitt'], 1, ',', '')) ?></strong> · <?= te((int) $sterne['anzahl'] === 1 ? 'automatwunsch.eine_bewertung' : 'automatwunsch.bewertungen_zahl', ['anzahl' => (int) $sterne['anzahl']]) ?></a></p><?php endif; ?>
  <?php if (!empty($p['pause'])): ?><p class="profil__pause"><?= te('automatprofil.pause_hinweis') ?></p><?php endif; ?>
  <?php if (trim((string) ($p['vorstellung'] ?? '')) !== ''): ?><p class="profil__bio"><?= nl2br(e(trim((string) $p['vorstellung']))) ?></p><?php endif; ?>
  <?php if ($worte !== []): ?><ul class="profil__worte"><?php foreach ($worte as $w): ?><li><?= e($w) ?></li><?php endforeach; ?></ul><?php endif; ?>
</header>
<?php if ($statusMeins || $statusText !== ''): require __DIR__ . '/_status-blatt.php'; endif; ?>
