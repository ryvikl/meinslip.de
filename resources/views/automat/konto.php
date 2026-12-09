<?php
use MeinSlip\Domain\Automat\Zeit;
use MeinSlip\Http\Formularschutz;
/** @var array $konto @var array $stuecke @var int $ungelesen @var ?array $meldung */
?>
<section class="nachricht-kopf">
  <h1><?= te('automatshop.mein_konto') ?></h1>
  <p class="leise"><?= te('automat.konto_angemeldet_als') ?> <?= e((string) $konto['email']) ?></p>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<a class="karte" href="/konto/nachrichten" style="display:block;text-decoration:none;color:inherit">
  <strong><?= te('automatshop.nachrichten') ?></strong>
  <?php if ($ungelesen > 0): ?><span class="marke-klein warn"><?= te('automatshop.neu_anzahl', ['anzahl' => (string) $ungelesen]) ?></span><?php endif; ?>
</a>
<h2><?= te('automat.code_meine_stuecke') ?></h2>
<?php if ($stuecke === []): ?>
<div class="karte"><p style="margin:0"><?= te('automat.konto_du_hast_noch_kein') ?></p></div>
<?php endif; ?>
<?php foreach ($stuecke as $s): ?>
<a class="karte" href="/s/<?= e((string) $s['code']) ?>" style="display:block;text-decoration:none;color:inherit">
  <strong><?= te('automat.konto_nachricht_von') ?> <?= e((string) $s['pseudonym']) ?></strong>
  <div class="leise"><?= e((string) $s['artikelnummer']) ?> <?= te('automat.konto_freigeschaltet_am') ?> <?= e(Zeit::anzeigen((string) $s['eingeloest_am'])) ?></div>
</a>
<?php endforeach; ?>
<?php if (($gefolgt ?? []) !== []): ?>
<h2><?= te('automatprofil.folge_liste') ?></h2>
<ul class="folge-liste">
  <?php foreach ($gefolgt as $g): ?>
  <li><a href="<?= e('/shop/' . $g['shop_slug']) ?>">
    <span class="profil__bild profil__bild--klein"><?php if (!empty($g['profilbild'])): ?><img src="/shop/bild/profil/<?= (int) $g['id'] ?>" alt="" loading="lazy"><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $g['pseudonym'], 0, 1))) ?></b><?php endif; ?></span>
    <span><strong><?= e((string) $g['pseudonym']) ?></strong><?php if (!empty($g['status_text'])): ?><small><?= e((string) $g['status_text']) ?></small><?php endif; ?></span>
  </a></li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
<h2 id="merkliste"><?= te('automatprofil.merkliste') ?></h2>
<?php if (($merkliste ?? []) === []): ?>
<div class="karte"><p style="margin:0"><?= te('automatprofil.merkliste_leer') ?></p></div>
<?php else: ?>
<ul class="kacheln-drei">
  <?php foreach ($merkliste as $r): ?>
  <li<?= $r['status'] === 'verkauft' ? ' class="weg"' : '' ?>><a href="<?= e('/shop/' . $r['shop_slug'] . '/' . (int) $r['id']) ?>">
    <?php if ($r['titelbild'] !== null): ?><img src="/shop/bild/<?= (int) $r['titelbild'] ?>" alt="<?= e((string) $r['titel']) ?>" loading="lazy"><?php else: ?><span><?= e((string) $r['titel']) ?></span><?php endif; ?>
    <?php if ($r['status'] !== 'online'): ?><em><?= te('automatshop.status_' . $r['status']) ?></em><?php endif; ?>
    <b><?= e(geld((int) $r['preis_cent'])) ?></b>
  </a></li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
<form method="post" action="/konto/name" class="karte">
  <?= Formularschutz::feld() ?>
  <label for="name"><?= te('automatshop.dein_name') ?></label>
  <input id="name" name="name" type="text" maxlength="40" value="<?= e((string) ($konto['name'] ?? '')) ?>">
  <p class="leise"><?= te('automatshop.dein_name_hinweis') ?></p>
  <button class="knopf zweit" type="submit"><?= te('automatshop.speichern') ?></button>
</form>
<form method="post" action="/konto/abmelden" class="knoepfe"><?= Formularschutz::feld() ?><button class="knopf zweit" type="submit"><?= te('automat.konto_abmelden') ?></button></form>
