<?php
/** @var string $fehler */
?>
<h1><?= te('automatmail.fehler_titel') ?></h1>
<div class="hinweis fehler" role="alert"><?= e($fehler) ?></div>
<p><?= te('automatmail.fehler_text') ?></p>
<a class="knopf klein zweit" href="/admin/mail"><?= te('automatmail.neu_laden') ?></a>
