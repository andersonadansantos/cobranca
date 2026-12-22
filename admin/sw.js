/* Central de Faturas - Service Worker (PWA)
 * Segurança: NÃO faz cache de páginas/HTML/PHP/dados autenticados.
 * Cacheia apenas assets estáticos públicos e seguros.
 */
const STATIC_CACHE = 'cf-static-v3';
const STATIC_ASSETS = [
  '/cobranca/assets/img/favicon.png',
  '/cobranca/assets/img/logo_mono_mobile_login.png',
  '/cobranca/assets/vendor/bootstrap/css/bootstrap.min.css',
  '/cobranca/assets/vendor/bootstrap/css/bootstrap-icons.min.css',
  '/cobranca/assets/vendor/bootstrap/js/bootstrap.bundle.min.js',
  '/cobranca/assets/vendor/fontawesome/css/all.min.css',
  '/cobranca/assets/vendor/fonts/fonts.css',
  '/cobranca/assets/css/style.css',
  '/cobranca/assets/css/template_fintech.css',
  '/cobranca/assets/css/admin_mobile_app.css',
  '/cobranca/assets/js/main.js',
  '/cobranca/assets/js/sidebar.js',
  '/cobranca/assets/js/admin_mobile_app.js',
  '/cobranca/assets/js/pwa-admin.js'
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

  // NUNCA cachear navegação/páginas PHP/dados (admin, usuário, APIs).
  if (isNavigation) {
    event.respondWith(
      fetch(req).catch(() => caches.match('/cobranca/admin/offline.html'))
    );
    return;
  }

  // Apenas assets estáticos: cache-first com atualização em segundo plano.
  if (isStaticAsset(url)) {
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
