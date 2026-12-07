/* English Guide: funciona sin internet.
   - Páginas: primero la red (para tener lo más nuevo); si no hay conexión, la copia guardada.
   - CSS, JS, íconos y fuentes: primero la copia guardada (sus nombres cambian en cada versión).
   - "Descargar todo": la página manda la lista de URLs y aquí se guardan una por una. */
const VERSION = 'eg-v1';
const PAGES = `pages-${VERSION}`;
const ASSETS = `assets-${VERSION}`;
const SHELL = ['/', '/basicos', '/practicar', '/repaso', '/buscar', '/recursos', '/libro/1', '/libro/2', '/libro/3', '/offline', '/manifest.webmanifest', '/icons/icon-192.png'];

self.addEventListener('install', (event) => {
  event.waitUntil((async () => {
    const pages = await caches.open(PAGES);
    await Promise.allSettled(SHELL.map((u) => pages.add(new Request(u, { cache: 'reload' }))));
    // Los CSS/JS de esta versión, sacados del HTML de inicio.
    try {
      const html = await (await fetch('/', { cache: 'reload' })).text();
      const assets = [...new Set(html.match(/\/build\/assets\/[^"']+/g) || [])];
      await (await caches.open(ASSETS)).addAll(assets);
    } catch (e) {}
    self.skipWaiting();
  })());
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    for (const key of await caches.keys()) if (!key.endsWith(VERSION)) await caches.delete(key);
    await self.clients.claim();
  })());
});

const isAsset = (url) => url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || /fonts\.(googleapis|gstatic)\.com$/.test(url.hostname);

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);

  if (isAsset(url)) {
    event.respondWith((async () => {
      const cached = await caches.match(req);
      if (cached) return cached;
      const res = await fetch(req);
      if (res.ok || res.type === 'opaque') (await caches.open(ASSETS)).put(req, res.clone());
      return res;
    })());
    return;
  }

  if (url.origin !== location.origin) return;

  if (req.mode === 'navigate' || (req.headers.get('accept') || '').includes('text/html')) {
    event.respondWith((async () => {
      const key = url.pathname; // sin ?q= ni #
      try {
        const res = await fetch(req);
        if (res.ok) (await caches.open(PAGES)).put(key, res.clone());
        return res;
      } catch (e) {
        return (await caches.match(key)) || (await caches.match('/offline')) || Response.error();
      }
    })());
  }
});

// "Descargar todo para usar sin internet"
self.addEventListener('message', (event) => {
  if (event.data?.type !== 'cache-all') return;
  const urls = event.data.urls || [];
  event.waitUntil((async () => {
    const pages = await caches.open(PAGES);
    let done = 0;
    const report = async () => {
      for (const c of await self.clients.matchAll()) c.postMessage({ type: 'cache-progress', done, total: urls.length });
    };
    for (let i = 0; i < urls.length; i += 6) {
      await Promise.allSettled(urls.slice(i, i + 6).map(async (u) => {
        const res = await fetch(u, { cache: 'no-cache' });
        if (res.ok) await pages.put(new URL(u, location.origin).pathname, res);
      }));
      done = Math.min(urls.length, i + 6);
      await report();
    }
  })());
});
