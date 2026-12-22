<?php
/**
 * Tela de login mobile/WebView (unificada) - USUÁRIO / ADMINISTRADOR.
 * Arquivo isolado para testes locais. Não substitui logins desktop existentes.
 */
require_once __DIR__ . '/../includes/auth.php';
if (!function_exists('csrf_field')) { require_once __DIR__ . '/../includes/csrf.php'; }
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../config/version.php';


// Redirecionamentos apenas se já autenticado no respectivo perfil.
if (isLoggedInUser() && !isLoggedInAdmin()) {
    header('Location: dashboard.php');
    exit;
}
if (isLoggedInAdmin() && !isLoggedInUser()) {
    header('Location: /cobranca/admin/index.php');
    exit;
}

$erroUsuario = '';
$erroAdmin = '';
$abaAtiva = $_POST['tipo'] ?? ($_GET['aba'] ?? 'usuario');
if (!in_array($abaAtiva, ['usuario', 'admin'], true)) { $abaAtiva = 'usuario'; }

$nomeSistema = function_exists('getNomeSistema') ? getNomeSistema() : 'Central de Faturas';
// Logo fixa desta tela mobile/WebView (arquivo anexado), isolada das telas desktop.
$logo = '/cobranca/assets/img/logo_mono_mobile_login.png';
$turnstileSiteKey = '0x4AAAAAAExttofBsCkR1InN';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $tipo = $_POST['tipo'] ?? '';

    if ($tipo === 'usuario') {
        $abaAtiva = 'usuario';
        $rateLimit = checkLoginRateLimit('user', 'all');
        if (!empty($rateLimit['blocked'])) {
            $erroUsuario = 'Muitas tentativas. Tente novamente em ' . (int)$rateLimit['minutes'] . ' minuto(s).';
        } else {
            $turnstile = trim($_POST['cf-turnstile-response'] ?? '');
            if (!function_exists('turnstile_verify')) { require_once __DIR__ . '/../includes/turnstile.php'; }
            $tv = turnstile_verify($turnstile, 'mobile_user_login');
            if (empty($tv['ok'])) {
                $erroUsuario = (($tv['error'] ?? '') === 'missing_or_invalid_token')
                    ? 'Confirme a verificação de segurança para continuar.'
                    : 'Falha na verificação de segurança. Tente novamente.';
            } else {
                $cpfCnpj = trim((string)($_POST['cpf_cnpj'] ?? ''));
                $senha = trim((string)($_POST['senha'] ?? ''));
                if ($cpfCnpj === '' || $senha === '') {
                    $erroUsuario = 'Informe seu CPF/CNPJ e senha.';
                } elseif (loginUser($cpfCnpj, $senha)) {
                    $_SESSION['auth_context'] = 'app';
                    $_SESSION['app_login_page'] = 'acesso.php';
                    header('Location: dashboard.php');
                    exit;
                } else {
                    recordLoginAttempt('user', 'all');
                    $erroUsuario = 'CPF/CNPJ ou senha inválidos.';
                }
            }
        }
    } elseif ($tipo === 'admin') {
        $abaAtiva = 'admin';
        $rateLimit = checkLoginRateLimit('admin', 'all');
        if (!empty($rateLimit['blocked'])) {
            $erroAdmin = 'Muitas tentativas. Tente novamente em ' . (int)$rateLimit['minutes'] . ' minuto(s).';
        } else {
            $turnstile = trim($_POST['cf-turnstile-response'] ?? '');
            if (!function_exists('turnstile_verify')) { require_once __DIR__ . '/../includes/turnstile.php'; }
            $tv = turnstile_verify($turnstile, 'mobile_admin_login');
            if (empty($tv['ok'])) {
                $erroAdmin = (($tv['error'] ?? '') === 'missing_or_invalid_token')
                    ? 'Confirme a verificação de segurança para continuar.'
                    : 'Falha na verificação de segurança. Tente novamente.';
            } else {
                $usuario = trim((string)($_POST['usuario'] ?? ''));
                $senha = trim((string)($_POST['senha'] ?? ''));
                if ($usuario === '' || $senha === '') {
                    $erroAdmin = 'Informe seu usuário e senha.';
                } elseif (loginAdmin($usuario, $senha)) {
                    $_SESSION['admin_template'] = 'classico';
                    $_SESSION['auth_context'] = 'app';
                    $_SESSION['app_login_page'] = 'acesso.php';
                    header('Location: /cobranca/admin/index.php');
                    exit;
                } else {
                    recordLoginAttempt('admin', 'all');
                    $erroAdmin = 'Usuário ou senha inválidos.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="theme-color" content="#0057EC">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Central de Faturas">
    <title>Acesso - <?= htmlspecialchars($nomeSistema) ?></title>
    <link rel="icon" type="image/png" href="/cobranca/assets/img/favicon.png?v=20261222">
    <link rel="apple-touch-icon" href="/cobranca/app/icon.php?size=192">
    <link rel="manifest" href="/cobranca/app/manifest-acesso.webmanifest">
    <link href="/cobranca/assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="/cobranca/assets/vendor/fonts/fonts.css" rel="stylesheet">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <style>
        :root {
            --bg1: #0057EC;
            --bg2: #2B7BFF;
            --bg3: #00389A;
            --surface: #FFFFFF;
            --surface-alt: #F7F8FC;
            --text: #1F2937;
            --muted: #6B7280;
            --border: #E5E7EB;
            --primary: #0057EC;
            --primary-dark: #0047C4;
            --danger-bg: #FEF2F2;
            --danger: #DC2626;
            --danger-border: #FECACA;
            --shadow: 0 20px 60px rgba(17, 24, 39, 0.18);
            --radius: 22px;
            --safe-top: env(safe-area-inset-top, 0px);
            --safe-bottom: env(safe-area-inset-bottom, 0px);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
        html, body { min-height: 100%; }
        body {
            font-family: 'Roboto', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--text);
            background: var(--bg1);
            min-height: 100dvh;
            overflow-x: hidden;
        }
        .app-shell {
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            padding: calc(18px + var(--safe-top)) 18px calc(18px + var(--safe-bottom));
            max-width: 480px;
            margin: 0 auto;
            width: 100%;
        }
        .brand-area {
            color: #fff;
            padding: 18px 6px 18px;
            text-align: center;
        }
        .brand-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
            width: 100%;
            max-width: 200px;
        }
        .brand-logo img {
            display: block;
            width: 100%;
            max-width: 200px;
            height: auto;
            object-fit: contain;
        }
        .brand-logo i { font-size: 30px; color: #fff; }
        .brand-area h1 { font-size: 24px; font-weight: 700; letter-spacing: -0.3px; margin-bottom: 6px; color: #fff; }
        .brand-area p { font-size: 14px; color: rgba(255,255,255,0.9); line-height: 1.45; }
        .login-card {
            background: var(--surface);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 18px 18px 20px;
            width: 100%;
            margin-top: auto;
            margin-bottom: auto;
        }
        .card-head { margin-bottom: 16px; }
        .card-head h2 { font-size: 20px; font-weight: 700; color: #111827; margin-bottom: 4px; }
        .card-head p { font-size: 13px; color: var(--muted); line-height: 1.45; }
        .tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            background: #F1F3F9;
            padding: 5px;
            border-radius: 14px;
            margin-bottom: 18px;
        }
        .tab-btn {
            border: none; background: transparent; color: #6B7280;
            padding: 12px 10px;
            border-radius: 10px;
            font-size: 14px; font-weight: 700;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: all .2s ease;
            min-height: 44px;
        }
        .tab-btn.active {
            background: #fff;
            color: var(--primary);
            box-shadow: 0 2px 8px rgba(17,24,39,0.08);
        }
        .tab-btn i { font-size: 13px; }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }
        .alert {
            background: var(--danger-bg);
            color: var(--danger);
            border: 1px solid var(--danger-border);
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 13px;
            line-height: 1.45;
            margin-bottom: 14px;
            display: flex; gap: 10px; align-items: flex-start;
        }
        .alert i { margin-top: 2px; }
        .field { margin-bottom: 14px; }
        .field label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 7px;
        }
        .input-wrap { position: relative; }
        .input-wrap > i.leading {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            color: #9CA3AF; font-size: 15px; width: 18px; text-align: center;
            pointer-events: none;
        }
        .input-wrap input {
            width: 100%;
            min-height: 50px;
            border: 1px solid var(--border);
            background: #FBFCFE;
            border-radius: 14px;
            padding: 12px 44px 12px 44px;
            font-size: 16px; /* evita zoom iOS */
            color: var(--text);
            outline: none;
            transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
            -webkit-appearance: none;
        }
        .input-wrap input::placeholder { color: #9CA3AF; }
        .input-wrap input:focus {
            border-color: #93B8FF;
            box-shadow: 0 0 0 4px rgba(0,87,236,0.12);
            background: #fff;
        }
        .toggle-pass {
            position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
            width: 38px; height: 38px;
            border: none; background: transparent; color: #6B7280;
            border-radius: 10px; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .toggle-pass:active { background: #F3F4F6; }
        .turnstile-wrap {
            margin: 14px 0 16px;
            min-height: 65px;
            display: flex;
            justify-content: center;
            overflow: hidden;
        }
        .turnstile-wrap .cf-turnstile { max-width: 100%; }
        .btn-primary {
            width: 100%;
            min-height: 52px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--primary) 0%, #2B7BFF 100%);
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 10px;
            box-shadow: 0 10px 24px rgba(0,87,236,0.28);
            transition: transform .08s ease, filter .2s ease;
        }
        .btn-primary:active { transform: translateY(1px); }
        .btn-primary:disabled { opacity: .7; cursor: not-allowed; }
        .form-links { margin-top: 16px; text-align: center; }
        .form-links a {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex; align-items: center; gap: 8px;
            padding: 8px;
        }
        .trust-row {
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid #EEF0F4;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            color: rgba(255,255,255,0.9); font-size: 12px;
        }
        .trust-row i { color: #fff; }
        .footer-note {
            text-align: center;
            color: rgba(255,255,255,0.8);
            font-size: 11px;
            line-height: 1.5;
            padding: 18px 8px 4px;
        }
        .local-badge {
            display: inline-flex; align-items: center; gap: 6px;
            margin-top: 10px;
            padding: 6px 10px;
            background: #FFF7ED;
            color: #C2410C;
            border: 1px solid #FED7AA;
            border-radius: 999px;
            font-size: 11px; font-weight: 700;
        }
        @media (max-width: 380px) {
            .app-shell { padding-left: 14px; padding-right: 14px; }
            .login-card { padding: 16px 14px 18px; }
            .brand-area h1 { font-size: 22px; }
            .tab-btn { font-size: 13px; gap: 6px; padding: 11px 6px; }
        }
        @media (min-height: 860px) {
            .app-shell { justify-content: center; }
            .login-card { margin-top: 0; margin-bottom: 0; }
        }
    </style>
</head>
<body>
    <div class="app-shell">
        <div class="brand-area">
            <div class="brand-logo">
                <?php if (!empty($logo)): ?>
                    <img src="<?= htmlspecialchars($logo) ?>" alt="<?= htmlspecialchars($nomeSistema) ?>">
                <?php else: ?>
                    <i class="fas fa-file-invoice-dollar"></i>
                <?php endif; ?>
            </div>
            <h1><?= htmlspecialchars($nomeSistema) ?></h1>
            <p>Acesse sua conta com segurança para consultar ou gerenciar faturas.</p>
        </div>

        <main class="login-card" role="main">
            <div class="card-head">
                <h2>Bem-vindo(a)</h2>
                <p>Escolha o tipo de acesso para continuar.</p>
            </div>

            <div class="tabs" role="tablist" aria-label="Tipo de acesso">
                <button type="button" class="tab-btn <?= $abaAtiva === 'usuario' ? 'active' : '' ?>" role="tab" aria-selected="<?= $abaAtiva === 'usuario' ? 'true' : 'false' ?>" aria-controls="painel-usuario" id="tab-usuario" data-tab="usuario">
                    <i class="fas fa-user"></i> Usuário
                </button>
                <button type="button" class="tab-btn <?= $abaAtiva === 'admin' ? 'active' : '' ?>" role="tab" aria-selected="<?= $abaAtiva === 'admin' ? 'true' : 'false' ?>" aria-controls="painel-admin" id="tab-admin" data-tab="admin">
                    <i class="fas fa-shield-halved"></i> Administrador
                </button>
            </div>

            <section class="tab-panel <?= $abaAtiva === 'usuario' ? 'active' : '' ?>" id="painel-usuario" role="tabpanel" aria-labelledby="tab-usuario" <?= $abaAtiva !== 'usuario' ? 'hidden' : '' ?>>
                <?php if ($erroUsuario): ?>
                    <div class="alert" role="alert"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($erroUsuario) ?></span></div>
                <?php endif; ?>
                <form method="POST" action="" autocomplete="on" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="tipo" value="usuario">

                    <div class="field">
                        <label for="user_cpf_cnpj">CPF ou CNPJ</label>
                        <div class="input-wrap">
                            <i class="fas fa-id-card leading"></i>
                            <input type="text" id="user_cpf_cnpj" name="cpf_cnpj" placeholder="Digite seu CPF ou CNPJ" inputmode="numeric" autocomplete="username" required value="<?= htmlspecialchars((string)($_POST['cpf_cnpj'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="field">
                        <label for="user_senha">Senha</label>
                        <div class="input-wrap">
                            <i class="fas fa-lock leading"></i>
                            <input type="password" id="user_senha" name="senha" placeholder="Digite sua senha" autocomplete="current-password" required>
                            <button type="button" class="toggle-pass" data-target="user_senha" aria-label="Mostrar senha" aria-pressed="false">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="turnstile-wrap">
                        <div class="cf-turnstile" data-sitekey="<?= htmlspecialchars($turnstileSiteKey) ?>" data-action="mobile_user_login" data-theme="light"></div>
                    </div>

                    <button type="submit" class="btn-primary" id="btn-user">
                        <i class="fas fa-arrow-right-to-bracket"></i> Entrar
                    </button>

                    <div class="form-links">
                        <a href="recuperar_senha.php"><i class="fas fa-key"></i> Esqueci minha senha</a>
                    </div>
                </form>
            </section>

            <section class="tab-panel <?= $abaAtiva === 'admin' ? 'active' : '' ?>" id="painel-admin" role="tabpanel" aria-labelledby="tab-admin" <?= $abaAtiva !== 'admin' ? 'hidden' : '' ?>>
                <?php if ($erroAdmin): ?>
                    <div class="alert" role="alert"><i class="fas fa-circle-exclamation"></i><span><?= htmlspecialchars($erroAdmin) ?></span></div>
                <?php endif; ?>
                <form method="POST" action="" autocomplete="on" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="tipo" value="admin">

                    <div class="field">
                        <label for="admin_usuario">Usuário ou e-mail</label>
                        <div class="input-wrap">
                            <i class="fas fa-user-shield leading"></i>
                            <input type="text" id="admin_usuario" name="usuario" placeholder="Digite seu usuário administrativo" autocomplete="username" required value="<?= htmlspecialchars((string)($_POST['usuario'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="field">
                        <label for="admin_senha">Senha</label>
                        <div class="input-wrap">
                            <i class="fas fa-lock leading"></i>
                            <input type="password" id="admin_senha" name="senha" placeholder="Digite sua senha" autocomplete="current-password" required>
                            <button type="button" class="toggle-pass" data-target="admin_senha" aria-label="Mostrar senha" aria-pressed="false">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="turnstile-wrap">
                        <div class="cf-turnstile" data-sitekey="<?= htmlspecialchars($turnstileSiteKey) ?>" data-action="mobile_admin_login" data-theme="light"></div>
                    </div>

                    <button type="submit" class="btn-primary" id="btn-admin">
                        <i class="fas fa-shield-halved"></i> Acessar painel administrativo
                    </button>

                    <div class="form-links">
                        <a href="/cobranca/admin/recuperar_senha.php"><i class="fas fa-key"></i> Esqueci minha senha</a>
                    </div>
                </form>
            </section>

            <div class="trust-row">
                <i class="fas fa-lock"></i>
                <span>Ambiente seguro com verificação anti-robô</span>
            </div>
        </main>

        <div class="footer-note">
            <div>Todos os Direitos Reservados - WD Soluções Digitais LTDA - 2010 - 2026</div>
            <div style="margin-top:4px;">Versão <?= htmlspecialchars(function_exists('sistemaVersao') ? sistemaVersao() : '') ?></div>
        </div>
    </div>

    <script>
    (function () {
        var tabs = Array.prototype.slice.call(document.querySelectorAll('.tab-btn[data-tab]'));
        var panels = {
            usuario: document.getElementById('painel-usuario'),
            admin: document.getElementById('painel-admin')
        };

        function activateTab(name, focusTab) {
            tabs.forEach(function (btn) {
                var active = btn.getAttribute('data-tab') === name;
                btn.classList.toggle('active', active);
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
                btn.setAttribute('tabindex', active ? '0' : '-1');
                if (active && focusTab) btn.focus();
            });
            Object.keys(panels).forEach(function (key) {
                var panel = panels[key];
                var active = key === name;
                panel.classList.toggle('active', active);
                panel.hidden = !active;
            });
            try {
                var url = new URL(window.location.href);
                url.searchParams.set('aba', name);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {}
        }

        tabs.forEach(function (btn) {
            btn.addEventListener('click', function () { activateTab(btn.getAttribute('data-tab'), false); });
            btn.addEventListener('keydown', function (e) {
                if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
                e.preventDefault();
                var idx = tabs.indexOf(btn);
                var next = e.key === 'ArrowRight' ? tabs[(idx + 1) % tabs.length] : tabs[(idx - 1 + tabs.length) % tabs.length];
                activateTab(next.getAttribute('data-tab'), true);
            });
        });

        document.querySelectorAll('.toggle-pass').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-target'));
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha');
                btn.innerHTML = show ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
            });
        });

        // Evita duplo envio (WebView/touch)
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                var submit = form.querySelector('button[type="submit"]');
                if (!submit || submit.disabled) return;
                submit.disabled = true;
                submit.dataset.original = submit.innerHTML;
                submit.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Entrando...';
                setTimeout(function () {
                    submit.disabled = false;
                    submit.innerHTML = submit.dataset.original || 'Entrar';
                }, 4000);
            });
        });

        function scaleTurnstile() {
            var wraps = document.querySelectorAll('.turnstile-wrap');
            wraps.forEach(function (wrap) {
                var widget = wrap.querySelector('.cf-turnstile');
                if (!widget) return;
                widget.style.transform = '';
                widget.style.transformOrigin = 'top center';
                var w = widget.offsetWidth;
                var available = wrap.clientWidth;
                if (w > 0 && available > 0 && w > available) {
                    var scale = Math.max(0.78, available / w);
                    widget.style.transform = 'scale(' + scale + ')';
                    wrap.style.height = Math.ceil(65 * scale) + 'px';
                } else {
                    wrap.style.height = '';
                }
            });
        }
        window.addEventListener('load', function () {
            scaleTurnstile();
            setTimeout(scaleTurnstile, 600);
            setTimeout(scaleTurnstile, 1500);
        });
        window.addEventListener('resize', scaleTurnstile);

        activateTab(<?= json_encode($abaAtiva) ?>, false);

        // PWA (instalação + SW) - apenas recursos estáticos, sem cache de dados/sessão
        (function () {
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/cobranca/app/service-worker.js', { scope: '/cobranca/app/' }).catch(function () {});
                });
            }
            var deferred = null;
            var dismissedKey = 'cf_acesso_pwa_dismissed_v2';
            var isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
            var isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent || '');

            function dismissed() { try { return localStorage.getItem(dismissedKey) === '1'; } catch (e) { return false; } }
            function markDismissed() { try { localStorage.setItem(dismissedKey, '1'); } catch (e) {} }

            function showInstall() {
                if (isStandalone || dismissed() || document.getElementById('pwaInstallBtn')) return;
                var btn = document.createElement('button');
                btn.id = 'pwaInstallBtn';
                btn.type = 'button';
                btn.innerHTML = '<i class="fas fa-download" style="margin-right:8px"></i>Instalar aplicativo';
                btn.style.cssText = 'position:fixed;left:16px;right:16px;bottom:calc(16px + env(safe-area-inset-bottom,0px));z-index:9999;background:#0057EC;color:#fff;border:0;border-radius:14px;padding:14px 16px;font-size:15px;font-weight:700;box-shadow:0 10px 24px rgba(0,87,236,.28);display:flex;align-items:center;justify-content:center;gap:6px;min-height:52px;';
                btn.addEventListener('click', function () {
                    if (deferred) {
                        deferred.prompt();
                        deferred.userChoice.finally(function () { deferred = null; btn.remove(); });
                        return;
                    }
                    // Fallback manual (iOS/Safari/WebView sem beforeinstallprompt)
                    var msg = isIOS
                        ? 'Para instalar: toque em Compartilhar e depois em "Adicionar à Tela de Início".'
                        : 'Para instalar: abra o menu do navegador (⋮) e toque em "Instalar app" ou "Adicionar à tela inicial".';
                    alert(msg);
                });
                var close = document.createElement('button');
                close.type = 'button';
                close.setAttribute('aria-label', 'Fechar');
                close.innerHTML = '&times;';
                close.style.cssText = 'position:absolute;top:-10px;right:-6px;width:28px;height:28px;border-radius:50%;border:0;background:#1f2937;color:#fff;font-size:18px;line-height:28px;cursor:pointer;';
                close.addEventListener('click', function (ev) { ev.stopPropagation(); markDismissed(); btn.remove(); });
                btn.appendChild(close);
                document.body.appendChild(btn);
            }

            window.addEventListener('beforeinstallprompt', function (e) {
                e.preventDefault();
                deferred = e;
                showInstall();
            });

            window.addEventListener('appinstalled', function () {
                deferred = null;
                markDismissed();
                var b = document.getElementById('pwaInstallBtn');
                if (b) b.remove();
            });

            // Mostra o botão também quando o navegador não dispara beforeinstallprompt (ex.: iOS),
            // para orientar a instalação manual.
            window.addEventListener('load', function () {
                setTimeout(function () {
                    if (!deferred && !isStandalone && !dismissed()) showInstall();
                }, 1800);
            });
        })();
    })();
    </script>
</body>
</html>
