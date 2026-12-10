<?php
use MeinSlip\Http\Formularschutz;
/** @var list<array<string,mixed>> $gefolgt @var ?array $meldung */
?>
<section class="nachricht-kopf">
  <h1><?= te('automatprofil.folge_liste') ?></h1>
  <p class="leise"><?= te(count($gefolgt) === 1 ? 'automatprofil.folge_zahl_eins' : 'automatprofil.folge_zahl', ['anzahl' => (string) count($gefolgt)]) ?></p>
</section>
<?php if (($meldung ?? null) !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($gefolgt === []): ?>
<p class="leer"><?= te('automatprofil.folge_leer') ?> <a href="/shops"><?= te('automatprofil.shops_ansehen') ?></a></p>
<?php else: ?>
<?php if (count($gefolgt) > 6): ?>
<label class="folge-suche"><span class="versteckt"><?= te('automatprofil.folge_suche') ?></span>
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 4a7 7 0 100 14 7 7 0 000-14zM20 20l-4-4"/></svg>
  <input type="search" placeholder="<?= te('automatprofil.folge_suche') ?>" autocomplete="off" data-filter="folge">
</label>
<?php endif; ?>
<ul class="folge" data-filter-liste="folge">
  <?php foreach ($gefolgt as $g): $gn = (string) $g['pseudonym']; $gz = '/shop/' . $g['shop_slug']; ?>
  <li data-name="<?= e(mb_strtolower($gn)) ?>">
    <a class="folge__wer" href="<?= e($gz) ?>">
      <span class="profil__bild<?= !empty($g['status_text']) ? ' profil__bild--ring' : '' ?>"><?php if (!empty($g['profilbild'])): ?><img src="/shop/bild/profil/<?= (int) $g['id'] ?>?g=160" alt="" loading="lazy"><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr($gn, 0, 1))) ?></b><?php endif; ?></span>
      <span class="folge__text"><strong><?= e($gn) ?><?= haken($g['verifiziert_am'] ?? null) ?></strong><?php if (!empty($g['status_text'])): ?><small><?= e((string) $g['status_text']) ?></small><?php endif; ?></span>
    </a>
    <form method="post" action="<?= e($gz . '/folgen') ?>"><?= Formularschutz::feld() ?><input type="hidden" name="zurueck" value="/konto/folge-ich">
      <button class="folge__knopf" type="submit" data-frage="<?= te('automatprofil.entfolgen_frage', ['name' => $gn]) ?>" onclick="return confirm(this.dataset.frage)"><?= te('automatprofil.gefolgt') ?></button>
    </form>
  </li>
  <?php endforeach; ?>
</ul>
<p class="leer leer--klein" data-filter-leer="folge" hidden><?= te('automatprofil.folge_kein_treffer') ?></p>
<?php endif; ?>
