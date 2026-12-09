<?php
use MeinSlip\Domain\Automat\Chat;
/** @var array $liste @var ?array $meldung @var bool $archiv @var int $imArchiv @var int $gesamt */
?>
<p><a href="/konto">← <?= te('automatshop.mein_konto') ?></a></p>
<section class="nachricht-kopf"><h1><?= te('automatshop.nachrichten') ?></h1></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($gesamt > 0): ?>
<nav class="reiter reiter--pille" aria-label="<?= te('automatshop.postfach_ansicht') ?>">
  <a href="/konto/nachrichten"<?= $archiv ? '' : ' aria-current="true"' ?>><?= te('automatshop.postfach_aktuell') ?></a>
  <a href="/konto/nachrichten?zeige=archiv"<?= $archiv ? ' aria-current="true"' : '' ?>><?= te('automatshop.archiv') ?><?= $imArchiv > 0 ? ' ' . $imArchiv : '' ?></a>
</nav>
<?php endif; ?>
<?php if ($archiv): ?><p class="leise archiv-hinweis"><?= te('automatshop.archiv_hinweis', ['tage' => (string) Chat::ARCHIV_TAGE]) ?></p><?php endif; ?>
<?php if ($liste === [] && $gesamt > 0): ?>
<div class="karte"><p><?= te($archiv ? 'automatshop.archiv_leer' : 'automatshop.postfach_leer') ?></p></div>
<?php elseif ($liste === []): ?>
<div class="karte"><p><?= te('automatshop.nachrichten_leer') ?></p><p><a href="/shops"><?= te('automatshop.alle_shops') ?></a></p></div>
<?php else: $basis = '/konto/nachrichten'; $seite = Chat::KAEUFER; require __DIR__ . '/_unterhaltungen.php'; endif; ?>
