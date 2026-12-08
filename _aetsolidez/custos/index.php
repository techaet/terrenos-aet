<?php
declare(strict_types=1);
// Central de custos da AET Solidez (aetsolidez.com.br/custos/). Fase 1: os seis centros, o custo da pousada (painel dela, porta
// admin/central_api.php), as saídas do Banco Inter e a caixa "sem dono", que aprende o fornecedor. Senha própria, criada pelo link de convite.
require __DIR__ . '/lib.php';
date_default_timezone_set('America/Sao_Paulo');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: same-origin');
session_name('central_aet');
session_set_cookie_params(['lifetime' => 30 * 86400, 'path' => '/custos/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.gc_maxlifetime', (string) (30 * 86400));
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$brl = fn(float $v) => 'R$ ' . number_format($v, 2, ',', '.');
$cfg = central_ler('config');
$post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($post && !hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Página vencida: volte e tente de novo.'); }
$msg = '';

function topo(string $titulo): void {
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">'
        . '<title>' . $titulo . ' · AET Solidez</title><link rel="icon" href="/favicon-32x32.png"><style>'
        . ':root{--ink:#1d2329;--muted:#6b7480;--line:#e3e6ea;--bg:#f5f3ef;--card:#fff;--areia:#fbf3e2;--areia-b:#e9d3a4;--erro:#a33}'
        . '*{box-sizing:border-box}body{margin:0;font:16px/1.45 system-ui,-apple-system,Segoe UI,sans-serif;color:var(--ink);background:var(--bg)}'
        . 'main{max-width:1120px;margin:0 auto;padding:20px 16px 60px}h1{font-size:20px;margin:0}a{color:inherit}'
        . '.topo{display:flex;flex-wrap:wrap;gap:10px 16px;align-items:center;margin-bottom:16px}.topo .total{font-size:30px;font-weight:700;margin-left:auto}'
        . 'input,select,button{font:inherit}input,select{padding:8px 10px;border:1px solid var(--line);border-radius:8px;background:#fff}'
        . 'button,.bt{padding:9px 16px;border:0;border-radius:8px;background:var(--ink);color:#fff;cursor:pointer;text-decoration:none;display:inline-block}.sec{background:#fff;color:var(--ink);border:1px solid var(--line)}'
        . '.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px;margin-bottom:14px}'
        . '.grade{display:grid;gap:14px}@media(min-width:720px){.grade{grid-template-columns:repeat(2,1fr)}}@media(min-width:1040px){.grade{grid-template-columns:repeat(3,1fr)}}'
        . '.grade .card{margin:0;border-top:5px solid var(--cor)}.cab{display:flex;justify-content:space-between;align-items:baseline;font-weight:600}.cab small{color:var(--muted);font-weight:400}'
        . '.val{display:block;font-size:24px;font-weight:700;margin:4px 0 8px}.barra{height:6px;border-radius:3px;background:var(--line);overflow:hidden;margin-bottom:8px}.barra i{display:block;height:100%;background:var(--cor)}'
        . '.l{display:flex;justify-content:space-between;gap:10px;padding:6px 0;border-top:1px solid var(--line);font-size:14px}.l small{display:block;color:var(--muted);font-size:12px}.l b{white-space:nowrap;font-weight:600}'
        . 'details summary{cursor:pointer;color:var(--muted);font-size:14px;margin-top:4px}.dica{color:var(--muted);font-size:14px}'
        . '.sem{background:var(--areia);border-color:var(--areia-b)}.sem .l{align-items:center;flex-wrap:wrap}.sem .l span{flex:1;min-width:180px}.sem select{max-width:100%}.sem label{font-size:13px;color:var(--muted);white-space:nowrap}'
        . '.ok{background:#e8f4ec;border:1px solid #b9dcc4;padding:10px 14px;border-radius:10px;margin-bottom:14px}.erro{background:#fbeaea;border:1px solid #e6b8b8;color:var(--erro);padding:10px 14px;border-radius:10px;margin-bottom:14px}'
        . '.olho{background:none;border:0;color:var(--muted);padding:0 4px;cursor:pointer;font-size:14px}.oculto .val,.oculto .l b,.oculto .partes{filter:blur(7px)}'
        . '.partes{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}.partes span{background:var(--bg);border-radius:20px;padding:3px 10px;font-size:13px}'
        . '.login{max-width:360px;margin:12vh auto}.login input{width:100%;margin:6px 0 12px}'
        . '</style></head><body><main>';
}

// ---------- Senha: criada uma vez pelo link de convite; depois, entrar ----------
if (empty($cfg['senha'])) {
    $conv = (array) ($cfg['convite'] ?? []);
    $valido = ($conv['token'] ?? '') !== '' && hash_equals((string) $conv['token'], (string) ($_GET['convite'] ?? $_POST['convite'] ?? '')) && time() < (int) ($conv['ate'] ?? 0);
    if ($valido && $post) {
        $s = (string) ($_POST['senha'] ?? '');
        if (mb_strlen($s) < 10) $msg = 'A senha precisa de 10 caracteres ou mais.';
        elseif ($s !== (string) ($_POST['senha2'] ?? '')) $msg = 'As duas senhas não são iguais.';
        else {
            unset($cfg['convite']);
            central_gravar('config', ['senha' => password_hash($s, PASSWORD_DEFAULT)] + $cfg);
            session_regenerate_id(true);
            $_SESSION['ok'] = true;
            header('Location: /custos/', true, 303); exit;
        }
    }
    topo('Central de custos');
    if (!$valido) { echo '<div class="card login"><h1>Central de custos</h1><p class="dica">Ainda sem senha. Abra o link de convite.</p></div></main></body></html>'; exit; }
    echo '<form method="post" class="card login"><h1>Criar a senha</h1>' . ($msg ? '<div class="erro">' . $h($msg) . '</div>' : '')
        . '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '"><input type="hidden" name="convite" value="' . $h($_GET['convite'] ?? $_POST['convite'] ?? '') . '">'
        . '<label>Senha (10 ou mais caracteres)<input type="password" name="senha" autocomplete="new-password" required minlength="10"></label>'
        . '<label>De novo<input type="password" name="senha2" autocomplete="new-password" required></label><button>Criar e entrar</button></form></main></body></html>';
    exit;
}
if (isset($_GET['sair'])) { $_SESSION = []; session_destroy(); header('Location: /custos/', true, 303); exit; }
if (empty($_SESSION['ok'])) {
    $t = array_filter((array) central_ler('tentativas'), fn($x) => $x > time() - 900);
    if ($post && count($t) >= 5) $msg = 'Muitas tentativas. Espere 15 minutos.';
    elseif ($post) {
        if (password_verify((string) ($_POST['senha'] ?? ''), (string) $cfg['senha'])) {
            session_regenerate_id(true);
            $_SESSION['ok'] = true;
            central_gravar('tentativas', []);
            header('Location: /custos/', true, 303); exit;
        }
        $t[] = time();
        central_gravar('tentativas', array_values($t));
        $msg = 'Senha errada.';
    }
    topo('Entrar');
    echo '<form method="post" class="card login"><h1>Central de custos</h1>' . ($msg ? '<div class="erro">' . $h($msg) . '</div>' : '')
        . '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '"><label>Senha<input type="password" name="senha" autocomplete="current-password" required autofocus></label><button>Entrar</button></form></main></body></html>';
    exit;
}

// ---------- A central ----------
$mes = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) ($_GET['mes'] ?? $_POST['mes'] ?? ''), $m) && $m[0] <= date('Y-m') ? $m[0] : date('Y-m');
$regras = central_ler('regras');
$itens = central_ler('itens');
if ($post && ($_POST['op'] ?? '') === 'decidir') {
    $esc = [];
    foreach ((array) ($_POST['destino'] ?? []) as $id => $dest) if ($dest !== '') $esc[(string) $id] = [(string) $dest, !empty($_POST['sempre'][$id]), (string) ($_POST['nome'][$id] ?? '')];
    [$regras, $itens] = central_decidir($regras, $itens, $esc);
    central_gravar('regras', $regras);
    central_gravar('itens', $itens);
    header('Location: /custos/?mes=' . $mes . '&ok=' . count($esc), true, 303); exit;
}
if ($post && ($_POST['op'] ?? '') === 'esquecer') {
    unset($regras[(string) ($_POST['regra'] ?? '')]);
    central_gravar('regras', $regras);
    header('Location: /custos/?mes=' . $mes . '&ok=regra', true, 303); exit;
}
[$p, $aviso] = central_buscar($mes, isset($_GET['atualizar']));
$t = central_montar($p, $regras, $itens);
$cores = ['pousada' => '#2f7f7a', 'tecnologia' => '#5b5fc7', 'casa' => '#c0713a', 'veterinaria' => '#3c8d4f', 'altavista' => '#b5953b', 'galeria' => '#8a4f7d'];
$opcoes = function () use ($h) {
    $o = '<option value="">Escolher…</option>';
    foreach (CENTROS as $k => $n) if ($k !== 'casa') $o .= '<option value="' . $k . '">' . $h($n) . ($k === 'pousada' ? ' (já está no painel dela)' : '') . '</option>';
    $o .= '<optgroup label="Casa">';
    foreach (CASA as $k => $n) $o .= '<option value="casa:' . $k . '">Casa · ' . $h($n) . '</option>';
    return $o . '</optgroup><option value="' . NAO_E_CUSTO . '">Não é custo (transferência, investimento)</option>';
};

topo('Central de custos');
echo '<form method="get" class="topo"><h1>Central de custos</h1><input type="month" name="mes" value="' . $mes . '" max="' . date('Y-m') . '" onchange="this.form.submit()" aria-label="Mês">'
    . '<a class="bt sec" href="?mes=' . $mes . '&amp;atualizar=1">Atualizar</a><span class="total">' . $brl($t['total']) . '</span></form>';
if (($_GET['ok'] ?? '') !== '') echo '<div class="ok">' . ($_GET['ok'] === 'regra' ? 'Regra esquecida.' : 'Guardado. As próximas contas do mesmo fornecedor já vão para o lugar certo.') . '</div>';
if ($aviso) echo '<div class="erro">' . $h($aviso) . '</div>';
if (($p['banco']['erro'] ?? '') !== '') echo '<div class="erro">Banco Inter: ' . $h($p['banco']['erro']) . '</div>';

if ($t['sem_dono']) {
    echo '<form method="post" class="card sem"><div class="cab"><span>Sem dono · ' . count($t['sem_dono']) . '</span><small>' . $brl(array_sum(array_column($t['sem_dono'], 'valor'))) . ' que saíram do Inter</small></div>'
        . '<p class="dica">De quem é cada uma? Com "sempre", o fornecedor fica aprendido para os próximos meses.</p>'
        . '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '"><input type="hidden" name="op" value="decidir"><input type="hidden" name="mes" value="' . $mes . '">';
    foreach ($t['sem_dono'] as $s) {
        $id = $h($s['id']);
        echo '<div class="l"><span>' . $h(central_nome($s)) . '<small>' . $h($s['data'] . ' · ' . $s['historico']) . '</small></span><b>' . $brl((float) $s['valor']) . '</b>'
            . '<select name="destino[' . $id . ']" aria-label="Centro de ' . $h(central_nome($s)) . '">' . $opcoes() . '</select>'
            . '<label><input type="checkbox" name="sempre[' . $id . ']" value="1" checked> sempre</label><input type="hidden" name="nome[' . $id . ']" value="' . $h(central_nome($s)) . '"></div>';
    }
    echo '<p style="margin:12px 0 0"><button>Guardar</button></p></form>';
}

echo '<div class="grade">';
foreach (CENTROS as $k => $nome) {
    $c = $t['centros'][$k];
    $pct = $t['total'] > 0 ? round($c['total'] / $t['total'] * 100) : 0;
    echo '<section class="card' . ($k === 'casa' ? ' casa oculto' : '') . '" style="--cor:' . $cores[$k] . '"><div class="cab"><span>' . $h($nome)
        . ($k === 'casa' ? ' <button type="button" class="olho" onclick="this.closest(\'.casa\').classList.toggle(\'oculto\')" aria-label="Mostrar ou esconder os valores da casa">👁</button>' : '')
        . '</span><small>' . $pct . '%</small></div><strong class="val">' . $brl($c['total']) . '</strong><div class="barra"><i style="width:' . $pct . '%"></i></div>';
    if ($k === 'casa' && $t['casa']) {
        echo '<div class="partes">';
        foreach ($t['casa'] as $parte => $v) echo '<span>' . $h(CASA[$parte]) . ' ' . $brl($v) . '</span>';
        echo '</div>';
    }
    if ($k === 'pousada') echo '<p class="dica" style="margin:0 0 6px">A mesma soma da aba Custos do painel da pousada' . ($t['na_pousada'][0] ? ' (inclui ' . $t['na_pousada'][0] . ' saída(s) do Inter que ele já conta)' : '') . '.</p>';
    if (!$c['linhas']) echo '<p class="dica" style="margin:0">' . ($k === 'casa' ? 'Entra com a fatura do cartão (próxima fase) ou pelo "sem dono".' : 'Nada neste mês.') . '</p>';
    $lin = fn($l) => '<div class="l"><span>' . $h($l['nome']) . '<small>' . $h($l['detalhe']) . '</small></span><b>' . $brl($l['valor']) . '</b></div>';
    echo implode('', array_map($lin, array_slice($c['linhas'], 0, 5)));
    if (count($c['linhas']) > 5) echo '<details><summary>Mais ' . (count($c['linhas']) - 5) . '</summary>' . implode('', array_map($lin, array_slice($c['linhas'], 5))) . '</details>';
    echo '</section>';
}
echo '</div>';
if ($t['ignorado'][0]) echo '<p class="dica">Fora da conta: ' . $t['ignorado'][0] . ' saída(s) marcadas como "não é custo" (' . $brl($t['ignorado'][1]) . ').</p>';
if ($regras) {
    echo '<details class="card"><summary>Fornecedores aprendidos (' . count($regras) . ')</summary>';
    foreach ($regras as $k => $d) echo '<form method="post" class="l"><span>' . $h($k) . '<small>' . $h(central_rotulo((string) $d)) . '</small></span><input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">'
        . '<input type="hidden" name="op" value="esquecer"><input type="hidden" name="mes" value="' . $mes . '"><input type="hidden" name="regra" value="' . $h($k) . '"><button class="sec">Esquecer</button></form>';
    echo '</details>';
}
echo '<p class="dica">Pousada vem do painel dela; Tecnologia soma o que lá está como "Fora da pousada" e o que saiu do Inter. <a href="?sair=1">Sair</a></p></main></body></html>';
