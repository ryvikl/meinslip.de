<?php /** @var array $einstellungen */
$e = $einstellungen; ?>
<ul class="fakten">
  <?php if (trim($e['standort_name']) !== '' || trim($e['standort_adresse']) !== ''): ?>
  <li><span class="zeichen" aria-hidden="true">◉</span><div>
    <strong><?= e($e['standort_name'] !== '' ? $e['standort_name'] : 'Standort') ?></strong>
    <?php if ($e['standort_adresse'] !== ''): ?><small class="mehrzeilig"><?= e($e['standort_adresse']) ?></small><?php endif; ?>
    <?php if ($e['standort_hinweis'] !== ''): ?><small class="mehrzeilig"><?= e($e['standort_hinweis']) ?></small><?php endif; ?>
  </div></li>
  <?php else: ?>
  <li><span class="zeichen" aria-hidden="true">◉</span><div><strong>Standort</strong><small>Wird in Kürze bekanntgegeben.</small></div></li>
  <?php endif; ?>
  <?php if (trim($e['oeffnungszeiten']) !== ''): ?>
  <li><span class="zeichen" aria-hidden="true">◷</span><div><strong>Öffnungszeiten</strong><small class="mehrzeilig"><?= e($e['oeffnungszeiten']) ?></small></div></li>
  <?php endif; ?>
</ul>
