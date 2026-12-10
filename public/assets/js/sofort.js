/*
 * Sofort-Speichern: Formulare mit data-sichern schicken sich im Hintergrund
 * ab, sobald ein Feld verlassen wird. Der Speichern-Knopf (data-sichern-knopf)
 * verschwindet, an seiner Stelle steht der Stand. Ohne Skript bleibt alles
 * beim Knopf.
 */
(function () {
  'use strict';
  if (!window.fetch || !window.FormData) return;
  var T = (document.currentScript || {}).dataset || {};
  var formulare = document.querySelectorAll('form[data-sichern]');

  function beschriftung(form, feld) {
    var l = feld.id ? form.querySelector('label[for="' + feld.id.replace(/"/g, '') + '"]') : null;
    return l || (feld.closest ? feld.closest('label') : null);
  }

  Array.prototype.forEach.call(formulare, function (form) {
    var knopf = form.querySelector('[data-sichern-knopf]');
    var stand = document.createElement('p');
    stand.setAttribute('role', 'status');
    if (knopf) knopf.parentNode.insertBefore(stand, knopf); else form.appendChild(stand);
    form.classList.add('sofort--an');

    var laeuft = false, wartet = false, wartetFeld = null, uhr = null, offen = false;

    function zeigen(art, text) { stand.className = 'sofort__stand sofort__stand--' + art; stand.textContent = text || ''; }
    zeigen('bereit', T.bereit);

    // Kleine Marke an der Beschriftung des Feldes: gespeichert oder der Fehler.
    function marke(feld, art, text) {
      if (!feld || !feld.classList) return;
      var l = beschriftung(form, feld);
      feld.classList.toggle('sofort-fehler', art === 'fehler');
      if (art === 'fehler') feld.setAttribute('aria-invalid', 'true'); else feld.removeAttribute('aria-invalid');
      if (!l) return;
      var alt = l.querySelector('.sofort__marke');
      if (alt) alt.parentNode.removeChild(alt);
      if (!art) return;
      var m = document.createElement('span');
      m.className = 'sofort__marke sofort__marke--' + art;
      m.textContent = text;
      l.appendChild(m);
      if (art === 'ok') setTimeout(function () { if (m.parentNode) m.parentNode.removeChild(m); }, 2600);
    }

    // Überschriften, die einen Feldwert zeigen, ziehen nach dem Speichern nach.
    function spiegeln() {
      Array.prototype.forEach.call(document.querySelectorAll('[data-sichern-zeigt]'), function (el) {
        var f = form.elements[el.getAttribute('data-sichern-zeigt')];
        if (f && typeof f.value === 'string' && f.value.trim() !== '') el.textContent = f.value.trim();
      });
    }

    // Alles außer Dateien: Die gehen nur beim echten Absenden mit.
    function paket() {
      var daten = new FormData(form);
      Array.prototype.forEach.call(form.querySelectorAll('input[type=file]'), function (d) { if (d.name) daten.delete(d.name); });
      return daten;
    }

    function senden(feld) {
      if (laeuft) { wartet = true; wartetFeld = feld || wartetFeld; return; }
      if (!form.checkValidity()) {
        // Erst speichern, wenn nichts Nötiges fehlt, und sagen, was fehlt.
        var falsch = form.querySelector(':invalid'), l = falsch ? beschriftung(form, falsch) : null;
        var name = l && l.firstChild ? (l.firstChild.textContent || '').trim() : '';
        zeigen('fehler', name && T.fehlt ? T.fehlt.replace(':feld', name) : T.unvollstaendig);
        marke(falsch, 'fehler', falsch ? falsch.validationMessage : '');
        return;
      }
      offen = false;
      var daten = paket(), groesse = 0;
      daten.forEach(function (w) { if (typeof w === 'string') groesse += w.length * 3; });
      laeuft = true;
      zeigen('laeuft', T.laeuft);
      fetch(form.action, {
        method: 'POST', body: daten, credentials: 'same-origin',
        headers: { 'X-Sofort': '1', 'Accept': 'application/json' },
        // Übersteht auch den Wechsel der Seite, solange der Inhalt klein ist.
        keepalive: groesse < 40000
      }).then(function (r) {
        return r.json().then(function (j) { return j; }, function () { return { ok: false, text: T.fehler }; });
      }).then(function (j) {
        if (j.neu) { location.reload(); return; }
        if (j.ok) {
          zeigen('ok', T.ok);
          marke(feld, 'ok', T.ok);
          spiegeln();
        } else {
          zeigen('fehler', j.text || T.fehler);
          marke(feld, 'fehler', j.text || T.fehler);
        }
      }, function () {
        zeigen('fehler', T.offline);
        marke(feld, 'fehler', T.offline);
      }).then(function () {
        laeuft = false;
        if (wartet) { var f = wartetFeld; wartet = false; wartetFeld = null; senden(f); }
      });
    }

    form.addEventListener('input', function (e) {
      if (e.target.type === 'file') return;
      offen = true;
      if (!laeuft) zeigen('offen', T.offen);
      marke(e.target, '', '');
    });

    form.addEventListener('change', function (e) {
      var feld = e.target;
      if (feld.type === 'file') {
        // Dateien gehen auf dem üblichen Weg hoch, die Seite zeigt sie danach.
        if (feld.files && feld.files.length && form.checkValidity()) { zeigen('laeuft', T.hochladen); form.submit(); }
        return;
      }
      clearTimeout(uhr);
      // Sofort abschicken, damit auch ein Tipp auf einen Link nichts verliert.
      // Nur beim Standort kurz warten: Auf die Postleitzahl folgt die Liste der Orte.
      if (feld.closest && feld.closest('[data-standort]')) uhr = setTimeout(function () { senden(feld); }, 250);
      else senden(feld);
    });

    // Wer mitten im Tippen die Seite wechselt, verliert nichts.
    window.addEventListener('pagehide', function () {
      if (!offen || !form.checkValidity()) return;
      clearTimeout(uhr);
      offen = false;
      var daten = paket();
      // Der Browser stellt das noch zu, auch wenn die Seite schon weg ist.
      daten.append('_sofort', '1');
      if (!navigator.sendBeacon || !navigator.sendBeacon(form.action, daten)) {
        fetch(form.action, { method: 'POST', body: daten, credentials: 'same-origin', keepalive: true }).catch(function () {});
      }
    });

    form.addEventListener('submit', function (e) {
      var mitDatei = Array.prototype.some.call(form.querySelectorAll('input[type=file]'), function (d) { return d.files && d.files.length; });
      if (mitDatei) return;
      e.preventDefault();
      clearTimeout(uhr);
      senden(form.contains(document.activeElement) ? document.activeElement : null);
    });
  });
})();
