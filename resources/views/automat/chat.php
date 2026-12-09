<?php
use MeinSlip\Domain\Automat\Chat;
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/**
 * Eine Unterhaltung, fuer Kaeufer und Anbieterin gleich.
 * @var array $u @var array $nachrichten @var string $ich @var string $gegenueber @var string $aktion
 * @var string $zurueck @var ?string $shopLink @var ?array $meldung @var array $einstellungen
 */
$gesperrt = $u['gesperrt_am'] !== null;
$slug = (string) ($u['shop_slug'] ?? '');
?>
<p><a href="<?= e($zurueck) ?>">← <?= te('automatshop.nachrichten') ?></a></p>
<section class="nachricht-kopf">
  <h1 class="chat-kopf"><?php if ($ich === Chat::ANBIETERIN && !empty($u['kaeufer_bild'])): ?><span class="profil__bild profil__bild--klein"><img src="/kaeufer/bild/<?= (int) $u['kaeufer_id'] ?>" alt=""></span><?php endif; ?><?= e($gegenueber) ?><?= haken($ich === Chat::KAEUFER ? ($u['shop_verifiziert'] ?? null) : ($u['kaeufer_verifiziert'] ?? null)) ?></h1>
  <?php if ($shopLink !== null): ?><p><a href="<?= e($shopLink) ?>"><?= te('automatshop.zum_shop') ?></a></p><?php endif; ?>
  <?php $mehr = $ich === Chat::KAEUFER
      ? ['art' => 'shop', 'id' => (int) $u['anbieterin_id'], 'zurueck' => $aktion, 'block' => $slug !== '' ? ['aktion' => '/shop/' . $slug . '/blockieren', 'an' => !empty($blockiert)] : null]
      : ['art' => 'kaeufer', 'id' => (int) $u['kaeufer_id'], 'zurueck' => $aktion, 'block' => ['aktion' => '/mein-bereich/blockieren/' . (int) $u['kaeufer_id'], 'an' => !empty($blockiert)]];
  require __DIR__ . '/_mehr.php'; ?>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>

<ol class="chat">
  <?php foreach ($nachrichten as $n): $eigen = $n['von'] === $ich; ?>
  <li class="chat__zeile<?= $eigen ? ' chat__zeile--eigen' : '' ?>">
    <div class="chat__blase">
      <?php if ($n['artikel_titel'] !== null): ?>
      <p class="chat__bezug"><?php if ((int) $n['ist_kaufanfrage']): ?><span class="marke-klein gut"><?= te('automatshop.kaufanfrage') ?></span> <?php endif; ?>
        <?php if ($slug !== ''): ?><a href="<?= e('/shop/' . $slug . '/' . (int) $n['artikel_id']) ?>"><?= e((string) $n['artikel_titel']) ?></a><?php else: ?><?= e((string) $n['artikel_titel']) ?><?php endif; ?>
        · <?= e(geld((int) $n['artikel_preis'])) ?></p>
      <?php endif; ?>
      <p class="mehrzeilig"><?= e((string) $n['text']) ?></p>
      <p class="chat__zeit"><?= $eigen ? te('automatshop.du') . ' · ' : '' ?><?= e(Zeit::anzeigen((string) $n['angelegt_am'])) ?></p>
    </div>
  </li>
  <?php endforeach; ?>
</ol>
<span id="ende"></span>

<?php if ($gesperrt): ?>
<div class="hinweis" role="status"><?= te($ich === Chat::KAEUFER ? 'automatshop.gesperrt_hinweis_kaeufer' : 'automatshop.gesperrt_hinweis_anbieterin') ?></div>
<?php else: ?>
<form method="post" action="<?= e($aktion) ?>" class="karte">
  <?= Formularschutz::feld() ?>
  <label for="text" class="versteckt"><?= te('automatshop.antworten') ?></label>
  <textarea id="text" name="text" maxlength="4000" required placeholder="<?= te('automatshop.nachricht_platzhalter') ?>"></textarea>
  <button class="knopf" type="submit"><?= te('automatshop.senden') ?></button>
</form>
<?php endif; ?>
<p class="leise"><?= te('automatshop.sicherheit_hinweis', ['email' => (string) ($einstellungen['kontakt_email'] ?? '')]) ?></p>

<?php if ($ich === Chat::ANBIETERIN): ?>
<form method="post" action="<?= e($aktion . '/sperren') ?>" class="inline"><?= Formularschutz::feld() ?>
  <input type="hidden" name="gesperrt" value="<?= $gesperrt ? '0' : '1' ?>">
  <button class="knopf klein zweit" type="submit"<?= $gesperrt ? '' : ' data-frage="' . te('automatshop.frage_sperren') . '" onclick="return confirm(this.dataset.frage)"' ?>><?= te($gesperrt ? 'automatshop.entsperren' : 'automatshop.sperren') ?></button>
</form>
<?php endif; ?>
