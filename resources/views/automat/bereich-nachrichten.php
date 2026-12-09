<?php
use MeinSlip\Domain\Automat\Chat;
/** @var array $liste @var ?array $meldung */
?>
<p><a href="/mein-bereich">← <?= te('automatshop.zurueck_zum_bereich') ?></a></p>
<section class="nachricht-kopf"><h1><?= te('automatshop.nachrichten') ?></h1></section>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php if ($liste === []): ?>
<div class="karte"><p><?= te('automatshop.nachrichten_leer_anbieterin') ?></p></div>
<?php else: $basis = '/mein-bereich/nachrichten'; $seite = Chat::ANBIETERIN; require __DIR__ . '/_unterhaltungen.php'; endif; ?>
