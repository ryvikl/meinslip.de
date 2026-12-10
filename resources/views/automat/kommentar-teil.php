<?php
/**
 * Die Kommentare allein, ohne Seite drumherum: Inhalt des Kommentar-Blatts.
 *
 * @var array $b @var bool $eigen @var list<array<string,mixed>> $kommentare @var bool $darfSchreiben @var ?array $meldung
 */
?>
<?php if ($meldung !== null): ?><div class="hinweis <?= $meldung['art'] === 'fehler' ? 'fehler' : 'ok' ?>" role="status"><?= e($meldung['text']) ?></div><?php endif; ?>
<?php require __DIR__ . '/_kommentare.php'; ?>
