<?php
use MeinSlip\Http\Formularschutz;
/**
 * Kommentare eines Beitrags: Liste und Eingabefeld. Steht auf der Seite des
 * Beitrags und wird vom Kommentar-Blatt nachgeladen.
 *
 * @var array $b @var bool $eigen @var list<array<string,mixed>> $kommentare @var bool $darfSchreiben
 * @var ?array $konto @var ?array $anbieterinKonto
 */
$zurueck = '/beitrag/' . (int) $b['id'];
// Ohne Benutzernamen kann ein Käuferkonto nicht kommentieren.
$ohneName = !$eigen && ($konto ?? null) !== null && trim((string) ($konto['name'] ?? '')) === '';
$seit = static function (string $zeit): string {
    $sek = max(0, time() - (int) strtotime($zeit . ' UTC'));

    return $sek < 3600 ? te('automatprofil.vor_min', ['anzahl' => max(1, intdiv($sek, 60))])
        : ($sek < 86400 ? te('automatprofil.vor_std', ['anzahl' => intdiv($sek, 3600)])
        : te('automatprofil.vor_tagen', ['anzahl' => intdiv($sek, 86400)]));
};
?>
<section class="kommentare" id="kommentare" data-anzahl="<?= count($kommentare) ?>">
  <h2><?= te('automatgemeinschaft.kommentare') ?> <span><?= count($kommentare) ?></span></h2>
  <?php if ($kommentare === []): ?><p class="leise"><?= te('automatgemeinschaft.noch_keine') ?></p><?php endif; ?>
  <ul>
    <?php foreach ($kommentare as $c):
        $vonShop = $c['anbieterin_id'] !== null;
        $name = $vonShop ? (string) $c['pseudonym'] : (string) ($c['kaeufer_name'] ?? '');
        $bild = $vonShop ? (!empty($c['shop_bild']) ? '/shop/bild/profil/' . (int) $c['anbieterin_id'] . '?g=160' : null) : (!empty($c['kaeufer_bild']) ? '/kaeufer/bild/' . (int) $c['kaeufer_id'] . '?g=160' : null);
        $meiner = (!$vonShop && ($konto ?? null) !== null && (int) $konto['id'] === (int) $c['kaeufer_id']) || ($vonShop && $eigen);
    ?>
    <li id="kommentar-<?= (int) $c['id'] ?>">
      <span class="profil__bild profil__bild--klein"><?php if ($bild !== null): ?><img src="<?= e($bild) ?>" alt="" loading="lazy"><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr($name !== '' ? $name : '?', 0, 1))) ?></b><?php endif; ?></span>
      <div class="kommentar">
        <p><strong><?php if ($vonShop): ?><a href="<?= e('/shop/' . $c['shop_slug']) ?>"><?= e($name) ?></a><?php else: ?><?= e($name) ?><?php endif; ?><?= haken($vonShop ? $c['shop_verifiziert'] : $c['kaeufer_verifiziert']) ?></strong> <?= e((string) $c['text']) ?></p>
        <div class="kommentar__fuss"><time><?= $seit((string) $c['angelegt_am']) ?></time>
          <?php if ($meiner || $eigen): ?><form method="post" action="/kommentar/<?= (int) $c['id'] ?>/loeschen"><?= Formularschutz::feld() ?><button type="submit"><?= te('automatprofil.loeschen') ?></button></form><?php endif; ?>
        </div>
      </div>
      <?php if (!$meiner): $mehr = ['art' => 'kommentar', 'id' => (int) $c['id'], 'zurueck' => $zurueck, 'block' => $eigen && !$vonShop ? ['aktion' => '/mein-bereich/blockieren/' . (int) $c['kaeufer_id'], 'an' => false] : null]; require __DIR__ . '/_mehr.php'; endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>

  <?php if ($ohneName): ?>
  <p class="leise kommentare__hinweis"><a href="/konto#profil"><?= te('automatprofil.erst_benutzername') ?></a></p>
  <?php elseif ($darfSchreiben): ?>
  <form method="post" action="/beitrag/<?= (int) $b['id'] ?>/kommentar" class="kommentar-form">
    <?= Formularschutz::feld() ?>
    <label for="kommentar-text" class="versteckt"><?= te('automatgemeinschaft.schreiben') ?></label>
    <input id="kommentar-text" name="text" type="text" maxlength="500" required autocomplete="off" placeholder="<?= te('automatgemeinschaft.platzhalter') ?>">
    <button class="knopf klein" type="submit"><?= te('automatgemeinschaft.senden') ?></button>
  </form>
  <?php elseif (($konto ?? null) === null && ($anbieterinKonto ?? null) === null): ?>
  <p class="leise"><a href="<?= e('/konto/anmelden?weiter=' . rawurlencode($zurueck)) ?>"><?= te('automatgemeinschaft.anmelden_zum_schreiben') ?></a></p>
  <?php endif; ?>
</section>
