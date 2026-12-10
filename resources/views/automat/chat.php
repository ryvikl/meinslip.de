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
$gb = Chat::gegenueberBild($u, $ich);
$gbMarke = '<span class="profil__bild profil__bild--klein">' . ($gb['url'] !== null ? '<img src="' . e($gb['url']) . '" alt="">' : '<b aria-hidden="true">' . e($gb['buchstabe']) . '</b>') . '</span>';
?>
<p><a href="<?= e($zurueck) ?>">← <?= te('automatshop.nachrichten') ?></a></p>
<section class="nachricht-kopf">
  <h1 class="chat-kopf"><?= $gbMarke ?><?= e($gegenueber) ?><?= haken($ich === Chat::KAEUFER ? ($u['shop_verifiziert'] ?? null) : ($u['kaeufer_verifiziert'] ?? null)) ?></h1>
  <?php if ($shopLink !== null): ?><p><a href="<?= e($shopLink) ?>"><?= te('automatshop.zum_shop') ?></a></p><?php endif; ?>
  <?php $mehr = $ich === Chat::KAEUFER
      ? ['art' => 'shop', 'id' => (int) $u['anbieterin_id'], 'zurueck' => $aktion, 'block' => $slug !== '' ? ['aktion' => '/shop/' . $slug . '/blockieren', 'an' => !empty($blockiert)] : null]
      : ['art' => 'kaeufer', 'id' => (int) $u['kaeufer_id'], 'zurueck' => $aktion, 'block' => ['aktion' => '/mein-bereich/blockieren/' . (int) $u['kaeufer_id'], 'an' => !empty($blockiert)]];
  require __DIR__ . '/_mehr.php'; ?>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>

<?php if ($nachrichten === []): ?><p class="leer"><?= te('automatshop.chat_leer', ['name' => $gegenueber]) ?></p><?php endif; ?>
<ol class="chat">
  <?php foreach ($nachrichten as $n): $eigen = $n['von'] === $ich; ?>
  <li class="chat__zeile<?= $eigen ? ' chat__zeile--eigen' : '' ?>">
    <?php if (!$eigen): ?><?= $gbMarke ?><?php endif; ?>
    <div class="chat__blase">
      <?php if ($n['artikel_titel'] !== null): ?>
      <p class="chat__bezug"><?php if ((int) $n['ist_kaufanfrage']): ?><span class="marke-klein gut"><?= te('automatshop.kaufanfrage') ?></span> <?php endif; ?>
        <?php if ($slug !== ''): ?><a href="<?= e('/shop/' . $slug . '/' . (int) $n['artikel_id']) ?>"><?= e((string) $n['artikel_titel']) ?></a><?php else: ?><?= e((string) $n['artikel_titel']) ?><?php endif; ?>
        · <?= e(geld((int) $n['artikel_preis'])) ?></p>
      <?php endif; ?>
      <?php if (($n['datei_art'] ?? null) === 'bild'): ?><a class="chat__foto" href="<?= e($aktion . '/datei/' . (int) $n['id']) ?>" target="_blank" rel="noopener"><img src="<?= e($aktion . '/datei/' . (int) $n['id']) ?>" alt="<?= te('automatmedien.foto') ?>" loading="lazy"></a>
      <?php elseif (($n['datei_art'] ?? null) === 'audio'): ?><audio class="chat__ton" src="<?= e($aktion . '/datei/' . (int) $n['id']) ?>" controls preload="none"></audio><?php endif; ?>
      <?php if (trim((string) $n['text']) !== ''): ?><p class="mehrzeilig"><?= e((string) $n['text']) ?></p><?php endif; ?>
      <p class="chat__zeit"><?= $eigen ? te('automatshop.du') . ' · ' : '' ?><?= e(Zeit::anzeigen((string) $n['angelegt_am'])) ?></p>
    </div>
  </li>
  <?php endforeach; ?>
</ol>
<span id="ende"></span>

<?php if ($gesperrt): ?>
<div class="hinweis" role="status"><?= te($ich === Chat::KAEUFER ? 'automatshop.gesperrt_hinweis_kaeufer' : 'automatshop.gesperrt_hinweis_anbieterin') ?></div>
<?php else: ?>
<?php $bezug ??= null; ?>
<form method="post" action="<?= e($aktion) ?>" class="karte chat-form" enctype="multipart/form-data" data-chat-form id="schreiben">
  <?= Formularschutz::feld() ?>
  <?php if ($bezug !== null): $ba = $bezug['artikel']; ?>
  <div class="chat-bezug">
    <input type="hidden" name="artikel" value="<?= (int) $ba['id'] ?>"><input type="hidden" name="kaufen" value="<?= $bezug['kaufen'] ? '1' : '0' ?>">
    <?php if ($bezug['bild'] !== null): ?><img src="/shop/bild/<?= (int) $bezug['bild'] ?>?g=160" alt=""><?php endif; ?>
    <p><span class="marke-klein<?= $bezug['kaufen'] ? ' gut' : '' ?>"><?= te($bezug['kaufen'] ? 'automatshop.kaufanfrage' : 'automatshop.bezug_frage') ?></span><strong><?= e((string) $ba['titel']) ?></strong><span class="leise"><?= e(geld((int) $ba['preis_cent'])) ?></span></p>
    <a href="<?= e($aktion . '#schreiben') ?>" aria-label="<?= te('automatshop.bezug_weg') ?>">×</a>
  </div>
  <?php endif; ?>
  <label for="text" class="versteckt"><?= te('automatshop.antworten') ?></label>
  <textarea id="text" name="text" maxlength="4000" placeholder="<?= te('automatshop.nachricht_platzhalter') ?>"><?= $bezug !== null && $bezug['kaufen'] ? te('automatshop.kaufanfrage_standardtext') : '' ?></textarea>
  <div class="chat-form__fuss">
    <label class="datei-knopf"><input type="file" name="anhang" accept="image/jpeg,image/png,image/webp,audio/*"><span><?= te('automatmedien.foto_oder_ton') ?></span></label>
    <button class="knopf klein zweit chat-form__ton" type="button" data-ton hidden data-start="<?= te('automatmedien.aufnehmen') ?>" data-stopp="<?= te('automatmedien.stopp') ?>"><?= te('automatmedien.aufnehmen') ?></button>
    <button class="knopf klein" type="submit"><?= te($bezug !== null && $bezug['kaufen'] ? 'automatshop.kaufanfrage_senden' : 'automatshop.senden') ?></button>
  </div>
</form>
<?php endif; ?>
<p class="leise"><?= te('automatshop.sicherheit_hinweis', ['email' => (string) ($einstellungen['kontakt_email'] ?? '')]) ?></p>

<?php if ($ich === Chat::ANBIETERIN): ?>
<form method="post" action="<?= e($aktion . '/sperren') ?>" class="inline"><?= Formularschutz::feld() ?>
  <input type="hidden" name="gesperrt" value="<?= $gesperrt ? '0' : '1' ?>">
  <button class="knopf klein zweit" type="submit"<?= $gesperrt ? '' : ' data-frage="' . te('automatshop.frage_sperren') . '" onclick="return confirm(this.dataset.frage)"' ?>><?= te($gesperrt ? 'automatshop.entsperren' : 'automatshop.sperren') ?></button>
</form>
<?php endif; ?>
