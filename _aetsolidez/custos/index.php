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
        . '.acoes{display:grid;gap:14px;margin-bottom:14px}@media(min-width:720px){.acoes{grid-template-columns:1fr 1fr;align-items:start}}.acoes .card{margin:0}.acoes summary{color:var(--ink);font-size:16px}'
        . '.form label{display:block;font-size:14px;color:var(--muted);margin:10px 0}.form input,.form select{display:block;width:100%;margin-top:4px;color:var(--ink)}.form button{margin-top:6px}'
        . '.qp{width:100%;border-collapse:collapse;font-size:15px;margin-top:8px}.qp th{font-weight:400;color:var(--muted);font-size:13px;text-align:right}.qp td{padding:6px 0;border-top:1px solid var(--line);text-align:right}.qp td:first-child,.qp th:first-child{text-align:left}.qp td i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:8px}.qp .sep td{border-top:2px solid var(--ink)}.pos{color:#2b7a46}.neg{color:var(--erro)}tr.oculto .v{filter:blur(7px)}'
        . '.solta{display:flex!important;flex-direction:column;align-items:center;gap:2px;border:2px dashed var(--line);border-radius:12px;padding:22px 12px;text-align:center;cursor:pointer;color:var(--ink)!important}.solta.em{border-color:var(--ink);background:var(--bg)}.solta input{position:absolute;width:1px;height:1px;opacity:0}.solta span{font-size:13px;color:var(--muted)}'
        . '.arq{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid var(--line)}.arq .n{font-size:14px;word-break:break-all}.arq .x{padding:2px 10px;background:none;color:var(--muted);border:1px solid var(--line)}'
        . '.alerta{background:#fbeaea;margin:0 -8px;padding:6px 8px;border-radius:6px}'
        . '</style><script>addEventListener("submit",e=>{const t=e.target.dataset.espera,b=e.target.querySelector("button:not([type=button])");if(b){b.disabled=true;if(t)b.textContent=t}})</script></head><body><main>';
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
if ($post && ($_POST['op'] ?? '') === 'receita') {  // entradas do Inter: de qual negócio é a receita
    $rc = central_ler('receitas') + ['regras' => [], 'itens' => []];
    $n = 0;
    foreach ((array) ($_POST['destino'] ?? []) as $id => $dest) {
        if (!isset(RECEITA_DESTINOS[$dest])) continue;
        $k = central_norm((string) ($_POST['nome'][$id] ?? ''));
        if (!empty($_POST['sempre'][$id]) && $k !== '') $rc['regras'][$k] = $dest; else $rc['itens'][(string) $id] = $dest;
        $n++;
    }
    central_gravar('receitas', $rc);
    header('Location: /custos/?mes=' . $mes . '&ok=receita#quem', true, 303); exit;
}
if ($post && ($_POST['op'] ?? '') === 'esquecer') {
    unset($regras[(string) ($_POST['regra'] ?? '')]);
    central_gravar('regras', $regras);
    header('Location: /custos/?mes=' . $mes . '&ok=regra', true, 303); exit;
}
$op = $post ? (string) ($_POST['op'] ?? '') : '';
$voltar = function (string $q): never { header('Location: /custos/?' . $q, true, 303); exit; };
if ($op === 'fatura') {  // faturas e extratos (um ou vários; PDF, OFX, CSV): a IA diz o que é, de quem é, e lê as linhas; os itens são classificados
    @set_time_limit(1800);
    ignore_user_abort(true);  // ler leva tempo: se a conexão cair, o que já foi lido fica
    $fs = $_FILES['pdf'] ?? null;
    $nomes = (array) ($fs['name'] ?? []);
    $lidas = []; $erros = [];
    if (!$nomes || !array_filter((array) $fs['error'], fn($e) => $e !== UPLOAD_ERR_NO_FILE)) $msg = 'Escolha ou arraste a fatura ou o extrato.';
    foreach ($nomes as $i => $nome) {
        if ($fs['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $nome = mb_substr((string) $nome, 0, 60);
        $tmp = (string) $fs['tmp_name'][$i];
        $ext = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        if ($fs['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) { $erros[] = "$nome: o arquivo não chegou inteiro."; continue; }
        if (!in_array($ext, ['pdf', 'ofx', 'csv', 'txt'], true)) { $erros[] = "$nome: mande em PDF, OFX ou CSV (planilha do Excel: salve como CSV)."; continue; }
        if ($ext === 'pdf' && file_get_contents($tmp, false, null, 0, 5) !== '%PDF-') { $erros[] = "$nome: não é um PDF."; continue; }
        $fid = 'f' . substr(sha1_file($tmp), 0, 12);
        $faturas = central_ler('faturas');
        if (isset($faturas[$fid])) { $erros[] = "$nome: este arquivo já foi enviado (" . $faturas[$fid]['cartao'] . ').'; continue; }
        $r = central_ler_documento($tmp, $nome, (string) ($_POST['senha'] ?? ''));
        if (isset($r['erro'])) { $erros[] = "$nome: " . $r['erro']; continue; }
        $fi = $r['ficha'];
        $cartao = central_cartao_nome($fi['banco'], $fi['pessoa'], $fi['final']);
        if ($r['tipo'] === 'extrato' && $fi['titular'] !== '' && $fi['pessoa'] === '' && stripos($fi['banco'], 'inter') !== false) {
            $erros[] = "$nome: parece o extrato do Inter da empresa, que já entra sozinho pelo banco. Não somei para não contar duas vezes."; continue;
        }
        if ($r['tipo'] === 'extrato') {
            $lanc = central_ler('lancamentos');
            $ent = central_ler('entradas');
            [$novos, $entradas, $rep] = central_extrato_lancamentos($fid, $cartao, $fi['pessoa'], $r['linhas'], $lanc + $ent);
            $meses = array_values(array_unique(array_map(fn($l) => substr($l['data'], 6) . '-' . substr($l['data'], 3, 2), $r['linhas'])));
            sort($meses);
            $datas = array_map(fn($l) => substr($l['data'], 6) . substr($l['data'], 3, 2) . substr($l['data'], 0, 2), $r['linhas']);
            $fmt = fn(string $d) => substr($d, 6, 2) . '/' . substr($d, 4, 2) . '/' . substr($d, 0, 4);
            $mesF = end($meses);
            $extra = ['tipo' => 'extrato', 'meses' => $meses, 'de' => $fmt(min($datas)), 'ate' => $fmt(max($datas)), 'entradas' => count($entradas), 'repetidas' => $rep,
                'saldo' => central_saldo_fecha($r['saldo_inicial'], $r['saldo_final'], $r['linhas']), 'total' => null, 'vencimento' => ''];
            central_gravar('entradas', $ent + $entradas);
        } else {
            $mesF = $r['vencimento'] !== '' ? substr($r['vencimento'], 0, 7) : $mes;
            $novos = central_fatura_lancamentos($fid, $cartao, $mesF, $r['linhas'], '', $fi['pessoa'], $fi['donos']);
            $extra = ['vencimento' => $r['vencimento'], 'total' => $r['total']];
        }
        [$novos, $classe] = central_classificar_aplicar($novos, central_classificar_ia($novos, $regras), $regras);
        central_gravar('lancamentos', central_ler('lancamentos') + $novos);
        $itens = central_ler('itens') + $classe;
        central_gravar('itens', $itens);
        $faturas[$fid] = $extra + ['cartao' => $cartao, 'banco' => $fi['banco'], 'titular' => $fi['titular'], 'pessoa' => $fi['pessoa'], 'final' => $fi['final'], 'mes' => $mesF,
            'soma' => round(array_sum(array_column($r['tipo'] === 'fatura' ? $r['linhas'] : $novos, 'valor')), 2), 'n' => count($novos),
            'conferir' => count(array_filter($novos, fn($l) => isset($l['confira']))), 'arquivo' => $nome, 'em' => date('c')];
        central_gravar('faturas', $faturas);
        central_radar_avisar($mesF);
        $lidas[] = $fid;
    }
    if ($lidas || $erros) {  // as que foram lidas ficam, mesmo que outra dê erro
        $_SESSION['faturas'] = ['lidas' => $lidas, 'erros' => $erros];
        $voltar('mes=' . ($lidas ? central_ler('faturas')[end($lidas)]['mes'] : $mes) . '&ok=fatura');
    }
}
if ($op === 'conferir') {  // a caixa Confira: o que a IA deixou em dúvida e o que ela classificou sozinha
    $lanc = central_ler('lancamentos');
    $esc = [];
    foreach ((array) ($_POST['destino'] ?? []) as $id => $dest) {
        $id = (string) $id;
        if (!isset($lanc[$id]) || !central_destino_ok((string) $dest)) continue;
        $mudou = $dest !== (string) ($_POST['antes'][$id] ?? '');
        if (!isset($lanc[$id]['confira']) && !$mudou) continue;  // classificado pela IA e mantido: nada a fazer
        $esc[$id] = [(string) $dest, !empty($_POST['sempre'][$id]), central_nome($lanc[$id])];
        unset($lanc[$id]['confira'], $lanc[$id]['ia']);
    }
    [$regras, $itens] = central_decidir($regras, $itens, $esc);
    central_gravar('regras', $regras);
    central_gravar('itens', $itens);
    central_gravar('lancamentos', $lanc);
    $voltar("mes=$mes&ok=conferido");
}
if ($op === 'desfazer') {  // tira a fatura (ou o extrato) e as linhas dela
    $fid = (string) ($_POST['fatura'] ?? '');
    $faturas = central_ler('faturas');
    unset($faturas[$fid]);
    $tudo = central_ler('lancamentos');
    $lanc = array_filter($tudo, fn($l) => ($l['fatura'] ?? '') !== $fid);
    central_gravar('faturas', $faturas);
    central_gravar('lancamentos', $lanc);
    central_gravar('entradas', array_filter(central_ler('entradas'), fn($l) => ($l['fatura'] ?? '') !== $fid));
    central_gravar('itens', array_diff_key($itens, array_diff_key($tudo, $lanc)));
    $voltar("mes=$mes&ok=desfeita");
}
if ($op === 'dinheiro') {
    $dia = (string) ($_POST['data'] ?? '');
    $v = central_valor_br((string) ($_POST['valor'] ?? ''));
    $desc = trim(mb_substr((string) ($_POST['descricao'] ?? ''), 0, 80));
    $dest = (string) ($_POST['destino'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dia) || $desc === '' || $v <= 0 || !central_destino_ok($dest)) $msg = 'Preencha a data, o que foi, o valor e de quem é.';
    else {
        $id = 'd' . bin2hex(random_bytes(5));
        central_gravar('lancamentos', central_ler('lancamentos') + [$id => ['id' => $id, 'mes' => substr($dia, 0, 7), 'data' => implode('/', array_reverse(explode('-', $dia))),
            'historico' => 'Dinheiro', 'descricao' => $desc, 'valor' => $v, 'extra' => true, 'origem' => 'dinheiro']]);
        central_gravar('itens', $itens + [$id => $dest]);
        $voltar('mes=' . substr($dia, 0, 7) . '&ok=dinheiro');
    }
}
if ($op === 'apagar') {
    $id = (string) ($_POST['id'] ?? '');
    $lanc = central_ler('lancamentos');
    if (($lanc[$id]['origem'] ?? '') === 'dinheiro') { unset($lanc[$id], $itens[$id]); central_gravar('lancamentos', $lanc); central_gravar('itens', $itens); }
    $voltar("mes=$mes&ok=apagado");
}
$tg = function (string $metodo, array $campos = []) use (&$cfg) {
    $ch = curl_init('https://api.telegram.org/bot' . ($campos['_token'] ?? $cfg['tg_token'] ?? '') . "/$metodo");
    unset($campos['_token']);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $campos]);
    return (array) json_decode((string) curl_exec($ch), true);
};
if ($op === 'tg_token') {
    $tok = trim((string) ($_POST['token'] ?? ''));
    $r = preg_match('/^\d+:[\w-]{30,}$/', $tok) ? $tg('getMe', ['_token' => $tok]) : [];
    if (empty($r['ok'])) $msg = 'O Telegram não aceitou este token. Copie de novo a linha inteira que o @BotFather mandou.';
    else { $cfg = ['tg_token' => $tok, 'tg_bot' => (string) $r['result']['username']] + array_diff_key($cfg, ['tg_chat' => 1]); central_gravar('config', $cfg); $voltar("mes=$mes&ok=tg#telegram"); }
}
if ($op === 'tg_chat') {  // o chat de quem mandou /start por último ao bot
    $chat = '';
    foreach ((array) ($tg('getUpdates')['result'] ?? []) as $u) if (($u['message']['chat']['type'] ?? '') === 'private') $chat = (string) $u['message']['chat']['id'];
    if ($chat === '') $msg = 'Ainda não chegou nenhuma mensagem. Abra o bot no Telegram, toque em Começar (ou mande /start) e tente de novo.';
    else {
        $cfg['tg_chat'] = $chat;
        central_gravar('config', $cfg);
        central_telegram('✅ Central de custos ligada. Os avisos do radar de assinaturas chegam aqui.', $cfg);
        central_radar_avisar($mes);  // a 1ª rodada só guarda o que já existe
        $voltar("mes=$mes&ok=tg#telegram");
    }
}
if ($op === 'tg_teste') { $msg = central_telegram('Teste da Central de custos.', $cfg) ? '' : 'O Telegram não entregou a mensagem.'; if ($msg === '') $voltar("mes=$mes&ok=teste#telegram"); }
if ($op === 'tg_desligar') { central_gravar('config', array_diff_key($cfg, ['tg_token' => 1, 'tg_bot' => 1, 'tg_chat' => 1])); $voltar("mes=$mes&ok=tg_off#telegram"); }

[$p, $aviso] = central_buscar($mes, isset($_GET['atualizar']));
if (isset($_GET['atualizar'])) central_radar_avisar($mes);
$extras = central_extras($mes);
$faturas = central_ler('faturas');
$doExtrato = array_values(array_filter($extras, fn($l) => ($l['origem'] ?? '') === 'extrato'));
$p['banco']['entradas'] = [...(array) ($p['banco']['entradas'] ?? []), ...central_entradas($mes)];
$pagFatura = central_pagamentos_fatura([...(array) ($p['banco']['saidas'] ?? []), ...$doExtrato], $faturas);
$rcDados = central_ler('receitas') + ['regras' => [], 'itens' => []];
// transferência entre as suas contas: sai sozinha, a não ser que você tenha decidido o item (a decisão da IA não conta)
$lancMes = array_column($extras, null, 'id');
$transf = array_filter(central_transferencias([...(array) ($p['banco']['saidas'] ?? []), ...$doExtrato], $p['banco']['entradas']),
    fn($id) => isset($lancMes[$id]) ? !isset($itens[$id]) || isset($lancMes[$id]['ia']) || isset($lancMes[$id]['confira']) : !isset($itens[$id]) && !isset($rcDados['itens'][$id]), ARRAY_FILTER_USE_KEY);
$t = central_montar($p, $regras, $transf + $itens + $pagFatura, $extras);
[$vet, $vetErro] = central_receita_vet($mes);
$rc = central_receitas($p, ['itens' => $rcDados['itens'] + $transf] + $rcDados, $vet);
$qp = central_quem_se_paga($t, $rc['receitas']);
$radar = central_radar(central_radar_dados($mes), $mes, $regras, $itens);
$csrf = '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '"><input type="hidden" name="mes" value="' . $mes . '">';
$cores = ['pousada' => '#2f7f7a', 'tecnologia' => '#5b5fc7', 'casa' => '#c0713a', 'veterinaria' => '#3c8d4f', 'altavista' => '#b5953b', 'galeria' => '#8a4f7d'];
$opcoes = function (string $sel = '', string $vazio = 'Escolher…') use ($h) {
    $op = fn(string $v, string $n) => '<option value="' . $v . '"' . ($v === $sel ? ' selected' : '') . '>' . $h($n) . '</option>';
    $o = '<option value="">' . $vazio . '</option>';
    foreach (CENTROS as $k => $n) if ($k !== 'casa') $o .= $op($k, $n);
    $o .= '<optgroup label="Casa">';
    foreach (CASA as $k => $n) $o .= $op("casa:$k", "Casa · $n");
    return $o . '</optgroup>' . $op(NAO_E_CUSTO, 'Não é custo (transferência, investimento, pagamento da fatura)');
};

topo('Central de custos');
echo '<form method="get" class="topo"><h1>Central de custos</h1><input type="month" name="mes" value="' . $mes . '" max="' . date('Y-m') . '" onchange="this.form.submit()" aria-label="Mês">'
    . '<a class="bt sec" href="?mes=' . $mes . '&amp;atualizar=1">Atualizar</a><span class="total">' . $brl($t['total']) . '</span></form>';
$ok = (string) ($_GET['ok'] ?? '');
if ($ok === 'fatura') {
    $fl = (array) ($_SESSION['faturas'] ?? []);
    unset($_SESSION['faturas']);
    foreach ((array) ($fl['lidas'] ?? []) as $fid) if (($fa = $faturas[$fid] ?? null) && ($fa['tipo'] ?? '') === 'extrato') {
        $conf = (int) ($fa['conferir'] ?? 0);
        echo '<div class="' . ($fa['saldo'] === false ? 'erro' : 'ok') . '"><b>Extrato ' . $h($fa['cartao']) . '</b> · ' . $h(substr($fa['de'], 0, 5) . ' a ' . $fa['ate'])
            . ' · ' . $fa['n'] . ' saídas (' . ($fa['n'] - $conf) . ' classificadas' . ($conf ? ', <a href="#confira">' . $conf . ' para conferir</a>' : '') . ') e ' . $fa['entradas'] . ' entradas'
            . ($fa['saldo'] === true ? ' · o saldo do extrato fecha.' : ($fa['saldo'] === false ? '. O saldo do extrato não fecha com os movimentos lidos: pode ter faltado linha. Se estiver errado, desfaça e envie de novo.' : '.'))
            . ($fa['repetidas'] ? ' ' . $fa['repetidas'] . ' movimentos já estavam lidos e não entraram de novo.' : '')
            . (($fa['pessoa'] ?? '') === '' ? ' Não achei de quem é a conta: o que ficou em dúvida está no "sem dono".' : '') . '</div>';
    } elseif ($fa) {
        $bate = $fa['total'] === null || abs($fa['soma'] - $fa['total']) <= 1;
        $conf = (int) ($fa['conferir'] ?? 0);
        echo '<div class="' . ($bate ? 'ok' : 'erro') . '"><b>' . $h($fa['cartao']) . '</b>' . ($fa['vencimento'] ? ' · vence ' . $h(implode('/', array_reverse(explode('-', $fa['vencimento'])))) : '')
            . ' · ' . $fa['n'] . ' itens: ' . ($fa['n'] - $conf) . ' classificados' . ($conf ? ', <a href="#confira">' . $conf . ' para conferir</a>' : '') . ' · ' . $brl($fa['soma'])
            . ($fa['total'] === null ? '' : ($bate ? ', bate com o total da fatura.' : '. O total da fatura é ' . $brl($fa['total']) . ': confira se faltou linha (ou se há saldo anterior ou juros). Se estiver errado, desfaça e envie de novo.'))
            . (($fa['pessoa'] ?? '') === '' ? ' Não achei de quem é o cartão: o que ficou em dúvida está no "sem dono".' : '') . '</div>';
    }
    foreach ((array) ($fl['erros'] ?? []) as $e) echo '<div class="erro">' . $h($e) . '</div>';
} elseif ($ok !== '') echo '<div class="ok">' . $h(['regra' => 'Regra esquecida.', 'desfeita' => 'Arquivo desfeito.', 'dinheiro' => 'Gasto em dinheiro lançado.', 'apagado' => 'Gasto apagado.', 'receita' => 'Entradas guardadas no "Quem se paga".', 'conferido' => 'Conferido. O que você marcou com "sempre" já vale para as próximas faturas.',
    'tg' => 'Telegram gravado.', 'teste' => 'Mensagem de teste enviada.', 'tg_off' => 'Telegram desligado.'][$ok] ?? 'Guardado. As próximas contas do mesmo fornecedor já vão para o lugar certo.') . '</div>';
if ($msg) echo '<div class="erro">' . $h($msg) . '</div>';
$cartoes = array_values(array_unique(array_column($faturas, 'cartao')));
echo '<div class="acoes"><details class="card"' . ($msg && str_contains($msg, 'fatura') ? ' open' : '') . '><summary><b>Enviar faturas e extratos</b></summary><form method="post" enctype="multipart/form-data" class="form" id="fat" data-espera="Lendo… (até 1 minuto cada arquivo)">' . $csrf
    . '<input type="hidden" name="op" value="fatura"><label class="solta" id="solta"><input type="file" name="pdf[]" accept=".pdf,.ofx,.csv,.txt,application/pdf" multiple id="pdfs"><b>Arraste as faturas e os extratos aqui</b><span>PDF, OFX ou CSV · ou toque para escolher (um ou vários)</span></label>'
    . '<div id="lista"></div><label>Senha do PDF (só se o banco pôs senha)<input type="password" name="senha" autocomplete="off"></label>'
    . '<button disabled id="ler">Ler</button><p class="dica">A IA vê se é fatura ou extrato, de que banco e de quem é, e classifica os gastos: o que ela tem certeza já entra no lugar; a dúvida vai para "Confira". A fatura entra no mês do vencimento; o extrato, cada movimento no mês dele, e as entradas vão para "Entradas sem dono". O pagamento da fatura e o dinheiro que só passou de uma conta sua para outra saem da conta sozinhos.</p></form>'
    . '<script>(()=>{const f=document.getElementById("fat"),inp=document.getElementById("pdfs"),z=document.getElementById("solta"),lista=document.getElementById("lista"),ler=document.getElementById("ler");'
    . 'let dt=new DataTransfer();const desenha=()=>{lista.innerHTML="";[...dt.files].forEach((a,i)=>{const d=document.createElement("div");d.className="arq";const n=document.createElement("span");n.className="n";n.textContent=a.name;const x=document.createElement("button");x.type="button";x.className="x";x.textContent="×";x.ariaLabel="Tirar "+a.name;x.onclick=()=>{const m=new DataTransfer();[...dt.files].forEach((b,j)=>{if(j!==i)m.items.add(b)});dt=m;inp.files=dt.files;desenha()};d.append(n,x);lista.append(d)});ler.disabled=!dt.files.length;ler.textContent=dt.files.length>1?"Ler os "+dt.files.length+" arquivos":"Ler o arquivo"};'
    . 'const junta=fl=>{[...fl].filter(a=>/\\.(pdf|ofx|csv|txt)$/i.test(a.name)).forEach(a=>{if(![...dt.files].some(b=>b.name===a.name&&b.size===a.size))dt.items.add(a)});inp.files=dt.files;desenha()};'
    . 'inp.addEventListener("change",()=>junta(inp.files));["dragenter","dragover"].forEach(t=>z.addEventListener(t,e=>{e.preventDefault();z.classList.add("em")}));["dragleave","drop"].forEach(t=>z.addEventListener(t,e=>{e.preventDefault();z.classList.remove("em")}));z.addEventListener("drop",e=>junta(e.dataTransfer.files));'
    . 'addEventListener("dragover",e=>e.preventDefault());addEventListener("drop",e=>{if(!z.contains(e.target)){e.preventDefault();f.closest("details").open=true;junta(e.dataTransfer.files)}})})()</script></details>'
    . '<details class="card"><summary><b>Lançar gasto em dinheiro</b></summary><form method="post" class="form">' . $csrf . '<input type="hidden" name="op" value="dinheiro">'
    . '<label>Dia<input type="date" name="data" required value="' . ($mes === date('Y-m') ? date('Y-m-d') : "$mes-01") . '" max="' . date('Y-m-d') . '"></label>'
    . '<label>O que foi<input name="descricao" required maxlength="80" placeholder="ex.: Feira de sábado"></label><label>Valor (R$)<input name="valor" inputmode="decimal" required placeholder="0,00"></label>'
    . '<label>De quem é<select name="destino" required>' . $opcoes() . '</select></label><button>Lançar</button></form></details></div>';
if ($aviso) echo '<div class="erro">' . $h($aviso) . '</div>';
if (($p['banco']['erro'] ?? '') !== '') echo '<div class="erro">Banco Inter: ' . $h($p['banco']['erro']) . '</div>';

$conf = array_filter($extras, fn($l) => isset($l['confira']));
$pelaIa = array_filter($extras, fn($l) => isset($l['ia']) && ($itens[$l['id']] ?? '') === $l['ia']);
if ($conf || $pelaIa) {
    $linhaC = function (array $l, string $sel) use ($h, $brl, $opcoes) {
        $id = $h($l['id']);
        return '<div class="l"><span>' . $h(central_nome($l)) . '<small>' . $h($l['data'] . ' · ' . $l['historico']) . '</small></span><b>' . $brl((float) $l['valor']) . '</b>'
            . '<select name="destino[' . $id . ']" aria-label="De quem é ' . $h(central_nome($l)) . '">' . $opcoes($sel) . '</select><input type="hidden" name="antes[' . $id . ']" value="' . $h($sel) . '">'
            . '<label><input type="checkbox" name="sempre[' . $id . ']" value="1" checked> sempre</label></div>';
    };
    echo '<form method="post" class="card sem" id="confira">' . $csrf . '<input type="hidden" name="op" value="conferir"><div class="cab"><span>Confira · ' . count($conf) . '</span><small>itens das faturas e extratos</small></div>';
    if ($conf) {
        echo '<p class="dica">A IA ficou em dúvida. Já marquei o palpite dela; enquanto você não confirma, o valor conta no genérico de quem tem o cartão.</p>';
        foreach ($conf as $l) echo $linhaC($l, $l['confira'] !== '' ? $l['confira'] : (string) ($itens[$l['id']] ?? ''));
    } else echo '<p class="dica">Nada em dúvida.</p>';
    if ($pelaIa) {
        echo '<details><summary>Os ' . count($pelaIa) . ' que a IA classificou sozinha (troque se algum estiver errado)</summary>';
        foreach ($pelaIa as $l) echo $linhaC($l, $l['ia']);
        echo '</details>';
    }
    echo '<p style="margin:12px 0 0"><button>Guardar</button></p></form>';
}
if ($t['sem_dono']) {
    echo '<form method="post" class="card sem"><div class="cab"><span>Sem dono · ' . count($t['sem_dono']) . '</span><small>' . $brl(array_sum(array_column($t['sem_dono'], 'valor'))) . ' do Inter, dos cartões e dos extratos</small></div>'
        . '<p class="dica">De quem é cada uma? Com "sempre", o fornecedor fica aprendido para os próximos meses. Pousada: o que sai do Inter o painel dela já conta (não soma de novo); do cartão e do dinheiro soma aqui.</p>'
        . '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '"><input type="hidden" name="op" value="decidir"><input type="hidden" name="mes" value="' . $mes . '">';
    usort($t['sem_dono'], fn($a, $b) => [$a['historico'], $a['data']] <=> [$b['historico'], $b['data']]);
    foreach ($t['sem_dono'] as $s) {
        $id = $h($s['id']);
        echo '<div class="l"><span>' . $h(central_nome($s)) . '<small>' . $h($s['data'] . ' · ' . $s['historico']) . '</small></span><b>' . $brl((float) $s['valor']) . '</b>'
            . '<select name="destino[' . $id . ']" aria-label="Centro de ' . $h(central_nome($s)) . '">' . $opcoes((string) ($s['padrao'] ?? '')) . '</select>'
            . '<label><input type="checkbox" name="sempre[' . $id . ']" value="1" checked> sempre</label><input type="hidden" name="nome[' . $id . ']" value="' . $h(central_nome($s)) . '"></div>';
    }
    echo '<p style="margin:12px 0 0"><button>Guardar</button></p></form>';
}

$res = fn(?float $v) => $v === null ? '<span class="dica">—</span>' : '<b class="' . ($v < 0 ? 'neg' : 'pos') . '">' . $brl($v) . '</b>';
echo '<section class="card" id="quem"><div class="cab"><span>Quem se paga</span><small>receita − custo do mês</small></div><table class="qp"><tr><th></th><th>Receita</th><th>Custo</th><th>Resultado</th></tr>';
foreach ($qp['negocios'] as $n => $x) echo '<tr><td><i style="background:' . $cores[$n] . '"></i>' . $h(CENTROS[$n]) . '</td><td>'
    . ($x['sem_receita'] ? '<span class="dica">só custos</span>' : ($x['receita'] === null ? '<span class="dica">sem dado</span>' : $brl($x['receita']))) . '</td><td>' . $brl($x['custo']) . '</td><td>' . $res($x['resultado']) . '</td></tr>';
echo '<tr class="sep"><td colspan="3">Soma dos negócios</td><td>' . $res($qp['soma']) . '</td></tr>'
    . '<tr><td colspan="3">− Tecnologia (custo comum de todos)</td><td>' . $brl($qp['tecnologia']) . '</td></tr>'
    . '<tr class="sep"><td colspan="3">Sobra para a casa</td><td>' . $res($qp['sobra']) . '</td></tr>'
    . '<tr class="casa oculto"><td colspan="3">− Casa <button type="button" class="olho" onclick="this.closest(\'tr\').classList.toggle(\'oculto\');this.closest(\'table\').querySelector(\'.fim\').classList.toggle(\'oculto\')" aria-label="Mostrar ou esconder os valores da casa">👁</button></td><td class="v">' . $brl($qp['casa']) . '</td></tr>'
    . '<tr class="sep fim oculto"><td colspan="3"><b>No fim do mês</b></td><td class="v">' . $res($qp['final']) . '</td></tr></table>'
    . '<p class="dica" style="margin:8px 0 0">Pousada: o faturamento do painel dela (as noites do mês). Veterinária: os pagamentos recebidos no TechVet. Galeria: as entradas (do Inter e dos extratos) que você marca abaixo.'
    . ($qp['faltou'] ? ' Negócio "sem dado" fica fora da soma.' : '') . '</p>';
if ($vetErro !== '') echo '<div class="erro" style="margin:8px 0 0">' . $h($vetErro) . '</div>';
if ($rc['sem_dono']) {
    echo '<details' . (isset($_GET['entradas']) ? ' open' : '') . '><summary>Entradas sem dono · ' . count($rc['sem_dono']) . ' (' . $brl(array_sum(array_column($rc['sem_dono'], 'valor'))) . ')</summary>'
        . '<form method="post" class="sem" style="padding:8px 0 0"><p class="dica">Do Inter, a maioria é Pix de hóspede, que já está no faturamento da pousada. Marque os aluguéis da Galeria e o que for receita de um negócio; o resto, "Não é receita". Com "sempre", o nome fica aprendido. Dinheiro que só passou de uma conta sua para outra sai sozinho.</p>'
        . $csrf . '<input type="hidden" name="op" value="receita">';
    foreach ($rc['sem_dono'] as $e) {
        $id = $h($e['id']);
        echo '<div class="l"><span>' . $h(central_nome($e)) . '<small>' . $h($e['data'] . ' · ' . $e['historico']) . '</small></span><b>' . $brl((float) $e['valor']) . '</b><select name="destino[' . $id . ']" aria-label="De quem é a entrada de ' . $h(central_nome($e)) . '"><option value="">Deixar</option>'
            . implode('', array_map(fn($k, $v) => '<option value="' . $k . '">' . $h($v) . '</option>', array_keys(RECEITA_DESTINOS), RECEITA_DESTINOS))
            . '</select><label><input type="checkbox" name="sempre[' . $id . ']" value="1" checked> sempre</label><input type="hidden" name="nome[' . $id . ']" value="' . $h(central_nome($e)) . '"></div>';
    }
    echo '<p style="margin:12px 0 0"><button>Guardar</button></p></form></details>';
}
echo '</section>';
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
    if ($k === 'pousada') echo '<p class="dica" style="margin:0 0 6px">A soma da aba Custos do painel da pousada' . ($t['na_pousada'][0] ? ' (inclui ' . $t['na_pousada'][0] . ' saída(s) do Inter que ele já conta)' : '')
        . ($t['pousada_extra'][0] ? ', mais ' . $brl($t['pousada_extra'][1]) . ' pagos no cartão ou em dinheiro' : '') . '.</p>';
    if (!$c['linhas']) echo '<p class="dica" style="margin:0">' . ($k === 'casa' ? 'Entra pela fatura do cartão, pelo gasto em dinheiro ou pelo "sem dono".' : 'Nada neste mês.') . '</p>';
    $lin = fn($l) => '<div class="l"><span>' . $h($l['nome']) . '<small>' . $h($l['detalhe']) . '</small></span><b>' . $brl($l['valor']) . '</b></div>';
    echo implode('', array_map($lin, array_slice($c['linhas'], 0, 5)));
    if (count($c['linhas']) > 5) echo '<details><summary>Mais ' . (count($c['linhas']) - 5) . '</summary>' . implode('', array_map($lin, array_slice($c['linhas'], 5))) . '</details>';
    echo '</section>';
}
echo '</div>';
if ($t['ignorado'][0]) echo '<p class="dica">Fora da conta: ' . $t['ignorado'][0] . ' saída(s) marcadas como "não é custo" (' . $brl($t['ignorado'][1]) . ')' . ($pagFatura ? ', das quais ' . count($pagFatura) . ' pagamento(s) de fatura achado(s) sozinho' : '') . '.'
    . ($transf ? ' ' . count($transf) . ' movimento(s) entre as suas contas também ficaram fora, sozinhos.' : '') . '</p>';
$doMes = array_filter($faturas, fn($f) => in_array($mes, $f['meses'] ?? [$f['mes']], true));
$dinheiro = array_filter($extras, fn($l) => ($l['origem'] ?? '') === 'dinheiro');
if ($doMes || $dinheiro) {
    echo '<details class="card"><summary>Faturas, extratos e dinheiro deste mês (' . (count($doMes) + count($dinheiro)) . ')</summary>';
    foreach ($doMes as $fid => $f) echo '<form method="post" class="l">' . $csrf . '<input type="hidden" name="op" value="desfazer"><input type="hidden" name="fatura" value="' . $h($fid) . '">'
        . '<span>' . (($f['tipo'] ?? '') === 'extrato' ? 'Extrato ' : 'Cartão ') . $h($f['cartao']) . '<small>' . $f['n'] . (($f['tipo'] ?? '') === 'extrato' ? ' saídas e ' . $f['entradas'] . ' entradas · ' . $h($f['de'] . ' a ' . $f['ate']) : ' lançamentos')
        . ($f['vencimento'] ? ' · vence ' . $h(implode('/', array_reverse(explode('-', $f['vencimento'])))) : '')
        . ($f['total'] !== null && abs($f['soma'] - $f['total']) > 1 ? ' · total da fatura ' . $brl($f['total']) : '') . '</small></span><b>' . $brl($f['soma']) . '</b>'
        . '<button class="sec" onclick="return confirm(\'Tirar este arquivo e todas as linhas dele?\')">Desfazer</button></form>';
    foreach ($dinheiro as $l) echo '<form method="post" class="l">' . $csrf . '<input type="hidden" name="op" value="apagar"><input type="hidden" name="id" value="' . $h($l['id']) . '">'
        . '<span>' . $h($l['descricao']) . '<small>' . $h($l['data'] . ' · dinheiro · ' . central_rotulo((string) ($itens[$l['id']] ?? ''))) . '</small></span><b>' . $brl((float) $l['valor']) . '</b>'
        . '<button class="sec" onclick="return confirm(\'Apagar este gasto?\')">Apagar</button></form>';
    echo '</details>';
}

$alerta = $radar['aumentos'] || $radar['repetidas'];
echo '<details class="card radar"' . ($alerta ? ' open' : '') . '><summary><b>Assinaturas</b> · ' . $brl($radar['mensal']) . ' por mês · ' . $brl($radar['mensal'] * 12) . ' por ano</summary>';
foreach ($radar['repetidas'] as $a) echo '<div class="l alerta"><span>⚠ ' . $h($a['nome']) . '<small>cobrou ' . $a['vezes'] . ' vezes o mesmo valor neste mês: confira se não é em dobro</small></span><b>' . $brl($a['valor']) . '</b></div>';
$subiu = array_column($radar['aumentos'], null, 'chave');
foreach ($radar['assinaturas'] as $a) {
    $x = $subiu[$a['chave']] ?? null;
    echo '<div class="l' . ($x ? ' alerta' : '') . '"><span>' . ($x ? '📈 ' : '') . $h($a['nome']) . '<small>' . $h($a['centro']) . ($x ? ' · subiu de ' . $brl($x['de']) : '') . ' · ' . $brl($a['anual']) . ' por ano</small></span><b>' . $brl($a['valor']) . '</b></div>';
}
if (!$radar['assinaturas']) echo '<p class="dica">Nenhuma ainda. Assinatura = o mesmo fornecedor em dois meses seguidos, com valor parecido; aparece quando houver dois meses de Inter e de faturas.</p>';
echo '</details>';

echo '<details class="card" id="telegram"' . (in_array($ok, ['tg', 'teste', 'tg_off'], true) || str_contains($msg, 'Telegram') || str_contains($msg, 'mensagem') ? ' open' : '') . '><summary><b>Avisos no Telegram</b> · '
    . (!empty($cfg['tg_chat']) ? 'ligados (@' . $h($cfg['tg_bot']) . ')' : 'desligados') . '</summary>';
if (empty($cfg['tg_token'])) echo '<form method="post" class="form">' . $csrf . '<input type="hidden" name="op" value="tg_token"><ol class="dica"><li>No Telegram, abra o <b>@BotFather</b> e mande <b>/newbot</b>.</li>'
    . '<li>Dê um nome (ex.: Custos AET) e um usuário terminado em "bot" (ex.: custos_aet_bot).</li><li>Copie o token que ele manda (a linha com números, dois-pontos e letras) e cole aqui.</li></ol>'
    . '<label>Token do bot<input name="token" required autocomplete="off"></label><button>Gravar</button></form>';
elseif (empty($cfg['tg_chat'])) echo '<form method="post" class="form">' . $csrf . '<input type="hidden" name="op" value="tg_chat"><p>Agora abra <a href="https://t.me/' . $h($cfg['tg_bot']) . '" target="_blank" rel="noopener">@' . $h($cfg['tg_bot'])
    . '</a> no Telegram e toque em <b>Começar</b>. Depois toque aqui:</p><button>Já mandei, conferir</button></form>';
else echo '<p class="dica">Chegam no seu chat com @' . $h($cfg['tg_bot']) . ': assinatura nova, aumento de preço e cobrança repetida, quando você envia uma fatura ou o banco é lido (todo dia de manhã).</p>'
    . '<form method="post" style="display:inline">' . $csrf . '<input type="hidden" name="op" value="tg_teste"><button class="sec">Mandar teste</button></form> '
    . '<form method="post" style="display:inline">' . $csrf . '<input type="hidden" name="op" value="tg_desligar"><button class="sec" onclick="return confirm(\'Desligar os avisos?\')">Desligar</button></form>';
echo '</details>';

if ($regras) {
    echo '<details class="card"><summary>Fornecedores aprendidos (' . count($regras) . ')</summary>';
    foreach ($regras as $k => $d) echo '<form method="post" class="l"><span>' . $h($k) . '<small>' . $h(central_rotulo((string) $d)) . '</small></span><input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">'
        . '<input type="hidden" name="op" value="esquecer"><input type="hidden" name="mes" value="' . $mes . '"><input type="hidden" name="regra" value="' . $h($k) . '"><button class="sec">Esquecer</button></form>';
    echo '</details>';
}
echo '<p class="dica">Pousada vem do painel dela; Tecnologia soma o que lá está como "Fora da pousada" e o que saiu do Inter. <a href="?sair=1">Sair</a></p></main></body></html>';
