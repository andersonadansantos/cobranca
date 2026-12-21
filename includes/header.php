<?php

if (session_status() === PHP_SESSION_NONE) {

    session_start();

}

if (!headers_sent()) {

    header('Content-Type: text/html; charset=UTF-8');

    header('X-Content-Type-Options: nosniff');

    header('X-Frame-Options: SAMEORIGIN');

    header('X-XSS-Protection: 1; mode=block');

    header('Referrer-Policy: strict-origin-when-cross-origin');

    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

}

require_once __DIR__ . '/../config/settings.php';

require_once __DIR__ . '/auth.php';

require_once __DIR__ . '/lang_painel.php';



$corPrimaria = getCorPrimaria();

$corSecundaria = getCorSecundaria();

$corFundo = getCorFundo();

$logo = getLogo();

$nomeSistema = getNomeSistema();

$pageTitle = isset($pageTitle) ? $pageTitle : $nomeSistema;

$painelIdioma = painelIdiomaAtual();

?>

<!DOCTYPE html>

<html lang="<?= $painelIdioma ?>" class="fintech-theme">

<head>

    <meta charset="UTF-8">

        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle) ?> - <?= htmlspecialchars($nomeSistema) ?></title>
    <meta name="robots" content="noindex, nofollow, noarchive, noimageindex">
    <meta name="geo.region" content="BR">
    <meta name="theme-color" content="#0057EC">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Central de Faturas">
    <link rel="icon" type="image/png" href="/cobranca/assets/img/favicon.png?v=20261020">
    <link rel="apple-touch-icon" href="/cobranca/app/icon.php?size=192">
    <?php if (strpos($_SERVER['PHP_SELF'] ?? '', '/admin/') !== false): ?>
    <link rel="manifest" href="/cobranca/admin/manifest.webmanifest">
    <?php endif; ?>

    <link href="/cobranca/assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">

    <link href="/cobranca/assets/vendor/bootstrap/css/bootstrap-icons.min.css" rel="stylesheet">

    <link href="/cobranca/assets/vendor/fontawesome/css/all.min.css" rel="stylesheet">

    <link href="/cobranca/assets/vendor/fonts/fonts.css" rel="stylesheet">

    <link href="/cobranca/assets/css/style.css?v=<?= filemtime((defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__)) . '/assets/css/style.css') ?>" rel="stylesheet">

    <!-- Identidade visual Fintech aplicada ao layout clássico -->

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="/cobranca/assets/css/template_fintech.css?v=<?= filemtime((defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__)) . '/assets/css/template_fintech.css') ?>" rel="stylesheet">

    <?php if (strpos($_SERVER['PHP_SELF'] ?? '', '/admin/') !== false): ?>
    <link href="/cobranca/assets/css/admin_mobile_app.css?v=<?= @filemtime((defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__)) . '/assets/css/admin_mobile_app.css') ?: '1' ?>" rel="stylesheet">
    <?php endif; ?>

    <script src="/cobranca/assets/vendor/chartjs/chart.umd.min.js"></script>

    <script>

    (function(){

        var t = localStorage.getItem('theme') || 'light';

        var d = t === 'dark' || (t === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);

        document.documentElement.setAttribute('data-bs-theme', d ? 'dark' : 'light');

    })();

    </script>

    <script>

    window.PAINEL_LANG = <?= json_encode([

        'CUR' => $painelIdioma,

        'CODES' => array_keys(painelIdiomas()),

        'LABELS' => painelIdiomas(),

        'FLAGS' => array_combine(array_keys(painelIdiomas()), array_map('painelBandeira', array_keys(painelIdiomas()))),

    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    </script>

    <style>

        :root {

            --cor-primaria: <?= $corPrimaria ?: '#0f7b5c' ?>;

            --cor-secundaria: <?= $corSecundaria ?: '#6c757d' ?>;

            --cor-fundo: <?= $corFundo ?: '#fbfbfc' ?>;

        }

    </style>

</head>

<body class="fintech-theme">

<?php if (($_SESSION['admin_origem'] ?? '') === 'demo'): ?>

    <div class="demo-banner">

        <i class="fas fa-flask me-2"></i>

        <strong>Você está na conta de demonstração.</strong>&nbsp;Envios de WhatsApp e e-mail estão bloqueados para não gerar cobranças reais.

        <a href="/planos.php" class="ms-2" style="color:#fff;text-decoration:underline;">Conheça os planos</a>

    </div>

<?php endif; ?>

