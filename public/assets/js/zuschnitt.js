// Profilbild zuschneiden: verschieben und zoomen, dann geht nur der gewählte
// Ausschnitt an den Server. Ohne JavaScript oder wenn der Browser das Bild
// nicht zeichnen kann, wird die Datei wie bisher direkt hochgeladen.
(function () {
  'use strict';
  var blatt = document.getElementById('zuschnitt');
  if (!blatt || !blatt.showModal || !window.URL || !HTMLCanvasElement.prototype.toBlob) { return; }

  var buehne = blatt.querySelector('[data-zuschnitt-buehne]');
  var bild = buehne.querySelector('img');
  var regler = blatt.querySelector('[data-zuschnitt-zoom]');
  var KANTE = 1080;      // Kante des hochgeladenen Ausschnitts
  var MAX_ZOOM = 4;
  var feld = null;       // das Dateifeld, aus dem das Foto kommt
  var adresse = null;    // Objekt-URL des gewählten Fotos
  var seite = 0;         // Kante der Bühne in CSS-Pixeln
  var grund = 1;         // Maßstab, bei dem das Foto die Bühne gerade füllt
  var zoom = 1, x = 0, y = 0;
  var finger = {};       // aktive Zeiger: id -> {x, y}
  var abstand = 0;       // Fingerabstand beim Start des Zoomens

  function zeichnen() {
    var m = grund * zoom;
    var b = bild.naturalWidth * m, h = bild.naturalHeight * m;
    // Das Foto muss den Kreis immer ganz füllen.
    x = Math.min(0, Math.max(seite - b, x));
    y = Math.min(0, Math.max(seite - h, y));
    bild.style.width = b + 'px';
    bild.style.height = h + 'px';
    bild.style.transform = 'translate(' + x + 'px,' + y + 'px)';
  }

  // Zoomt um einen Punkt der Bühne, damit er unter dem Finger liegen bleibt.
  function zoomen(neu, px, py) {
    neu = Math.min(MAX_ZOOM, Math.max(1, neu));
    var f = neu / zoom;
    x = px - (px - x) * f;
    y = py - (py - y) * f;
    zoom = neu;
    regler.value = String(zoom);
    zeichnen();
  }

  function einrichten() {
    seite = buehne.clientWidth;
    grund = Math.max(seite / bild.naturalWidth, seite / bild.naturalHeight);
    zoom = 1;
    regler.value = '1';
    x = (seite - bild.naturalWidth * grund) / 2;
    y = (seite - bild.naturalHeight * grund) / 2;
    zeichnen();
  }

  function aufraeumen() {
    if (adresse) { URL.revokeObjectURL(adresse); adresse = null; }
    bild.removeAttribute('src');
    finger = {};
  }

  function direkt() {
    var f = feld; feld = null;
    if (blatt.open) { blatt.close(); }
    aufraeumen();
    if (f) { f.form.submit(); }
  }

  // Einstieg: sozial.js ruft das auf, sobald ein Foto gewählt wurde.
  window.MSZuschnitt = function (dateifeld) {
    var datei = dateifeld.files && dateifeld.files[0];
    if (!datei || datei.type.indexOf('image/') !== 0) { return false; }
    feld = dateifeld;
    aufraeumen();
    adresse = URL.createObjectURL(datei);
    bild.onload = function () { blatt.showModal(); einrichten(); };
    bild.onerror = direkt; // etwa ein Format, das der Browser nicht zeigt: der Server entscheidet
    bild.src = adresse;
    return true;
  };

  function ort(e) {
    var r = buehne.getBoundingClientRect();
    return { x: e.clientX - r.left, y: e.clientY - r.top };
  }
  buehne.addEventListener('pointerdown', function (e) {
    buehne.setPointerCapture(e.pointerId);
    finger[e.pointerId] = ort(e);
    var ids = Object.keys(finger);
    if (ids.length === 2) {
      abstand = Math.hypot(finger[ids[0]].x - finger[ids[1]].x, finger[ids[0]].y - finger[ids[1]].y) / zoom;
    }
  });
  buehne.addEventListener('pointermove', function (e) {
    if (!finger[e.pointerId]) { return; }
    var vorher = finger[e.pointerId], jetzt = ort(e);
    finger[e.pointerId] = jetzt;
    var ids = Object.keys(finger);
    if (ids.length === 1) {
      x += jetzt.x - vorher.x; y += jetzt.y - vorher.y;
      zeichnen();
    } else if (ids.length === 2 && abstand > 0) {
      var a = finger[ids[0]], b = finger[ids[1]];
      zoomen(Math.hypot(a.x - b.x, a.y - b.y) / abstand, (a.x + b.x) / 2, (a.y + b.y) / 2);
    }
  });
  function los(e) { delete finger[e.pointerId]; abstand = 0; }
  buehne.addEventListener('pointerup', los);
  buehne.addEventListener('pointercancel', los);
  buehne.addEventListener('wheel', function (e) {
    e.preventDefault();
    var o = ort(e);
    zoomen(zoom * (e.deltaY < 0 ? 1.08 : 0.92), o.x, o.y);
  }, { passive: false });
  regler.addEventListener('input', function () { zoomen(Number(regler.value), seite / 2, seite / 2); });
  window.addEventListener('resize', function () { if (blatt.open) { einrichten(); } });

  function abbrechen() {
    if (feld) { feld.value = ''; feld = null; }
    aufraeumen();
  }
  blatt.querySelector('[data-zuschnitt-zu]').addEventListener('click', function () { blatt.close(); });
  blatt.addEventListener('close', abbrechen);

  blatt.querySelector('[data-zuschnitt-fertig]').addEventListener('click', function () {
    if (!feld) { return; }
    var m = grund * zoom;
    var quelle = seite / m; // Kante des Ausschnitts im Foto
    var kante = Math.round(Math.min(KANTE, quelle));
    var flaeche = document.createElement('canvas');
    flaeche.width = kante; flaeche.height = kante;
    var stift = flaeche.getContext('2d');
    stift.fillStyle = '#fff';
    stift.fillRect(0, 0, kante, kante);
    stift.imageSmoothingQuality = 'high';
    stift.drawImage(bild, -x / m, -y / m, quelle, quelle, 0, 0, kante, kante);
    var knopf = this;
    knopf.disabled = true;
    flaeche.toBlob(function (klecks) {
      knopf.disabled = false;
      if (!klecks) { direkt(); return; }
      var f = feld, form = f.form;
      feld = null; // damit das Schließen die Auswahl nicht wieder leert
      try {
        var packen = new DataTransfer();
        packen.items.add(new File([klecks], 'profilbild.jpg', { type: 'image/jpeg' }));
        f.files = packen.files;
        if (!f.files.length) { throw new Error('leer'); }
        blatt.close();
        form.submit();
      } catch (fehler) {
        // Ältere Browser lassen sich das Dateifeld nicht füllen: selbst senden.
        var daten = new FormData(form);
        daten.set(f.name, klecks, 'profilbild.jpg');
        fetch(form.action, { method: 'POST', body: daten, credentials: 'same-origin' })
          .then(function (r) { location.href = r.url || location.href; })
          .catch(function () { location.reload(); });
      }
    }, 'image/jpeg', 0.92);
  });
})();
