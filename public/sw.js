/* Smart Vision Academy service worker: offline fallback, cached static files,
   lecture sheets saved for offline reading, and browser push notifications. */
const STATIC_CACHE = 'sva-static-v1';
const FILES_CACHE = 'sva-offline-files';
const OFFLINE_URL = '/offline';

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.add(new Request(OFFLINE_URL, { cache: 'reload' }))).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k.startsWith('sva-static-') && k !== STATIC_CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

const isStatic = (url) => url.pathname.startsWith('/assets/') || url.pathname.startsWith('/uploads/') || url.hostname === 'fonts.gstatic.com' || url.hostname === 'cdn.jsdelivr.net';

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);

  // Files the student saved for offline: serve the saved copy first.
  event.respondWith((async () => {
    const saved = url.origin === self.location.origin ? await caches.open(FILES_CACHE).then((c) => c.match(req, { ignoreSearch: false })) : null;
    if (saved) return saved;

    if (req.mode === 'navigate') {
      try {
        return await fetch(req);
      } catch (e) {
        return (await caches.match(OFFLINE_URL)) || Response.error();
      }
    }

    if (isStatic(url)) {
      const cache = await caches.open(STATIC_CACHE);
      const cached = await cache.match(req);
      const network = fetch(req).then((res) => {
        if (res && (res.ok || res.type === 'opaque')) cache.put(req, res.clone());
        return res;
      }).catch(() => cached);
      return cached || network;
    }

    return fetch(req);
  })());
});

self.addEventListener('message', (event) => {
  const data = event.data || {};
  const reply = (msg) => event.ports && event.ports[0] && event.ports[0].postMessage(msg);

  if (data.type === 'save' && data.url) {
    event.waitUntil((async () => {
      try {
        const res = await fetch(data.url, { credentials: 'same-origin' });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const cache = await caches.open(FILES_CACHE);
        await cache.put(data.url, res.clone());
        const titles = await cache.match('/__offline-titles').then((r) => (r ? r.json() : {})).catch(() => ({}));
        titles[data.url] = data.title || data.url;
        await cache.put('/__offline-titles', new Response(JSON.stringify(titles), { headers: { 'Content-Type': 'application/json' } }));
        reply({ ok: true });
      } catch (e) {
        reply({ ok: false });
      }
    })());
  }

  if (data.type === 'list') {
    event.waitUntil(caches.open(FILES_CACHE).then((c) => c.match('/__offline-titles')).then((r) => (r ? r.json() : {})).then((titles) => reply({ ok: true, files: titles })).catch(() => reply({ ok: true, files: {} })));
  }

  if (data.type === 'remove' && data.url) {
    event.waitUntil((async () => {
      const cache = await caches.open(FILES_CACHE);
      await cache.delete(data.url);
      const titles = await cache.match('/__offline-titles').then((r) => (r ? r.json() : {})).catch(() => ({}));
      delete titles[data.url];
      await cache.put('/__offline-titles', new Response(JSON.stringify(titles), { headers: { 'Content-Type': 'application/json' } }));
      reply({ ok: true });
    })());
  }
});

self.addEventListener('push', (event) => {
  let data = {};
  try { data = event.data ? event.data.json() : {}; } catch (e) { data = { title: 'Smart Vision Academy', body: event.data ? event.data.text() : '' }; }
  event.waitUntil(self.registration.showNotification(data.title || 'Smart Vision Academy', {
    body: data.body || '',
    icon: data.icon || '/favicon.svg',
    badge: data.icon || '/favicon.svg',
    data: { url: data.url || '/' },
  }));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const target = (event.notification.data && event.notification.data.url) || '/';
  event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((wins) => {
    for (const w of wins) {
      if (w.url === target && 'focus' in w) return w.focus();
    }
    return self.clients.openWindow(target);
  }));
});
