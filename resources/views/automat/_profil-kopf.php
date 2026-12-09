<?php
use MeinSlip\Domain\Automat\Profil;
/**
 * Kopf eines Profils: Bild, Name, Zahlen, Status, Angaben.
 *
 * @var array $p Zeile der Anbieterin @var array $zahlen @var ?string $bildUrl
 */
$worte = Profil::schlagworte($p['schlagworte'] ?? '');
$anfang = mb_strtoupper(mb_substr((string) $p['pseudonym'], 0, 1));
?>
<header class="profil">
  <div class="profil__oben">
    <span class="profil__bild<?= !empty($p['status_text']) ? ' profil__bild--ring' : '' ?>">
      <?php if ($bildUrl !== null): ?><img src="<?= e($bildUrl) ?>" alt=""><?php else: ?><b aria-hidden="true"><?= e($anfang) ?></b><?php endif; ?>
    </span>
    <dl class="profil__zahlen">
      <div><dt><?= te('automatprofil.beitraege') ?></dt><dd><?= (int) $zahlen['beitraege'] ?></dd></div>
      <div><dt><?= te('automatprofil.artikel') ?></dt><dd><?= (int) $zahlen['artikel'] ?></dd></div>
      <div><dt><?= te('automatprofil.follower') ?></dt><dd><?= (int) $zahlen['follower'] ?></dd></div>
    </dl>
  </div>
  <h1 class="profil__name"><?= e((string) $p['pseudonym']) ?><?php if (($p['alter_status'] ?? 'geprueft') === 'geprueft'): ?> <span class="profil__haken" title="<?= te('automatprofil.geprueft') ?>" aria-label="<?= te('automatprofil.geprueft') ?>"></span><?php endif; ?></h1>
  <?php if (!empty($p['ort'])): ?><p class="profil__ort"><?= e((string) $p['ort']) ?><?php if ((int) $zahlen['verkauft'] > 0): ?> · <?= te('automatprofil.verkauft_zahl', ['anzahl' => (int) $zahlen['verkauft']]) ?><?php endif; ?></p><?php endif; ?>
  <?php if (!empty($p['pause'])): ?><p class="profil__pause"><?= te('automatprofil.pause_hinweis') ?></p><?php endif; ?>
  <?php if (!empty($p['status_text'])): ?><p class="profil__status"><?= e((string) $p['status_text']) ?></p><?php endif; ?>
  <?php if (trim((string) ($p['vorstellung'] ?? '')) !== ''): ?><p class="profil__bio"><?= nl2br(e(trim((string) $p['vorstellung']))) ?></p><?php endif; ?>
  <?php if ($worte !== []): ?><ul class="profil__worte"><?php foreach ($worte as $w): ?><li><?= e($w) ?></li><?php endforeach; ?></ul><?php endif; ?>
</header>
