<?php
/** @var array $liste */
?>
<p style="margin-top:20px"><a href="/admin/mail">← <?= te('automatmail.postfach') ?></a></p>
<div class="zeile" style="justify-content:space-between">
  <h1 style="margin:0"><?= te('automatmail.signaturen') ?></h1>
  <a class="knopf klein" href="/admin/mail/signaturen/neu"><?= te('automatmail.neue_signatur') ?></a>
</div>
<p class="leise" style="margin-top:12px"><?= te('automatmail.signaturen_hinweis') ?></p>
<?php if ($liste === []): ?><p class="leise"><?= te('automatmail.keine_signaturen') ?></p><?php endif; ?>
<?php foreach ($liste as $s): ?>
<section class="karte">
  <div class="zeile" style="justify-content:space-between">
    <h2 style="margin:0"><?= e((string) $s['name']) ?> <?php if ((int) $s['ist_standard']): ?><span class="marke-klein gut"><?= te('automatmail.standard') ?></span><?php endif; ?></h2>
    <a class="knopf klein zweit" href="/admin/mail/signaturen/<?= (int) $s['id'] ?>"><?= te('automatmail.bearbeiten') ?></a>
  </div>
  <pre class="post-zitat"><?= e((string) $s['text']) ?></pre>
</section>
<?php endforeach; ?>
