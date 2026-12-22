/* Central de Faturas - Service Worker (PWA Cliente)
 * Segurança: NÃO faz cache de páginas/HTML/PHP/dados autenticados.
 * Cacheia apenas assets estáticos públicos e seguros.
 */
const STATIC_CACHE = 'cf-app-static-v3';
const STATIC_ASSETS = [
  '/cobranca/app/css/app.css',
  '/cobranca/app/manifest.json',
  '/cobranca/app/manifest-acesso.webmanifest',
  '/cobranca/app/icon.php?size=192',
  '/cobranca/app/icon.php?size=512',
  '/cobranca/assets/img/favicon.png',
  '/cobranca/assets/img/logo_mono_mobile_login.png',
  '/cobranca/assets/vendor/fontawesome/css/all.min.css',
  '/cobranca/assets/vendor/fonts/fonts.css'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC_CACHE).then((cache) => cache.addAll(STATIC_ASSETS.map((u) => new Request(u, { cache: 'reload' }))).catch(() => {}))
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== STATIC_CACHE).map((k) => caches.delete(k))))
  );
  self.clients.claim();
});

function isStaticAsset(url) {
  if (url.origin !== self.location.origin) return false;
  return /\.(?:css|js|png|jpg|jpeg|gif|svg|webp|ico|woff2?|ttf|eot|map)(?:\?|$)/i.test(url.pathname);
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  const accept = req.headers.get('accept') || '';
  const isNavigation = req.mode === 'navigate' || accept.includes('text/html') || url.pathname.endsWith('.php');

  // NUNCA cachear navegação/páginas PHP/dados (sessão, faturas, admin, APIs).
  if (isNavigation) {
    event.respondWith(fetch(req).catch(() => caches.match('/cobranca/admin/offline.html')));
    return;
  }

  if (isStaticAsset(url) || url.pathname.startsWith('/cobranca/app/icon.php')) {
    event.respondWith(
      caches.match(req).then((cached) => {
        const network = fetch(req).then((res) => {
          if (res && res.status === 200 && res.type === 'basic') {
            const clone = res.clone();
            caches.open(STATIC_CACHE).then((c) => c.put(req, clone));
          }
          return res;
        }).catch(() => cached);
        return cached || network;
      })
    );
  }
});
