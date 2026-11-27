<?php
require __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function fim($code, $arr) { http_response_code($code); echo json_encode($arr, JSON_UNESCAPED_UNICODE); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fim(405, ['erro' => 'metodo']);
$in = json_decode(file_get_contents('php://input', false, null, 0, 4096), true);
if (!is_array($in)) fim(400, ['erro' => 'dados']);

$st = db()->prepare('SELECT * FROM products WHERE id=? AND ativo=1');
$st->execute([(int)($in['id'] ?? 0)]);
$prod = $st->fetch(PDO::FETCH_ASSOC);
if (!$prod) fim(404, ['erro' => 'item']);

$cliente = mb_substr(trim(preg_replace('/[\x00-\x1f<>]/u', '', (string)($in['nome'] ?? ''))), 0, 80);
$zap = mb_substr(preg_replace('/[^0-9+]/', '', (string)($in['whatsapp'] ?? '')), 0, 20);
if ($cliente === '' || strlen($zap) < 10) fim(422, ['erro' => 'dados do cliente']);

$g = setting('gateway', 'whatsapp');
$ins = db()->prepare('INSERT INTO orders (ts,product_id,nome,valor,status,gateway,ref,cliente,whatsapp) VALUES (?,?,?,?,?,?,?,?,?)');
$ins->execute([time(), $prod['id'], $prod['nome'], $prod['preco'], 'aguardando', $g, '', $cliente, $zap]);
$orderId = (int)db()->lastInsertId();

$url = criar_pagamento($prod, $orderId);
if (!$url) fim(502, ['erro' => 'gateway', 'pedido' => $orderId]);
fim(200, ['url' => $url, 'pedido' => $orderId]);
