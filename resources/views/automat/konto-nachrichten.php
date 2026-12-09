<?php
use MeinSlip\Domain\Automat\Chat;
/** @var array $liste @var ?array $meldung */
?>
<p><a href="/konto">← <?= te('automatshop.mein_konto') ?></a></p>
<section class="nachricht-kopf"><h1><?= te('automatshop.nachrichten') ?></h1></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($liste === []): ?>
<div class="karte"><p><?= te('automatshop.nachrichten_leer') ?></p><p><a href="/shops"><?= te('automatshop.alle_shops') ?></a></p></div>
<?php else: $basis = '/konto/nachrichten'; $seite = Chat::KAEUFER; require __DIR__ . '/_unterhaltungen.php'; endif; ?>
