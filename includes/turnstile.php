<?php
// =====================================================
// TURNSTILE (Cloudflare) - verificação server-side canônica
// =====================================================

if (!function_exists('turnstile_expected_hostnames')) {
    function turnstile_expected_hostnames() {
        $raw = getenv('TURNSTILE_HOSTNAMES');
        if ($raw === false || trim((string)$raw) === '') {
            $raw = '';
            if (function_exists('getConfig')) {
                $raw = (string)getConfig('turnstile_hostnames', '');
            }
        }
        $hosts = [];
        foreach (preg_split('/[\s,]+/', (string)$raw) as $h) {
            $h = strtolower(trim($h));
            $h = preg_replace('/:\d+$/', '', $h);
            if ($h !== '') $hosts[$h] = true;
        }

        if (empty($hosts) && function_exists('getBaseDomain')) {
            $base = strtolower(ltrim((string)getBaseDomain(), '.'));
            $base = preg_replace('/:\d+$/', '', $base);
            if ($base !== '') {
                $hosts[$base] = true;
            }
        }

        // localhost/127.0.0.1 só fora de produção explícita
        $appEnv = strtolower((string)(getenv('APP_ENV') ?: ''));
        $isProd = in_array($appEnv, ['prod', 'production'], true);
        if (!$isProd) {
            $hosts['localhost'] = true;
            $hosts['127.0.0.1'] = true;
        }

        return array_keys($hosts);
    }
}

if (!function_exists('turnstile_hostname_allowed')) {
    function turnstile_hostname_allowed($hostname, array $expected) {
        $hostname = strtolower(trim((string)$hostname));
        $hostname = preg_replace('/:\d+$/', '', $hostname);
        if ($hostname === '' || empty($expected)) return false;

        $expectedMap = [];
        foreach ($expected as $h) {
            $h = strtolower(trim((string)$h));
            if ($h !== '') $expectedMap[$h] = true;
        }
        if (isset($expectedMap[$hostname])) return true;

        // Permite subdomínios do domínio base configurado (multi-tenant)
        $base = function_exists('getBaseDomain') ? strtolower(ltrim((string)getBaseDomain(), '.')) : '';
        $base = preg_replace('/:\d+$/', '', $base);
        if ($base !== '' && isset($expectedMap[$base])) {
            if (substr($hostname, -strlen('.' . $base)) === '.' . $base) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('turnstile_remote_ip')) {
    function turnstile_remote_ip() {
        $candidates = [
            $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
            $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
            $_SERVER['REMOTE_ADDR'] ?? '',
        ];
        foreach ($candidates as $c) {
            $c = trim((string)$c);
            if ($c === '') continue;
            // XFF pode ter lista
            if (strpos($c, ',') !== false) {
                $c = trim(explode(',', $c)[0]);
            }
            if (filter_var($c, FILTER_VALIDATE_IP)) return $c;
        }
        return '';
    }
}

if (!function_exists('turnstile_verify')) {
    /**
     * Verifica token Turnstile no backend (siteverify).
     * @return array{ok:bool,skipped?:bool,error?:string,codes?:array}
     */
    function turnstile_verify($token, $expectedAction = '') {
        $token = trim((string)$token);
        $secret = getenv('TURNSTILE_SECRET_KEY');
        if ($secret === false || trim((string)$secret) === '') {
            $secret = getenv('TURNSTILE_SECRET');
        }
        if (($secret === false || trim((string)$secret) === '') && function_exists('getConfig')) {
            $secret = (string)getConfig('turnstile_secret_key', '');
        }
        $secret = trim((string)$secret);

        // Garante dependências (getConfig/getBaseDomain) quando chamado antes do bootstrap completo.
        if ($secret === '' && !function_exists('getConfig')) {
            $settings = __DIR__ . '/../config/settings.php';
            if (is_file($settings)) {
                require_once $settings;
            }
        }
        if (($secret === '' ) && function_exists('getConfig')) {
            $secret = (string)getConfig('turnstile_secret_key', '');
        }
        $secret = trim((string)$secret);

        if ($secret === '') {
            // Sem segredo configurado: mantém compatibilidade para não bloquear logins.
            // Quando o segredo for configurado (TURNSTILE_SECRET_KEY/turnstile_secret_key),
            // a validação server-side passa a ser obrigatória e fail-closed.
            error_log('Turnstile: secret não configurado (TURNSTILE_SECRET_KEY/turnstile_secret_key). Verificação ignorada.');
            return ['ok' => true, 'skipped' => true];
        }

        if ($token === '' || strlen($token) > 2048) {
            return ['ok' => false, 'error' => 'missing_or_invalid_token'];
        }

        $expectedHostnames = turnstile_expected_hostnames();
        if (empty($expectedHostnames)) {
            error_log('Turnstile: lista de hostnames esperados vazia; verificação rejeitada por segurança.');
            return ['ok' => false, 'error' => 'missing_expected_hostnames'];
        }

        $payload = [
            'secret' => $secret,
            'response' => $token,
        ];
        $remoteIp = turnstile_remote_ip();
        if ($remoteIp !== '') {
            $payload['remoteip'] = $remoteIp;
        }

        try {
            $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($payload),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            ]);
            $resp = curl_exec($ch);
            $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($resp === false || $http < 200 || $http >= 300) {
                error_log('Turnstile siteverify falhou: http=' . $http . ' err=' . $curlErr);
                return ['ok' => false, 'error' => 'siteverify_request_failed'];
            }
            $result = json_decode((string)$resp, true);
        } catch (Throwable $e) {
            error_log('Turnstile siteverify exceção: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'siteverify_exception'];
        }

        if (!is_array($result) || empty($result['success'])) {
            return ['ok' => false, 'error' => 'verification_failed', 'codes' => $result['error-codes'] ?? []];
        }

        $action = isset($result['action']) ? (string)$result['action'] : '';
        if ($expectedAction !== '' && $action !== $expectedAction) {
            error_log('Turnstile action mismatch: expected=' . $expectedAction . ' got=' . $action);
            return ['ok' => false, 'error' => 'action_mismatch'];
        }

        $hostname = isset($result['hostname']) ? (string)$result['hostname'] : '';
        if (!turnstile_hostname_allowed($hostname, $expectedHostnames)) {
            error_log('Turnstile hostname mismatch: got=' . $hostname);
            return ['ok' => false, 'error' => 'hostname_mismatch'];
        }

        return ['ok' => true];
    }
}
