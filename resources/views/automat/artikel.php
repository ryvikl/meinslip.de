<?php
use MeinSlip\Http\Formularschutz;
/** @var array $artikel @var array $bilder @var ?array $meldung @var ?array $konto @var bool $eigen */
$slug = (string) $artikel['shop_slug'];
$hier = '/shop/' . $slug . '/' . (int) $artikel['id'];
$name = (string) $artikel['pseudonym'];
$gast = $konto === null && ($anbieterinKonto ?? null) === null;
?>
<p><a href="<?= e('/shop/' . $slug) ?>">← <?= te('automatshop.zurueck_zum_shop') ?></a></p>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>

<div class="artikel-seite">
  <div class="artikel-fotos">
    <?php if ($bilder !== []): ?>
    <div class="galerie">
      <?php foreach ($bilder as $b): ?><a href="/shop/bild/<?= (int) $b['id'] ?>" target="_blank" rel="noopener"><img <?= bild_quellen('/shop/bild/' . (int) $b['id'], '(max-width: 760px) 100vw, 620px') ?> alt=""></a><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($gast && $bilder !== []): ?><p class="leise"><?= te('automatshop.fotos_nur_mit_konto') ?></p><?php endif; ?>
  </div>

  <div class="artikel-text">
    <section class="karte">
      <p class="vorzeile artikel-von"><a href="<?= e('/shop/' . $slug) ?>"><span class="profil__bild profil__bild--klein"><?php if (!empty($artikel['profilbild'])): ?><img src="/shop/bild/profil/<?= (int) $artikel['anbieterin_id'] ?>?g=160" alt=""><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr($name, 0, 1))) ?></b><?php endif; ?></span><?= e($name) ?></a><?= haken($artikel['verifiziert_am'] ?? null) ?></p>
      <?php $mehr = ['art' => 'artikel', 'id' => (int) $artikel['id'], 'zurueck' => '/shop/' . $slug . '/' . (int) $artikel['id']]; require __DIR__ . '/_mehr.php'; ?>
      <h1 class="artikel-titel"><?= e((string) $artikel['titel']) ?></h1>
      <p class="artikel-preis"><?= e(geld((int) $artikel['preis_cent'])) ?>
        <span class="marke-klein stand stand--<?= e((string) $artikel['status']) ?>"><?= te('automatshop.status_' . $artikel['status']) ?></span>
      </p>
      <?php if (trim((string) $artikel['beschreibung']) !== ''): ?><p class="mehrzeilig"><?= e((string) $artikel['beschreibung']) ?></p><?php endif; ?>
      <?php if (($artikel['plz'] ?? null) !== null): ?><p class="standort-zeile"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0113 0c0 5-6.5 11-6.5 11zM12 12.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z"/></svg><a href="<?= e('/suche?wo=' . rawurlencode($artikel['plz'] . ' ' . $artikel['ort'])) ?>"><?= e($artikel['plz'] . ' ' . $artikel['ort']) ?></a><?php if (!empty($artikel['uebergabe'])): ?> <span class="marke-klein gut"><?= te('automatsuche.uebergabe_moeglich') ?></span><?php endif; ?></p><?php endif; ?>
      <?php if (!empty($artikel['kategorie'])): ?><p class="kat-marke"><a href="<?= e('/suche?kategorie=' . $artikel['kategorie']) ?>"><?= te('automatshop.kat_' . $artikel['kategorie']) ?></a></p><?php endif; ?>
      <?php if (trim((string) ($artikel['versand'] ?? '')) !== ''): ?><p class="leise"><?= te('automatshop.versand') ?>: <?= e((string) $artikel['versand']) ?></p><?php endif; ?>
    </section>

    <?php if ($eigen ?? false): ?>
    <?php /* Der eigene Artikel: bearbeiten statt anfragen. */ ?>
    <section class="karte artikel-kauf">
      <div class="knoepfe">
        <a class="knopf" href="/mein-bereich/artikel/<?= (int) $artikel['id'] ?>"><?= te('automatshop.artikel_bearbeiten') ?></a>
        <a class="knopf zweit" href="/mein-bereich/shop"><?= te('automatplus.verwalten') ?></a>
      </div>
      <p class="leise"><?= te('automatshop.artikel_eigen_hinweis') ?></p>
    </section>
    <?php elseif ($gast): ?>
    <section class="karte">
      <p><?= te('automatshop.fotos_nur_mit_konto') ?></p>
      <div class="zeile-knoepfe"><a class="knopf klein" href="<?= e('/konto/registrieren?weiter=' . $hier) ?>"><?= te('automatshop.konto_anlegen') ?></a><a class="knopf klein zweit" href="<?= e('/konto/anmelden?weiter=' . $hier) ?>"><?= te('automatshop.anmelden') ?></a></div>
    </section>
    <?php elseif ($konto !== null && $artikel['status'] === 'online'): ?>
    <section class="karte artikel-kauf">
      <div class="knoepfe">
        <a class="knopf" href="<?= e($hier . '/nachricht?kaufen=1') ?>"><?= te('automatshop.kaufen_anfragen') ?></a>
        <a class="knopf zweit" href="<?= e($hier . '/nachricht') ?>"><?= te('automatshop.frage_zum_artikel') ?></a>
      </div>
      <p class="leise"><?= te('automatshop.kaufen_hinweis', ['name' => $name]) ?></p>
    </section>
    <?php endif; ?>
  </div>
</div>
