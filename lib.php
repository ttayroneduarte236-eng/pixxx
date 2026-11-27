<?php
require_once __DIR__ . '/config.php';
date_default_timezone_set('America/Sao_Paulo');

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function db(): PDO {
    static $p = null;
    if ($p) return $p;
    $dir = dirname(DB_FILE);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $p = new PDO('sqlite:' . DB_FILE);
    $p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $p->exec('CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT)');
    $p->exec('CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, descr TEXT, preco REAL, link TEXT, ativo INTEGER DEFAULT 1)');
    $p->exec('CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, ts INTEGER, product_id INTEGER, nome TEXT, valor REAL, status TEXT, gateway TEXT, ref TEXT, cliente TEXT, whatsapp TEXT)');
    if ((int)$p->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {
        $seed = [
            ['Revisão completa', 'Checagem geral de motor, freios, suspensão, elétrica e transmissão.', 180],
            ['Troca de óleo e filtro', 'Óleo do motor, filtro e verificação dos fluidos.', 90],
            ['Revisão de freios', 'Pastilhas, lonas, disco e fluido de freio.', 120],
            ['Kit relação (mão de obra)', 'Troca de corrente, coroa e pinhão com regulagem.', 100],
            ['Troca de pneu', 'Montagem, balanceamento e calibragem.', 60],
            ['Diagnóstico eletrônico', 'Leitura de falhas e teste do sistema elétrico.', 80],
        ];
        $st = $p->prepare('INSERT INTO products (nome,descr,preco,link,ativo) VALUES (?,?,?,?,1)');
        foreach ($seed as $s) $st->execute([$s[0], $s[1], $s[2], '']);
    }
    return $p;
}

function setting(string $k, string $d = ''): string {
    $s = db()->prepare('SELECT v FROM settings WHERE k=?');
    $s->execute([$k]);
    $v = $s->fetchColumn();
    return $v === false ? $d : (string)$v;
}
function set_setting(string $k, string $v): void {
    db()->prepare('INSERT INTO settings (k,v) VALUES (?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v')->execute([$k, $v]);
}

function session_start_secure(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}

function site_url(): string {
    $u = trim(setting('site_url'));
    if ($u !== '') return rtrim($u, '/');
    $https = !empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;
}

function brl($n): string { return 'R$ ' . number_format((float)$n, 2, ',', '.'); }

function parse_preco($s): float {
    $s = trim((string)$s);
    if (strpos($s, ',') !== false) { $s = str_replace('.', '', $s); $s = str_replace(',', '.', $s); }
    return round(max(0, (float)$s), 2);
}

function http_json(string $method, string $url, array $headers = [], $body = null): array {
    $ch = curl_init($url);
    $headers[] = 'Content-Type: application/json';
    $headers[] = 'User-Agent: DuarteMotosLoja/1.0';
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, json_decode((string)$res, true) ?: []];
}

function asaas_base(): string { return setting('asaas_env') === 'sandbox' ? 'https://api-sandbox.asaas.com/v3' : 'https://api.asaas.com/v3'; }
function asaas_headers(): array { return ['access_token: ' . setting('asaas_key')]; }

// Cria a cobrança no gateway escolhido. Retorna a URL de pagamento ou null.
function criar_pagamento(array $prod, int $orderId): ?string {
    $g = setting('gateway', 'whatsapp');
    $base = site_url();
    if ($g === 'mp' && setting('mp_token') !== '') {
        [$c, $j] = http_json('POST', 'https://api.mercadopago.com/checkout/preferences',
            ['Authorization: Bearer ' . setting('mp_token')], [
            'items' => [['id' => (string)$prod['id'], 'title' => $prod['nome'], 'quantity' => 1, 'currency_id' => 'BRL', 'unit_price' => round((float)$prod['preco'], 2)]],
            'external_reference' => (string)$orderId,
            'notification_url' => $base . '/webhook.php',
            'back_urls' => ['success' => $base . '/obrigado.php', 'pending' => $base . '/obrigado.php', 'failure' => $base . '/'],
            'auto_return' => 'approved',
            'statement_descriptor' => 'DUARTE MOTOS',
        ]);
        return ($c >= 200 && $c < 300 && !empty($j['init_point'])) ? $j['init_point'] : null;
    }
    if ($g === 'asaas' && setting('asaas_key') !== '') {
        [$c, $j] = http_json('POST', asaas_base() . '/paymentLinks', asaas_headers(), [
            'name' => mb_substr($prod['nome'], 0, 255),
            'description' => 'Pedido #' . $orderId . ' - Duarte Motos',
            'billingType' => 'UNDEFINED',
            'chargeType' => 'DETACHED',
            'value' => round((float)$prod['preco'], 2),
            'dueDateLimitDays' => 3,
            'notificationEnabled' => false,
            'callback' => ['successUrl' => $base . '/obrigado.php', 'autoRedirect' => true],
        ]);
        return ($c >= 200 && $c < 300 && !empty($j['url'])) ? $j['url'] : null;
    }
    if ($g === 'link' && trim((string)$prod['link']) !== '' && preg_match('#^https://#', $prod['link'])) return $prod['link'];
    return null;
}
