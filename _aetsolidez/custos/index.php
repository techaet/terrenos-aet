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
        . 'details summary{cursor:pointer;color:var(--muted);font-size:14px;margin-top:4px}.dica{color:var(--muted);font-size:14px}.grupo{margin:16px 0 4px;font-size:15px}'
        . '.sem{background:var(--areia);border-color:var(--areia-b)}.sem .l{align-items:center;flex-wrap:wrap}.sem .l span{flex:1;min-width:180px}.sem select{max-width:100%}.sem label{font-size:13px;color:var(--muted);white-space:nowrap}'
        . '.ok{background:#e8f4ec;border:1px solid #b9dcc4;padding:10px 14px;border-radius:10px;margin-bottom:14px}.erro{background:#fbeaea;border:1px solid #e6b8b8;color:var(--erro);padding:10px 14px;border-radius:10px;margin-bottom:14px}'
        . '.partes{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}.partes span{background:var(--bg);border-radius:20px;padding:3px 10px;font-size:13px}'
        . '.login{max-width:360px;margin:12vh auto}.login input{width:100%;margin:6px 0 12px}'
        . '.acoes{display:grid;gap:14px;margin-bottom:14px}@media(min-width:720px){.acoes{grid-template-columns:1fr 1fr;align-items:start}}.acoes .card{margin:0}.acoes summary{color:var(--ink);font-size:16px}'
        . '.form label{display:block;font-size:14px;color:var(--muted);margin:10px 0}.form input,.form select{display:block;width:100%;margin-top:4px;color:var(--ink)}.form button{margin-top:6px}'
        . '.qp{width:100%;border-collapse:collapse;font-size:15px;margin-top:8px}.qp th{font-weight:400;color:var(--muted);font-size:13px;text-align:right}.qp td{padding:6px 0;border-top:1px solid var(--line);text-align:right}.qp td:first-child,.qp th:first-child{text-align:left}.qp td i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:8px}.qp .sep td{border-top:2px solid var(--ink)}.pos{color:#2b7a46}.neg{color:var(--erro)}'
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
        . '.lin.regra{grid-template-columns:62px minmax(0,1fr) 250px auto}.painel{margin:0 0 10px}'
        . '.regra-nova{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin:10px 0}.regra-nova label{display:flex;flex-direction:column;font-size:13px;color:var(--muted);gap:4px}'
        . '.abas{display:flex;gap:4px;overflow-x:auto;border-bottom:1px solid var(--line);margin:0 0 16px}.abas a{padding:10px 14px;text-decoration:none;color:var(--muted);border-bottom:3px solid transparent;white-space:nowrap;font-size:15px}.abas a.on{color:var(--ink);border-color:var(--ink);font-weight:600}.abas .n{display:inline-block;background:#8a5a00;color:#fff;border-radius:10px;padding:0 7px;font-size:12px;font-weight:600}'
        . '.grande{display:flex;align-items:baseline;gap:10px;margin-bottom:6px}.grande b{font-size:44px;line-height:1}.grande span{color:var(--muted)}.vazio{padding:20px 0;text-align:center;color:var(--muted)}[hidden]{display:none!important}'
        . '.lin{grid-template-columns:28px 46px minmax(0,1fr) auto 240px 64px}.lin .ck{width:20px;height:20px;margin:0;accent-color:var(--ink)}.lin .cat{justify-self:start;max-width:100%}'
        . '.pill{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;min-height:36px;border:1px solid var(--line);border-radius:20px;background:#fff;color:var(--ink);font-size:14px;text-align:left;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.pill:hover{border-color:var(--ink)}.pill.vaz{border-style:dashed;color:#8a5a00;border-color:var(--areia-b)}.pill.forte{background:var(--ink);color:#fff;border-color:var(--ink)}.lin .cat.dica{font-size:13px}'
        . '.dot{display:inline-block;width:10px;height:10px;border-radius:50%;flex:none}.pick{border:1px solid var(--line);border-radius:12px;padding:12px;margin:4px 0 10px;background:#fff;color:var(--ink);box-shadow:0 8px 24px rgba(0,0,0,.1)}.pick input{width:100%}.pick .g{font-size:12px;color:var(--muted);margin:12px 0 6px;text-transform:uppercase;letter-spacing:.04em}.pick .opts{display:flex;flex-wrap:wrap;gap:6px}.pick .fechar{margin-top:12px;color:var(--muted)}'
        . '.ask{display:flex;flex-wrap:wrap;gap:8px;align-items:center;background:#e8f4ec;border:1px solid #b9dcc4;border-radius:10px;padding:8px 12px;margin:6px 0;font-size:14px}.ask span{flex:1;min-width:220px}'
        . '#lote{position:sticky;bottom:12px;display:flex;flex-wrap:wrap;gap:8px;align-items:center;background:var(--ink);color:#fff;padding:10px 14px;border-radius:14px;box-shadow:0 8px 24px rgba(0,0,0,.2);z-index:5}#lote>span{flex:1}#lote .pick{flex-basis:100%;max-height:55vh;overflow:auto;margin:0 0 4px}'
        . '.cn{display:grid;grid-template-columns:minmax(0,170px) 1fr auto 44px;gap:10px;align-items:center;padding:8px 0;border-top:1px solid var(--line);text-decoration:none}.cn span:first-child{display:flex;gap:8px;align-items:center}.cn .barra{margin:0}.cn small{color:var(--muted);text-align:right}.cn:hover b{text-decoration:underline}'
        . '.divi{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:8px 0;border-top:1px solid var(--line)}.divi .nome{flex:1;min-width:180px}.divi .nome input{width:100%}.divi .apaga{display:flex;gap:6px}.divi.nova input{flex:1;min-width:180px}'
        . '@media(max-width:900px){.lin{grid-template-columns:28px 42px minmax(0,1fr) auto;grid-template-areas:"ck n n v" "ck d cat cat"}.lin>:nth-child(1){grid-area:ck}.lin .d{grid-area:d}.lin .n{grid-area:n}.lin .v{grid-area:v}.lin .cat{grid-area:cat}.lin .m{display:none}.lin.regra{grid-template-columns:56px minmax(0,1fr);grid-template-areas:none}.lin.regra>*{grid-area:auto}.filtro input{margin-left:0;width:100%}.cn{grid-template-columns:minmax(0,1fr) auto 40px}.cn .barra{display:none}.grande b{font-size:36px}}'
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
    return ['mes' => $mes] + array_filter(['ver' => in_array($ver, ['saidas', 'entradas', 'tudo'], true) ? $ver : '',
        'conta' => mb_substr((string) ($f['conta'] ?? ''), 0, 80), 'neg' => isset(CENTROS[$neg]) || $neg === 'transf' || $neg === ESTORNO || $neg === LUCROS ? $neg : '', 'q' => mb_substr(trim((string) ($f['q'] ?? '')), 0, 60)]);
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
$json = function (array $r): never { header('Content-Type: application/json; charset=utf-8'); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; };
// decide lançamentos (escolha na linha ou em lote): saída = de quem é o custo; entrada = de quem é a receita. A decisão vale mais que a
// transferência achada sozinha e tira as marcas da IA. -> quantos foram gravados
// A escolha vale também para o mesmo nome nos outros meses e nos próximos (Leonardo, 08/12/2026): vira a regra do nome exato.
$decide = function (array $ids, string $tipo, string $dest) use (&$itens, &$regras, $mes, $seguirRegras): int {
    $ids = array_values(array_filter(array_map('strval', $ids), fn($x) => $x !== ''));
    if (!$ids) return 0;
    $banco = (array) (central_ler("cache/$mes")['dados']['banco'] ?? []);
    if ($tipo === 'entrada') {
        if (!isset(RECEITA_DESTINOS[$dest])) return 0;
        $nomes = array_column(array_map(fn($e) => ['id' => (string) $e['id'], 'n' => central_norm(central_nome($e))], [...(array) ($banco['entradas'] ?? []), ...central_ler('entradas')]), 'n', 'id');
        $rc = central_ler('receitas') + ['regras' => [], 'itens' => []];
        foreach ($ids as $id) { $rc['itens'][$id] = $dest; if (($nomes[$id] ?? '') !== '') $rc['regras'][$nomes[$id]] = $dest; }
        central_gravar('receitas', $rc);
        return count($ids);
    }
    if (!central_destino_ok($dest)) return 0;
    $lanc = central_ler('lancamentos');
    $nomes = array_column(array_map(fn($s) => ['id' => (string) $s['id'], 'n' => central_norm(central_nome($s))], [...(array) ($banco['saidas'] ?? []), ...array_values($lanc)]), 'n', 'id');
    foreach ($ids as $id) {
        $itens[$id] = $dest;
        unset($lanc[$id]['confira'], $lanc[$id]['ia']);
        if (($nomes[$id] ?? '') !== '' && !str_starts_with($nomes[$id], 'iof') && !central_meta_anuncio($nomes[$id])) $regras[$nomes[$id]] = $dest;  // IOF segue a compra; Meta, a conta de anúncio
    }
    central_gravar('lancamentos', $lanc);
    central_gravar('itens', $itens);
    central_gravar('regras', $regras);
    $seguirRegras();
    return count($ids);
};
if ($op === 'linha' || $op === 'lote') $json(['ok' => $decide($op === 'lote' ? (array) ($_POST['ids'] ?? []) : [(string) ($_POST['id'] ?? '')], (string) ($_POST['tipo'] ?? ''), (string) ($_POST['destino'] ?? '')) > 0]);
if ($op === 'nome') {  // "fazer o mesmo com os outros e com os próximos": regra do nome exato
    $k = central_norm((string) ($_POST['nome'] ?? ''));
    $dest = (string) ($_POST['destino'] ?? '');
    if ($k === '') $json(['ok' => false]);
    if (($_POST['tipo'] ?? '') === 'entrada') {
        if (!isset(RECEITA_DESTINOS[$dest])) $json(['ok' => false]);
        $rc = central_ler('receitas') + ['regras' => [], 'itens' => []];
        $rc['regras'][$k] = $dest;
        central_gravar('receitas', $rc);
    } else {
        if (!central_destino_ok($dest)) $json(['ok' => false]);
        $regras[$k] = $dest;
        central_gravar('regras', $regras);
        $seguirRegras();
    }
    $json(['ok' => true]);
}
// ---------- Categorias: as divisões da Casa ----------
if (str_starts_with($op, 'cat_')) {
    $casa = central_casa();
    $chave = (string) ($_POST['chave'] ?? '');
    $nome = trim(mb_substr((string) ($_POST['nome'] ?? ''), 0, 40));
    $existe = fn(string $n, string $fora = '') => (bool) array_filter($casa, fn($v, $k) => $k !== $fora && central_norm($v) === central_norm($n), ARRAY_FILTER_USE_BOTH);
    if ($op === 'cat_nova') {
        if ($nome === '') $msg = 'Escreva o nome da divisão.';
        elseif ($existe($nome)) $msg = 'Já existe uma divisão com esse nome.';
        else { $casa[central_casa_chave($nome, $casa)] = $nome; central_gravar('categorias', ['casa' => $casa]); $voltar("mes=$mes&aba=categorias&ok=cat_nova"); }
    } elseif ($op === 'cat_nome' && isset($casa[$chave])) {
        if ($nome === '') $msg = 'O nome não pode ficar vazio.';
        elseif ($existe($nome, $chave)) $msg = 'Já existe uma divisão com esse nome.';
        else { $casa[$chave] = $nome; central_gravar('categorias', ['casa' => $casa]); $voltar("mes=$mes&aba=categorias&ok=cat_nome"); }
    } elseif ($op === 'cat_apagar' && isset($casa[$chave])) {
        $para = (string) ($_POST['para'] ?? '');
        if (isset(PESSOAS[$chave])) $msg = 'Esta divisão é de quem tem cartão: dá para mudar o nome, mas não apagar.';
        elseif ($para === "casa:$chave" || !central_destino_ok($para)) $msg = 'Escolha para onde vão os lançamentos dela.';
        else {
            [$regras, $itens, $lanc] = central_casa_mover($regras, $itens, central_ler('lancamentos'), $chave, $para);
            unset($casa[$chave]);
            central_gravar('regras', $regras); central_gravar('itens', $itens); central_gravar('lancamentos', $lanc);
            central_gravar('categorias', ['casa' => $casa]);
            $voltar("mes=$mes&aba=categorias&ok=cat_apagada");
        }
    }
}
if ($op === 'nao_assinatura') {  // "não é assinatura": some do radar e dos avisos
    $nao = central_ler('radar_nao');
    $nao[central_norm((string) ($_POST['chave'] ?? ''))] = true;
    central_gravar('radar_nao', $nao);
    $voltar("mes=$mes&aba=ajustes#assinaturas");
}
if ($op === 'regra_nova') {  // "contém": vale para todo nome que tenha estas palavras
    $txt = central_norm((string) ($_POST['texto'] ?? ''));
    $dest = (string) ($_POST['destino'] ?? '');
    if (mb_strlen($txt) < 3) $msg = 'Escreva pelo menos 3 letras do nome (ex.: uber, mercado livre).';
    elseif (($_POST['tipo'] ?? '') === 'entrada') {
        if (!isset(RECEITA_DESTINOS[$dest])) $msg = 'Escolha de quem é a entrada.';
        else { $rc = central_ler('receitas') + ['regras' => [], 'itens' => []]; $rc['regras']["~$txt"] = $dest; central_gravar('receitas', $rc); $voltar("mes=$mes&aba=regras&ok=regra_nova"); }
    } elseif (!central_destino_ok($dest)) $msg = 'Escolha de quem é o gasto.';
    else { $regras["~$txt"] = $dest; central_gravar('regras', $regras); $voltar("mes=$mes&aba=regras&ok=regra_nova&n=" . $seguirRegras()); }
}
if ($op === 'regra') {  // mudar o destino de uma regra ou esquecê-la (destino vazio)
    $chave = (string) ($_POST['chave'] ?? '');
    $dest = empty($_POST['esquecer']) ? (string) ($_POST['destino'] ?? '') : '';
    if ($dest === '' && empty($_POST['esquecer'])) $voltar("mes=$mes&aba=regras");  // "Escolher…" no seletor não apaga a regra
    if (($_POST['tipo'] ?? '') === 'entrada') {
        $rc = central_ler('receitas') + ['regras' => [], 'itens' => []];
        if ($dest === '') unset($rc['regras'][$chave]); elseif (isset(RECEITA_DESTINOS[$dest]) && isset($rc['regras'][$chave])) $rc['regras'][$chave] = $dest;
        central_gravar('receitas', $rc);
    } else {
        if ($dest === '') unset($regras[$chave]); elseif (central_destino_ok($dest) && isset($regras[$chave])) $regras[$chave] = $dest;
        central_gravar('regras', $regras);
        if ($dest !== '') $seguirRegras();
    }
    $voltar("mes=$mes&aba=regras&ok=" . ($dest === '' ? 'regra' : 'regra_mudou'));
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
    $voltar("mes=$mes&aba=ajustes&ok=desfeita");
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
    $voltar("mes=$mes&aba=ajustes&ok=apagado");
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
    else { $cfg = ['tg_token' => $tok, 'tg_bot' => (string) $r['result']['username']] + array_diff_key($cfg, ['tg_chat' => 1]); central_gravar('config', $cfg); $voltar("mes=$mes&aba=ajustes&ok=tg"); }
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
        $voltar("mes=$mes&aba=ajustes&ok=tg");
    }
}
if ($op === 'tg_teste') { $msg = central_telegram('Teste da Central de custos.', $cfg) ? '' : 'O Telegram não entregou a mensagem.'; if ($msg === '') $voltar("mes=$mes&aba=ajustes&ok=teste"); }
// ---------- Anúncios da Meta: chave de leitura e o negócio de cada conta de anúncio ----------
if ($op === 'meta_token') {
    $tok = trim((string) ($_POST['token'] ?? ''));
    [$contas, $erro] = $tok === '' ? [[], 'Cole a chave.'] : central_meta_contas($tok);
    if ($erro === '' && !$contas) $erro = 'A chave funcionou, mas não enxerga nenhuma conta de anúncio.';
    if ($erro !== '') $msg = $erro;
    else {
        $cfg = ['meta_token' => $tok, 'meta_lista' => array_map(fn($c) => $c['nome'], $contas),
            'meta_contas' => array_filter(array_map(fn($c) => $c['centro'], $contas))] + $cfg;
        central_gravar('config', $cfg); $voltar("mes=$mes&aba=ajustes&ok=meta#meta");
    }
}
if ($op === 'meta_contas') {
    $cfg['meta_contas'] = array_filter(array_intersect_key(array_map('strval', (array) ($_POST['conta'] ?? [])), (array) ($cfg['meta_lista'] ?? [])), fn($c) => isset(CENTROS[$c]));
    central_gravar('config', $cfg);
    foreach (glob(DADOS . '/cache/meta-*.json') ?: [] as $f) unlink($f);
    $voltar("mes=$mes&aba=ajustes&ok=meta_contas#meta");
}
if ($op === 'meta_desligar') { central_gravar('config', array_diff_key($cfg, ['meta_token' => 1, 'meta_lista' => 1, 'meta_contas' => 1])); $voltar("mes=$mes&aba=ajustes&ok=meta_off#meta"); }
if ($op === 'tg_desligar') { central_gravar('config', array_diff_key($cfg, ['tg_token' => 1, 'tg_bot' => 1, 'tg_chat' => 1])); $voltar("mes=$mes&aba=ajustes&ok=tg_off"); }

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
// cobrança da Meta no cartão, ou Pix do Inter ao "Facebook Serviços Online" (crédito da conta pré-paga) = o negócio dono da conta de anúncio
// (a da Pousada já está no painel dela). A Meta é quem diz de quem é a conta, então vale mais que uma escolha (Leonardo, 08/12/2026)
[$metaEv, $metaErro] = central_meta_eventos($mes);
$metaCasadas = central_meta_casar([...$extras, ...(array) ($p['banco']['saidas'] ?? [])], $metaEv, $mes);
foreach ($metaCasadas as $id => $centro) { if ($centro === 'pousada') $p['contados'][] = $id; else $transf[$id] ??= $centro; }
// o resto da Meta pode ser o WhatsApp da pousada, em dólar: o recibo dele já está no painel (do mês da compra, o anterior ou este)
$semConta = array_filter($extras, fn($l) => !isset($metaCasadas[(string) $l['id']]) && central_meta_anuncio(central_nome($l)));
if ($semConta) {
    $recibos = [];
    foreach ([central_mes_soma($mes, -1), $mes] as $m) {
        $dm = $m === $mes ? $p : ((central_ler("cache/$m")['dados'] ?? null) ?: central_buscar($m)[0]);
        foreach ((array) ($dm['pousada'] ?? []) as $i)
            if (str_contains(central_norm((string) $i['nome']), 'whatsapp') && preg_match('~(\d{2}/\d{2})~', (string) ($i['detalhe'] ?? ''), $x))
                $recibos[] = ['dia' => central_data_ordem($x[1], $m), 'valor' => (float) $i['valor']];
    }
    foreach (central_whats_casar($semConta, $recibos, $mes) as $id) $p['contados'][] = $id;
}
// cobrança do cartão que o painel da pousada já conta "fora da pousada" (Claude, Apple pagos): não soma de novo
$pagosFora = [];
foreach ([central_mes_soma($mes, -2), central_mes_soma($mes, -1), $mes] as $m)
    foreach ((array) ((($m === $mes ? $p : (central_ler("cache/$m")['dados'] ?? []))['fora']) ?? []) as $i)
        if (preg_match('~pago (\d{2}/\d{2})~', (string) ($i['detalhe'] ?? ''), $x)) $pagosFora[] = ['dia' => central_data_ordem($x[1], $m), 'valor' => (float) $i['valor'], 'nome' => (string) $i['nome']];
$p['contados_fora'] = central_fora_casar($extras, $pagosFora, $mes);
// o IOF vai para o mesmo negócio da compra que o gerou, e a linha diz de qual compra ele é
$contadosId = array_flip(array_map('strval', (array) ($p['contados'] ?? [])));
$porId = array_column($extras, null, 'id');
foreach (central_iof_casar($extras, $mes) as $iof => $compra) {
    $c = $porId[$compra];
    $dest = isset($contadosId[$compra]) ? 'pousada' : (in_array($compra, $p['contados_fora'], true) ? 'tecnologia' : ($transf[$compra] ?? (isset($itens[$compra]) ? (isset($c['confira']) ? '' : $itens[$compra]) : ($pagFatura[$compra] ?? central_regra($regras, central_nome($c))))));
    if ($dest !== '') $transf[$iof] = $dest;  // compra em dúvida: o IOF espera por ela
    foreach ($extras as $k => $l) if ((string) $l['id'] === $iof) $extras[$k]['iof_de'] = 'IOF de ' . central_nome($c) . ' (' . substr((string) $c['data'], 0, 5) . ', ' . $brl((float) $c['valor']) . ')';
}
// imposto: o Darf pago de verdade, dividido pela receita, fica no lugar dos 15% que o painel da pousada estima (Leonardo, 08/12/2026)
$p['imposto_partes'] = central_imposto_partes($mes);
$p['pousada'] = array_values(array_filter((array) ($p['pousada'] ?? []), fn($i) => ($i['nome'] ?? '') !== 'Imposto'));
$foraPrevisto = (array) ($p['fora'] ?? []);
$p['fora'] = central_fora_sem_cartao($foraPrevisto, central_ler('lancamentos'), $mes);
$t = central_montar($p, $regras, $transf + $itens + $pagFatura, $extras);
[$vet, $vetErro] = central_receita_vet($mes);
$rc = central_receitas($p, ['itens' => $rcDados['itens'] + $transf] + $rcDados, $vet);
$qp = central_quem_se_paga($t, $rc['receitas']);
$radarNao = central_ler('radar_nao');
$radar = central_radar(central_radar_dados($mes), $mes, $regras, $itens, $radarNao);
$radar['assinaturas'] = central_radar_painel($radar['assinaturas'], ['fora' => $foraPrevisto] + $p, $radarNao);
$radar['mensal'] = round(array_sum(array_column($radar['assinaturas'], 'valor')), 2);
$csrf = '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '"><input type="hidden" name="mes" value="' . $mes . '">';
$cores = ['pousada' => '#2f7f7a', 'tecnologia' => '#5b5fc7', 'casa' => '#c0713a', 'veterinaria' => '#3c8d4f', 'altavista' => '#b5953b', 'galeria' => '#8a4f7d', 'terrenos' => '#6b7d3a', 'aet' => '#3f5f8a'];
$opcoes = function (string $sel = '', string $vazio = 'Escolher…') use ($h) {
    $op = fn(string $v, string $n) => '<option value="' . $v . '"' . ($v === $sel ? ' selected' : '') . '>' . $h($n) . '</option>';
    $o = '<option value="">' . $vazio . '</option>';
    foreach (CENTROS as $k => $n) if ($k !== 'casa') $o .= $op($k, $n);
    $o .= '<optgroup label="Casa">';
    foreach (central_casa() as $k => $n) $o .= $op("casa:$k", "Casa · $n");
    return $o . '</optgroup>' . $op(ESTORNO, 'Estorno a hóspede (cancelamento ou caução)') . $op(LUCROS, 'Distribuição de lucros (retirada do sócio)') . $op(NAO_E_CUSTO, 'Transferência / não é custo (pagamento da fatura, investimento)');
};

$livro = central_livro($p, $mes, $regras, $itens, $transf, $pagFatura, $extras, ['itens' => $rcDados['itens'] + $transf, 'regras' => $rcDados['regras']]);
$pend = array_values(array_filter($livro, fn($l) => $l['conferir']));
$ABAS = ['classificar' => 'Classificar', 'lancamentos' => 'Lançamentos', 'resumo' => 'Resumo', 'categorias' => 'Categorias', 'regras' => 'Regras', 'ajustes' => 'Ajustes'];
$aba = (string) ($_GET['aba'] ?? (str_starts_with($op, 'cat_') ? 'categorias' : (str_starts_with($op, 'regra') ? 'regras' : (str_starts_with($op, 'tg_') || str_starts_with($op, 'meta_') ? 'ajustes' : '')))) ;
if (!isset($ABAS[$aba])) $aba = $pend ? 'classificar' : 'resumo';
$MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$mesNome = $MESES[(int) substr($mes, 5) - 1] . ' de ' . substr($mes, 0, 4);
$corDe = fn(string $d) => $d === ESTORNO ? '#7fa9a6' : ($d === LUCROS ? '#b08d57' : ($d === NAO_E_CUSTO ? '#8a8f96' : ($cores[str_starts_with($d, 'casa:') ? 'casa' : $d] ?? '#8a8f96')));
$recRotulo = fn(string $d) => $d === 'ignorar' ? 'Transferência / não é receita' : (RECEITA_DESTINOS[$d] ?? $d);
$recOpcoes = function (string $sel) use ($h, $recRotulo) {
    $o = '<option value="">Escolher…</option>';
    foreach (RECEITA_DESTINOS as $k => $n) $o .= '<option value="' . $k . '"' . ($k === $sel ? ' selected' : '') . '>' . $h($recRotulo($k)) . '</option>';
    return $o;
};
// as escolhas do seletor de categoria (o mesmo nas linhas e no lote)
$OPC = ['saida' => [['Negócios', array_map(fn($k) => [$k, CENTROS[$k], $cores[$k], CENTROS[$k]], array_values(array_diff(array_keys(CENTROS), ['casa'])))],
    ['Casa', array_map(fn($k, $n) => ["casa:$k", "Casa · $n", $cores['casa'], $n], array_keys(central_casa()), central_casa())],
    ['Dividido', [['galeria+pousada', 'Galeria + Pousada (dividido)', '#8a4f7d', 'Metade em cada: custo da holding, como a contabilidade'],
        [IMPOSTO, 'Imposto (Pousada + Galeria)', '#8a4f7d', 'Darf e Receita Federal: dividido pela receita de cada uma nos 3 meses antes']]],
    ['Não é custo', [[ESTORNO, 'Estorno a hóspede', '#7fa9a6', 'Devolução de reserva cancelada ou de caução'], [LUCROS, 'Distribuição de lucros', '#b08d57', 'Retirada do sócio: sai do caixa, não é custo'], [NAO_E_CUSTO, 'Transferência / não é custo', '#8a8f96', 'Transferência, pagamento da fatura, investimento']]]],
    'entrada' => [['Receita de', array_map(fn($k) => [$k, $recRotulo($k), $cores[$k], $recRotulo($k)], ['galeria', 'veterinaria', 'pousada'])],
    ['Não é receita', [['ignorar', $recRotulo('ignorar'), '#8a8f96', 'Transferência entre as suas contas']]]]];
$marca = ['ia' => 'IA', 'regra' => 'regra', 'auto' => 'auto', 'painel' => 'painel', 'duvida' => 'a conferir', 'voce' => ''];
$linha = function (array $l) use ($h, $brl, $corDe, $recRotulo, $marca) {
    $ent = $l['tipo'] === 'entrada';
    $d = $l['destino'];
    $rot = $d === '' ? '' : ($ent ? $recRotulo($d) : central_rotulo($d));
    $cat = $l['por'] === 'painel' ? '<span class="cat dica">' . ($d === 'tecnologia' ? 'Tecnologia (o painel da pousada conta)' : 'Pousada (o painel dela conta)') . '</span>'
        : '<button type="button" class="pill cat' . ($d === '' ? ' vaz' : '') . '" aria-label="Categoria de ' . $h($l['descricao']) . ': ' . $h($rot ?: 'escolher') . '">'
            . ($d === '' ? 'Escolher categoria' : '<i class="dot" style="background:' . $corDe($d) . '"></i>' . $h($rot)) . '</button>';
    return '<div class="lin' . ($ent ? ' ent' : '') . ($l['conferir'] ? ' conf' : '') . '" id="l-' . $h($l['id']) . '" data-id="' . $h($l['id']) . '" data-tipo="' . $l['tipo'] . '" data-k="' . $h(central_norm($l['descricao']))
        . '" data-nome="' . $h($l['descricao']) . '" data-por="' . $h($d === '' ? '' : $l['por']) . '">'
        . ($l['por'] === 'painel' ? '<span></span>' : '<input type="checkbox" class="ck" aria-label="Marcar ' . $h($l['descricao']) . '">')
        . '<span class="d">' . $h(substr($l['data'], 0, 5)) . '</span><span class="n">' . $h($l['descricao']) . '<small>' . $h(implode(' · ', array_filter([$l['conta'], $l['detalhe']]))) . '</small></span>'
        . '<b class="v">' . ($ent ? '+' : '−') . $brl(abs($l['valor'])) . '</b>' . $cat . '<span class="m">' . ($d === '' ? '' : $marca[$l['por']]) . '</span></div>';
};

topo('Central de custos');
echo '<form method="get" class="topo"><h1>Central de custos</h1><input type="hidden" name="aba" value="' . $aba . '"><input type="month" name="mes" value="' . $mes . '" max="' . date('Y-m') . '" onchange="this.form.submit()" aria-label="Mês">'
    . '<button class="sec" name="atualizar" value="1">Atualizar</button><span class="total" title="Custo do mês, todos os negócios">' . $brl($t['total']) . '</span></form>';
echo '<nav class="abas" aria-label="Seções">';
foreach ($ABAS as $k => $n) echo '<a href="?mes=' . $mes . '&amp;aba=' . $k . '"' . ($k === $aba ? ' class="on" aria-current="page"' : '') . '>' . $n
    . ($k === 'classificar' && $pend ? ' <span class="n" id="nAba">' . count($pend) . '</span>' : '') . '</a>';
echo '</nav>';
$ok = (string) ($_GET['ok'] ?? '');
if ($ok === 'fatura') {
    $fl = (array) ($_SESSION['faturas'] ?? []);
    unset($_SESSION['faturas']);
    foreach ((array) ($fl['lidas'] ?? []) as $fid) if (($fa = $faturas[$fid] ?? null) && ($fa['tipo'] ?? '') === 'extrato') {
        $conf = (int) ($fa['conferir'] ?? 0);
        echo '<div class="' . ($fa['saldo'] === false ? 'erro' : 'ok') . '"><b>Extrato ' . $h($fa['cartao']) . '</b> · ' . $h(substr($fa['de'], 0, 5) . ' a ' . $fa['ate'])
            . ' · ' . $fa['n'] . ' saídas (' . ($fa['n'] - $conf) . ' classificadas' . ($conf ? ', <a href="?mes=' . $mes . '&amp;aba=classificar">' . $conf . ' para conferir</a>' : '') . ') e ' . $fa['entradas'] . ' entradas'
            . ($fa['saldo'] === true ? ' · o saldo do extrato fecha.' : ($fa['saldo'] === false ? '. O saldo do extrato não fecha com os movimentos lidos: pode ter faltado linha. Se estiver errado, desfaça e envie de novo.' : '.'))
            . ($fa['repetidas'] ? ' ' . $fa['repetidas'] . ' movimentos já estavam lidos e não entraram de novo.' : '')
            . (($fa['pessoa'] ?? '') === '' ? ' Não achei de quem é a conta: o que ficou em dúvida está em "A classificar".' : '') . '</div>';
    } elseif ($fa) {
        $bate = $fa['total'] === null || abs($fa['soma'] - $fa['total']) <= 1;
        $conf = (int) ($fa['conferir'] ?? 0);
        echo '<div class="' . ($bate ? 'ok' : 'erro') . '"><b>' . $h($fa['cartao']) . '</b>' . ($fa['vencimento'] ? ' · vence ' . $h(implode('/', array_reverse(explode('-', $fa['vencimento'])))) : '')
            . ' · ' . $fa['n'] . ' itens: ' . ($fa['n'] - $conf) . ' classificados' . ($conf ? ', <a href="?mes=' . $mes . '&amp;aba=classificar">' . $conf . ' para conferir</a>' : '') . ' · ' . $brl($fa['soma'])
            . ($fa['total'] === null ? '' : ($bate ? ', bate com o total da fatura.' : '. O total da fatura é ' . $brl($fa['total']) . ': confira se faltou linha (ou se há saldo anterior ou juros). Se estiver errado, desfaça e envie de novo.'))
            . (($fa['pessoa'] ?? '') === '' ? ' Não achei de quem é o cartão: o que ficou em dúvida está em "A classificar".' : '') . '</div>';
    }
    foreach ((array) ($fl['erros'] ?? []) as $e) echo '<div class="erro">' . $h($e) . '</div>';
} elseif ($ok !== '') echo '<div class="ok">' . $h(['regra' => 'Regra esquecida.', 'desfeita' => 'Arquivo desfeito.', 'dinheiro' => 'Gasto em dinheiro lançado.', 'apagado' => 'Gasto apagado.', 'regra_nova' => 'Regra criada.' . (($n = (int) ($_GET['n'] ?? 0)) ? " $n lançamento(s) que a IA tinha classificado passaram a seguir a regra." : ''), 'regra_mudou' => 'Regra mudada.',
    'tg' => 'Telegram gravado.', 'teste' => 'Mensagem de teste enviada.', 'tg_off' => 'Telegram desligado.', 'meta' => 'Chave da Meta gravada. Confira o negócio de cada conta.', 'meta_contas' => 'Contas de anúncio gravadas.', 'meta_off' => 'Anúncios da Meta desligados.', 'cat_nova' => 'Divisão criada.', 'cat_nome' => 'Nome mudado.', 'cat_apagada' => 'Divisão apagada; os lançamentos e as regras dela foram para a escolhida.'][$ok] ?? 'Guardado. As próximas contas do mesmo fornecedor já vão para o lugar certo.') . '</div>';
if ($msg) echo '<div class="erro">' . $h($msg) . '</div>';
if ($aviso) echo '<div class="erro">' . $h($aviso) . '</div>';
if (($p['banco']['erro'] ?? '') !== '') echo '<div class="erro">Banco Inter: ' . $h($p['banco']['erro']) . '</div>';
if ($aba === 'classificar' || $aba === 'lancamentos') {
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
}
echo '<p class="erro" id="erroJs" hidden></p>';
if ($aba === 'classificar') {
    echo '<section class="card" id="cl"><div class="grande"><b id="nGrande">' . count($pend) . '</b><span>para classificar em ' . $mesNome . '</span></div>'
        . '<p class="dica" style="margin:0 0 8px">Toque na categoria de cada lançamento. Para fazer vários de uma vez, marque as caixinhas.</p>';
    foreach ($pend as $l) echo $linha($l);
    echo '<p class="vazio" id="vazio"' . ($pend ? ' hidden' : '') . '>Tudo classificado em ' . $mesNome . '. <a href="?mes=' . $mes . '&amp;aba=lancamentos">Ver os lançamentos</a></p></section>';
}
if ($aba === 'lancamentos') {
    $contas = central_contas($livro);
    $f = $filtroDe($_GET) + ['aba' => 'lancamentos'];
    $f['ver'] ??= 'tudo';
    $url = fn(array $muda) => '?' . $h(http_build_query(array_filter($muda + $f, fn($v) => $v !== null && $v !== '')));
    $doNeg = fn(string $d, string $neg) => $neg === 'transf' ? $d === NAO_E_CUSTO : ($neg === ESTORNO ? $d === ESTORNO : ($neg === 'casa' ? str_starts_with($d, 'casa:') : in_array($neg, explode('+', $d === IMPOSTO ? 'galeria+pousada' : $d), true)));
    $ver = array_filter($livro, function ($l) use ($f, $doNeg) {
        if ($f['ver'] === 'saidas' && $l['valor'] > 0 || $f['ver'] === 'entradas' && $l['valor'] < 0) return false;
        if (isset($f['conta']) && $l['conta'] !== $f['conta']) return false;
        if (isset($f['neg']) && !$doNeg($l['destino'], $f['neg'])) return false;
        return !isset($f['q']) || str_contains(central_norm($l['descricao'] . ' ' . $l['detalhe'] . ' ' . $l['conta']), central_norm($f['q']));
    });
    echo '<section class="card" id="livro"><div class="chips"><span class="rot">Conta</span>';
    foreach ($contas as $nome => $c) echo '<a class="chip' . (($f['conta'] ?? '') === $nome ? ' on' : '') . '" href="' . $url(['conta' => ($f['conta'] ?? '') === $nome ? null : $nome]) . '">' . $h($nome)
        . '<small>' . ($c['saiu'] ? '−' . $brl($c['saiu']) : '') . ($c['saiu'] && $c['entrou'] ? ' · ' : '') . ($c['entrou'] ? '+' . $brl($c['entrou']) : '') . '</small></a>';
    echo '</div><div class="chips"><span class="rot">Negócio</span>';
    foreach ([...array_keys(CENTROS), ESTORNO, LUCROS, 'transf'] as $k) {
        $on = ($f['neg'] ?? '') === $k;
        echo '<a class="chip' . ($on ? ' on' : '') . '" href="' . $url(['neg' => $on ? null : $k]) . '"><i style="background:' . ($k === ESTORNO ? '#7fa9a6' : ($k === LUCROS ? '#b08d57' : ($cores[$k] ?? '#8a8f96'))) . '"></i>' . ($k === 'transf' ? 'Transferências' : ($k === ESTORNO ? 'Estornos a hóspedes' : ($k === LUCROS ? 'Distribuição de lucros' : $h(CENTROS[$k])))) . '</a>';
    }
    echo '</div><form method="get" class="filtro">';
    foreach (['tudo' => 'Tudo', 'saidas' => 'Saídas', 'entradas' => 'Entradas'] as $k => $n) echo '<a class="aba' . ($f['ver'] === $k ? ' on' : '') . '" href="' . $url(['ver' => $k]) . '">' . $n . '</a>';
    foreach (array_diff_key($f, ['q' => 1]) as $k => $v) echo '<input type="hidden" name="' . $k . '" value="' . $h($v) . '">';
    echo '<input type="search" name="q" value="' . $h($f['q'] ?? '') . '" placeholder="Procurar" aria-label="Procurar nos lançamentos"></form>';
    $painel = ($f['neg'] ?? '') === 'pousada' ? (array) ($p['pousada'] ?? []) : (($f['neg'] ?? '') === 'tecnologia' ? (array) ($p['fora'] ?? []) : []);
    if ($painel) {
        echo '<details class="painel"><summary>Do painel da pousada · ' . count($painel) . ' (' . $brl(array_sum(array_column($painel, 'valor'))) . ')</summary>';
        foreach ($painel as $i) echo '<div class="l"><span>' . $h($i['nome']) . '<small>' . $h($i['detalhe'] ?? '') . '</small></span><b>' . $brl((float) $i['valor']) . '</b></div>';
        echo '<p class="dica">Estes vêm da aba Custos do painel da pousada: mude lá.</p></details>';
    }
    echo '<p class="dica" style="margin:4px 0">' . count($ver) . ' de ' . count($livro) . ' lançamentos</p>';
    foreach ($ver as $l) echo $linha($l);
    if (!$ver) echo '<p class="vazio">Nada com este filtro.</p>';
    echo '</section>';
}
if ($aba === 'classificar' || $aba === 'lancamentos') {
    echo '<div id="lote" hidden><span id="nLote"></span><button type="button" class="pill" id="loteCat">Classificar como…</button><button type="button" class="pill" id="loteX">Desmarcar</button></div>';
    echo '<script>(()=>{const OPC=' . json_encode($OPC, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ',CSRF="' . $_SESSION['csrf'] . '",MES="' . $mes . '",ABA="' . $aba . '";'
        . 'const norm=t=>t.normalize("NFD").replace(/[̀-ͯ]/g,"").toLowerCase(),$=i=>document.getElementById(i);'
        . 'const erro=m=>{const e=$("erroJs");e.textContent=m;e.hidden=!m;if(m)e.scrollIntoView({block:"center"})};const falhou=()=>erro("Não gravou. Confira a internet e tente de novo.");'
        . 'const post=async d=>{const fd=new FormData();fd.append("csrf",CSRF);fd.append("mes",MES);for(const[k,v]of Object.entries(d))Array.isArray(v)?v.forEach(x=>fd.append(k+"[]",x)):fd.append(k,v);'
        . 'const r=await fetch(location.pathname,{method:"POST",body:fd,credentials:"same-origin"});const j=r.ok?await r.json():{};if(!j.ok)throw new Error();erro("")};'
        . 'const bt=t=>{const b=document.createElement("button");b.type="button";b.className="pill";b.textContent=t;return b};'
        . 'let pick=null;const fecha=()=>{pick?.remove();pick=null};'
        . 'const abre=(ref,tipo,escolhe)=>{fecha();pick=document.createElement("div");pick.className="pick";const s=document.createElement("input");s.type="search";s.placeholder="Procurar categoria";s.setAttribute("aria-label","Procurar categoria");const box=document.createElement("div");'
        . 'const desenha=()=>{box.textContent="";const q=norm(s.value);for(const[g,os]of OPC[tipo]){const f=os.filter(o=>norm(o[1]+" "+o[3]).includes(q));if(!f.length)continue;const t=document.createElement("div");t.className="g";t.textContent=g;const d=document.createElement("div");d.className="opts";'
        . 'for(const o of f){const b=bt("");const i=document.createElement("i");i.className="dot";i.style.background=o[2];b.append(i,g==="Casa"?o[3]:o[1]);if(o[3]!==o[1]&&g!=="Casa")b.title=o[3];b.onclick=()=>{fecha();escolhe(o)};d.append(b)}box.append(t,d)}if(!box.children.length)box.textContent="Nenhuma categoria com esse nome."};'
        . 's.oninput=desenha;s.onkeydown=e=>{if(e.key==="Escape")fecha();if(e.key==="Enter"){e.preventDefault();box.querySelector("button")?.click()}};const x=bt("Fechar");x.onclick=fecha;x.className="pill fechar";pick.append(s,box,x);desenha();ref.id==="lote"?ref.prepend(pick):ref.after(pick);s.focus({preventScroll:true})};'
        . 'const conta=()=>{const n=document.querySelectorAll("#cl .lin").length;for(const i of["nGrande","nAba"])if($(i))$(i).textContent=n;if($("vazio")&&!n)$("vazio").hidden=false};'
        . 'const aplica=(lin,o,por)=>{lin.dataset.por=por;const b=lin.querySelector(".cat");b.classList.remove("vaz");b.textContent="";const i=document.createElement("i");i.className="dot";i.style.background=o[2];b.append(i,o[1]);b.setAttribute("aria-label","Categoria de "+lin.dataset.nome+": "+o[1]);'
        . 'lin.querySelector(".m").textContent=por==="voce"?"":"regra";lin.classList.remove("conf");const c=lin.querySelector(".ck");if(c)c.checked=false;if(ABA==="classificar"){lin.remove();conta()}lote()};'
        . 'const pergunta=(lin,o,outros)=>{document.querySelector(".ask")?.remove();const a=document.createElement("div");a.className="ask";a.setAttribute("role","status");const t=document.createElement("span");'
        . 't.textContent=lin.dataset.nome+" → "+o[1]+". Vale também para "+(outros.length?(outros.length===1?"o outro, ":"os outros "+outros.length+", ")+"":"")+"os outros meses e os próximos.";'
        . 'outros.forEach(x=>aplica(x,o,"regra"));const nao=bt("Só este"),ok=bt("Ok");ok.onclick=()=>a.remove();'
        . 'nao.onclick=async()=>{nao.disabled=true;try{await post({op:"regra",tipo:lin.dataset.tipo,chave:lin.dataset.k,esquecer:"1"})}catch{falhou();nao.disabled=false;return}location.reload()};'
        . 'a.append(t,ok,nao);lin.before(a)};'
        . 'document.addEventListener("click",e=>{const b=e.target.closest(".lin button.cat");if(!b)return;const lin=b.closest(".lin");if(pick&&pick.previousElementSibling===lin){fecha();return}'
        . 'abre(lin,lin.dataset.tipo,async o=>{try{await post({op:"linha",id:lin.dataset.id,tipo:lin.dataset.tipo,destino:o[0]})}catch{falhou();return}'
        . 'const outros=[...document.querySelectorAll(".lin")].filter(x=>x!==lin&&x.dataset.k===lin.dataset.k&&x.dataset.tipo===lin.dataset.tipo&&["","ia","duvida","regra","auto"].includes(x.dataset.por));pergunta(lin,o,outros);aplica(lin,o,"voce")})});'
        . 'const marcadas=()=>[...document.querySelectorAll(".lin .ck:checked")].map(c=>c.closest(".lin"));'
        . 'const lote=()=>{const m=marcadas();$("lote").hidden=!m.length;$("nLote").textContent=m.length+(m.length===1?" marcado":" marcados")};'
        . 'document.addEventListener("change",e=>{if(e.target.matches(".lin .ck"))lote()});$("loteX").onclick=()=>{marcadas().forEach(l=>l.querySelector(".ck").checked=false);fecha();lote()};'
        . '$("loteCat").onclick=()=>{const m=marcadas(),tipos=new Set(m.map(l=>l.dataset.tipo));if(tipos.size>1){erro("Marque só saídas ou só entradas: as categorias são diferentes.");return}if(pick&&pick.parentElement===$("lote")){fecha();return}'
        . 'abre($("lote"),[...tipos][0],async o=>{try{await post({op:"lote",tipo:[...tipos][0],destino:o[0],ids:m.map(l=>l.dataset.id)})}catch{falhou();return}m.forEach(l=>aplica(l,o,"voce"))})};'
        . '})()</script>';
}
if ($aba === 'resumo') {
    echo '<section class="card"><div class="cab"><span>Custo por negócio</span><small>' . $mesNome . '</small></div>';
    foreach (CENTROS as $k => $nome) {
        $c = $t['centros'][$k];
        $pct = $t['total'] > 0 ? round($c['total'] / $t['total'] * 100) : 0;
        echo '<a class="cn" href="?mes=' . $mes . '&amp;aba=lancamentos&amp;neg=' . $k . '"><span><i class="dot" style="background:' . $cores[$k] . '"></i>' . $h($nome) . '</span><span class="barra"><i style="width:' . $pct . '%;background:' . $cores[$k] . '"></i></span><b>' . $brl($c['total']) . '</b><small>' . $pct . '%</small></a>';
        if ($k === 'casa' && $t['casa']) echo '<div class="partes">' . implode('', array_map(fn($p, $v) => '<span>' . $h(central_casa()[$p] ?? $p) . ' ' . $brl($v) . '</span>', array_keys($t['casa']), $t['casa'])) . '</div>';
    }
    if ($t['estorno'][0]) echo '<a class="cn" href="?mes=' . $mes . '&amp;aba=lancamentos&amp;neg=' . ESTORNO . '"><span><i class="dot" style="background:#7fa9a6"></i>Estornos a hóspedes</span><span class="dica">' . $t['estorno'][0] . ' no mês · fora do custo</span><b>' . $brl($t['estorno'][1]) . '</b><small></small></a>';
    if ($t['lucros'][0]) echo '<a class="cn" href="?mes=' . $mes . '&amp;aba=lancamentos&amp;neg=' . LUCROS . '"><span><i class="dot" style="background:#b08d57"></i>Distribuição de lucros</span><span class="dica">' . $t['lucros'][0] . ' no mês · fora do custo</span><b>' . $brl($t['lucros'][1]) . '</b><small></small></a>';
    echo '<p class="dica" style="margin:8px 0 0">Pousada vem do painel dela; Tecnologia soma o que lá está como "Fora da pousada" e o que saiu do Inter. Toque num negócio para ver os lançamentos dele.</p></section>';
$res = fn(?float $v) => $v === null ? '<span class="dica">—</span>' : '<b class="' . ($v < 0 ? 'neg' : 'pos') . '">' . $brl($v) . '</b>';
echo '<section class="card" id="quem"><div class="cab"><span>Quem se paga</span><small>receita − custo do mês</small></div><table class="qp"><tr><th></th><th>Receita</th><th>Custo</th><th>Resultado</th></tr>';
foreach ($qp['negocios'] as $n => $x) echo '<tr><td><i style="background:' . $cores[$n] . '"></i>' . $h(CENTROS[$n]) . '</td><td>'
    . ($x['sem_receita'] ? '<span class="dica">só custos</span>' : ($x['receita'] === null ? '<span class="dica">sem dado</span>' : $brl($x['receita']))) . '</td><td>' . $brl($x['custo']) . '</td><td>' . $res($x['resultado']) . '</td></tr>';
echo '<tr class="sep"><td colspan="3">Soma dos negócios</td><td>' . $res($qp['soma']) . '</td></tr>'
    . '<tr><td colspan="3">− Tecnologia (custo comum de todos)</td><td>' . $brl($qp['tecnologia']) . '</td></tr>'
    . '<tr class="sep"><td colspan="3">Sobra para a casa</td><td>' . $res($qp['sobra']) . '</td></tr>'
    . '<tr class="casa"><td colspan="3">− Casa</td><td class="v">' . $brl($qp['casa']) . '</td></tr>'
    . '<tr class="sep fim"><td colspan="3"><b>No fim do mês</b></td><td class="v">' . $res($qp['final']) . '</td></tr></table>'
    . '<p class="dica" style="margin:8px 0 0">Pousada: o faturamento do painel dela (as noites do mês). Veterinária: os pagamentos recebidos no TechVet. Galeria: as entradas que você marca em Lançamentos.'
    . ($qp['faltou'] ? ' Negócio "sem dado" fica fora da soma.' : '') . '</p>';
if ($vetErro !== '') echo '<div class="erro" style="margin:8px 0 0">' . $h($vetErro) . '</div>';
echo '</section>';
}
if ($aba === 'categorias') {
    echo '<section class="card"><div class="cab"><span>Negócios</span></div><p class="dica">Os negócios são fixos: o "Quem se paga" depende deles.</p><div class="partes">';
    foreach (CENTROS as $k => $n) echo '<span><i class="dot" style="background:' . $cores[$k] . '"></i> ' . $h($n) . '</span>';
    echo '</div></section><section class="card" id="casa"><div class="cab"><span>Divisões da Casa</span><small>' . count(central_casa()) . '</small></div>'
        . '<p class="dica">Mude o nome direto no campo (grava ao sair dele). Para apagar, escolha para onde vão os lançamentos dela.</p>';
    foreach (central_casa() as $k => $n) {
        echo '<div class="divi"><form method="post" class="nome">' . $csrf . '<input type="hidden" name="op" value="cat_nome"><input type="hidden" name="chave" value="' . $h($k) . '">'
            . '<input name="nome" value="' . $h($n) . '" maxlength="40" required aria-label="Nome da divisão ' . $h($n) . '" onchange="this.form.submit()"></form>';
        if (isset(PESSOAS[$k])) echo '<span class="dica" title="Os cartões dela ou dele caem aqui">dono de cartão</span>';
        else echo '<form method="post" class="apaga">' . $csrf . '<input type="hidden" name="op" value="cat_apagar"><input type="hidden" name="chave" value="' . $h($k) . '">'
            . '<select name="para" required aria-label="Para onde vão os lançamentos de ' . $h($n) . '">' . str_replace('<option value="casa:' . $h($k) . '">', '<option value="casa:' . $h($k) . '" disabled>', $opcoes('', 'Mover para…')) . '</select>'
            . '<button class="sec" onclick="return confirm(\'Apagar a divisão ' . $h(addslashes($n)) . '? Os lançamentos e as regras dela vão para a escolhida.\')">Apagar</button></form>';
        echo '</div>';
    }
    echo '<form method="post" class="divi nova">' . $csrf . '<input type="hidden" name="op" value="cat_nova"><input name="nome" maxlength="40" required placeholder="Pets" aria-label="Nome da nova divisão"><button>Adicionar</button></form></section>';
}
if ($aba === 'regras') {
// ---------- Regras: o que vai sozinho para cada lugar ----------
$rcRegras = (array) $rcDados['regras'];
echo '<section class="card" id="regras"><div class="cab"><span>Regras</span><small>' . (count($regras) + count($rcRegras)) . '</small></div>'
    . '<form method="post" class="regra-nova">' . $csrf . '<input type="hidden" name="op" value="regra_nova"><label>Quando o nome tiver<input name="texto" required minlength="3" maxlength="60" placeholder="ex.: uber, mercado livre"></label>'
    . '<label>É<select name="tipo" onchange="this.form.destino.innerHTML=this.form.querySelector(\'template[data-t=\'+this.value+\']\').innerHTML"><option value="saida">gasto</option><option value="entrada">entrada</option></select></label>'
    . '<label>De<select name="destino" required>' . $opcoes() . '</select></label><template data-t="saida">' . $opcoes() . '</template><template data-t="entrada">' . $recOpcoes('') . '</template><button>Criar regra</button></form>'
    . '<p class="dica">"Igual a" nasce sozinha quando você escolhe a categoria de uma linha: vale para o nome exato, em todos os meses ("Só este" desfaz). "Contém" vale para qualquer nome com aquelas palavras; a mais longa ganha. Mudar aqui muda o que vier e o que a IA já tinha classificado.</p>';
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
echo '</section>';
}
if ($aba === 'ajustes') {
$doMes = array_filter($faturas, fn($f) => in_array($mes, $f['meses'] ?? [$f['mes']], true));
$dinheiro = array_filter($extras, fn($l) => ($l['origem'] ?? '') === 'dinheiro');
if ($doMes || $dinheiro) {
    echo '<details open class="card"><summary>Arquivos e dinheiro deste mês (' . (count($doMes) + count($dinheiro)) . ')</summary>';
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
$alerta = $radar['aumentos'] || $radar['repetidas'];
echo '<details open class="card radar" id="assinaturas"' . ($alerta ? ' open' : '') . '><summary><b>Assinaturas</b> · ' . $brl($radar['mensal']) . ' por mês · ' . $brl($radar['mensal'] * 12) . ' por ano</summary>';
foreach ($radar['repetidas'] as $a) echo '<div class="l alerta"><span>⚠ ' . $h($a['nome']) . '<small>cobrou ' . $a['vezes'] . ' vezes o mesmo valor neste mês: confira se não é em dobro</small></span><b>' . $brl($a['valor']) . '</b></div>';
$subiu = array_column($radar['aumentos'], null, 'chave');
$grupos = [];  // cada negócio com o seu grupo, na ordem dos negócios; "sem dono" no fim
foreach ($radar['assinaturas'] as $a) $grupos[explode(' · ', $a['centro'])[0]][] = $a;
$ordem = array_flip(array_values(CENTROS));
uksort($grupos, fn($a, $b) => ($ordem[$a] ?? 99) <=> ($ordem[$b] ?? 99));
foreach ($grupos as $g => $lista) {
echo '<h4 class="grupo">' . $h($g) . ' · ' . $brl(array_sum(array_column($lista, 'valor'))) . ' por mês</h4>';
foreach ($lista as $a) {
    $x = $subiu[$a['chave']] ?? null;
    echo '<form method="post" class="l' . ($x ? ' alerta' : '') . '">' . $csrf . '<input type="hidden" name="op" value="nao_assinatura"><input type="hidden" name="chave" value="' . $h($a['chave']) . '">'
        . '<span>' . ($x ? '📈 ' : '') . $h($a['nome']) . '<small>' . $h($a['centro']) . ($x ? ' · subiu de ' . $brl($x['de']) : '') . ' · ' . $brl($a['anual']) . ' por ano' . (!empty($a['painel']) ? ' · lista de custos da pousada' : '') . '</small></span><b>' . $brl($a['valor']) . '</b>'
        . '<button class="sec">Não é assinatura</button></form>';
}
}
if (!$radar['assinaturas']) echo '<p class="dica">Nenhuma ainda.</p>';
echo '<p class="dica">Assinatura = o mesmo nome em dois meses seguidos, perto do mesmo dia e com quase o mesmo valor, mais as contas fixas da lista de custos da pousada. Compra parcelada não conta. O que não for, toque em "Não é assinatura". "Em dobro" só avisa quando uma assinatura cobra duas vezes o mesmo valor no mesmo mês da compra.</p>';
echo '</details>';
echo '<details open class="card" id="telegram"' . (in_array($ok, ['tg', 'teste', 'tg_off'], true) || str_contains($msg, 'Telegram') || str_contains($msg, 'mensagem') ? ' open' : '') . '><summary><b>Avisos no Telegram</b> · '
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
echo '<details class="card" id="meta"' . (in_array($ok, ['meta', 'meta_contas', 'meta_off'], true) || str_contains($msg, 'Meta') || str_contains($msg, 'chave') || $metaErro !== '' ? ' open' : '') . '><summary><b>Anúncios da Meta</b> · '
    . (!empty($cfg['meta_token']) ? count((array) ($cfg['meta_contas'] ?? [])) . ' conta(s) ligada(s)' : 'desligados') . '</summary>';
if (empty($cfg['meta_token'])) echo '<form method="post" class="form">' . $csrf . '<input type="hidden" name="op" value="meta_token">'
    . '<p class="dica">Cada cobrança "FACEBK *…" do cartão é de uma conta de anúncio. Com uma chave de leitura da Meta, a central acha a conta pelo valor e pela data e põe no negócio dono dela. A da Pousada fica "já no painel", porque o painel dela já conta os anúncios.</p>'
    . '<ol class="dica"><li>Em cada empresa (Vet, Alta Vista, Galeria, Campeche), no Gerenciador de Negócios: Contas de anúncio → a conta → <b>Atribuir parceiro</b> → ID da empresa da AET Solidez → permissão de ver desempenho.</li>'
    . '<li>Na AET Solidez: Usuários do sistema → adicionar → <b>Atribuir ativos</b>: as contas de anúncio, ver desempenho.</li><li><b>Gerar token</b>: permissão <b>ads_read</b>, validade "Nunca". Cole aqui.</li></ol>'
    . '<label>Chave (token) da Meta<input name="token" type="password" required autocomplete="off"></label><button>Gravar</button></form>';
else {
    if ($metaErro !== '') echo '<p class="erro">' . $h(rtrim($metaErro, '.')) . '. As cobranças da Meta ficam para você classificar até a chave voltar a funcionar.</p>';
    echo '<form method="post" class="form">' . $csrf . '<input type="hidden" name="op" value="meta_contas"><p class="dica">De quem é cada conta de anúncio:</p>';
    foreach ((array) ($cfg['meta_lista'] ?? []) as $id => $nome) {
        echo '<label>' . $h($nome) . '<select name="conta[' . $h((string) $id) . ']"><option value="">Não usar</option>';
        foreach (CENTROS as $c => $n) echo '<option value="' . $c . '"' . (($cfg['meta_contas'][$id] ?? '') === $c ? ' selected' : '') . '>' . $h($n) . '</option>';
        echo '</select></label>';
    }
    echo '<button>Gravar</button></form><form method="post" style="display:inline">' . $csrf . '<input type="hidden" name="op" value="meta_desligar"><button class="sec" onclick="return confirm(\'Desligar e apagar a chave da Meta?\')">Desligar</button></form>';
}
echo '</details>';
}
echo '<p class="dica"><a href="?sair=1">Sair</a></p></main></body></html>';
