<?php
/**
 * Suchfeld fuer Shops und Suche.
 *
 * @var string $text @var string $wo @var int $umkreis @var list<int> $umkreise @var bool $uebergabe
 */
?>
<form class="suchfeld" method="get" action="/suche" role="search" data-suchfeld>
  <div class="suchfeld__zeile">
    <label class="suchfeld__feld"><span><?= te('automatsuche.was') ?></span><input type="search" name="q" maxlength="80" value="<?= e($text) ?>" placeholder="<?= te('automatsuche.was_platzhalter') ?>"></label>
    <label class="suchfeld__feld"><span><?= te('automatsuche.wo') ?></span><input type="text" name="wo" maxlength="80" autocomplete="off" list="wo-liste" value="<?= e($wo) ?>" placeholder="<?= te('automatsuche.wo_platzhalter') ?>"></label>
    <datalist id="wo-liste"></datalist>
    <label class="suchfeld__feld suchfeld__feld--schmal"><span><?= te('automatsuche.umkreis') ?></span><select name="umkreis"><?php foreach ($umkreise as $u): ?><option value="<?= $u ?>"<?= $u === $umkreis ? ' selected' : '' ?>><?= te('automatsuche.km', ['anzahl' => (string) $u]) ?></option><?php endforeach; ?></select></label>
  </div>
  <div class="suchfeld__zeile suchfeld__zeile--unten">
    <label class="haken"><input type="checkbox" name="uebergabe" value="1"<?= $uebergabe ? ' checked' : '' ?>> <span><?= te('automatsuche.uebergabe_moeglich') ?></span></label>
    <button class="pille" type="submit"><?= te('automatsuche.suchen') ?></button>
  </div>
</form>
