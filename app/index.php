<?php
require_once __DIR__ . '/../includes/auth.php';
if (!function_exists('csrf_field')) { require_once __DIR__ . '/../includes/csrf.php'; }
require_once __DIR__ . '/../config/version.php';

if (isLoggedInUser()) {
    header('Location: dashboard.php');
    exit;
}

$erro = '';

$rateLimit = checkLoginRateLimit('user', 'all');
if ($rateLimit['blocked']) {
    $erro = 'Muitas tentativas. Tente novamente em ' . $rateLimit['minutes'] . ' minuto(s).';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($erro)) {
    $turnstile = trim($_POST['cf-turnstile-response'] ?? '');
    if (!function_exists('turnstile_verify')) { require_once __DIR__ . '/../includes/turnstile.php'; }
    $turnstileResult = turnstile_verify($turnstile, 'app_login');
    if (empty($turnstileResult['ok'])) {
        $erro = ($turnstileResult['error'] ?? '') === 'missing_or_invalid_token'
            ? 'Confirme que você não é um robô.'
            : 'Falha na verificação. Tente novamente.';
    }

    if (empty($erro)) {
        $cpfCnpj = trim($_POST['cpf_cnpj'] ?? '');
        $senha = trim($_POST['senha'] ?? '');
        
        if (empty($cpfCnpj) || empty($senha)) {
            $erro = 'Informe seu CPF/CNPJ e senha.';
        } elseif (loginUser($cpfCnpj, $senha)) {
            $_SESSION['auth_context'] = 'app';
            $_SESSION['app_login_page'] = 'index.php';
            header('Location: dashboard.php');
            exit;
        } else {
            recordLoginAttempt('user', 'all');
            $erro = 'CPF/CNPJ ou senha inválidos.';
        }
    }
}

require_once __DIR__ . '/../config/settings.php';
$logo = getLogoClienteLoginMobile();
$nomeSistema = getNomeSistema();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="geo.region" content="BR">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Central de Faturas">
    <meta name="theme-color" content="#0057EC">
    <title><?= htmlspecialchars($nomeSistema) ?></title>
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/png" sizes="192x192" href="icon.php?size=192">
    <link rel="apple-touch-icon" href="icon.php?size=192">
    <link href="/cobranca/assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="/cobranca/assets/vendor/fonts/fonts.css" rel="stylesheet">
    <link href="css/app.css" rel="stylesheet">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <script src="pwa.js"></script>
</head>
<body>
    <div class="app-login">
        <div class="app-login-card app-animate">
            <?php if ($logo): ?>
                <img src="<?= htmlspecialchars($logo) ?>" alt="Logo" class="app-logo">
            <?php else: ?>
                <div style="width:200px;height:200px;border-radius:20px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
                    <i class="fas fa-file-invoice-dollar" style="font-size:3rem;color:var(--app-primary)"></i>
                </div>
            <?php endif; ?>
            <h1><?= htmlspecialchars($nomeSistema) ?></h1>
            <p class="subtitle">Área do Cliente</p>

            <?php if ($erro): ?>
                <div class="app-alert app-alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?= $erro ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>CPF ou CNPJ</label>
                    <div class="app-input-icon">
                        <i class="fas fa-id-card"></i>
                        <input type="text" name="cpf_cnpj" class="app-input" placeholder="Digite seu CPF ou CNPJ" required inputmode="numeric" autofocus>
                    </div>
                </div>
                <div class="form-group">
                    <label>Senha</label>
                    <div class="app-input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="senha" class="app-input" placeholder="Digite sua senha" required minlength="6">
                    </div>
                </div>
                <div style="margin-bottom:16px; display:flex; justify-content:center;">
                    <div class="cf-turnstile" data-sitekey="0x4AAAAAAExttofBsCkR1InN" data-action="app_login" data-theme="light"></div>
                </div>
                <button type="submit" class="app-btn app-btn-primary" style="margin-bottom:6px;">
                    <i class="fas fa-arrow-right-to-bracket"></i> Entrar
                </button>
                <div class="text-center" style="margin-bottom:6px;">
                    <a href="recuperar_senha.php" style="color:#94a3b8;text-decoration:none;font-size:0.85rem;">
                        <i class="fas fa-key"></i> Esqueceu sua senha?
                    </a>
                </div>
                <div class="text-center"><small style="color:#94a3b8; font-size:0.65rem;">Todos os Direitos Reservados - WD Soluções Digitais LTDA - 2010 - 2026</small><span style="float:right;font-size:0.65rem;color:#64748b;">Versão: <?= htmlspecialchars(sistemaVersao()) ?></span></div>
            </form>
        </div>
    </div>
    <script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/cobranca/app/service-worker.js', { scope: '/cobranca/app/' }).catch(function(){});
        });
    }
    (function(){
        var deferred=null; var key='cf_app_pwa_dismissed';
        window.addEventListener('beforeinstallprompt', function(e){
            e.preventDefault(); deferred=e;
            try{ if(localStorage.getItem(key)==='1') return; }catch(err){}
            if (window.matchMedia('(display-mode: standalone)').matches) return;
            if (document.getElementById('pwaInstallApp')) return;
            var btn=document.createElement('button');
            btn.id='pwaInstallApp'; btn.type='button';
            btn.innerHTML='<i class="fas fa-download" style="margin-right:8px"></i>Instalar aplicativo';
            btn.style.cssText='position:fixed;left:16px;right:16px;bottom:calc(16px + env(safe-area-inset-bottom,0px));z-index:9999;background:#0057EC;color:#fff;border:0;border-radius:14px;padding:14px 16px;font-size:15px;font-weight:700;box-shadow:0 10px 24px rgba(0,87,236,.28);display:flex;align-items:center;justify-content:center;';
            btn.onclick=function(){ if(!deferred) return; deferred.prompt(); deferred.userChoice.finally(function(){ deferred=null; btn.remove(); }); };
            document.body.appendChild(btn);
        });
        window.addEventListener('appinstalled', function(){ var b=document.getElementById('pwaInstallApp'); if(b) b.remove(); });
    })();
    </script>
</body>
</html>