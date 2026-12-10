<?php
use MeinSlip\Domain\Automat\Wuensche;
use MeinSlip\Http\Formularschutz;
/** @var array $shop @var ?array $meldung */
$slug = (string) $shop['shop_slug'];
$name = (string) $shop['pseudonym'];
?>
<p><a href="<?= e('/shop/' . $slug) ?>">← <?= te('automatshop.zurueck_zum_shop') ?></a></p>
<section class="nachricht-kopf">
  <h1 class="chat-kopf"><span class="profil__bild profil__bild--klein"><?php if (!empty($shop['profilbild'])): ?><img src="/shop/bild/profil/<?= (int) $shop['id'] ?>?g=160" alt=""><?php else: ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr($name, 0, 1))) ?></b><?php endif; ?></span><?= te('automatwunsch.anfragen') ?></h1>
  <p class="leise"><?= te('automatwunsch.anfragen_kurz', ['name' => $name]) ?></p>
</section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<form method="post" action="<?= e('/shop/' . $slug . '/wunsch') ?>" class="karte">
  <?= Formularschutz::feld() ?>
  <label for="wunsch-text"><?= te('automatwunsch.was') ?></label>
  <textarea id="wunsch-text" name="text" minlength="10" maxlength="1500" required placeholder="<?= te('automatwunsch.was_platzhalter') ?>"></textarea>
  <div class="standort__zeile standort__zeile--zwei">
    <div><label for="tragedauer"><?= te('automatwunsch.tragedauer') ?></label>
      <select id="tragedauer" name="tragedauer"><?php foreach (Wuensche::TRAGEDAUER as $t): ?><option><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div><label for="budget"><?= te('automatwunsch.budget') ?></label>
      <input id="budget" name="budget" type="text" inputmode="decimal" maxlength="8" placeholder="40"></div>
  </div>
  <button class="knopf" type="submit"><?= te('automatwunsch.absenden') ?></button>
  <p class="leise"><?= te('automatwunsch.hinweis') ?></p>
</form>
