/**
 * Central de Faturas - PWA Admin (registro SW + prompt de instalação)
 * - Seguro: SW não cacheia HTML/PHP/dados autenticados.
 * - Mostra banner de instalação apenas quando suportado (Android/Chromium).
 */
(function () {
  'use strict';

  var DISMISS_KEY = 'cf_admin_pwa_dismissed';
  var INSTALLED_KEY = 'cf_admin_pwa_installed';

  function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  }

  function isMobileLike() {
    return window.matchMedia('(max-width: 991.98px)').matches || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '');
  }

  function registerSW() {
    if (!('serviceWorker' in navigator)) return;
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/cobranca/admin/sw.js', { scope: '/cobranca/admin/' })
        .then(function (reg) {
          // Atualização silenciosa
          if (reg && reg.update) { try { reg.update(); } catch (e) {} }
        })
        .catch(function () {});
    });
  }

  var deferredPrompt = null;

  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;
    // Só sugere no mobile/webview e quando não dispensado
    try {
      if (localStorage.getItem(DISMISS_KEY) === '1') return;
      if (localStorage.getItem(INSTALLED_KEY) === '1') return;
    } catch (err) {}
    if (!isMobileLike() || isStandalone()) return;
    setTimeout(showInstallBanner, 2500);
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    try { localStorage.setItem(INSTALLED_KEY, '1'); } catch (e) {}
    removeBanner();
  });

  function removeBanner() {
    var b = document.getElementById('adminPwaInstallBanner');
    if (b && b.parentNode) b.parentNode.removeChild(b);
  }

  function showInstallBanner() {
    if (deferredPrompt == null) return;
    if (isStandalone()) return;
    if (document.getElementById('adminPwaInstallBanner')) return;

    var banner = document.createElement('div');
    banner.id = 'adminPwaInstallBanner';
    banner.className = 'admin-pwa-banner';
    banner.innerHTML = ''
      + '<div class="ic"><i class="fas fa-mobile-screen-button"></i></div>'
      + '<div class="txt">'
      +   '<div class="t">Instalar Central de Faturas</div>'
      +   '<div class="s">Acesse o painel como aplicativo, com abertura rápida.</div>'
      + '</div>'
      + '<div class="act">'
      +   '<button type="button" class="btn-x" aria-label="Fechar" id="adminPwaClose">×</button>'
      +   '<button type="button" class="btn-install" id="adminPwaInstall">Instalar</button>'
      + '</div>';

    document.body.appendChild(banner);

    banner.querySelector('#adminPwaClose').addEventListener('click', function () {
      try { localStorage.setItem(DISMISS_KEY, '1'); } catch (e) {}
      removeBanner();
    });

    banner.querySelector('#adminPwaInstall').addEventListener('click', function () {
      if (!deferredPrompt) return;
      var btn = banner.querySelector('#adminPwaInstall');
      btn.disabled = true;
      btn.textContent = '...';
      deferredPrompt.prompt();
      deferredPrompt.userChoice.then(function (choice) {
        if (choice && choice.outcome === 'accepted') {
          try { localStorage.setItem(INSTALLED_KEY, '1'); } catch (e) {}
        } else {
          try { localStorage.setItem(DISMISS_KEY, '1'); } catch (e) {}
        }
        deferredPrompt = null;
        removeBanner();
      }).catch(function () {
        deferredPrompt = null;
        removeBanner();
      });
    });
  }

  registerSW();
})();
