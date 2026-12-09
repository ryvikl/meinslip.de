<?php /** Standort und Oeffnungszeiten im neuen Stil. @var array $einstellungen */
$e = $einstellungen;
$hatStandort = trim((string) $e['standort_name']) !== '' || trim((string) $e['standort_adresse']) !== '';
?>
<dl class="schild">
  <div>
    <dt><?= te('automat.standort_standort') ?></dt>
    <?php if ($hatStandort): ?>
    <dd>
      <?php if ($e['standort_name'] !== ''): ?><b><?= e($e['standort_name']) ?></b><?php endif; ?>
      <?php if ($e['standort_adresse'] !== ''): ?><span class="mehrzeilig"><?= e($e['standort_adresse']) ?></span><?php endif; ?>
      <?php if ($e['standort_hinweis'] !== ''): ?><span class="mehrzeilig"><?= e($e['standort_hinweis']) ?></span><?php endif; ?>
    </dd>
    <?php else: ?>
    <dd><?= te('automat.standort_wird_in_kuerze_bekanntgegeben') ?></dd>
    <?php endif; ?>
  </div>
  <?php if (trim((string) $e['oeffnungszeiten']) !== ''): ?>
  <div><dt><?= te('automat.standort_oeffnungszeiten') ?></dt><dd class="mehrzeilig"><?= e($e['oeffnungszeiten']) ?></dd></div>
  <?php endif; ?>
</dl>
