// Zeichnet den QR-Code eines Automaten und druckt auf Knopfdruck.
(function () {
  document.querySelectorAll('.automat-qr').forEach(function (el) {
    var qr = qrcode(0, 'M');
    qr.addData(el.getAttribute('data-url'));
    qr.make();
    el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
  });
  document.querySelectorAll('[data-drucken]').forEach(function (k) {
    k.addEventListener('click', function () { window.print(); });
  });
})();
