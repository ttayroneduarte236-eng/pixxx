<?php
require __DIR__ . '/lib.php';
session_start_secure();
header('X-Frame-Options: DENY');

function flash($m, $tipo = 'ok') { $_SESSION['flash'] = [$m, $tipo]; header('Location: admin.php?p=' . urlencode($_GET['p'] ?? 'gateway')); exit; }
function csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function campo() { return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">'; }

function topo($t) { ?><!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= h($t) ?> · Painel</title><style>
:root{--bg:#0e0e10;--s:#18181c;--t:#f5f5f6;--m:#a9a9b3;--l:#2b2b32;--a:#ff6a00;--a2:#ff9a3c;--ok:#2fbf71;--er:#ff6b6b}
@media(prefers-color-scheme:light){:root{--bg:#f6f4f1;--s:#fff;--t:#18181c;--m:#6a6a74;--l:#e4e0da;--a:#e45a00;--a2:#ff8a2b}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--t);font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;padding:16px}
.w{max-width:960px;margin:0 auto}h1{font-size:22px;margin:0 0 14px}h2{font-size:18px;margin:0 0 10px}h3{margin:0 0 4px;font-size:16px}
.tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:16px}.tabs a{padding:8px 14px;border:1px solid var(--l);border-radius:999px;text-decoration:none;color:var(--t);font-size:14px}.tabs a.on{background:linear-gradient(135deg,var(--a),var(--a2));color:#fff;border:0}
.card{background:var(--s);border:1px solid var(--l);border-radius:16px;padding:18px;margin-bottom:14px;overflow-x:auto}
label{display:block;font-size:13px;color:var(--m);margin:10px 0 4px}input,select,textarea{width:100%;padding:11px;border-radius:10px;border:1px solid var(--l);background:var(--bg);color:var(--t);font-size:15px;font-family:inherit}
.btn{padding:11px 18px;border:0;border-radius:10px;background:linear-gradient(135deg,var(--a),var(--a2));color:#fff;font-weight:700;cursor:pointer;font-size:14px;margin-top:12px}.btn.g{background:transparent;border:1px solid var(--l);color:var(--t)}.btn.r{background:transparent;border:1px solid var(--er);color:var(--er)}
.m{color:var(--m);font-size:13px}.ok{background:rgba(47,191,113,.15);border:1px solid var(--ok);padding:10px 14px;border-radius:10px;margin-bottom:14px}.er{background:rgba(255,107,107,.15);border:1px solid var(--er);padding:10px 14px;border-radius:10px;margin-bottom:14px}
.opt{display:block;border:1px solid var(--l);border-radius:12px;padding:12px 14px;margin-bottom:8px;cursor:pointer}.opt input{width:auto;margin-right:8px}.opt.on{border-color:var(--a)}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{text-align:left;padding:8px 6px;border-bottom:1px solid var(--l);vertical-align:top}th{color:var(--m)}
.row{display:grid;gap:8px}@media(min-width:760px){.row{grid-template-columns:2fr 3fr 1fr 2fr auto}}.tag{display:inline-block;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:700}.tag.p{background:rgba(47,191,113,.2);color:var(--ok)}.tag.a{background:rgba(255,154,60,.2);color:var(--a2)}
code{background:var(--bg);padding:2px 6px;border-radius:6px;font-size:13px;word-break:break-all}
</style></head><body><div class="w"><?php }
function rodape() { echo '</div></body></html>'; }

if (isset($_GET['sair'])) { $_SESSION = []; session_destroy(); header('Location: admin.php'); exit; }

// ---- primeiro acesso: criar senha ----
$hash = setting('admin_hash');
if ($hash === '') {
    $erro = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $s = (string)($_POST['nova'] ?? '');
        if (strlen($s) < 8) $erro = 'Use pelo menos 8 caracteres.';
        elseif ($s !== (string)($_POST['nova2'] ?? '')) $erro = 'As senhas não conferem.';
        else { set_setting('admin_hash', password_hash($s, PASSWORD_DEFAULT)); session_regenerate_id(true); $_SESSION['ok'] = 1; header('Location: admin.php'); exit; }
    }
    topo('Criar senha'); ?>
    <div class="card" style="max-width:420px;margin:8vh auto"><h1>🔐 Criar senha do painel</h1>
    <p class="m">Primeiro acesso. Crie agora a senha que vai proteger o painel.</p>
    <?php if ($erro) echo '<div class="er">' . h($erro) . '</div>'; ?>
    <form method="post"><label>Nova senha (mín. 8 caracteres)</label><input type="password" name="nova" required minlength="8"><label>Repita a senha</label><input type="password" name="nova2" required><button class="btn">Criar e entrar</button></form></div>
    <?php rodape(); exit;
}

// ---- login ----
if (empty($_SESSION['ok'])) {
    $erro = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['senha'])) {
        if (password_verify((string)$_POST['senha'], $hash)) { session_regenerate_id(true); $_SESSION['ok'] = 1; header('Location: admin.php'); exit; }
        usleep(800000); $erro = 'Senha incorreta.';
    }
    topo('Entrar'); ?>
    <div class="card" style="max-width:380px;margin:12vh auto"><h1>🔒 Painel da loja</h1>
    <?php if ($erro) echo '<div class="er">' . h($erro) . '</div>'; ?>
    <form method="post"><input type="password" name="senha" placeholder="Senha" autofocus required><button class="btn" style="width:100%">Entrar</button></form></div>
    <?php rodape(); exit;
}

// ---- ações (POST) ----
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) flash('Sessão expirada. Tente de novo.', 'er');
    $a = (string)($_POST['acao'] ?? '');
    if ($a === 'gateway') {
        $g = (string)($_POST['gateway'] ?? 'whatsapp');
        if (!in_array($g, ['mp', 'asaas', 'link', 'whatsapp'], true)) $g = 'whatsapp';
        set_setting('gateway', $g);
        if (trim((string)$_POST['mp_token']) !== '') set_setting('mp_token', trim((string)$_POST['mp_token']));
        if (trim((string)$_POST['asaas_key']) !== '') set_setting('asaas_key', trim((string)$_POST['asaas_key']));
        set_setting('asaas_env', ($_POST['asaas_env'] ?? '') === 'sandbox' ? 'sandbox' : 'producao');
        flash('Gateway salvo.');
    }
    if ($a === 'testar') {
        $g = setting('gateway', 'whatsapp');
        if ($g === 'mp') { [$c, $j] = http_json('GET', 'https://api.mercadopago.com/users/me', ['Authorization: Bearer ' . setting('mp_token')]);
            if ($c === 200) flash('Conectado ao Mercado Pago' . (!empty($j['email']) ? ' (' . $j['email'] . ')' : '') . '.'); flash('Falha na conexão (código ' . $c . '). Confira o Access Token.', 'er'); }
        if ($g === 'asaas') { [$c] = http_json('GET', asaas_base() . '/finance/balance', asaas_headers());
            if ($c === 200) flash('Conectado ao Asaas (' . (setting('asaas_env') === 'sandbox' ? 'teste' : 'produção') . ').'); flash('Falha na conexão (código ' . $c . '). Confira a chave e o ambiente.', 'er'); }
        flash('Este modo não precisa de teste de conexão.');
    }
    if ($a === 'prod_salvar') {
        db()->prepare('UPDATE products SET nome=?, descr=?, preco=?, link=?, ativo=? WHERE id=?')->execute([
            mb_substr(trim((string)$_POST['nome']), 0, 120), mb_substr(trim((string)$_POST['descr']), 0, 300),
            parse_preco($_POST['preco'] ?? 0), trim((string)($_POST['link'] ?? '')), isset($_POST['ativo']) ? 1 : 0, (int)$_POST['id']]);
        flash('Serviço salvo.');
    }
    if ($a === 'prod_novo') {
        if (trim((string)$_POST['nome']) === '') flash('Informe o nome do serviço.', 'er');
        db()->prepare('INSERT INTO products (nome,descr,preco,link,ativo) VALUES (?,?,?,?,1)')->execute([
            mb_substr(trim((string)$_POST['nome']), 0, 120), mb_substr(trim((string)$_POST['descr']), 0, 300), parse_preco($_POST['preco'] ?? 0), '']);
        flash('Serviço adicionado.');
    }
    if ($a === 'prod_excluir') { db()->prepare('DELETE FROM products WHERE id=?')->execute([(int)$_POST['id']]); flash('Serviço excluído.'); }
    if ($a === 'pedido_pago') { db()->prepare("UPDATE orders SET status='pago' WHERE id=?")->execute([(int)$_POST['id']]); flash('Pedido marcado como pago.'); }
    if ($a === 'loja') {
        foreach (['nome', 'instagram', 'endereco', 'site_url'] as $k) set_setting($k, mb_substr(trim((string)($_POST[$k] ?? '')), 0, 200));
        set_setting('whatsapp', preg_replace('/[^0-9]/', '', (string)($_POST['whatsapp'] ?? '')));
        flash('Dados da loja salvos.');
    }
    if ($a === 'senha') {
        $s = (string)($_POST['nova'] ?? '');
        if (strlen($s) < 8) flash('Use pelo menos 8 caracteres.', 'er');
        set_setting('admin_hash', password_hash($s, PASSWORD_DEFAULT)); flash('Senha alterada.');
    }
}

$p = in_array($_GET['p'] ?? 'gateway', ['gateway', 'produtos', 'pedidos', 'loja'], true) ? $_GET['p'] : 'gateway';
topo('Painel');
echo '<h1>🏍️ Painel · ' . h(setting('nome', 'Duarte Motos')) . '</h1><div class="tabs">';
foreach (['gateway' => '💳 Gateway', 'produtos' => '🛠️ Serviços', 'pedidos' => '🧾 Pedidos', 'loja' => '⚙️ Loja'] as $k => $n) echo '<a class="' . ($k === $p ? 'on' : '') . '" href="?p=' . $k . '">' . $n . '</a>';
echo '<a href="index.php" target="_blank">Ver site</a><a href="?sair=1">Sair</a></div>';
if (!empty($_SESSION['flash'])) { [$m, $t] = $_SESSION['flash']; unset($_SESSION['flash']); echo '<div class="' . ($t === 'er' ? 'er' : 'ok') . '">' . h($m) . '</div>'; }

if ($p === 'gateway') {
    $g = setting('gateway', 'whatsapp');
    $opts = ['mp' => ['Mercado Pago', 'Pix e cartão. Cole o Access Token.'], 'asaas' => ['Asaas', 'Pix, boleto e cartão. Cole a chave de API.'], 'link' => ['Link de pagamento (qualquer gateway)', 'Cole um link de pagamento por serviço, na aba Serviços.'], 'whatsapp' => ['Sem gateway', 'O cliente combina o pagamento pelo WhatsApp.']];
    ?>
    <form method="post" class="card"><?= campo() ?><input type="hidden" name="acao" value="gateway">
    <h2>Conectar gateway de pagamento</h2><p class="m">Escolha como o site vai receber pagamentos.</p>
    <?php foreach ($opts as $k => [$n, $d]) echo '<label class="opt ' . ($g === $k ? 'on' : '') . '"><input type="radio" name="gateway" value="' . $k . '" ' . ($g === $k ? 'checked' : '') . '><strong>' . h($n) . '</strong><br><span class="m">' . h($d) . '</span></label>'; ?>
    <h3 style="margin-top:16px">Mercado Pago</h3>
    <label>Access Token de produção <?= setting('mp_token') !== '' ? '(já salvo, deixe em branco para manter)' : '' ?></label>
    <input type="password" name="mp_token" autocomplete="off" placeholder="<?= setting('mp_token') !== '' ? '•••••••• salvo' : 'APP_USR-...' ?>">
    <p class="m">Onde pegar: mercadopago.com.br/developers → Suas integrações → Credenciais de produção.</p>
    <h3 style="margin-top:16px">Asaas</h3>
    <label>Chave de API <?= setting('asaas_key') !== '' ? '(já salva, deixe em branco para manter)' : '' ?></label>
    <input type="password" name="asaas_key" autocomplete="off" placeholder="<?= setting('asaas_key') !== '' ? '•••••••• salva' : '$aact_...' ?>">
    <label>Ambiente</label><select name="asaas_env"><option value="producao" <?= setting('asaas_env') !== 'sandbox' ? 'selected' : '' ?>>Produção (vendas reais)</option><option value="sandbox" <?= setting('asaas_env') === 'sandbox' ? 'selected' : '' ?>>Sandbox (teste)</option></select>
    <button class="btn">Salvar</button></form>
    <form method="post" class="card"><?= campo() ?><input type="hidden" name="acao" value="testar"><h2>Testar conexão</h2><p class="m">Depois de salvar, clique para verificar se a chave está funcionando.</p><button class="btn g">Testar agora</button></form>
    <div class="card"><h3>Aviso automático de pagamento (Mercado Pago)</h3><p class="m">O site já envia esse endereço ao Mercado Pago em cada cobrança, então o pedido vira “pago” sozinho:</p><code><?= h(site_url()) ?>/webhook.php</code>
    <p class="m">No Asaas e no modo link, confira o pagamento no painel do gateway e use “Marcar como pago” na aba Pedidos.</p></div>
    <?php
}

if ($p === 'produtos') {
    $rows = db()->query('SELECT * FROM products ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    echo '<div class="card"><h2>Serviços e preços</h2><p class="m">Os preços ficam no servidor, o cliente não consegue alterar. O campo “Link” só é usado no modo “Link de pagamento” (precisa começar com https://).</p>';
    foreach ($rows as $r) { ?>
    <form method="post" class="row" style="margin-bottom:14px;padding-bottom:14px;border-bottom:1px solid var(--l)"><?= campo() ?><input type="hidden" name="acao" value="prod_salvar"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
    <input name="nome" value="<?= h($r['nome']) ?>" placeholder="Nome"><input name="descr" value="<?= h($r['descr']) ?>" placeholder="Descrição"><input name="preco" value="<?= h(number_format((float)$r['preco'], 2, ',', '.')) ?>" placeholder="Preço"><input name="link" value="<?= h($r['link']) ?>" placeholder="Link de pagamento (opcional)">
    <div><label style="margin:0"><input type="checkbox" name="ativo" style="width:auto" <?= $r['ativo'] ? 'checked' : '' ?>> Ativo</label>
    <button class="btn" style="margin-top:6px">Salvar</button>
    <button class="btn r" name="acao" value="prod_excluir" onclick="return confirm('Excluir este serviço?')">Excluir</button></div></form>
    <?php }
    echo '</div>'; ?>
    <form method="post" class="card"><?= campo() ?><input type="hidden" name="acao" value="prod_novo"><h2>Adicionar serviço</h2>
    <label>Nome</label><input name="nome" required><label>Descrição</label><input name="descr"><label>Preço (ex.: 150,00)</label><input name="preco" required><button class="btn">Adicionar</button></form>
    <?php
}

if ($p === 'pedidos') {
    $rows = db()->query('SELECT * FROM orders ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
    $tot = db()->query("SELECT COALESCE(SUM(valor),0) FROM orders WHERE status='pago'")->fetchColumn();
    echo '<div class="card"><h2>Pedidos</h2><p class="m">Total pago: <strong>' . h(brl($tot)) . '</strong> · Mostrando os últimos 100.</p><table><tr><th>Data</th><th>Cliente</th><th>Serviço</th><th>Valor</th><th>Status</th><th></th></tr>';
    if (!$rows) echo '<tr><td colspan="6" class="m">Nenhum pedido ainda.</td></tr>';
    foreach ($rows as $r) {
        $zap = preg_replace('/[^0-9]/', '', $r['whatsapp']);
        echo '<tr><td>' . h(date('d/m H:i', $r['ts'])) . '</td><td>' . h($r['cliente']) . '<br><a style="color:var(--a)" target="_blank" rel="noopener noreferrer" href="https://wa.me/' . h($zap) . '">' . h($r['whatsapp']) . '</a></td><td>' . h($r['nome']) . '</td><td>' . h(brl($r['valor'])) . '</td><td><span class="tag ' . ($r['status'] === 'pago' ? 'p' : 'a') . '">' . h($r['status']) . '</span></td><td>';
        if ($r['status'] !== 'pago') echo '<form method="post">' . campo() . '<input type="hidden" name="acao" value="pedido_pago"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn g" style="margin:0">Marcar como pago</button></form>';
        echo '</td></tr>';
    }
    echo '</table></div>';
}

if ($p === 'loja') { ?>
    <form method="post" class="card"><?= campo() ?><input type="hidden" name="acao" value="loja"><h2>Dados da loja</h2>
    <label>Nome</label><input name="nome" value="<?= h(setting('nome', 'Duarte Motos')) ?>">
    <label>WhatsApp (com DDI e DDD, só números)</label><input name="whatsapp" value="<?= h(setting('whatsapp', '5546999326817')) ?>">
    <label>Instagram (sem @)</label><input name="instagram" value="<?= h(setting('instagram', 'duartemotos2026')) ?>">
    <label>Endereço</label><input name="endereco" value="<?= h(setting('endereco', 'Rua Otacílio Rodrigues, nº 798, Nova Prata do Iguaçu - PR')) ?>">
    <label>Endereço do site (opcional, só se os links de retorno do pagamento saírem errados)</label><input name="site_url" value="<?= h(setting('site_url')) ?>" placeholder="https://seusite.com.br"><button class="btn">Salvar</button></form>
    <form method="post" class="card"><?= campo() ?><input type="hidden" name="acao" value="senha"><h2>Trocar senha</h2><label>Nova senha (mín. 8 caracteres)</label><input type="password" name="nova" minlength="8" required><button class="btn g">Trocar</button></form>
<?php }
rodape();
