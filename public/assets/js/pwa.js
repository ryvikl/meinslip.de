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
  // iOS kennt display-mode nicht ueberall: Klasse setzen, damit CSS den App-Hinweis ausblendet.
  if (laeuft) document.documentElement.classList.add('als-app');
  // Angemeldet fehlt der Fuß, im Browser wie in der App: Das Logo öffnet
  // stattdessen das Menü mit den Seiten. Bei Gästen tut es das nur, solange
  // die Navigation oben keinen Platz hat, also auf dem Handy.
  var logo = document.querySelector('[data-seitenmenue]');
  var angemeldet = document.body.hasAttribute('data-angemeldet');
  var oben = document.querySelector('.leiste nav');
  function logoOeffnetMenue() {
    return angemeldet || (!!oben && getComputedStyle(oben).display === 'none');
  }
  if (logo) {
    if (logoOeffnetMenue()) logo.setAttribute('aria-haspopup', 'menu');
    logo.addEventListener('click', function (e) {
      var menue = logo.closest('details');
      if (!menue || !logoOeffnetMenue()) return;
      e.preventDefault();
      menue.open = !menue.open;
    });
  }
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

// Push-Mitteilungen: die Karte auf /aktivitaet schaltet sie fuer dieses Geraet ein und aus.
(function () {
  var karte = document.querySelector('[data-push]');
  if (!karte) return;
  var text = karte.querySelector('[data-push-text]'), knopf = karte.querySelector('button'), zurApp = karte.querySelector('[data-push-app]');
  var ua = navigator.userAgent, apple = /iphone|ipad|ipod/i.test(ua) || (/macintosh/i.test(ua) && navigator.maxTouchPoints > 1);
  var kann = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
  if (!kann) {
    if (!apple) return;
    karte.hidden = false; knopf.hidden = true; zurApp.hidden = false; text.textContent = text.dataset.app; return;
  }
  karte.hidden = false;
  function b64(puffer) { return btoa(String.fromCharCode.apply(null, new Uint8Array(puffer))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); }
  function bytes(s) { var r = atob(s.replace(/-/g, '+').replace(/_/g, '/')), a = new Uint8Array(r.length); for (var i = 0; i < r.length; i++) a[i] = r.charCodeAt(i); return a; }
  function zeig(an) {
    var gesperrt = Notification.permission === 'denied';
    text.textContent = gesperrt ? text.dataset.gesperrt : (an ? text.dataset.an : text.dataset.aus);
    knopf.textContent = an ? knopf.dataset.aus : knopf.dataset.an;
    knopf.classList.toggle('zweit', an); knopf.hidden = gesperrt && !an; karte.dataset.an = an ? '1' : '0';
  }
  function melden(pfad, felder) {
    var f = new FormData(karte); Object.keys(felder).forEach(function (k) { f.append(k, felder[k]); });
    return fetch(pfad, { method: 'POST', body: f, headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  navigator.serviceWorker.ready.then(function (reg) {
    reg.pushManager.getSubscription().then(function (abo) { zeig(!!abo); });
    karte.addEventListener('submit', function (e) {
      e.preventDefault(); knopf.disabled = true;
      var fertig = function (an) { knopf.disabled = false; zeig(an); };
      if (karte.dataset.an === '1') {
        reg.pushManager.getSubscription().then(function (abo) {
          if (!abo) return fertig(false);
          return melden('/push/abo/loeschen', { endpunkt: abo.endpoint }).then(function () { return abo.unsubscribe(); }).then(function () { fertig(false); });
        }).catch(function () { fertig(true); });
        return;
      }
      Notification.requestPermission().then(function (erlaubt) {
        if (erlaubt !== 'granted') return fertig(false);
        return fetch('/push/schluessel', { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
          return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes(d.schluessel) });
        }).then(function (abo) {
          return melden('/push/abo', { endpunkt: abo.endpoint, p256dh: b64(abo.getKey('p256dh')), auth: b64(abo.getKey('auth')) }).then(function (d) {
            if (!d.ok) return abo.unsubscribe().then(function () { fertig(false); });
            fertig(true);
          });
        });
      }).catch(function () { fertig(false); });
    });
  });
})();
