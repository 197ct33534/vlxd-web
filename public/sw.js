const CACHE = 'vlxd-shell-v4';
const OFFLINE_PAGE = '/pwa-offline.html';

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE)
      .then((cache) => cache.add(new Request(OFFLINE_PAGE, { cache: 'reload' })))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys
        .filter((key) => key.startsWith('vlxd-shell-') && key !== CACHE)
        .map((key) => caches.delete(key))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET' || request.mode !== 'navigate') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin ||
      (url.pathname !== '/m' && !url.pathname.startsWith('/m/'))) {
    return;
  }

  event.respondWith(fetch(request).catch(async () => {
    const cache = await caches.open(CACHE);
    return (await cache.match(OFFLINE_PAGE)) || Response.error();
  }));
});

// Web Push: payload JSON { title, body, url, tag } do App\Services\Push\PushMessage tạo.
self.addEventListener('push', (event) => {
  let data = {};
  try {
    data = event.data ? event.data.json() : {};
  } catch (error) {
    data = { body: event.data ? event.data.text() : '' };
  }

  event.waitUntil(self.registration.showNotification(data.title || 'VLXD', {
    body: data.body || '',
    tag: data.tag || undefined,
    renotify: Boolean(data.tag),
    icon: '/images/pwa-192.png',
    badge: '/images/pwa-192.png',
    lang: 'vi',
    data: { url: data.url || '/' },
  }));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();

  // Chỉ mở trang trong cùng origin (APP_URL có thể khác host đang chạy).
  const origin = self.location.origin;
  const raw = new URL((event.notification.data && event.notification.data.url) || '/', origin);
  const target = origin + raw.pathname + raw.search + raw.hash;

  event.waitUntil((async () => {
    const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    const exact = windows.find((client) => client.url === target);
    if (exact) {
      return exact.focus();
    }
    const sameOrigin = windows.find((client) => new URL(client.url).origin === origin && 'navigate' in client);
    if (sameOrigin) {
      const navigated = await sameOrigin.navigate(target);
      return (navigated || sameOrigin).focus();
    }
    return self.clients.openWindow(target);
  })());
});
