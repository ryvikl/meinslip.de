<?php /** @var array $standorte */ ?>
<?php if ($standorte === []): ?>
<ul class="fakten">
  <li><span class="zeichen" aria-hidden="true">◉</span><div><strong><?= te('automatbereich.standort') ?></strong><small><?= te('automatbereich.bald_bekannt') ?></small></div></li>
</ul>
<?php else: ?>
<ul class="fakten">
  <?php foreach ($standorte as $o): ?>
  <li><span class="zeichen" aria-hidden="true">◉</span><div>
    <strong><?= e((string) $o['name']) ?></strong>
    <?php if (trim((string) $o['adresse']) !== ''): ?><small class="mehrzeilig"><?= e((string) $o['adresse']) ?></small><?php endif; ?>
    <?php if (!empty($mitDetails) && trim((string) $o['hinweis']) !== ''): ?><small class="mehrzeilig"><?= e((string) $o['hinweis']) ?></small><?php endif; ?>
    <?php if (trim((string) $o['oeffnungszeiten']) !== ''): ?><small class="mehrzeilig">◷ <?= e((string) $o['oeffnungszeiten']) ?></small><?php endif; ?>
    <?php if (!empty($mitDetails) && !empty($o['karten_link'])): ?><small><a href="<?= e((string) $o['karten_link']) ?>" rel="noopener noreferrer" target="_blank"><?= te('automatbereich.karte') ?></a></small><?php endif; ?>
  </div></li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
