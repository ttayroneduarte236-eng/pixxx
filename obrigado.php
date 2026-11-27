<?php
require __DIR__ . '/lib.php';
$zap = preg_replace('/[^0-9]/', '', setting('whatsapp', '5546999326817'));
$wa = 'https://wa.me/' . $zap . '?text=' . rawurlencode('Olá! Já fiz o pagamento e quero combinar o atendimento.');
?><!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Obrigado | <?= h(setting('nome', 'Duarte Motos')) ?></title><link rel="stylesheet" href="style.css"></head>
<body><main class="wrap" style="min-height:80vh;display:flex;flex-direction:column;justify-content:center;text-align:center;align-items:center">
<div style="font-size:64px">✅</div><h1 style="font-size:40px">Obrigado!</h1>
<p class="lead">Recebemos seu pagamento (ou ele está em análise). Chame a gente no WhatsApp para combinar o dia e o horário.</p>
<div class="cta-row" style="justify-content:center"><a class="btn wa" href="<?= h($wa) ?>">Combinar pelo WhatsApp</a><a class="btn ghost" href="index.php">Voltar ao site</a></div>
</main></body></html>
