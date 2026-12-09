<?php /** Standorte im Stil des Schaufensters. @var array $standorte */ ?>
<dl class="schild">
  <?php if ($standorte === []): ?>
  <div><dt><?= te('automatbereich.standort') ?></dt><dd><?= te('automatbereich.bald_bekannt') ?></dd></div>
  <?php else: ?>
  <?php foreach ($standorte as $o): ?>
  <div>
    <dt><?= te('automatbereich.standort') ?></dt>
    <dd>
      <b><?= e((string) $o['name']) ?></b>
      <?php if (trim((string) $o['adresse']) !== ''): ?><span class="mehrzeilig"><?= e((string) $o['adresse']) ?></span><?php endif; ?>
      <?php if (trim((string) $o['oeffnungszeiten']) !== ''): ?><span class="mehrzeilig leise"><?= e((string) $o['oeffnungszeiten']) ?></span><?php endif; ?>
    </dd>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</dl>
