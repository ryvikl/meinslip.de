<?php /** @var string $ueberschrift @var string $text */ ?>
<section class="nachricht-kopf"><h1><?= e($ueberschrift) ?></h1></section>
<?php if (trim($text) === ''): ?>
<p class="leise"><?= te('automat.text_dieser_text_wird_gerade') ?></p>
<?php else: ?>
<div class="mehrzeilig"><?= e($text) ?></div>
<?php endif; ?>
<p style="margin-top:28px"><a href="/"><?= te('automat.code_zur_startseite') ?></a></p>
