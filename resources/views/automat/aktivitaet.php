<?php
/**
 * Die Glocke: was seit dem letzten Blick passiert ist.
 *
 * @var list<array<string,mixed>> $eintraege @var bool $istAnbieterin
 */
$symbole = [
    'folgt' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
    'herz' => 'M12 20s-7-4.4-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.6-7 10-7 10z',
    'gemerkt' => 'M6 4h12v17l-6-4-6 4z',
    'kommentar' => 'M4 5h16v11H9l-5 4z',
];
$wann = static function (string $zeit): string {
    $sek = max(0, time() - (int) strtotime($zeit . ' UTC'));

    return $sek < 3600 ? te('automatprofil.vor_min', ['anzahl' => max(1, intdiv($sek, 60))])
        : ($sek < 86400 ? te('automatprofil.vor_std', ['anzahl' => intdiv($sek, 3600)])
        : te('automatprofil.vor_tagen', ['anzahl' => intdiv($sek, 86400)]));
};
$gruppen = [
    'neu' => array_values(array_filter($eintraege, static fn (array $e): bool => $e['neu'])),
    'frueher' => array_values(array_filter($eintraege, static fn (array $e): bool => !$e['neu'])),
];
?>
<section class="glocke-seite">
  <h1><?= te('automatglocke.titel') ?></h1>
  <form class="push-karte" data-push hidden>
    <?= \MeinSlip\Http\Formularschutz::feld() ?>
    <p><strong><?= te('automatpush.karte_titel') ?></strong><br><span data-push-text data-aus="<?= te('automatpush.karte_aus') ?>" data-an="<?= te('automatpush.karte_an') ?>" data-gesperrt="<?= te('automatpush.karte_gesperrt') ?>" data-app="<?= te('automatpush.karte_app') ?>"><?= te('automatpush.karte_aus') ?></span></p>
    <button class="knopf klein" type="submit" data-an="<?= te('automatpush.einschalten') ?>" data-aus="<?= te('automatpush.ausschalten') ?>"><?= te('automatpush.einschalten') ?></button>
    <a class="knopf klein zweit" href="/app" data-push-app hidden><?= te('automatpush.zur_app') ?></a>
  </form>
  <?php if ($eintraege === []): ?>
  <div class="glocke-leer">
    <p><strong><?= te('automatglocke.leer') ?></strong></p>
    <p><?= te($istAnbieterin ? 'automatglocke.leer_anbieterin' : 'automatglocke.leer_kaeufer') ?></p>
    <p><a class="pille" href="<?= $istAnbieterin ? '/mein-bereich' : '/shops' ?>"><?= te($istAnbieterin ? 'automatglocke.beitrag_schreiben' : 'automatglocke.shops_ansehen') ?></a></p>
  </div>
  <?php endif; ?>
  <?php foreach ($gruppen as $name => $liste): if ($liste === []) { continue; } ?>
  <h2><?= te('automatglocke.' . $name) ?></h2>
  <ul class="glocke-liste">
    <?php foreach ($liste as $e):
        $erste = $e['wer'][0] ?? '';
        $wer = $erste !== '' ? $erste : t('automatglocke.jemand');
        $viele = $e['anzahl'] > 1;
        $vonShop = in_array($e['art'], ['beitrag', 'artikel', 'status'], true);
        $tag = $e['ziel'] !== null ? 'a' : 'div';
    ?>
    <li<?= $e['neu'] ? ' class="ist-neu"' : '' ?>>
      <<?= $tag ?> class="glocke-zeile"<?= $e['ziel'] !== null ? ' href="' . e($e['ziel']) . '"' : '' ?>>
        <span class="glocke-bild glocke-bild--<?= e($e['art']) ?>"><?php if ($vonShop && $e['bild'] !== null): ?><img src="<?= e($e['bild']) ?>" alt="" loading="lazy"><?php elseif ($vonShop): ?><b aria-hidden="true"><?= e(mb_strtoupper(mb_substr($wer, 0, 1))) ?></b><?php else: ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $symbole[$e['art']] ?>"/></svg><?php endif; ?></span>
        <span class="glocke-text"><strong><?= e($wer) ?><?= haken(!empty($e['haken'])) ?></strong><?php if ($viele): ?> <?= $e['anzahl'] === 2 ? te('automatglocke.und_eine') : te('automatglocke.und_weitere', ['anzahl' => $e['anzahl'] - 1]) ?><?php endif; ?>
          <?= te('automatglocke.' . $e['art'] . ($viele && in_array($e['art'], ['gemerkt', 'herz', 'kommentar'], true) ? '_viele' : '')) ?>
          <?php if ($e['titel'] !== '' && $e['art'] !== 'beitrag'): ?><em><?= e($e['titel']) ?></em><?php endif; ?>
          <time><?= $wann($e['zeit']) ?></time></span>
        <?php if (!$vonShop && $e['bild'] !== null): ?><img class="glocke-daumen" src="<?= e($e['bild']) ?>" alt="" loading="lazy"><?php endif; ?>
      </<?= $tag ?>>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endforeach; ?>
</section>
