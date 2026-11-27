<?php
require __DIR__ . '/lib.php';
$nome = setting('nome', 'Duarte Motos');
$zap = preg_replace('/[^0-9]/', '', setting('whatsapp', '5546999326817'));
$insta = setting('instagram', 'duartemotos2026');
$end = setting('endereco', 'Rua Otacílio Rodrigues, nº 798, Nova Prata do Iguaçu - PR');
$prods = db()->query('SELECT * FROM products WHERE ativo=1 ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$online = in_array(setting('gateway', 'whatsapp'), ['mp', 'asaas', 'link'], true);
function wa($zap, $m) { return 'https://wa.me/' . $zap . '?text=' . rawurlencode($m); }
?><!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($nome) ?> | Oficina de motos em Nova Prata do Iguaçu</title>
<meta name="description" content="Oficina de motos em Nova Prata do Iguaçu - PR. Revisão, freios, óleo, pneus e mais.">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&family=Oswald:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<style>dialog{border:1px solid var(--l);border-radius:20px;background:var(--s);color:var(--t);padding:24px;width:min(92vw,400px)}dialog::backdrop{background:rgba(0,0,0,.6)}
dialog h3{margin:0 0 6px}dialog p{color:var(--m);margin:0 0 14px;font-size:14px}dialog input{width:100%;padding:13px;border-radius:12px;border:1px solid var(--l);background:var(--bg);color:var(--t);font-size:16px;margin-bottom:10px}
dialog .row{display:flex;gap:10px}dialog .row .btn{flex:1;padding:13px}.err{color:#ff7a7a;font-size:14px;margin:0 0 8px}</style></head>
<body>
<header class="nav"><div class="wrap nav-in"><a class="logo" href="#topo">DUARTE<span>MOTOS</span></a>
<nav><a href="#servicos">Serviços</a><a href="#contato">Contato</a></nav>
<a class="btn sm wa" target="_blank" rel="noopener noreferrer" href="<?= h(wa($zap, 'Olá! Vim pelo site da ' . $nome . '.')) ?>">WhatsApp</a></div></header>
<main id="topo">
<section class="hero"><div class="wrap"><p class="eyebrow">Oficina de motos · Nova Prata do Iguaçu - PR</p>
<h1>Sua moto <em>em boas mãos</em></h1>
<p class="lead">Manutenção, revisão e peças com atendimento de confiança.<?= $online ? ' Agora você também paga online, por Pix ou cartão.' : '' ?></p>
<div class="cta-row"><a class="btn" href="#servicos">Ver serviços</a><a class="btn ghost wa" target="_blank" rel="noopener noreferrer" href="<?= h(wa($zap, 'Olá! Quero agendar um serviço.')) ?>">Agendar pelo WhatsApp</a></div></div></section>

<section id="servicos" class="wrap sec"><p class="k">Serviços</p><h2><?= $online ? 'Escolha o serviço e pague online' : 'Nossos serviços' ?></h2>
<p class="sub">Valores de referência. O orçamento final pode variar conforme o modelo da moto e as peças necessárias.</p>
<div class="grid">
<?php foreach ($prods as $p): ?>
<div class="item"><h3><?= h($p['nome']) ?></h3><p><?= h($p['descr']) ?></p>
<div class="preco"><?= h(brl($p['preco'])) ?><small>a partir de</small></div>
<?php if ($online): ?><button class="btn" type="button" data-id="<?= (int)$p['id'] ?>" data-nome="<?= h($p['nome']) ?>" data-preco="<?= h(brl($p['preco'])) ?>">Pagar agora</button><?php endif; ?>
<a class="alt" target="_blank" rel="noopener noreferrer" href="<?= h(wa($zap, 'Olá! Quero agendar: ' . $p['nome'] . '.')) ?>"><?= $online ? 'ou agendar pelo WhatsApp' : 'Agendar pelo WhatsApp' ?></a></div>
<?php endforeach; ?>
</div><p class="msg" id="aviso" hidden></p></section>

<section id="contato" class="wrap sec"><p class="k">Contato</p><h2>Fale com a gente</h2>
<div class="cards2">
<div class="card"><h3>📍 Endereço</h3><p><?= h($end) ?></p><a class="lnk" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($end) ?>">Abrir no mapa</a></div>
<div class="card"><h3>💬 WhatsApp</h3><p>+<?= h($zap) ?></p><a class="lnk" target="_blank" rel="noopener noreferrer" href="<?= h(wa($zap, 'Olá!')) ?>">Chamar agora</a></div>
<div class="card"><h3>📸 Instagram</h3><p>@<?= h($insta) ?></p><a class="lnk" target="_blank" rel="noopener noreferrer" href="https://www.instagram.com/<?= h($insta) ?>/">Ver perfil</a></div>
</div></section></main>
<footer><div class="wrap"><p><strong><?= h($nome) ?></strong> · Nova Prata do Iguaçu - PR</p><p>Pagamentos processados por gateway seguro. Não armazenamos dados de cartão.</p></div></footer>

<dialog id="dlg"><h3 id="dt">Pagar</h3><p id="dp"></p>
<p class="err" id="derr" hidden></p>
<input id="cn" placeholder="Seu nome" autocomplete="name"><input id="cz" placeholder="Seu WhatsApp (com DDD)" inputmode="tel" autocomplete="tel">
<div class="row"><button class="btn ghost" type="button" id="cancel">Cancelar</button><button class="btn" type="button" id="ok">Ir para o pagamento</button></div></dialog>

<script>
var ZAP = <?= json_encode($zap) ?>, cur = null;
var dlg = document.getElementById("dlg"), aviso = document.getElementById("aviso"), derr = document.getElementById("derr");
document.querySelectorAll("button[data-id]").forEach(function (b) {
  b.addEventListener("click", function () {
    cur = b.dataset; document.getElementById("dt").textContent = cur.nome;
    document.getElementById("dp").textContent = "Valor: " + cur.preco; derr.hidden = true;
    if (dlg.showModal) dlg.showModal(); else dlg.setAttribute("open", "");
  });
});
document.getElementById("cancel").onclick = function () { dlg.close(); };
document.getElementById("ok").onclick = function () {
  var n = document.getElementById("cn").value.trim(), z = document.getElementById("cz").value.trim(), btn = this;
  if (n.length < 2 || z.replace(/\D/g, "").length < 10) { derr.textContent = "Informe seu nome e WhatsApp com DDD."; derr.hidden = false; return; }
  btn.disabled = true; btn.textContent = "Abrindo pagamento…";
  fetch("pagar.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ id: cur.id, nome: n, whatsapp: z }) })
    .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.url) throw new Error(); return j; }); })
    .then(function (j) { window.location.href = j.url; })
    .catch(function () {
      btn.disabled = false; btn.textContent = "Ir para o pagamento"; dlg.close();
      aviso.textContent = "Pagamento online indisponível no momento. Vamos combinar pelo WhatsApp."; aviso.hidden = false;
      window.open("https://wa.me/" + ZAP + "?text=" + encodeURIComponent("Olá! Quero pagar: " + cur.nome + " (" + cur.preco + ")."), "_blank");
    });
};
</script></body></html>
