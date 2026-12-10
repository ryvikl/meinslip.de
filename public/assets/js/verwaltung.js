// Adminbereich am Handy: Menü zum Aufklappen statt einer Leiste zum Wischen,
// und Tabellen als Karten. Ohne JavaScript bleibt beides wie gehabt bedienbar.
(function () {
  var d = document;
  d.documentElement.classList.add('v-js');
  function los() {
    var seite = d.querySelector('.v-seite');
    var knopf = d.querySelector('.v-menueknopf');
    if (seite && knopf) {
      knopf.addEventListener('click', function () {
        var auf = seite.classList.toggle('v-seite--offen');
        knopf.setAttribute('aria-expanded', auf ? 'true' : 'false');
      });
    }
    // Jede Zelle bekommt die Überschrift ihrer Spalte mit: Daraus baut das
    // Stylesheet am Handy eine Karte je Zeile.
    d.querySelectorAll('.v-inhalt table').forEach(function (t) {
      var koepfe = [].map.call(t.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
      if (koepfe.length < 3) { return; }
      t.classList.add('als-karten');
      t.querySelectorAll('tbody tr').forEach(function (zeile) {
        if (zeile.children.length !== koepfe.length) { zeile.classList.add('ganz'); return; }
        [].forEach.call(zeile.children, function (zelle, i) {
          zelle.setAttribute('data-titel', koepfe[i] || '');
          if (!zelle.textContent.trim() && !zelle.querySelector('input, img, button, a, select, audio, video')) { zelle.classList.add('leer'); }
        });
      });
    });
  }
  if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', los); } else { los(); }
})();
