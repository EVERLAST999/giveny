const cacheName = 'hms-nexus-v1';
const assets = [
  './',
  'index.php',
  'assets/style.css',
  'assets/images/default_user.png'
];

self.addEventListener('install', e => {
  e.waitUntil(
    caches.open(cacheName).then(cache => {
      cache.addAll(assets);
    })
  );
});

self.addEventListener('fetch', e => {
  e.respondWith(
    caches.match(e.request).then(res => {
      return res || fetch(e.request);
    })
  );
});