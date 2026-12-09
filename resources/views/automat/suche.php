<?php
/**
 * @var string $text @var string $wo @var int $umkreis @var list<int> $umkreise @var bool $uebergabe
 * @var ?array $mitte @var bool $gesucht @var array $treffer
 */
?>
<section class="nachricht-kopf">
  <p class="vorzeile"><a href="/shops"><?= te('automatshop.shops') ?></a></p>
  <h1><?= te('automatsuche.titel') ?></h1>
</section>
<?php require __DIR__ . '/_suchfeld.php'; ?>
<?php if ($wo !== '' && $mitte === null): ?>
<div class="hinweis fehler" role="alert"><?= te('automatsuche.ort_unbekannt', ['ort' => $wo]) ?></div>
<?php elseif ($gesucht): ?>
<p class="leise suche-stand"><?= te($treffer === [] ? 'automatsuche.keine_treffer' : (count($treffer) === 1 ? 'automatsuche.ein_treffer' : 'automatsuche.treffer'), ['anzahl' => (string) count($treffer)]) ?><?php if ($mitte !== null): ?> <?= te('automatsuche.rund_um', ['ort' => $mitte['plz'] . ' ' . $mitte['ort'], 'km' => (string) $umkreis]) ?><?php endif; ?></p>
<?php if ($treffer !== []): $liste = $treffer; $slug = null; require __DIR__ . '/_artikel-raster.php'; endif; ?>
<?php endif; ?>
