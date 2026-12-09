<?php
use MeinSlip\Domain\Automat\Shop;
/**
 * Suchfeld fuer Shops und Suche. Oben steht nur die Textsuche, alles andere
 * klappt unter "Filter" auf. Darunter die Kategorien als Leiste.
 *
 * @var string $text @var string $wo @var int $umkreis @var list<int> $umkreise @var bool $uebergabe @var string $kategorie
 */
$kategorie ??= '';
$aktiv = ($wo !== '' ? 1 : 0) + ($uebergabe ? 1 : 0) + ($kategorie !== '' ? 1 : 0);
$katLink = static fn (string $k): string => '/suche?' . http_build_query(array_filter(['q' => $text, 'kategorie' => $k, 'wo' => $wo, 'umkreis' => $wo !== '' ? (string) $umkreis : '', 'uebergabe' => $uebergabe ? '1' : ''], static fn (string $w): bool => $w !== ''));
?>
<form class="suchfeld" method="get" action="/suche" role="search" data-suchfeld>
  <div class="suchfeld__kopf">
    <label class="suchfeld__feld"><span class="versteckt"><?= te('automatsuche.was') ?></span><input type="search" name="q" maxlength="80" value="<?= e($text) ?>" placeholder="<?= te('automatsuche.was_platzhalter') ?>"></label>
    <button class="pille" type="submit"><?= te('automatsuche.suchen') ?></button>
  </div>
  <details class="suchfeld__filter"<?= $aktiv > 0 ? ' open' : '' ?>>
    <summary><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg><span><?= te('automatsuche.filter') ?></span><?php if ($aktiv > 0): ?><b class="zahl"><?= $aktiv ?></b><?php endif; ?></summary>
    <div class="suchfeld__zeile">
      <label class="suchfeld__feld"><span><?= te('automatshop.kategorie') ?></span><select name="kategorie"><option value=""><?= te('automatshop.kat_alle') ?></option><?php foreach (Shop::KATEGORIEN as $k): ?><option value="<?= $k ?>"<?= $k === $kategorie ? ' selected' : '' ?>><?= te('automatshop.kat_' . $k) ?></option><?php endforeach; ?></select></label>
      <label class="suchfeld__feld"><span><?= te('automatsuche.wo') ?></span><input type="text" name="wo" maxlength="80" autocomplete="off" list="wo-liste" value="<?= e($wo) ?>" placeholder="<?= te('automatsuche.wo_platzhalter') ?>"></label>
      <datalist id="wo-liste"></datalist>
      <label class="suchfeld__feld"><span><?= te('automatsuche.umkreis') ?></span><select name="umkreis"><?php foreach ($umkreise as $u): ?><option value="<?= $u ?>"<?= $u === $umkreis ? ' selected' : '' ?>><?= te('automatsuche.km', ['anzahl' => (string) $u]) ?></option><?php endforeach; ?></select></label>
    </div>
    <label class="haken"><input type="checkbox" name="uebergabe" value="1"<?= $uebergabe ? ' checked' : '' ?>> <span><?= te('automatsuche.uebergabe_moeglich') ?></span></label>
  </details>
</form>
<nav class="kat-leiste" aria-label="<?= te('automatshop.kategorie') ?>">
  <a href="<?= e($katLink('')) ?>"<?= $kategorie === '' ? ' aria-current="true"' : '' ?>><?= te('automatshop.kat_alle') ?></a>
  <?php foreach (Shop::KATEGORIEN as $k): ?><a href="<?= e($katLink($k)) ?>"<?= $k === $kategorie ? ' aria-current="true"' : '' ?>><?= te('automatshop.kat_' . $k) ?></a><?php endforeach; ?>
</nav>
