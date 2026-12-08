<?php
declare(strict_types=1);
// Central de custos da AET Solidez (aetsolidez.com.br/custos/). Fase 1: os seis centros, o custo da pousada (painel dela, porta
// admin/central_api.php), o Banco Inter, as faturas e os extratos numa lista só, com a escolha na linha e as regras. Senha própria, criada pelo link de convite.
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
        . '.chips{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:10px 0}.chips .rot{font-size:12px;color:var(--muted);min-width:64px}'
        . '.chip{display:inline-block;padding:5px 10px;border:1px solid var(--line);border-radius:10px;text-decoration:none;font-size:14px;background:#fff}.chip small{display:block;color:var(--muted);font-size:12px}.chip small i{font-style:normal;color:#8a5a00}'
        . '.chip>i{display:inline-block;width:8px;height:8px;border-radius:2px;background:var(--cor);margin-right:6px}.chip.on{border-color:var(--ink);box-shadow:inset 0 0 0 1px var(--ink);background:var(--bg)}'
        . '.filtro{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:6px 0 10px}.aba{padding:6px 12px;border-radius:20px;border:1px solid var(--line);text-decoration:none;font-size:14px;background:#fff}.aba.on{background:var(--ink);color:#fff;border-color:var(--ink)}.filtro input{margin-left:auto;min-width:180px}'
        . '.lin{display:grid;grid-template-columns:46px minmax(0,1fr) auto 250px 68px 76px;gap:8px;align-items:center;padding:6px 4px;border-top:1px solid var(--line);font-size:14px;scroll-margin-top:80px}'
        . '.lin .d{color:var(--muted);font-size:13px}.lin .n{overflow-wrap:anywhere}.lin .n small{display:block;color:var(--muted);font-size:12px}.lin .v{white-space:nowrap;text-align:right}.lin.ent .v{color:#2b7a46}.lin select{width:100%;padding:6px 8px}'
        . '.lin .s{font-size:12px;color:var(--muted);white-space:nowrap}.lin .m{font-size:12px;color:var(--muted);text-align:right}.lin .m.alto{color:#8a5a00;font-weight:600}.lin.conf{background:var(--areia)}.lin:target{outline:2px solid var(--ink);border-radius:6px}'
        . '.esconde .lin.casa .v,.esconde .chip.casa .v,.esconde .partes.v{filter:blur(6px)}.lin.regra{grid-template-columns:62px minmax(0,1fr) 250px auto}.painel{margin:0 0 10px}'
        . '.regra-nova{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin:10px 0}.regra-nova label{display:flex;flex-direction:column;font-size:13px;color:var(--muted);gap:4px}'
        . '@media(max-width:900px){.lin{grid-template-columns:42px minmax(0,1fr) auto}.lin .e{grid-column:1/-1}.lin .s{grid-column:1/3}.lin.regra{grid-template-columns:56px minmax(0,1fr)}.filtro input{margin-left:0;width:100%}}'
        . '</style><script>addEventListener("submit",e=>{const t=e.target.dataset.espera,b=e.target.querySelector("button:not([type=button])");if(b)setTimeout(()=>{b.disabled=true;if(t)b.textContent=t})})</script></head><body><main>';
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
$op = $post ? (string) ($_POST['op'] ?? '') : '';
$voltar = function (string $q): never { header('Location: /custos/?' . $q, true, 303); exit; };
// os filtros da lista, iguais no GET e na volta de um POST (só valores conhecidos)
$filtroDe = function (array $f) use ($mes): array {
    $ver = (string) ($f['ver'] ?? '');
    $neg = (string) ($f['neg'] ?? '');
    return ['mes' => $mes] + array_filter(['ver' => in_array($ver, ['classificar', 'saidas', 'entradas', 'tudo'], true) ? $ver : '',
        'conta' => mb_substr((string) ($f['conta'] ?? ''), 0, 80), 'neg' => isset(CENTROS[$neg]) || $neg === 'transf' ? $neg : '', 'q' => mb_substr(trim((string) ($f['q'] ?? '')), 0, 60)]);
};
// regra nova ou mudada: o que a IA classificou (ou deixou em dúvida) e a regra agora cobre passa a seguir a regra
$seguirRegras = function () use (&$regras, &$itens): int {
    $lanc = central_ler('lancamentos');
    $n = 0;
    foreach ($lanc as $id => $l) {
        if (!isset($l['ia']) && !isset($l['confira'])) continue;
        if (central_regra($regras, central_norm(central_nome($l))) === '') continue;
        unset($lanc[$id]['ia'], $lanc[$id]['confira'], $itens[$id]);
        $n++;
    }
    if ($n) { central_gravar('lancamentos', $lanc); central_gravar('itens', $itens); }
    return $n;
};
if ($op === 'linha') {  // a escolha numa linha da lista: saída = de quem é o custo; entrada = de quem é a receita. "Sempre" = regra do nome
    $id = (string) ($_POST['id'] ?? '');
    $dest = (string) ($_POST['destino'] ?? '');
    $sempre = !empty($_POST['sempre']);
    $k = central_norm((string) ($_POST['nome'] ?? ''));
    if ($id !== '' && ($_POST['tipo'] ?? '') === 'entrada' && isset(RECEITA_DESTINOS[$dest])) {
        $rc = central_ler('receitas') + ['regras' => [], 'itens' => []];
        if ($sempre && $k !== '') $rc['regras'][$k] = $dest;
        $rc['itens'][$id] = $dest;  // a linha escolhida fica decidida (vale mais que a transferência achada sozinha)
        central_gravar('receitas', $rc);
    } elseif ($id !== '' && central_destino_ok($dest)) {
        if ($sempre && $k !== '') $regras[$k] = $dest;
        $itens[$id] = $dest;
        $lanc = central_ler('lancamentos');
        if (isset($lanc[$id])) { unset($lanc[$id]['confira'], $lanc[$id]['ia']); central_gravar('lancamentos', $lanc); }
        central_gravar('regras', $regras);
        central_gravar('itens', $itens);
        if ($sempre) $seguirRegras();
    }
    parse_str((string) ($_POST['volta'] ?? ''), $f);
    $voltar(http_build_query($filtroDe($f)) . '#l-' . rawurlencode($id));
}
if ($op === 'regra_nova') {  // "contém": vale para todo nome que tenha estas palavras
    $txt = central_norm((string) ($_POST['texto'] ?? ''));
    $dest = (string) ($_POST['destino'] ?? '');
    if (mb_strlen($txt) < 3) $msg = 'Escreva pelo menos 3 letras do nome (ex.: uber, mercado livre).';
    elseif (($_POST['tipo'] ?? '') === 'entrada') {
        if (!isset(RECEITA_DESTINOS[$dest])) $msg = 'Escolha de quem é a entrada.';
        else { $rc = central_ler('receitas') + ['regras' => [], 'itens' => []]; $rc['regras']["~$txt"] = $dest; central_gravar('receitas', $rc); $voltar("mes=$mes&ok=regra_nova#regras"); }
    } elseif (!central_destino_ok($dest)) $msg = 'Escolha de quem é o gasto.';
    else { $regras["~$txt"] = $dest; central_gravar('regras', $regras); $voltar("mes=$mes&ok=regra_nova&n=" . $seguirRegras() . '#regras'); }
}
if ($op === 'regra') {  // mudar o destino de uma regra ou esquecê-la (destino vazio)
    $chave = (string) ($_POST['chave'] ?? '');
    $dest = empty($_POST['esquecer']) ? (string) ($_POST['destino'] ?? '') : '';
    if ($dest === '' && empty($_POST['esquecer'])) $voltar("mes=$mes#regras");  // "Escolher…" no seletor não apaga a regra
    if (($_POST['tipo'] ?? '') === 'entrada') {
        $rc = central_ler('receitas') + ['regras' => [], 'itens' => []];
        if ($dest === '') unset($rc['regras'][$chave]); elseif (isset(RECEITA_DESTINOS[$dest]) && isset($rc['regras'][$chave])) $rc['regras'][$chave] = $dest;
        central_gravar('receitas', $rc);
    } else {
        if ($dest === '') unset($regras[$chave]); elseif (central_destino_ok($dest) && isset($regras[$chave])) $regras[$chave] = $dest;
        central_gravar('regras', $regras);
        if ($dest !== '') $seguirRegras();
    }
    $voltar("mes=$mes&ok=" . ($dest === '' ? 'regra' : 'regra_mudou') . '#regras');
}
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
    return $o . '</optgroup>' . $op(NAO_E_CUSTO, 'Transferência / não é custo (pagamento da fatura, investimento)');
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
            . ' · ' . $fa['n'] . ' saídas (' . ($fa['n'] - $conf) . ' classificadas' . ($conf ? ', <a href="?mes=' . $mes . '&amp;ver=classificar#livro">' . $conf . ' para conferir</a>' : '') . ') e ' . $fa['entradas'] . ' entradas'
            . ($fa['saldo'] === true ? ' · o saldo do extrato fecha.' : ($fa['saldo'] === false ? '. O saldo do extrato não fecha com os movimentos lidos: pode ter faltado linha. Se estiver errado, desfaça e envie de novo.' : '.'))
            . ($fa['repetidas'] ? ' ' . $fa['repetidas'] . ' movimentos já estavam lidos e não entraram de novo.' : '')
            . (($fa['pessoa'] ?? '') === '' ? ' Não achei de quem é a conta: o que ficou em dúvida está em "A classificar".' : '') . '</div>';
    } elseif ($fa) {
        $bate = $fa['total'] === null || abs($fa['soma'] - $fa['total']) <= 1;
        $conf = (int) ($fa['conferir'] ?? 0);
        echo '<div class="' . ($bate ? 'ok' : 'erro') . '"><b>' . $h($fa['cartao']) . '</b>' . ($fa['vencimento'] ? ' · vence ' . $h(implode('/', array_reverse(explode('-', $fa['vencimento'])))) : '')
            . ' · ' . $fa['n'] . ' itens: ' . ($fa['n'] - $conf) . ' classificados' . ($conf ? ', <a href="?mes=' . $mes . '&amp;ver=classificar#livro">' . $conf . ' para conferir</a>' : '') . ' · ' . $brl($fa['soma'])
            . ($fa['total'] === null ? '' : ($bate ? ', bate com o total da fatura.' : '. O total da fatura é ' . $brl($fa['total']) . ': confira se faltou linha (ou se há saldo anterior ou juros). Se estiver errado, desfaça e envie de novo.'))
            . (($fa['pessoa'] ?? '') === '' ? ' Não achei de quem é o cartão: o que ficou em dúvida está em "A classificar".' : '') . '</div>';
    }
    foreach ((array) ($fl['erros'] ?? []) as $e) echo '<div class="erro">' . $h($e) . '</div>';
} elseif ($ok !== '') echo '<div class="ok">' . $h(['regra' => 'Regra esquecida.', 'desfeita' => 'Arquivo desfeito.', 'dinheiro' => 'Gasto em dinheiro lançado.', 'apagado' => 'Gasto apagado.', 'regra_nova' => 'Regra criada.' . (($n = (int) ($_GET['n'] ?? 0)) ? " $n lançamento(s) que a IA tinha classificado passaram a seguir a regra." : ''), 'regra_mudou' => 'Regra mudada.',
    'tg' => 'Telegram gravado.', 'teste' => 'Mensagem de teste enviada.', 'tg_off' => 'Telegram desligado.'][$ok] ?? 'Guardado. As próximas contas do mesmo fornecedor já vão para o lugar certo.') . '</div>';
if ($msg) echo '<div class="erro">' . $h($msg) . '</div>';
$cartoes = array_values(array_unique(array_column($faturas, 'cartao')));
echo '<div class="acoes"><details class="card"' . ($msg && str_contains($msg, 'fatura') ? ' open' : '') . '><summary><b>Enviar faturas e extratos</b></summary><form method="post" enctype="multipart/form-data" class="form" id="fat" data-espera="Lendo… (até 1 minuto cada arquivo)">' . $csrf
    . '<input type="hidden" name="op" value="fatura"><label class="solta" id="solta"><input type="file" name="pdf[]" accept=".pdf,.ofx,.csv,.txt,application/pdf" multiple id="pdfs"><b>Arraste as faturas e os extratos aqui</b><span>PDF, OFX ou CSV · ou toque para escolher (um ou vários)</span></label>'
    . '<div id="lista"></div><label>Senha do PDF (só se o banco pôs senha)<input type="password" name="senha" autocomplete="off"></label>'
    . '<button disabled id="ler">Ler</button><p class="dica">A IA vê se é fatura ou extrato, de que banco e de quem é, e classifica os gastos: o que ela tem certeza já entra no lugar; a dúvida vai para "A classificar". A fatura entra no mês do vencimento; o extrato, cada movimento no mês dele, e as entradas também entram na lista. O pagamento da fatura e o dinheiro que só passou de uma conta sua para outra saem da conta sozinhos.</p></form>'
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

$res = fn(?float $v) => $v === null ? '<span class="dica">—</span>' : '<b class="' . ($v < 0 ? 'neg' : 'pos') . '">' . $brl($v) . '</b>';
echo '<section class="card" id="quem"><div class="cab"><span>Quem se paga</span><small>receita − custo do mês</small></div><table class="qp"><tr><th></th><th>Receita</th><th>Custo</th><th>Resultado</th></tr>';
foreach ($qp['negocios'] as $n => $x) echo '<tr><td><i style="background:' . $cores[$n] . '"></i>' . $h(CENTROS[$n]) . '</td><td>'
    . ($x['sem_receita'] ? '<span class="dica">só custos</span>' : ($x['receita'] === null ? '<span class="dica">sem dado</span>' : $brl($x['receita']))) . '</td><td>' . $brl($x['custo']) . '</td><td>' . $res($x['resultado']) . '</td></tr>';
echo '<tr class="sep"><td colspan="3">Soma dos negócios</td><td>' . $res($qp['soma']) . '</td></tr>'
    . '<tr><td colspan="3">− Tecnologia (custo comum de todos)</td><td>' . $brl($qp['tecnologia']) . '</td></tr>'
    . '<tr class="sep"><td colspan="3">Sobra para a casa</td><td>' . $res($qp['sobra']) . '</td></tr>'
    . '<tr class="casa oculto"><td colspan="3">− Casa <button type="button" class="olho" onclick="this.closest(\'tr\').classList.toggle(\'oculto\');this.closest(\'table\').querySelector(\'.fim\').classList.toggle(\'oculto\')" aria-label="Mostrar ou esconder os valores da casa">👁</button></td><td class="v">' . $brl($qp['casa']) . '</td></tr>'
    . '<tr class="sep fim oculto"><td colspan="3"><b>No fim do mês</b></td><td class="v">' . $res($qp['final']) . '</td></tr></table>'
    . '<p class="dica" style="margin:8px 0 0">Pousada: o faturamento do painel dela (as noites do mês). Veterinária: os pagamentos recebidos no TechVet. Galeria: as entradas que você marca na lista abaixo.'
    . ($qp['faltou'] ? ' Negócio "sem dado" fica fora da soma.' : '') . '</p>';
if ($vetErro !== '') echo '<div class="erro" style="margin:8px 0 0">' . $h($vetErro) . '</div>';
echo '</section>';

// ---------- Lançamentos: uma lista só (Inter, cartões, extratos e dinheiro), com a escolha na própria linha ----------
$livro = central_livro($p, $mes, $regras, $itens, $transf, $pagFatura, $extras, ['itens' => $rcDados['itens'] + $transf, 'regras' => $rcDados['regras']]);
$contas = central_contas($livro);
$aClassificar = count(array_filter($livro, fn($l) => $l['conferir']));
$f = $filtroDe($_GET);
$f['ver'] ??= $aClassificar ? 'classificar' : 'tudo';
$url = fn(array $muda) => '?' . $h(http_build_query(array_filter($muda + $f, fn($v) => $v !== null && $v !== '')));
$doNeg = fn(string $d, string $neg) => $neg === 'transf' ? $d === NAO_E_CUSTO : ($neg === 'casa' ? str_starts_with($d, 'casa:') : $d === $neg);
$ver = array_filter($livro, function ($l) use ($f, $doNeg) {
    if ($f['ver'] === 'classificar' && !$l['conferir']) return false;
    if ($f['ver'] === 'saidas' && $l['valor'] > 0 || $f['ver'] === 'entradas' && $l['valor'] < 0) return false;
    if (isset($f['conta']) && $l['conta'] !== $f['conta']) return false;
    if (isset($f['neg']) && !$doNeg($l['destino'], $f['neg'])) return false;
    return !isset($f['q']) || str_contains(central_norm($l['descricao'] . ' ' . $l['detalhe'] . ' ' . $l['conta']), central_norm($f['q']));
});
$recOpcoes = function (string $sel) use ($h) {
    $o = '<option value="">Escolher…</option>';
    foreach (RECEITA_DESTINOS as $k => $n) $o .= '<option value="' . $k . '"' . ($k === $sel ? ' selected' : '') . '>' . $h($k === 'ignorar' ? 'Transferência / não é receita' : $n) . '</option>';
    return $o;
};
$marca = ['ia' => 'IA', 'regra' => 'regra', 'auto' => 'auto', 'painel' => 'painel', 'duvida' => 'a conferir', 'voce' => ''];
$volta = $h(http_build_query($f));

echo '<section class="card esconde" id="livro"><div class="cab"><span>Lançamentos <button type="button" class="olho" onclick="this.closest(\'#livro\').classList.toggle(\'esconde\')" aria-label="Mostrar ou esconder os valores da casa">👁</button></span>'
    . '<small>' . count($livro) . ' no mês' . ($aClassificar ? ' · <a href="' . $url(['ver' => 'classificar', 'conta' => null, 'neg' => null, 'q' => null]) . '#livro">' . $aClassificar . ' a classificar</a>' : '') . '</small></div>';
echo '<div class="chips"><span class="rot">Contas</span>';
foreach ($contas as $nome => $c) echo '<a class="chip' . (($f['conta'] ?? '') === $nome ? ' on' : '') . '" href="' . $url(['conta' => ($f['conta'] ?? '') === $nome ? null : $nome]) . '#livro">' . $h($nome)
    . '<small>' . ($c['saiu'] ? '−' . $brl($c['saiu']) : '') . ($c['saiu'] && $c['entrou'] ? ' · ' : '') . ($c['entrou'] ? '+' . $brl($c['entrou']) : '') . ($c['conferir'] ? ' · <i>' . $c['conferir'] . ' a classificar</i>' : '') . '</small></a>';
echo '</div><div class="chips"><span class="rot">Negócios</span>';
$nTransf = count(array_filter($livro, fn($l) => $l['destino'] === NAO_E_CUSTO));
foreach ([...array_keys(CENTROS), 'transf'] as $k) {
    $on = ($f['neg'] ?? '') === $k;
    echo '<a class="chip' . ($on ? ' on' : '') . ($k === 'casa' ? ' casa' : '') . '" href="' . $url(['neg' => $on ? null : $k]) . '#livro" style="--cor:' . ($cores[$k] ?? '#888') . '"><i></i>' . ($k === 'transf' ? 'Transferências' : $h(CENTROS[$k]))
        . '<small class="v">' . ($k === 'transf' ? $nTransf : $brl($t['centros'][$k]['total'])) . '</small></a>';
}
echo '</div><form method="get" class="filtro">';
foreach (['classificar' => 'A classificar', 'saidas' => 'Saídas', 'entradas' => 'Entradas', 'tudo' => 'Tudo'] as $k => $n) echo '<a class="aba' . ($f['ver'] === $k ? ' on' : '') . '" href="' . $url(['ver' => $k]) . '#livro">' . $n . '</a>';
foreach (array_diff_key($f, ['q' => 1]) as $k => $v) echo '<input type="hidden" name="' . $k . '" value="' . $h($v) . '">';
echo '<input type="search" name="q" value="' . $h($f['q'] ?? '') . '" placeholder="Procurar" aria-label="Procurar na lista"></form>';
if (in_array($f['neg'] ?? '', ['pousada', 'tecnologia', 'casa'], true)) {
    if (($f['neg'] ?? '') === 'casa' && $t['casa']) echo '<div class="partes v">' . implode('', array_map(fn($k, $v) => '<span>' . $h(CASA[$k]) . ' ' . $brl($v) . '</span>', array_keys($t['casa']), $t['casa'])) . '</div>';
    $painel = ($f['neg'] ?? '') === 'pousada' ? (array) ($p['pousada'] ?? []) : (($f['neg'] ?? '') === 'tecnologia' ? (array) ($p['fora'] ?? []) : []);
    if ($painel) {
        echo '<details class="painel"><summary>Do painel da pousada · ' . count($painel) . ' (' . $brl(array_sum(array_column($painel, 'valor'))) . ')</summary>';
        foreach ($painel as $i) echo '<div class="l"><span>' . $h($i['nome']) . '<small>' . $h($i['detalhe'] ?? '') . '</small></span><b>' . $brl((float) $i['valor']) . '</b></div>';
        echo '<p class="dica">Estes vêm da aba Custos do painel da pousada: mude lá.</p></details>';
    }
}
if (!$ver) echo '<p class="dica">' . ($f['ver'] === 'classificar' ? 'Nada a classificar. 🎉' : 'Nada com este filtro.') . '</p>';
foreach ($ver as $l) {
    $id = $h($l['id']);
    $ent = $l['tipo'] === 'entrada';
    $m = $l['destino'] === '' ? 'a classificar' : $marca[$l['por']];
    echo '<form method="post" class="lin' . ($ent ? ' ent' : '') . (str_starts_with($l['destino'], 'casa:') ? ' casa' : '') . ($l['conferir'] ? ' conf' : '') . '" id="l-' . $id . '">'
        . $csrf . '<input type="hidden" name="op" value="linha"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="tipo" value="' . $l['tipo'] . '">'
        . '<input type="hidden" name="nome" value="' . $h($l['descricao']) . '"><input type="hidden" name="volta" value="' . $volta . '">'
        . '<span class="d">' . $h(substr($l['data'], 0, 5)) . '</span><span class="n">' . $h($l['descricao']) . '<small>' . $h(implode(' · ', array_filter([$l['conta'], $l['detalhe']]))) . '</small></span>'
        . '<b class="v">' . ($ent ? '+' : '−') . $brl(abs($l['valor'])) . '</b>'
        . ($l['por'] === 'painel' ? '<span class="e dica">Pousada (o painel dela conta)</span><span></span>'
            : '<select class="e" name="destino" onchange="this.form.submit()" aria-label="De quem é: ' . $h($l['descricao']) . '">' . ($ent ? $recOpcoes($l['destino']) : $opcoes($l['destino'])) . '</select>'
            . '<label class="s" title="Vale para todo lançamento com este nome"><input type="checkbox" name="sempre" value="1" checked> sempre</label>')
        . '<span class="m' . ($l['conferir'] ? ' alto' : '') . '">' . $m . '</span><noscript><button>Ok</button></noscript></form>';
}
echo '<p class="dica" style="margin:10px 0 0">Mudou a escolha, está guardado. Com "sempre", o mesmo nome vai para o mesmo lugar nos próximos meses (e o que a IA tinha classificado com esse nome segue a regra). '
    . 'Transferência entre as suas contas, pagamento da fatura e investimento ficam em "Transferências": não são custo nem receita.</p></section>';

$doMes = array_filter($faturas, fn($f) => in_array($mes, $f['meses'] ?? [$f['mes']], true));
$dinheiro = array_filter($extras, fn($l) => ($l['origem'] ?? '') === 'dinheiro');
if ($doMes || $dinheiro) {
    echo '<details class="card"><summary>Arquivos e dinheiro deste mês (' . (count($doMes) + count($dinheiro)) . ')</summary>';
    foreach ($doMes as $fid => $fa) echo '<form method="post" class="l">' . $csrf . '<input type="hidden" name="op" value="desfazer"><input type="hidden" name="fatura" value="' . $h($fid) . '">'
        . '<span>' . (($fa['tipo'] ?? '') === 'extrato' ? 'Extrato ' : 'Cartão ') . $h($fa['cartao']) . '<small>' . $fa['n'] . (($fa['tipo'] ?? '') === 'extrato' ? ' saídas e ' . $fa['entradas'] . ' entradas · ' . $h($fa['de'] . ' a ' . $fa['ate']) : ' lançamentos')
        . ($fa['vencimento'] ? ' · vence ' . $h(implode('/', array_reverse(explode('-', $fa['vencimento'])))) : '')
        . ($fa['total'] !== null && abs($fa['soma'] - $fa['total']) > 1 ? ' · total da fatura ' . $brl($fa['total']) : '') . '</small></span><b>' . $brl($fa['soma']) . '</b>'
        . '<button class="sec" onclick="return confirm(\'Tirar este arquivo e todas as linhas dele?\')">Desfazer</button></form>';
    foreach ($dinheiro as $l) echo '<form method="post" class="l">' . $csrf . '<input type="hidden" name="op" value="apagar"><input type="hidden" name="id" value="' . $h($l['id']) . '">'
        . '<span>' . $h($l['descricao']) . '<small>' . $h($l['data'] . ' · dinheiro · ' . central_rotulo((string) ($itens[$l['id']] ?? ''))) . '</small></span><b>' . $brl((float) $l['valor']) . '</b>'
        . '<button class="sec" onclick="return confirm(\'Apagar este gasto?\')">Apagar</button></form>';
    echo '</details>';
}

// ---------- Regras: o que vai sozinho para cada lugar ----------
$rcRegras = (array) $rcDados['regras'];
echo '<details class="card" id="regras"' . (in_array($ok, ['regra', 'regra_nova', 'regra_mudou'], true) || str_contains($msg, 'letras') || str_contains($msg, 'Escolha de quem') ? ' open' : '') . '><summary><b>Regras</b> · ' . (count($regras) + count($rcRegras)) . '</summary>'
    . '<form method="post" class="regra-nova">' . $csrf . '<input type="hidden" name="op" value="regra_nova"><label>Quando o nome tiver<input name="texto" required minlength="3" maxlength="60" placeholder="ex.: uber, mercado livre"></label>'
    . '<label>É<select name="tipo" onchange="this.form.destino.innerHTML=this.form.querySelector(\'template[data-t=\'+this.value+\']\').innerHTML"><option value="saida">gasto</option><option value="entrada">entrada</option></select></label>'
    . '<label>De<select name="destino" required>' . $opcoes() . '</select></label><template data-t="saida">' . $opcoes() . '</template><template data-t="entrada">' . $recOpcoes('') . '</template><button>Criar regra</button></form>'
    . '<p class="dica">"Igual a" vem do "sempre" da lista: vale para o nome exato. "Contém" vale para qualquer nome com aquelas palavras; a mais longa ganha. Mudar aqui muda o que vier e o que a IA já tinha classificado.</p>';
$linhaR = function (string $k, string $d, string $tipo) use ($h, $csrf, $opcoes, $recOpcoes) {
    $contem = str_starts_with($k, '~');
    return '<form method="post" class="lin regra">' . $csrf . '<input type="hidden" name="op" value="regra"><input type="hidden" name="tipo" value="' . $tipo . '"><input type="hidden" name="chave" value="' . $h($k) . '">'
        . '<span class="d">' . ($contem ? 'contém' : 'igual a') . '</span><span class="n">' . $h($contem ? substr($k, 1) : $k) . '<small>' . ($tipo === 'entrada' ? 'entrada' : 'gasto') . '</small></span>'
        . '<select class="e" name="destino" onchange="this.form.submit()" aria-label="Destino da regra ' . $h($k) . '">' . ($tipo === 'entrada' ? $recOpcoes($d) : $opcoes($d)) . '</select>'
        . '<button class="sec" name="esquecer" value="1" onclick="return confirm(\'Esquecer esta regra?\')">Esquecer</button></form>';
};
$ordem = function (array $r): array { uksort($r, fn($a, $b) => [!str_starts_with($a, '~'), ltrim($a, '~')] <=> [!str_starts_with($b, '~'), ltrim($b, '~')]); return $r; };
foreach ($ordem($regras) as $k => $d) echo $linhaR((string) $k, (string) $d, 'saida');
foreach ($ordem($rcRegras) as $k => $d) echo $linhaR((string) $k, (string) $d, 'entrada');
if (!$regras && !$rcRegras) echo '<p class="dica">Nenhuma ainda.</p>';
echo '</details>';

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

echo '<p class="dica">Pousada vem do painel dela; Tecnologia soma o que lá está como "Fora da pousada" e o que saiu do Inter. <a href="?sair=1">Sair</a></p></main></body></html>';
