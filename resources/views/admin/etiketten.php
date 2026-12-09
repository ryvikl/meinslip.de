<?php /** @var array $liste */ ?><!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex, nofollow">
<title>Etiketten drucken · MeinSlip</title>
<style>
  @page { size: A4; margin: 10mm; }
  * { box-sizing: border-box; }
  body { font-family: 'Inter', system-ui, sans-serif; margin: 0; color: #000; background: #fff; }
  .steuerung { padding: 14px; background: #f3ece4; font-size: 15px; display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
  .steuerung button { font-size: 16px; padding: 10px 18px; border-radius: 10px; border: 0; background: #1c120a; color: #fff; cursor: pointer; }
  .bogen { display: grid; grid-template-columns: repeat(3, 60mm); gap: 4mm; padding: 6mm; justify-content: center; }
  .etikett { width: 60mm; height: 74mm; border: 0.3mm dashed #999; padding: 4mm; display: flex; flex-direction: column; align-items: center; justify-content: space-between; text-align: center; break-inside: avoid; page-break-inside: avoid; }
  .etikett .titel { font-weight: 700; font-size: 11pt; letter-spacing: -0.01em; }
  .etikett .text { font-size: 8.5pt; line-height: 1.3; }
  .etikett .qr svg { width: 40mm; height: 40mm; display: block; }
  .etikett .nummer { font-size: 7pt; color: #444; font-family: ui-monospace, monospace; }
  @media print { .steuerung { display: none; } .bogen { padding: 0; } }
</style>
</head>
<body>
<div class="steuerung">
  <button type="button" onclick="window.print()">Drucken</button>
  <span><?= count($liste) ?> Etikett(en). Schnittlinien gestrichelt, Größe 60 × 74 mm. Beim Drucken „Tatsächliche Größe“ bzw. 100 % wählen.</span>
</div>
<?php if ($liste === []): ?><p style="padding:20px">Keine Stücke ausgewählt.</p><?php endif; ?>
<div class="bogen">
<?php foreach ($liste as $s): ?>
  <div class="etikett">
    <div class="titel">Deine Nachricht wartet</div>
    <div class="qr" data-url="<?= e((string) $s['url']) ?>" role="img" aria-label="QR-Code"></div>
    <div class="text">QR-Code scannen und die persönliche Nachricht von <?= e((string) $s['pseudonym']) ?> öffnen.</div>
    <div class="nummer"><?= e((string) $s['artikelnummer']) ?><?= (int) $s['ist_test'] ? ' · TEST' : '' ?></div>
  </div>
<?php endforeach; ?>
</div>
<script src="/assets/js/qrcode.js"></script>
<script>
  document.querySelectorAll('.qr').forEach(function (el) {
    var qr = qrcode(0, 'M');
    qr.addData(el.getAttribute('data-url'));
    qr.make();
    el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
  });
</script>
</body>
</html>
