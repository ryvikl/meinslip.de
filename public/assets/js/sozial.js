/* Herzen ohne Neuladen und der Wisch-Stapel. Ohne Skript bleiben die Formulare benutzbar. */
// Altersfrage: Solange sie offen ist, lässt sich dahinter nichts antippen oder mit der Tastatur erreichen.
(function () {
  var tor = document.querySelector('[data-alterstor]');
  if (!tor) return;
  Array.prototype.forEach.call(document.body.children, function (k) { if (k !== tor && k.tagName !== 'SCRIPT') k.inert = true; });
  tor.focus({ preventScroll: true });
})();

(function () {
  'use strict';

  function senden(url, form) {
    return fetch(url, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (d) { d.status = r.status; return d; }); });
  }

  // --- Herzen ---------------------------------------------------------------
  function herzen(form) {
    var knopf = form.querySelector('button');
    return senden(form.action, form).then(function (d) {
      if (d.status === 401 && d.anmelden) { location.href = d.anmelden; return; }
      if (!d.ok) { return; }
      knopf.classList.toggle('beitrag__herz--an', !!d.gesetzt);
      knopf.setAttribute('aria-pressed', d.gesetzt ? 'true' : 'false');
      knopf.querySelector('b').textContent = d.anzahl;
    }).catch(function () { form.submit(); });
  }
  document.addEventListener('submit', function (e) {
    var form = e.target.closest('[data-herz]');
    if (form) { e.preventDefault(); herzen(form); }
  });
  // Doppeltipp aufs Foto setzt das Herz, wie man es kennt.
  document.addEventListener('dblclick', function (e) {
    var flaeche = e.target.closest('[data-herz-flaeche]');
    if (!flaeche) { return; }
    var form = flaeche.closest('.beitrag').querySelector('[data-herz]');
    if (!form) { return; }
    flaeche.classList.remove('beitrag__bild--puls');
    void flaeche.offsetWidth;
    flaeche.classList.add('beitrag__bild--puls');
    if (!form.querySelector('.beitrag__herz--an')) { herzen(form); }
  });

  // Gewaehltes Foto im Knopf anzeigen.
  document.addEventListener('change', function (e) {
    var knopf = e.target.closest('.datei-knopf');
    if (knopf && e.target.files && e.target.files[0]) {
      knopf.classList.add('datei-knopf--voll');
      knopf.querySelector('span').textContent = e.target.files[0].name;
    }
  });

  // --- Wischen ---------------------------------------------------------------
  var buehne = document.querySelector('[data-wisch]');
  if (!buehne) { return; }
  var form = buehne.querySelector('[data-wisch-form]');
  var angemeldet = buehne.getAttribute('data-angemeldet') === '1';
  var ruhig = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function oben() {
    var karten = buehne.querySelectorAll('[data-karte]:not(.wisch__karte--weg)');
    return karten.length ? karten[karten.length - 1] : null;
  }
  function fertig() {
    if (!oben()) { buehne.classList.add('wisch--leer'); }
  }
  function entscheiden(karte, ja) {
    if (!karte) { return; }
    karte.classList.add('wisch__karte--weg');
    karte.style.transition = ruhig ? 'opacity .2s' : 'transform .35s ease, opacity .35s ease';
    karte.style.transform = ruhig ? '' : 'translate(' + (ja ? 130 : -130) + '%, 10%) rotate(' + (ja ? 18 : -18) + 'deg)';
    karte.style.opacity = '0';
    setTimeout(function () { karte.remove(); fertig(); }, 360);
    if (angemeldet) {
      var daten = new FormData(form);
      daten.append('richtung', ja ? 'ja' : 'nein');
      fetch('/entdecken/' + karte.getAttribute('data-id'), { method: 'POST', body: daten, headers: { Accept: 'application/json' }, credentials: 'same-origin' }).catch(function () {});
    }
  }

  buehne.addEventListener('click', function (e) {
    var knopf = e.target.closest('[data-wisch-knopf]');
    if (knopf) { entscheiden(oben(), knopf.getAttribute('data-wisch-knopf') === 'ja'); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.target.closest('input, textarea')) { return; }
    if (e.key === 'ArrowRight') { entscheiden(oben(), true); }
    if (e.key === 'ArrowLeft') { entscheiden(oben(), false); }
  });

  var zug = null;
  buehne.addEventListener('pointerdown', function (e) {
    var karte = e.target.closest('[data-karte]');
    if (!karte || karte !== oben() || e.target.closest('a')) { return; }
    zug = { karte: karte, x: e.clientX, y: e.clientY, dx: 0 };
    karte.setPointerCapture(e.pointerId);
    karte.style.transition = 'none';
  });
  buehne.addEventListener('pointermove', function (e) {
    if (!zug) { return; }
    zug.dx = e.clientX - zug.x;
    var dy = (e.clientY - zug.y) * 0.3;
    zug.karte.style.transform = 'translate(' + zug.dx + 'px,' + dy + 'px) rotate(' + zug.dx / 18 + 'deg)';
    zug.karte.style.setProperty('--ja', Math.max(0, Math.min(1, zug.dx / 90)));
    zug.karte.style.setProperty('--nein', Math.max(0, Math.min(1, -zug.dx / 90)));
  });
  function los() {
    if (!zug) { return; }
    var z = zug; zug = null;
    if (Math.abs(z.dx) > 90) { entscheiden(z.karte, z.dx > 0); return; }
    z.karte.style.transition = 'transform .25s ease';
    z.karte.style.transform = '';
    z.karte.style.setProperty('--ja', 0);
    z.karte.style.setProperty('--nein', 0);
  }
  buehne.addEventListener('pointerup', los);
  buehne.addEventListener('pointercancel', los);
  fertig();
})();

// Rote Zahlen an Glocke und Nachrichten: einmal je Minute nachfragen, solange
// die Seite im Vordergrund ist. Angemeldet erkennt man am Merkmal am <body>.
(function () {
  if (!document.body.hasAttribute('data-angemeldet') || !window.fetch) return;
  var hier = location.pathname;
  function setzen(name, zahl) {
    document.querySelectorAll('[data-zahl="' + name + '"]').forEach(function (e) {
      e.textContent = zahl > 99 ? '99+' : String(zahl);
      e.hidden = !(zahl > 0);
    });
  }
  function holen() {
    if (document.hidden) return;
    fetch('/aktivitaet/stand', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        if (hier.indexOf('/aktivitaet') !== 0) setzen('glocke', Number(d.glocke) || 0);
        setzen('nachrichten', Number(d.nachrichten) || 0);
        if (navigator.setAppBadge) {
          var summe = (Number(d.glocke) || 0) + (Number(d.nachrichten) || 0);
          (summe > 0 ? navigator.setAppBadge(summe) : navigator.clearAppBadge()).catch(function () {});
        }
      })
      .catch(function () {});
  }
  setInterval(holen, 60000);
  document.addEventListener('visibilitychange', holen);
})();

// Postleitzahl und Ort: Vorschlaege beim Tippen. Im Artikelformular fuellt die
// PLZ die Ortsauswahl, im Suchfeld schlaegt die Liste "PLZ Ort" vor.
(function () {
  if (!window.fetch) return;
  function holen(q, land) {
    return fetch('/orte?q=' + encodeURIComponent(q) + (land ? '&land=' + land : ''), { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : []; }).catch(function () { return []; });
  }
  function spaeter(f) { var t; return function () { clearTimeout(t); t = setTimeout(f, 180); }; }

  var block = document.querySelector('[data-standort]');
  if (block) {
    var plz = block.querySelector('#plz'), land = block.querySelector('#land'), ort = block.querySelector('#ort'), liste = block.querySelector('#plz-liste');
    var leer = ort.options.length && ort.options[0].value === '' ? ort.options[0].textContent : '';
    var fuellen = function () {
      var wert = plz.value.trim();
      if (wert.length < 2) return;
      holen(wert, land.value).then(function (orte) {
        liste.innerHTML = '';
        var plzs = {};
        orte.forEach(function (o) {
          if (plzs[o.plz]) return;
          plzs[o.plz] = true;
          var e = document.createElement('option'); e.value = o.plz; e.label = o.plz + ' ' + o.ort; liste.appendChild(e);
        });
        var genau = orte.filter(function (o) { return o.plz === wert; });
        if (!genau.length) return;
        var vorher = ort.value;
        ort.innerHTML = '';
        genau.forEach(function (o) {
          var e = document.createElement('option'); e.textContent = o.ort; e.value = o.ort; if (o.ort === vorher) e.selected = true; ort.appendChild(e);
        });
      });
    };
    plz.addEventListener('input', spaeter(function () {
      if (plz.value.trim() === '' && leer) { ort.innerHTML = ''; var e = document.createElement('option'); e.value = ''; e.textContent = leer; ort.appendChild(e); }
      fuellen();
    }));
    land.addEventListener('change', fuellen);
    if (plz.value.trim() !== '') fuellen();
  }

  document.querySelectorAll('[data-suchfeld]').forEach(function (form) {
    var wo = form.querySelector('[name=wo]'), l = form.querySelector('datalist');
    if (!wo || !l) return;
    wo.addEventListener('input', spaeter(function () {
      var wert = wo.value.trim();
      if (wert.length < 2) return;
      holen(wert, '').then(function (orte) {
        l.innerHTML = '';
        orte.forEach(function (o) { var e = document.createElement('option'); e.value = o.plz + ' ' + o.ort; l.appendChild(e); });
      });
    }));
  });
})();

// Plus im Kopf: schliesst bei Klick daneben und mit Escape.
(function () {
  var menues = document.querySelectorAll('[data-plus], [data-menue]');
  if (!menues.length) return;
  document.addEventListener('click', function (e) { menues.forEach(function (m) { if (m.open && !m.contains(e.target)) m.open = false; }); });
  document.addEventListener('keydown', function (e) { if (e.key !== 'Escape') return; menues.forEach(function (m) { if (m.open) { m.open = false; m.querySelector('summary').focus(); } }); });
  // Profilbild: Datei gewaehlt heisst hochladen, ohne weiteren Knopf.
  // Liste beim Tippen eingrenzen, etwa »Folge ich«.
  document.querySelectorAll('input[data-filter]').forEach(function (feld) {
    var name = feld.getAttribute('data-filter');
    var liste = document.querySelector('[data-filter-liste="' + name + '"]');
    var leer = document.querySelector('[data-filter-leer="' + name + '"]');
    if (!liste) return;
    feld.addEventListener('input', function () {
      var q = feld.value.trim().toLowerCase(), treffer = 0;
      Array.prototype.forEach.call(liste.children, function (li) {
        var da = q === '' || (li.getAttribute('data-name') || '').indexOf(q) !== -1;
        li.hidden = !da; if (da) treffer++;
      });
      if (leer) leer.hidden = treffer > 0;
    });
  });
  document.querySelectorAll('[data-sofort] input[type=file]').forEach(function (f) { f.addEventListener('change', function () {
    if (!f.files.length) return;
    // Profilbilder gehen erst durch den Zuschnitt, wenn der Browser ihn kann.
    if (f.form.hasAttribute('data-zuschnitt') && window.MSZuschnitt && window.MSZuschnitt(f)) return;
    f.form.submit();
  }); });
})();

// Schlagworte: Jedes Wort wird mit Enter oder Komma zu einem eigenen Schild.
document.querySelectorAll('[data-worte]').forEach(function (feld) {
  var eingabe = feld.querySelector('input'), liste = feld.querySelector('ul'), max = parseInt(feld.dataset.max, 10) || 8, worte = [];
  var wert = document.createElement('input'); wert.type = 'hidden'; wert.name = eingabe.name; feld.appendChild(wert);
  var roh = eingabe.value; eingabe.removeAttribute('name'); eingabe.value = ''; eingabe.maxLength = 24;
  function zeichnen() {
    liste.innerHTML = ''; liste.hidden = !worte.length;
    worte.forEach(function (w, i) {
      var li = document.createElement('li'), s = document.createElement('span'), x = document.createElement('button');
      s.textContent = w; x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', w + ' ' + (feld.dataset.weg || ''));
      x.addEventListener('click', function () { worte.splice(i, 1); zeichnen(); eingabe.focus(); });
      li.appendChild(s); li.appendChild(x); liste.appendChild(li);
    });
    wert.value = worte.join(', '); eingabe.disabled = worte.length >= max;
  }
  function dazu(text) {
    text.split(/[,#\n]+/).forEach(function (w) {
      w = w.replace(/\s+/g, ' ').trim().slice(0, 24);
      if (w && worte.length < max && !worte.some(function (v) { return v.toLowerCase() === w.toLowerCase(); })) worte.push(w);
    });
    zeichnen();
  }
  function nehmen() { if (eingabe.value.trim()) { dazu(eingabe.value); } eingabe.value = ''; }
  eingabe.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' || e.key === ',') { e.preventDefault(); nehmen(); }
    else if (e.key === 'Backspace' && !eingabe.value && worte.length) { worte.pop(); zeichnen(); }
  });
  eingabe.addEventListener('input', function () { if (/[,#]/.test(eingabe.value)) nehmen(); });
  eingabe.addEventListener('blur', nehmen);
  if (eingabe.form) eingabe.form.addEventListener('submit', nehmen);
  dazu(roh);
});

// Drei-Punkte-Menüs: immer nur eines offen, Klick daneben schliesst.
document.addEventListener('click', function (e) {
  document.querySelectorAll('details.mehr[open]').forEach(function (d) { if (!d.contains(e.target)) d.open = false; });
});

// Stories blaettern nach sechs Sekunden von selbst weiter.
// Außen tippen blättert, in der Mitte tippen hält zehn Sekunden an, jeder
// weitere Tipp (auch auf die Uhr unten links) legt zehn drauf. Gedrückt
// halten pausiert, solange der Finger liegt.
(function () {
  var s = document.querySelector('[data-story]');
  if (!s) return;
  // Kein Kontextmenü und keine Bildvorschau beim langen Drücken.
  s.addEventListener('contextmenu', function (e) { e.preventDefault(); });
  s.addEventListener('dragstart', function (e) { e.preventDefault(); });
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  var rest = 6000, seit = Date.now(), uhr = null, balken = s.querySelector('.laeuft i');
  function los() { if (uhr !== null) return; seit = Date.now(); uhr = setTimeout(function () { location.replace(s.dataset.weiter); }, rest); if (balken) balken.style.animationPlayState = 'running'; }
  function halt() { if (uhr === null) return; clearTimeout(uhr); uhr = null; rest -= Date.now() - seit; if (balken) balken.style.animationPlayState = 'paused'; }

  // Pause auf Zeit
  var mitte = s.querySelector('[data-story-halt]'), anzeige = s.querySelector('[data-story-uhr]'), zahl = s.querySelector('[data-story-rest]');
  var pauseBis = 0, takt = null, SCHRITT = 10000, HOECHSTENS = 60000;
  function zeigen() {
    var offen = pauseBis - Date.now();
    if (offen <= 0) { weiter(); return; }
    zahl.textContent = Math.ceil(offen / 1000);
  }
  function weiter() {
    pauseBis = 0; clearInterval(takt); takt = null;
    anzeige.hidden = true; s.classList.remove('ist-pause');
    if (!gedrueckt && !document.hidden) los();
  }
  function pause() {
    halt();
    var jetzt = Date.now();
    pauseBis = Math.min(jetzt + HOECHSTENS, Math.max(pauseBis, jetzt) + SCHRITT);
    anzeige.hidden = false; s.classList.add('ist-pause');
    if (takt === null) takt = setInterval(zeigen, 200);
    zeigen();
  }
  if (mitte && anzeige) {
    mitte.hidden = false; s.classList.add('mit-pause');
    mitte.addEventListener('click', pause);
    anzeige.addEventListener('click', pause);
  }

  // Gedrückt halten: pausiert, und das Loslassen blättert dann nicht.
  var gedrueckt = false, unten = 0, lang = false;
  s.addEventListener('pointerdown', function () { gedrueckt = true; unten = Date.now(); lang = false; halt(); });
  ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (n) {
    s.addEventListener(n, function () {
      if (!gedrueckt) return;
      gedrueckt = false; lang = Date.now() - unten > 350;
      if (pauseBis === 0 && rest > 0) los();
    });
  });
  s.addEventListener('click', function (e) {
    if (lang && e.target.closest('.story__seite, [data-story-uhr]')) { e.preventDefault(); e.stopPropagation(); }
    lang = false;
  }, true);

  document.addEventListener('visibilitychange', function () { if (document.hidden) halt(); else if (pauseBis === 0) los(); });
  var bild = s.querySelector('.story__bild');
  bild.complete ? los() : bild.addEventListener('load', los);
})();

// Sprachnachricht im Chat: aufnehmen, stoppen, die Aufnahme geht als Anhang mit.
(function () {
  var form = document.querySelector('[data-chat-form]');
  if (!form) return;
  var feld = form.querySelector('input[type=file]'), knopf = form.querySelector('[data-ton]');
  if (!knopf || !navigator.mediaDevices || !window.MediaRecorder || !window.DataTransfer) return;
  knopf.hidden = false;
  var rekorder = null, teile = [];
  knopf.addEventListener('click', function () {
    if (rekorder) { rekorder.stop(); return; }
    navigator.mediaDevices.getUserMedia({ audio: true }).then(function (strom) {
      var typ = ['audio/mp4', 'audio/webm', 'audio/ogg'].filter(function (t) { return MediaRecorder.isTypeSupported(t); })[0];
      rekorder = new MediaRecorder(strom, typ ? { mimeType: typ } : undefined); teile = [];
      rekorder.ondataavailable = function (e) { if (e.data.size) teile.push(e.data); };
      rekorder.onstop = function () {
        strom.getTracks().forEach(function (s) { s.stop(); });
        var art = (rekorder.mimeType || 'audio/webm').split(';')[0], endung = art.indexOf('mp4') > -1 ? 'm4a' : (art.indexOf('ogg') > -1 ? 'ogg' : 'webm');
        var korb = new DataTransfer(); korb.items.add(new File(teile, 'sprachnachricht.' + endung, { type: art }));
        feld.files = korb.files; rekorder = null; form.submit();
      };
      rekorder.start(); knopf.textContent = knopf.dataset.stopp; knopf.classList.add('nimmt-auf');
      setTimeout(function () { if (rekorder) rekorder.stop(); }, 120000);
    }).catch(function () { knopf.hidden = true; });
  });
})();

// Solange ein Blatt offen ist, bleibt die Seite dahinter stehen. Ein <dialog>
// allein reicht dafür nicht: Auf dem iPhone lässt sich der Hintergrund sonst
// weiter schieben, erst recht mit offener Tastatur.
(function () {
  var wurzel = document.documentElement, fest = false;
  function offen() { return document.querySelector('dialog[open]'); }
  function halten() {
    var an = !!offen();
    if (an === fest) return;
    fest = an;
    // Platz der Bildlaufleiste ausgleichen, damit am Rechner nichts springt.
    var leiste = window.innerWidth - wurzel.clientWidth;
    wurzel.style.overflow = an ? 'hidden' : '';
    document.body.style.overflow = an ? 'hidden' : '';
    document.body.style.paddingRight = an && leiste > 0 ? leiste + 'px' : '';
  }
  window.MSSeiteHalten = halten;

  var dialoge = document.querySelectorAll('dialog');
  if (!dialoge.length) return;
  Array.prototype.forEach.call(dialoge, function (d) {
    d.style.overscrollBehavior = 'contain';
    d.addEventListener('close', halten);
    if (window.MutationObserver) new MutationObserver(halten).observe(d, { attributes: true, attributeFilter: ['open'] });
  });

  // Wischen bewegt nur, was im Blatt selbst rollen kann (langer Text, hohes
  // Blatt) oder ein Regler ist. Alles andere würde die Seite dahinter ziehen.
  function darfRollen(el, blatt) {
    for (; el && el.nodeType === 1; el = el.parentElement) {
      if (el.matches('input[type=range]')) return true;
      var art = getComputedStyle(el).overflowY;
      if ((art === 'auto' || art === 'scroll' || el.tagName === 'TEXTAREA') && el.scrollHeight > el.clientHeight + 1) return true;
      if (el === blatt) break;
    }
    return false;
  }
  document.addEventListener('touchmove', function (e) {
    var blatt = offen();
    if (!blatt || e.touches.length > 1) { if (blatt) e.preventDefault(); return; }
    if (!darfRollen(e.target, blatt)) e.preventDefault();
  }, { passive: false });
})();

// Blätter (Posten, Status): öffnen über der Seite; ohne Skript führt der Link zum eigenen Bereich.
(function () {
  function oeffnen(blatt) {
    blatt.showModal();
    if (window.MSSeiteHalten) window.MSSeiteHalten();
    var feld = blatt.querySelector('textarea');
    if (feld) { feld.focus(); feld.setSelectionRange(feld.value.length, feld.value.length); wachsen(feld); }
  }
  // Textfelder, die mit dem Text höher werden.
  function wachsen(feld) { if (!feld.hasAttribute('data-waechst')) return; feld.style.height = 'auto'; feld.style.height = feld.scrollHeight + 'px'; }
  document.addEventListener('input', function (e) { if (e.target.matches && e.target.matches('textarea[data-waechst]')) wachsen(e.target); });
  // Mit offener Tastatur zählt die sichtbare Höhe, sonst rutscht der Knopf unter die Tasten.
  if (window.visualViewport) {
    var hoehe = function () {
      document.documentElement.style.setProperty('--sichthoehe', window.visualViewport.height + 'px');
      document.documentElement.style.setProperty('--sichtoben', window.visualViewport.offsetTop + 'px');
    };
    window.visualViewport.addEventListener('resize', hoehe); window.visualViewport.addEventListener('scroll', hoehe); hoehe();
    // Das iPhone meldet das Verschieben nicht immer sofort: nach dem Tippen in ein Feld ein paar Mal nachmessen.
    var nachmessen = function () { [80, 250, 500, 900].forEach(function (ms) { setTimeout(hoehe, ms); }); };
    document.addEventListener('focusin', nachmessen); document.addEventListener('focusout', nachmessen);
  }
  // »Status« und »Beitrag« im Plus-Menü: /mein-bereich#status und #neu öffnen ihr Blatt.
  function perAnker() {
    var welches = { '#status': 'status-blatt', '#neu': 'neuer-beitrag' }[location.hash];
    var blatt = welches ? document.getElementById(welches) : null;
    if (blatt && blatt.showModal && !blatt.open) { oeffnen(blatt); history.replaceState(null, '', location.pathname + location.search); }
  }
  window.addEventListener('hashchange', perAnker); perAnker();

  document.addEventListener('click', function (e) {
    var auf = e.target.closest('[data-blatt-auf]');
    if (auf) {
      var blatt = document.getElementById(auf.getAttribute('data-blatt-auf'));
      if (!blatt || !blatt.showModal) return;
      e.preventDefault();
      oeffnen(blatt);
      return;
    }
    var zu = e.target.closest('[data-blatt-zu]');
    if (zu) { zu.closest('dialog').close(); return; }
    if (e.target.matches && e.target.matches('dialog.blatt')) e.target.close();
  });
})();

// Kommentare: Ein Blatt schiebt sich von unten über die Seite, statt dass man
// den Beitrag verlässt. Ohne Skript führt der Link weiter zur Seite des Beitrags.
(function () {
  var blatt = document.getElementById('kommentar-blatt');
  if (!blatt || !blatt.showModal || !window.fetch || !window.FormData) return;
  var inhalt = blatt.querySelector('[data-kommentar-inhalt]'), kopf = blatt.querySelector('[data-unten-griff]');
  var knopf = null, adresse = '', lauf = 0;

  function zeigen(html, ansEnde) {
    inhalt.innerHTML = html;
    blatt.classList.remove('laedt');
    var k = inhalt.querySelector('.kommentare'), zahl = knopf && knopf.querySelector('b');
    if (k && zahl) zahl.textContent = k.getAttribute('data-anzahl');
    var liste = inhalt.querySelector('.kommentare ul');
    if (liste && ansEnde) liste.scrollTop = liste.scrollHeight;
  }
  // Kommt etwas anderes zurück als das Teilstück (Anmeldung abgelaufen, Beitrag weg), geht es auf die Seite des Beitrags.
  function lesen(antwort) {
    if (antwort.headers.get('X-Teil') !== 'kommentare') throw new Error('kein Teilstück');
    return antwort.text();
  }
  function raus() { location.href = adresse + '#kommentare'; }

  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a.beitrag__kommentare');
    if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    // Auf der Seite des Beitrags stehen die Kommentare schon darunter.
    if (document.querySelector('.strom-seite > .kommentare')) return;
    e.preventDefault();
    knopf = a; adresse = a.getAttribute('href').split('#')[0];
    inhalt.innerHTML = ''; blatt.classList.add('laedt'); blatt.style.transform = '';
    blatt.showModal();
    if (window.MSSeiteHalten) window.MSSeiteHalten();
    var meiner = ++lauf;
    fetch(adresse + '?teil=kommentare', { credentials: 'same-origin' }).then(lesen).then(function (html) { if (meiner === lauf) zeigen(html, false); }).catch(raus);
  });

  // Schreiben und Löschen bleiben im Blatt. Melden und Blockieren gehen ihren gewohnten Weg.
  inhalt.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches('.kommentar-form, .kommentar__fuss form')) return;
    e.preventDefault();
    if (form.hasAttribute('data-laeuft')) return;
    form.setAttribute('data-laeuft', '');
    var neu = form.matches('.kommentar-form'), daten = new FormData(form);
    daten.append('teil', 'kommentare');
    var meiner = ++lauf;
    fetch(form.action, { method: 'POST', body: daten, credentials: 'same-origin' }).then(lesen).then(function (html) { if (meiner === lauf) zeigen(html, neu); }).catch(raus);
  });

  blatt.addEventListener('close', function () { lauf++; inhalt.innerHTML = ''; blatt.style.transform = ''; blatt.style.transition = ''; });

  // Am Kopf nach unten ziehen schließt das Blatt.
  var start = null, weg = 0;
  kopf.addEventListener('touchstart', function (e) { if (e.touches.length === 1 && !e.target.closest('button')) { start = e.touches[0].clientY; weg = 0; blatt.style.transition = 'none'; } }, { passive: true });
  kopf.addEventListener('touchmove', function (e) {
    if (start === null) return;
    weg = Math.max(0, e.touches[0].clientY - start);
    blatt.style.transform = 'translateY(' + weg + 'px)';
  }, { passive: true });
  function los() {
    if (start === null) return;
    start = null; blatt.style.transition = '';
    if (weg > 90) { blatt.close(); return; }
    blatt.style.transform = '';
  }
  kopf.addEventListener('touchend', los); kopf.addEventListener('touchcancel', los);
})();

// Teilen: das Blatt des Geräts, sonst landet der Link in der Zwischenablage.
(function () {
  function hinweis(text) {
    var h = document.createElement('p');
    h.className = 'kurzhinweis'; h.setAttribute('role', 'status'); h.textContent = text;
    document.body.appendChild(h);
    setTimeout(function () { h.remove(); }, 2200);
  }
  document.addEventListener('click', function (e) {
    var k = e.target.closest('[data-teilen]');
    if (!k) return;
    var url = new URL(k.getAttribute('href'), location.origin).href;
    if (navigator.share) {
      e.preventDefault();
      navigator.share({ title: k.getAttribute('data-titel') || document.title, url: url }).catch(function () {});
      return;
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      e.preventDefault();
      navigator.clipboard.writeText(url).then(function () { hinweis(k.getAttribute('data-kopiert') || url); }, function () { location.href = url; });
    }
  });
})();
