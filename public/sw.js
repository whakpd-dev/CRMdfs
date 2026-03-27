// При смене статики/критичных правок — увеличить версию, чтобы клиенты сбросили Cache Storage
const CACHE_NAME = 'tasker-v2';
const STATIC_ASSETS = [
  '/admin/assets/vendors/core/core.css',
  '/admin/assets/vendors/core/core.js',
  '/admin/assets/vendors/feather-icons/feather.min.js',
  '/admin/css/custom.css',
  '/admin/css/mobile.css',
  '/web-app-manifest-192x192.png',
  '/web-app-manifest-512x512.png',
  '/favicon.ico',
];

const OFFLINE_PAGE = '/offline.html';

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll([OFFLINE_PAGE, ...STATIC_ASSETS]).catch(() => {
        return cache.add(OFFLINE_PAGE);
      });
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(
        keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
      );
    })
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const { request } = event;

  if (request.method !== 'GET') return;

  const url = new URL(request.url);

  if (url.pathname.startsWith('/admin/assets/') ||
      url.pathname.startsWith('/admin/css/') ||
      url.pathname.startsWith('/admin/js/') ||
      url.pathname.match(/\.(png|jpg|jpeg|svg|gif|ico|woff2?|ttf|eot)$/)) {
    event.respondWith(
      caches.match(request).then((cached) => {
        if (cached) return cached;
        return fetch(request).then((response) => {
          if (response.ok) {
            const clone = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
          }
          return response;
        }).catch(() => caches.match(OFFLINE_PAGE));
      })
    );
    return;
  }

  if (request.headers.get('Accept')?.includes('text/html')) {
    event.respondWith(
      fetch(request).catch(() => caches.match(OFFLINE_PAGE))
    );
    return;
  }
});
