/*
 * Service Worker für MeinSlip.
 *
 * Zweck: Installierbarkeit auf dem Startbildschirm und eine brauchbare Seite,
 * wenn das Netz weg ist.
 *
 * Seiten, Bilder und Nachrichten landen bewusst NIE im Cache. Auf einem
 * womöglich geteilten Gerät darf nichts Persönliches liegen bleiben.
 * Zwischengespeichert wird nur die Hülle der Offline-Seite, und auch die
 * kommt nur zum Einsatz, wenn das Netz nicht antwortet. Online gewinnt immer
 * der Server, damit nach einem Deploy niemand auf altem Stand hängt.
 */

const VERSION = "v14";
const HUELLE_CACHE = `meinslip-huelle-${VERSION}`;

/*
 * Achtung beim Ändern: cache.addAll() bricht ab, sobald EIN Eintrag fehlt —
 * dann installiert sich der Service Worker gar nicht. HuelleTest.php prüft
 * deshalb, dass jeder Eintrag hier auch existiert.
 */
const HUELLE = [
  "/offline",
  "/assets/css/schaufenster.css",
  "/assets/fonts/inter-latin-400.woff2",
  "/assets/fonts/inter-latin-600.woff2",
  "/assets/fonts/inter-latin-700.woff2",
  "/assets/symbole/icon-192.png",
];

self.addEventListener("install", (ereignis) => {
  ereignis.waitUntil(
    caches
      .open(HUELLE_CACHE)
      .then((cache) => cache.addAll(HUELLE))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener("activate", (ereignis) => {
  ereignis.waitUntil(
    caches
      .keys()
      .then((namen) =>
        Promise.all(
          namen
            .filter((name) => name.startsWith("meinslip-") && name !== HUELLE_CACHE)
            .map((name) => caches.delete(name))
        )
      )
      .then(() => self.clients.claim())
  );
});

self.addEventListener("fetch", (ereignis) => {
  const anfrage = ereignis.request;

  if (anfrage.method !== "GET") return;

  const url = new URL(anfrage.url);

  if (url.origin !== self.location.origin) return;

  // Seitenaufrufe: immer Netz, bei Ausfall die Offline-Seite.
  if (anfrage.mode === "navigate") {
    ereignis.respondWith(fetch(anfrage).catch(() => caches.match("/offline")));
    return;
  }

  // Hülle: erst Netz, bei Ausfall die abgelegte Fassung. Die Versionsangabe
  // hinter dem Fragezeichen spielt dabei keine Rolle.
  if (HUELLE.includes(url.pathname)) {
    ereignis.respondWith(
      fetch(anfrage).catch(() => caches.match(url.pathname, { ignoreSearch: true }))
    );
  }

  // Alles andere geht unangetastet ans Netz.
});

/*
 * Push. Der Inhalt kommt bewusst NEUTRAL vom Server — nie ein Absendername,
 * nie ein Produktname, nie ein Vorschaubild. Auf iOS gibt es Push nur, wenn
 * die App auf dem Startbildschirm liegt.
 */
self.addEventListener("push", (ereignis) => {
  let daten = { titel: "MeinSlip", text: "Du hast eine neue Nachricht.", url: "/" };

  try {
    if (ereignis.data) daten = { ...daten, ...ereignis.data.json() };
  } catch (fehler) {
    // Kaputte Nutzlast darf die Benachrichtigung nicht verhindern.
  }

  ereignis.waitUntil(
    self.registration.showNotification(daten.titel, {
      body: daten.text,
      icon: "/assets/symbole/icon-192.png",
      tag: daten.tag || "meinslip",
      renotify: false,
      data: { url: daten.url },
    })
  );
});

self.addEventListener("notificationclick", (ereignis) => {
  ereignis.notification.close();
  const ziel = ereignis.notification.data?.url || "/";

  ereignis.waitUntil(
    self.clients.matchAll({ type: "window", includeUncontrolled: true }).then((fenster) => {
      for (const f of fenster) {
        if (f.url.includes(ziel) && "focus" in f) return f.focus();
      }
      return self.clients.openWindow(ziel);
    })
  );
});
