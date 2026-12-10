<?php
use MeinSlip\Domain\Automat\Anbieterinnen;
use MeinSlip\Domain\Automat\Shop;
use MeinSlip\Domain\Automat\Stuecke;
use MeinSlip\Http\Formularschutz;
/**
 * @var array $ich @var array $stuecke @var ?array $meldung @var int $ungelesen @var string $slug
 * @var array $artikel @var array $beitraege @var array $zahlen @var string $reiter
 */
$p = $ich;
$bildUrl = !empty($ich['profilbild']) ? '/mein-bereich/bild/profil?v=' . substr((string) $ich['profilbild'], 0, 8) . '&g=480' : null;
$bildKlein = bild_g(!empty($ich['profilbild']) ? '/mein-bereich/bild/profil?v=' . substr((string) $ich['profilbild'], 0, 8) : null, 160);
?>
<div class="mein">
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($ich['alter_status'] !== Anbieterinnen::ALTER_GEPRUEFT): ?><div class="hinweis" role="status"><?= te('automatbereich.noch_nicht_geprueft') ?></div><?php endif; ?>
<?php $storyLink = null; $zahlLinks = ['beitraege' => '/mein-bereich#inhalte', 'artikel' => '/mein-bereich?zeige=artikel#inhalte', 'follower' => '/mein-bereich/follower']; $bildMenue = ['hoch' => '/mein-bereich/profilbild', 'weg' => '/mein-bereich/profilbild/loeschen']; $statusBearbeiten = true; require __DIR__ . '/_profil-kopf.php'; ?>

<div class="profil__knoepfe">
  <a class="knopf klein" href="/mein-bereich/profil"><?= te('automatprofil.profil_bearbeiten') ?></a>
  <a class="knopf klein zweit" href="<?= e('/shop/' . $slug) ?>"><?= te('automatprofil.ansehen') ?></a>
  <a class="knopf klein zweit" href="/mein-bereich/nachrichten"><?= te('automatshop.nachrichten') ?><?= $ungelesen > 0 ? ' (' . (int) $ungelesen . ')' : '' ?></a>
  <a class="knopf klein zweit" href="/mein-bereich/wuensche"><?= te('automatwunsch.titel') ?><?= !empty($wuenscheOffen) ? ' (' . (int) $wuenscheOffen . ')' : '' ?></a>
</div>


<?php // Ab hier über die volle Breite, wie bei Instagram: Reiter, Raster, Beiträge. ?>
<div class="profil-unten">
<nav class="reiter" id="inhalte" aria-label="<?= te('automatprofil.inhalte') ?>">
  <a href="/mein-bereich"<?= $reiter === 'beitraege' ? ' aria-current="true"' : '' ?>><?= te('automatprofil.beitraege') ?></a>
  <a href="/mein-bereich?zeige=artikel"<?= $reiter === 'artikel' ? ' aria-current="true"' : '' ?>><?= te('automatprofil.artikel') ?></a>
  <a href="/mein-bereich?zeige=stuecke"<?= $reiter === 'stuecke' ? ' aria-current="true"' : '' ?>><?= te('automatprofil.automat') ?></a>
</nav>

<?php if ($reiter === 'beitraege'): ?>
<div id="neu"><?php $postenZurueck = null; $postenOhneSkript = '#neu-form'; require __DIR__ . '/_neuer-beitrag.php'; ?></div>
<noscript>
<form method="post" action="/mein-bereich/beitraege" enctype="multipart/form-data" class="karte neuer-beitrag" id="neu-form">
  <?= Formularschutz::feld() ?>
  <label for="text-ohne-skript"><?= te('automatprofil.neuer_beitrag') ?></label>
  <textarea id="text-ohne-skript" name="text" maxlength="1000" placeholder="<?= te('automatprofil.beitrag_platzhalter') ?>"></textarea>
  <div class="neuer-beitrag__fuss">
    <label class="datei-knopf"><input type="file" name="bild" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"><span><?= te('automatmedien.foto_oder_video') ?></span></label>
    <label class="haekchen"><input type="checkbox" name="nur_follower" value="1"> <?= te('automatmedien.nur_follower') ?></label>
    <button class="knopf klein" type="submit"><?= te('automatprofil.posten') ?></button>
  </div>
</form>
</noscript>
<?php if ($beitraege === []): ?><p class="leer"><?= te('automatprofil.keine_beitraege_eigen') ?></p><?php endif; ?>
<?php if ($beitraege !== []): ?>
<div class="strom">
  <?php foreach ($beitraege as $b): $b += ['pseudonym' => $ich['pseudonym'], 'shop_slug' => $slug]; $bildBasis = '/mein-bereich/bild/beitrag/'; $profilbildUrl = $bildKlein; $zurueck = '/timeline'; $eigen = true; require __DIR__ . '/_beitrag.php'; endforeach; ?>
</div>
<?php endif; ?>

<?php elseif ($reiter === 'artikel'): ?>
<?php if ($artikel === []): ?><p class="leer"><?= te('automatshop.keine_artikel') ?></p><?php endif; ?>
<ul class="kacheln-drei">
  <?php foreach ($artikel as $r): ?>
  <li><a href="/mein-bereich/artikel/<?= (int) $r['id'] ?>">
    <?php if ($r['titelbild'] !== null): ?><img src="/mein-bereich/artikel-bild/<?= (int) $r['titelbild'] ?>?g=480" alt="<?= e((string) $r['titel']) ?>" loading="lazy"><?php else: ?><span><?= e((string) $r['titel']) ?></span><?php endif; ?>
    <em class="stand stand--<?= e((string) $r['status']) ?>"><?= te('automatshop.status_' . $r['status']) ?></em>
    <b><?= e(geld((int) $r['preis_cent'])) ?></b>
  </a></li>
  <?php endforeach; ?>
</ul>

<?php else: ?>
<?php if ($stuecke === []): ?><p class="leer"><?= te('automatbereich.keine_stuecke') ?></p><?php endif; ?>
<ul class="liste-stuecke">
<?php foreach ($stuecke as $s): ?>
  <li class="karte">
    <a href="/mein-bereich/stuecke/<?= (int) $s['id'] ?>"><strong><?= e((string) $s['artikelnummer']) ?></strong></a><?php if (!empty($s['artikel_titel'])): ?> <?= e((string) $s['artikel_titel']) ?><?php endif; ?>
    <span class="leise"> · <?= e(Stuecke::STATUS[$s['status']] ?? $s['status']) ?><?= $s['standort_name'] ? ' · ' . e((string) $s['standort_name']) : '' ?></span>
    <br>
    <?php if ($s['eingeloest_am'] !== null): ?><span class="marke-klein gut"><?= te('automatbereich.nachricht_geoeffnet') ?></span>
    <?php elseif ($s['status'] === Stuecke::ENTWURF && !Stuecke::hatInhalt($s)): ?><span class="marke-klein warn"><?= te('automatbereich.nachricht_fehlt') ?></span>
    <?php elseif ($s['status'] === Stuecke::ENTWURF): ?><span class="marke-klein"><?= te('automatbereich.wartet_auf_pruefung') ?></span><?php endif; ?>
    <?php if ((int) $s['anfragen'] > 0): ?><span class="marke-klein"><?= te('automatbereich.anfragen_anzahl', ['anzahl' => (string) (int) $s['anfragen']]) ?></span><?php endif; ?>
  </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</div>
</div>
