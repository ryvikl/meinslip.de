<?php
/**
 * »Dein Shop steht in einer Minute«: Bild aus der Shop-Verwaltung, drei Schritte, Knopf.
 * Steht auf der Startseite und auf der Seite für Anbieterinnen.
 *
 * @var ?array $konto @var ?array $anbieterinKonto @var bool $ohneMehr
 */
$seHatShop = ($anbieterinKonto ?? null) !== null;
$seZiel = $seHatShop ? '/mein-bereich/shop' : ((($konto ?? null) !== null) ? '/konto#verkaufen' : '/konto/registrieren');
?>
<section class="buehne buehne--grau zug zug--gedreht" id="selbst-verkaufen">
  <div class="zug__innen">
    <div class="zug__bild zeig"><figure class="handy"><div class="handy__rahmen"><div class="handy__glas"><img src="/assets/start/meinshop.webp?v=1" width="786" height="1600" alt="<?= te('automatstart.bild_meinshop') ?>" loading="lazy" decoding="async"></div></div></figure></div>
    <div class="zug__text zeig">
      <p class="vorzeile"><?= te('automatstart.verkaufen_vorzeile') ?></p>
      <h2 class="gross"><?= te('automatstart.verkaufen_titel_1') ?> <span><?= te('automatstart.verkaufen_titel_2') ?></span></h2>
      <p class="einleitung"><?= te('automatstart.verkaufen_text') ?></p>
      <ol class="schritte">
        <?php foreach ([1, 2, 3] as $s): ?>
        <li><b><?= $s ?></b><div><h3><?= te('automatstart.verkaufen_schritt_' . $s) ?></h3><p><?= te('automatstart.verkaufen_schritt_' . $s . '_text') ?></p></div></li>
        <?php endforeach; ?>
      </ol>
      <div class="knoepfe">
        <a class="pille" href="<?= e($seZiel) ?>"><?= te($seHatShop ? 'automatstart.verkaufen_knopf_shop' : 'automatstart.verkaufen_knopf') ?></a>
        <?php if (empty($ohneMehr)): ?><a class="pfeil" href="/anbieterin-werden"><?= te('automatstart.verkaufen_mehr') ?></a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
