<?php
// Recebe o aviso do Mercado Pago e confirma o pagamento consultando a API (não confia só no aviso).
require __DIR__ . '/lib.php';
http_response_code(200);
$raw = json_decode(file_get_contents('php://input', false, null, 0, 8192), true);
$id = $raw['data']['id'] ?? ($_GET['data_id'] ?? ($_GET['id'] ?? ''));
$tipo = $raw['type'] ?? ($_GET['type'] ?? ($_GET['topic'] ?? ''));
$id = preg_replace('/[^0-9]/', '', (string)$id);
if ($tipo !== 'payment' || $id === '' || setting('mp_token') === '') exit('ok');

[$c, $p] = http_json('GET', 'https://api.mercadopago.com/v1/payments/' . $id, ['Authorization: Bearer ' . setting('mp_token')]);
if ($c !== 200) exit('ok');
$order = (int)($p['external_reference'] ?? 0);
if (($p['status'] ?? '') === 'approved' && $order > 0) {
    $o = db()->prepare('SELECT valor FROM orders WHERE id=?');
    $o->execute([$order]);
    $valor = $o->fetchColumn();
    if ($valor !== false && abs((float)$valor - (float)($p['transaction_amount'] ?? 0)) < 0.01) {
        db()->prepare("UPDATE orders SET status='pago', ref=? WHERE id=?")->execute([$id, $order]);
    }
}
exit('ok');
