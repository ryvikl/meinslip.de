// Nimmt die Bildschirmfotos für die Startseite auf. Aufruf über bauen.sh, von Hand:
//   node bilder.js <basis-url> <zielordner>
const { chromium } = require('playwright');
const B = process.argv[2] || 'http://127.0.0.1:8081';
const ZIEL = process.argv[3] || '.';
const PASSWORT = 'demo-passwort-1';

async function sitzung(browser, email) {
  const c = await browser.newContext({ viewport: { width: 393, height: 800 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, serviceWorkers: 'block' });
  await c.addCookies([{ name: 'ms_einwilligung', value: 'nein', url: B }, { name: 'ms_alter', value: '1', url: B }]);
  // Wie in der installierten App: ohne Browser-Hinweise.
  await c.addInitScript(() => { Object.defineProperty(navigator, 'standalone', { get: () => true }); });
  const p = await c.newPage();
  await p.goto(B + '/konto/anmelden');
  await p.fill('#email', email); await p.fill('#passwort', PASSWORT); await p.click('.tor__knopf');
  await p.waitForLoadState('networkidle');
  return p;
}

async function foto(p, pfad, name, davor) {
  await p.goto(B + pfad); await p.waitForLoadState('networkidle');
  if (davor) await davor(p);
  await p.waitForTimeout(400);
  await p.screenshot({ path: `${ZIEL}/${name}.png` });
  console.log(name, pfad);
}

(async () => {
  const b = await chromium.launch();
  const k = await sitzung(b, 'nachtfalter@demo.invalid');
  await foto(k, '/entdecken', 'entdecken');
  await foto(k, '/timeline', 'timeline');
  await foto(k, '/shop/mila-rose', 'shop');
  await k.goto(B + '/konto/nachrichten');
  const chat = await k.locator('a[href^="/konto/nachrichten/"]', { hasText: 'Mila' }).first().getAttribute('href');
  await foto(k, chat, 'chat', async p => { await p.evaluate(() => window.scrollTo(0, document.body.scrollHeight)); });
  await foto(k, '/shop/carla-rot/wunsch', 'wunsch', async p => { await p.fill('textarea', 'Der rote Seidenstring, drei Tage getragen. Gern mit ein paar Zeilen von dir dazu.'); await p.fill('input[name=budget]', '50'); await p.locator('h1').click(); });
  const v = await sitzung(b, 'mila@demo.invalid');
  await foto(v, '/mein-bereich/shop', 'meinshop');
  await b.close();
})().catch(e => { console.error('ABBRUCH', e.message.split('\n')[0]); process.exit(1); });
