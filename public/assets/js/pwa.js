// Installieren als App: meldet den Service Worker an, zeigt den Hinweis über
// der Leiste und bedient den Knopf auf /app. Ohne JavaScript bleibt die
// Anleitung auf /app lesbar.
(function () {
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/sw.js').catch(function () {});
    });
  }

  var MERKER = 'ms-einbau';
  var PAUSE = 14 * 86400000;
  var bereit = null;
  var hinweis = document.querySelector('[data-einbau]');
  var knoepfe = document.querySelectorAll('[data-installieren]');
  var laeuft = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  var ua = navigator.userAgent;
  var apple = /iphone|ipad|ipod/i.test(ua) || (/macintosh/i.test(ua) && navigator.maxTouchPoints > 1);
  var android = /android/i.test(ua);

  function zeig(auswahl, an) {
    document.querySelectorAll(auswahl).forEach(function (e) { e.hidden = !an; });
  }
  function abgelehnt() {
    try { return Date.now() - Number(localStorage.getItem(MERKER) || 0) < PAUSE; } catch (f) { return false; }
  }
  function merken() {
    try { localStorage.setItem(MERKER, String(Date.now())); } catch (f) {}
  }
  function einwilligungOffen() {
    var e = document.querySelector('[data-einwilligung]');
    return !!e && !e.hidden;
  }
  function hinweisZeigen() {
    if (!hinweis || laeuft || abgelehnt() || location.pathname === '/app') return;
    if (!bereit && !apple) return;
    // Zwei Kästen übereinander wären zu viel: erst die Einwilligung.
    if (einwilligungOffen()) { setTimeout(hinweisZeigen, 1500); return; }
    zeig('[data-einbau-knopf]', !!bereit);
    zeig('[data-einbau-anleitung]', !bereit);
    hinweis.hidden = false;
  }
  function installieren() {
    if (!bereit) return;
    var ereignis = bereit;
    bereit = null;
    ereignis.prompt();
    ereignis.userChoice.then(function (wahl) {
      if (wahl && wahl.outcome !== 'accepted') merken();
    }).catch(function () {});
    knoepfe.forEach(function (k) { k.hidden = true; });
    if (hinweis) hinweis.hidden = true;
  }

  window.addEventListener('beforeinstallprompt', function (ereignis) {
    ereignis.preventDefault();
    bereit = ereignis;
    knoepfe.forEach(function (k) { k.hidden = false; });
    hinweisZeigen();
  });
  window.addEventListener('appinstalled', function () {
    bereit = null;
    knoepfe.forEach(function (k) { k.hidden = true; });
    if (hinweis) hinweis.hidden = true;
    zeig('[data-app-ist-da]', true);
  });

  knoepfe.forEach(function (k) { k.addEventListener('click', installieren); });
  document.querySelectorAll('[data-einbau-knopf]').forEach(function (k) { k.addEventListener('click', installieren); });
  document.querySelectorAll('[data-einbau-zu]').forEach(function (k) {
    k.addEventListener('click', function () { merken(); if (hinweis) hinweis.hidden = true; });
  });

  // /app: passende Anleitung nach vorn, Stand anzeigen.
  if (laeuft) zeig('[data-app-laeuft]', true);
  var weg = apple ? 'apple' : (android ? 'android' : 'rechner');
  var karte = document.querySelector('[data-weg="' + weg + '"]');
  if (karte && karte.parentNode) karte.parentNode.insertBefore(karte, karte.parentNode.firstChild);

  if (apple) setTimeout(hinweisZeigen, 2500);
})();
