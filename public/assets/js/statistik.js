/*
 * Eigene Besucherstatistik. Laeuft nur mit Einwilligung.
 *
 * Ohne "Einverstanden" wird hier nichts gespeichert und nichts gesendet. Die
 * Kennungen sind Zufallswerte im Speicher dieses Browsers, keine IP, kein
 * Fingerabdruck. Ablehnen oder Widerrufen loescht sie wieder.
 */
(function () {
  'use strict';
  var COOKIE = 'ms_einwilligung', JA = 'statistik-1', NEIN = 'nein';
  var TAG = 864e5, SITZUNG = 30 * 60 * 1000;
  var leiste = document.querySelector('[data-einwilligung]');
  var speicher;
  try { speicher = window.localStorage; speicher.getItem('x'); } catch (e) { speicher = null; }

  function cookie() {
    var m = document.cookie.match(new RegExp('(?:^|; )' + COOKIE + '=([^;]*)'));
    return m ? m[1] : '';
  }
  function cookieSetzen(wert, tage) {
    document.cookie = COOKIE + '=' + wert + '; Max-Age=' + Math.round(tage * 86400) + '; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
  }
  function zufall() {
    if (window.crypto && crypto.randomUUID) { return crypto.randomUUID(); }
    return 'xxxxxxxx-xxxx-4xxx-8xxx-xxxxxxxxxxxx'.replace(/x/g, function () { return Math.floor(Math.random() * 16).toString(16); });
  }
  function lesen(name) { try { return JSON.parse(speicher.getItem(name) || 'null'); } catch (e) { return null; } }
  function schreiben(name, wert) { try { speicher.setItem(name, JSON.stringify(wert)); } catch (e) {} }

  function zeigen(an) {
    if (!leiste) { return; }
    leiste.hidden = !an;
  }
  function entscheiden(ja) {
    var vorher = cookie() === JA;
    cookieSetzen(ja ? JA : NEIN, ja ? 365 : 180);
    zeigen(false);
    if (ja) {
      if (!vorher) { starten(); }
      return;
    }
    var vid = (lesen('ms-vid') || {}).k;
    if (speicher) { speicher.removeItem('ms-vid'); speicher.removeItem('ms-sid'); }
    if (vorher && vid) {
      try {
        fetch('/statistik/widerruf', { method: 'POST', keepalive: true, body: JSON.stringify({ vid: vid }) });
      } catch (e) {}
    }
    aktiv = false;
  }

  if (leiste) {
    leiste.addEventListener('click', function (e) {
      var knopf = e.target.closest('[data-einwilligung-antwort]');
      if (knopf) { entscheiden(knopf.getAttribute('data-einwilligung-antwort') === 'ja'); }
    });
  }
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-einwilligung-oeffnen]')) { e.preventDefault(); zeigen(true); }
  });

  var aktiv = false, schlange = [], vid, sid, herkunft = '', abfrage = '', sichtbarSeit = 0, tiefe = 0, letzteKlicks = [];

  function kennungen() {
    var jetzt = Date.now();
    var v = lesen('ms-vid');
    if (!v || !v.k || v.bis < jetzt) { v = { k: zufall(), bis: jetzt + 365 * TAG }; schreiben('ms-vid', v); }
    var s = lesen('ms-sid');
    // Herkunft und Kampagne gehoeren zur ersten Seite des Besuchs, nicht zur gerade offenen.
    if (!s || !s.k || s.bis < jetzt) { s = { k: zufall(), neu: true, h: document.referrer || '', q: location.search || '' }; }
    s.bis = jetzt + SITZUNG;
    var neu = !!s.neu;
    delete s.neu;
    schreiben('ms-sid', s);
    vid = v.k; sid = s.k; herkunft = s.h || ''; abfrage = s.q || '';
    return neu;
  }
  function merken(art, daten) {
    if (!aktiv) { return; }
    var e = daten || {};
    e.id = zufall();
    e.art = art;
    e.pfad = location.pathname;
    schlange.push(e);
    if (schlange.length >= 40) { senden(); }
  }
  function senden() {
    if (!aktiv || !schlange.length) { return; }
    kennungen();
    var stapel = JSON.stringify({
      vid: vid, sid: sid,
      meta: { herkunft: herkunft, abfrage: abfrage, breite: window.innerWidth || 0, sprache: navigator.language || '' },
      ereignisse: schlange.splice(0, 40)
    });
    try {
      if (!navigator.sendBeacon || !navigator.sendBeacon('/statistik', stapel)) {
        fetch('/statistik', { method: 'POST', keepalive: true, body: stapel });
      }
    } catch (e) {}
  }
  function aktivZeit() {
    if (sichtbarSeit) {
      var ms = Date.now() - sichtbarSeit;
      sichtbarSeit = 0;
      if (ms > 500) { merken('aktiv', { ms: Math.min(ms, SITZUNG) }); }
    }
  }
  function scrollen() {
    var hoehe = document.documentElement.scrollHeight - window.innerHeight;
    if (hoehe < 200) { return; }
    var pct = Math.round((window.scrollY || 0) / hoehe * 100);
    [25, 50, 75, 90].forEach(function (stufe) {
      if (pct >= stufe && tiefe < stufe) { tiefe = stufe; merken('scroll', { pct: stufe }); }
    });
  }
  function klick(e) {
    var ziel = e.target.closest('a, button, summary, [role="button"], input[type="submit"]');
    var jetzt = Date.now();
    letzteKlicks = letzteKlicks.filter(function (k) { return jetzt - k.t < 1200 && k.z === e.target; });
    letzteKlicks.push({ t: jetzt, z: e.target });
    if (letzteKlicks.length === 3) { merken('wut', { tag: (e.target.tagName || '').toLowerCase() }); }
    // Formularfelder bleiben unberuehrt: Was jemand eintippt, geht die Statistik nichts an.
    if (!ziel || ziel.closest('[data-einwilligung]')) { return; }
    merken('klick', {
      tag: ziel.tagName.toLowerCase(),
      text: (ziel.getAttribute('aria-label') || ziel.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 80),
      ziel: ziel.tagName === 'A' ? (ziel.getAttribute('href') || '') : ''
    });
  }
  function starten() {
    if (aktiv || !speicher) { return; }
    aktiv = true;
    kennungen();
    merken('seite', {});
    senden();
    sichtbarSeit = document.visibilityState === 'visible' ? Date.now() : 0;
    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'hidden') { aktivZeit(); senden(); } else { sichtbarSeit = Date.now(); }
    });
    window.addEventListener('pagehide', function () { aktivZeit(); senden(); });
    window.addEventListener('scroll', scrollen, { passive: true });
    document.addEventListener('click', klick, true);
    setInterval(senden, 10000);
  }

  var stand = cookie();
  if (stand === JA) { starten(); } else if (stand !== NEIN && navigator.doNotTrack !== '1') { zeigen(true); }
})();
