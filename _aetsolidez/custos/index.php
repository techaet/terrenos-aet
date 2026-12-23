<?php
declare(strict_types=1);
// Central de custos da AET Solidez (aetsolidez.com.br/custos/). Fase 1: os seis centros, o custo da pousada (painel dela, porta
// admin/central_api.php), o Banco Inter, as faturas e os extratos numa lista só, com a escolha na linha e as regras. Senha própria, criada pelo link de convite.
require __DIR__ . '/lib.php';
require __DIR__ . '/assistente.php';
date_default_timezone_set('America/Sao_Paulo');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: same-origin');
session_name('central_aet');
session_set_cookie_params(['lifetime' => 30 * 86400, 'path' => '/custos/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.gc_maxlifetime', (string) (30 * 86400));
// Porta da pousada (09/12/2026): GET ?api=pousada&mes=AAAA-MM com X-Central-Key = a chave com que a central lê o painel dela (config
// pousada_chave). Devolve o custo da Pousada do mês (total, imposto pago, linhas), para a aba Custos e o Resultado do painel dela. Sem sessão, só leitura.
$api = ($_GET['api'] ?? '') === 'pousada';
if ($api) define('CENTRAL_SO_COPIA', true);  // responde com as cópias guardadas (central_so_copia)
if (!$api) session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$brl = fn(float $v) => 'R$ ' . number_format($v, 2, ',', '.');
$cfg = central_ler('config');
if ($api && (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || strlen((string) ($cfg['pousada_chave'] ?? '')) < 32 || !hash_equals((string) $cfg['pousada_chave'], (string) ($_SERVER['HTTP_X_CENTRAL_KEY'] ?? '')))) { http_response_code(404); exit; }
$post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($post && !hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Página vencida: volte e tente de novo.'); }
$msg = '';

function topo(string $titulo): void {
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">'
        . '<title>' . $titulo . ' · AET Solidez</title><link rel="icon" href="/favicon-32x32.png"><style>'
        . ':root{color-scheme:dark;--ink:#e8eaed;--muted:#9aa3ae;--line:#2e353d;--bg:#12161a;--card:#1b2026;--areia:#2b2413;--areia-b:#5e4b1e;--erro:#f08a80;--campo:#232a31;--sobre:#12161a;--sobre-m:#4a5360;--ambar:#e0b354;--verde:#6cc48a;--ok-f:#16301f;--ok-b:#2f5a3c;--erro-f:#3a1b1b;--erro-b:#6b3030;--hover:#232a31;--trilho:#2a3038;--bar:#7f98c9;--bar2:#5f76a6;--bar-p:#3d4759;--eixo:#4a515a}'
        . '*{box-sizing:border-box}html{overflow-x:clip}body{margin:0;font:16px/1.45 system-ui,-apple-system,Segoe UI,sans-serif;color:var(--ink);background:var(--bg)}'
        . 'main{max-width:1120px;margin:0 auto;padding:20px 16px 60px}h1{font-size:20px;margin:0}a{color:inherit}'
        . '.topo{display:flex;flex-wrap:wrap;gap:10px 16px;align-items:center;margin-bottom:16px}.topo .total{font-size:30px;font-weight:700;margin-left:auto}'
        . 'input,select,button{font:inherit}input,select{padding:8px 10px;border:1px solid var(--line);border-radius:8px;background:var(--campo)}'
        . 'button,.bt{padding:9px 16px;border:0;border-radius:8px;background:var(--ink);color:var(--sobre);cursor:pointer;text-decoration:none;display:inline-block}.sec{background:var(--campo);color:var(--ink);border:1px solid var(--line)}'
        . '.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px;margin-bottom:14px}'
        . '.grade{display:grid;gap:14px}@media(min-width:720px){.grade{grid-template-columns:repeat(2,1fr)}}@media(min-width:1040px){.grade{grid-template-columns:repeat(3,1fr)}}'
        . '.grade .card{margin:0;border-top:5px solid var(--cor)}.cab{display:flex;justify-content:space-between;align-items:baseline;font-weight:600}.cab small{color:var(--muted);font-weight:400}'
        . '.val{display:block;font-size:24px;font-weight:700;margin:4px 0 8px}.barra{height:6px;border-radius:3px;background:var(--line);overflow:hidden;margin-bottom:8px}.barra i{display:block;height:100%;background:var(--cor)}'
        . '.l{display:flex;justify-content:space-between;gap:10px;padding:6px 0;border-top:1px solid var(--line);font-size:14px}.l small{display:block;color:var(--muted);font-size:12px}.l b{white-space:nowrap;font-weight:600}.arqv{align-items:center}.arqv>span{flex:1;min-width:0}.arqv b{font-variant-numeric:tabular-nums}.arqv button{padding:6px 12px;font-size:14px;align-self:center}'
        . 'details summary{cursor:pointer;color:var(--muted);font-size:14px;margin-top:4px}.dica{color:var(--muted);font-size:14px}.grupo{margin:16px 0 4px;font-size:15px}'
        . '.sem{background:var(--areia);border-color:var(--areia-b)}.sem .l{align-items:center;flex-wrap:wrap}.sem .l span{flex:1;min-width:180px}.sem select{max-width:100%}.sem label{font-size:13px;color:var(--muted);white-space:nowrap}'
        . '.ok{background:var(--ok-f);border:1px solid var(--ok-b);padding:10px 14px;border-radius:10px;margin-bottom:14px}.erro{background:var(--erro-f);border:1px solid var(--erro-b);color:var(--erro);padding:10px 14px;border-radius:10px;margin-bottom:14px}'
        . '.partes{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0}.partes span{background:var(--bg);border-radius:20px;padding:3px 10px;font-size:13px}'
        . '.login{max-width:360px;margin:12vh auto}.login input{width:100%;margin:6px 0 12px}'
        . '.acoes{display:grid;gap:14px;margin-bottom:14px}@media(min-width:720px){.acoes{grid-template-columns:1fr 1fr;align-items:start}}.acoes .card{margin:0}.acoes summary{color:var(--ink);font-size:16px}'
        . '.form label{display:block;font-size:14px;color:var(--muted);margin:10px 0}.form input,.form select{display:block;width:100%;margin-top:4px;color:var(--ink)}.form button{margin-top:6px}'
        . '.qp{width:100%;border-collapse:collapse;font-size:15px;margin-top:8px}.qp th{font-weight:400;color:var(--muted);font-size:13px;text-align:right}.qp td{padding:6px 0;border-top:1px solid var(--line);text-align:right}.qp td:first-child,.qp th:first-child{text-align:left}.qp td i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:8px}.qp .sep td{border-top:2px solid var(--ink)}.pos{color:var(--verde)}.neg{color:var(--erro)}'
        . '.solta{display:flex!important;flex-direction:column;align-items:center;gap:2px;border:2px dashed var(--line);border-radius:12px;padding:22px 12px;text-align:center;cursor:pointer;color:var(--ink)!important}.solta.em{border-color:var(--ink);background:var(--bg)}.solta input{position:absolute;width:1px;height:1px;opacity:0}.solta span{font-size:13px;color:var(--muted)}'
        . '.arq{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid var(--line)}.arq .n{font-size:14px;word-break:break-all}.arq .x{padding:2px 10px;background:none;color:var(--muted);border:1px solid var(--line)}'
        . '.alerta{background:var(--erro-f);margin:0 -8px;padding:6px 8px;border-radius:6px}'
        . '.chips{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:10px 0}.chips .rot{font-size:12px;color:var(--muted);min-width:64px}'
        . '.chip{display:inline-block;padding:5px 10px;border:1px solid var(--line);border-radius:10px;text-decoration:none;font-size:14px;background:var(--campo)}.chip small{display:block;color:var(--muted);font-size:12px}.chip small i{font-style:normal;color:var(--ambar)}'
        . '.chip>i{display:inline-block;width:8px;height:8px;border-radius:2px;background:var(--cor);margin-right:6px}.chip.on{border-color:var(--ink);box-shadow:inset 0 0 0 1px var(--ink);background:var(--bg)}'
        . '.filtro{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:6px 0 10px}.filtro.vis>i{width:1px;height:22px;background:var(--line);margin:0 4px}.mesl{display:flex;justify-content:space-between;align-items:baseline;gap:12px;font-size:14px;color:var(--muted);margin:2px 2px 10px}.mesl b{color:var(--ink);font-weight:600;text-transform:capitalize}.mesl .okc{color:var(--verde);font-size:13px;white-space:nowrap}.mesl a{color:var(--ambar);font-weight:600;white-space:nowrap;text-decoration:none}.t3 .tile b{font-size:26px;letter-spacing:-.5px;font-variant-numeric:tabular-nums}@media(max-width:760px){.tiles.t3{grid-template-columns:1fr 1fr}.tiles.t3>:nth-child(3),.tiles.t3>:only-child{grid-column:1/-1}.tiles.t3 .tile b{font-size:21px}.tiles.t3 .tile{padding:12px 14px}.mesl{flex-direction:column;gap:2px}}.det .l2>span:first-child{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}@media(max-width:760px){.filtro.vis{flex-wrap:nowrap;overflow-x:auto;margin-right:-16px;padding-right:16px;scrollbar-width:none}.filtro.vis>*{flex:none}}.aba{padding:6px 12px;border-radius:20px;border:1px solid var(--line);text-decoration:none;font-size:14px;background:var(--campo)}.aba.on{background:var(--ink);color:var(--sobre);border-color:var(--ink)}.filtro input{margin-left:auto;min-width:180px}'
        . '.lin{display:grid;grid-template-columns:46px minmax(0,1fr) auto 250px 68px 76px;gap:8px;align-items:center;padding:6px 4px;border-top:1px solid var(--line);font-size:14px;scroll-margin-top:80px}'
        . '.lin .d{color:var(--muted);font-size:13px}.lin .n{overflow-wrap:anywhere}.lin .n small{display:block;color:var(--muted);font-size:12px}.lin .v{white-space:nowrap;text-align:right}.lin.ent .v{color:var(--verde)}.lin select{width:100%;padding:6px 8px}'
        . '.lin .s{font-size:12px;color:var(--muted);white-space:nowrap}.lin .m{font-size:12px;color:var(--muted);text-align:right}.lin .m.alto{color:var(--ambar);font-weight:600}.lin.conf{background:var(--areia)}.lin:target{outline:2px solid var(--ink);border-radius:6px}'
        . '.lin.regra{grid-template-columns:minmax(0,1fr) 260px 32px}.painel{margin:0 0 10px}'
        . '.regra-nova{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin:10px 0}.regra-nova label{display:flex;flex-direction:column;font-size:13px;color:var(--muted);gap:4px}'
        . '.dia{display:flex;justify-content:space-between;align-items:baseline;margin:16px 0 2px;font-size:13px;color:var(--muted)}.dia small{font-weight:400}.filtros{margin-bottom:4px}.filtros summary{list-style:none;margin:0;color:var(--ink)}.filtros summary::-webkit-details-marker{display:none}.filtros summary.forte{color:var(--sobre)}'
        . '.lin .n small.tag{display:inline;border:1px solid var(--line);border-radius:10px;padding:0 6px;margin-left:4px}.regra .x{padding:0;width:30px;height:30px;border-radius:50%;background:none;color:var(--muted);border:1px solid var(--line);font-size:18px;line-height:1}.regra .x:hover{color:var(--erro);border-color:var(--erro)}'
        . '.gr{border-top:1px solid var(--line)}.gr>summary{display:flex;gap:8px;align-items:baseline;padding:12px 4px;margin:0;color:var(--ink);font-size:16px;font-weight:600;list-style:none}.gr>summary::-webkit-details-marker{display:none}.gr>summary::before{content:"▸";color:var(--muted)}.gr[open]>summary::before{content:"▾"}.gr>summary span{flex:1}.gr>summary small{font-weight:400;color:var(--muted)}.gr>summary:hover{background:var(--hover)}'
        . '.certo{padding:5px 10px;font-size:13px;border-radius:20px;background:var(--ok-f);color:var(--verde);border:1px solid var(--ok-b);white-space:nowrap}@media(min-width:901px){#cl .lin{grid-template-columns:28px 46px minmax(0,1fr) auto 240px 92px}}'
        . '.atencao{color:var(--ambar)}.radar .l{align-items:center;flex-wrap:wrap}.radar .l>span{min-width:180px}.radar .l>span{flex:1}.radar .l button{padding:3px 10px;font-size:13px;color:var(--muted)}.radar .l form{margin:0}.edita{margin:0 0 6px;font-size:13px}.edita summary{color:var(--muted);cursor:pointer}'
        . '.abas{display:flex;gap:4px;overflow-x:auto;border-bottom:1px solid var(--line);margin:0 0 16px}.abas a{padding:10px 14px;text-decoration:none;color:var(--muted);border-bottom:3px solid transparent;white-space:nowrap;font-size:15px}.abas a.on{color:var(--ink);border-color:var(--ink);font-weight:600}.abas .n{display:inline-block;background:var(--ambar);color:var(--sobre);border-radius:10px;padding:0 7px;font-size:12px;font-weight:600}'
        . '.grande{display:flex;align-items:baseline;gap:10px;margin-bottom:6px}.grande b{font-size:44px;line-height:1}.grande span{color:var(--muted)}.vazio{padding:20px 0;text-align:center;color:var(--muted)}[hidden]{display:none!important}'
        . '.lin{grid-template-columns:28px 46px minmax(0,1fr) auto 240px 64px}.lin .ck{width:20px;height:20px;margin:0;accent-color:var(--ink)}.lin .cat{justify-self:start;max-width:100%}'
        . '.pill{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;min-height:36px;border:1px solid var(--line);border-radius:20px;background:var(--campo);color:var(--ink);font-size:14px;text-align:left;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.pill:hover{border-color:var(--ink)}.pill.vaz{border-style:dashed;color:var(--ambar);border-color:var(--areia-b)}.pill.forte{background:var(--ink);color:var(--sobre);border-color:var(--ink)}.lin .cat.dica{font-size:13px}#livro .lin .cat.dica{padding-left:0;padding-right:0}#livro .lin .pill.cat{display:inline-block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:22px}#livro .lin .pill.cat .dot{display:inline-block;margin-right:6px;vertical-align:middle}'
        . '.dot{display:inline-block;width:10px;height:10px;border-radius:50%;flex:none}.pick{border:1px solid var(--line);border-radius:12px;padding:12px;margin:4px 0 10px;background:var(--campo);color:var(--ink);box-shadow:0 8px 24px rgba(0,0,0,.1)}.pick input{width:100%}.pick .g{font-size:12px;color:var(--muted);margin:12px 0 6px;text-transform:uppercase;letter-spacing:.04em}.pick .opts{display:flex;flex-wrap:wrap;gap:6px}.pick .fechar{margin-top:12px;color:var(--muted)}'
                . '.ini{padding:4px 2px 10px}.ini .rot{color:var(--muted);font-size:14px;margin:0}.ini .rot::first-letter{text-transform:uppercase}.ini .big{font-size:42px;font-weight:800;letter-spacing:-1px;line-height:1.1;margin:2px 0 8px}.ini p{max-width:64ch;margin:0 0 6px}'
        . '.aviso{background:var(--areia);border:1px solid var(--areia-b);color:var(--ambar);border-radius:10px;padding:8px 12px;font-size:14px;margin:0 0 14px}'
        . '.tiles{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:14px}.tile{margin:0;display:flex;flex-direction:column;text-decoration:none}.tile .rot{font-size:13px;color:var(--muted)}.tile b{font-size:22px}.tile small{font-size:13px;color:var(--muted);min-height:18px}.tile.acao{background:var(--ink);color:var(--sobre);border-color:var(--ink)}.tile.acao .rot,.tile.acao small{color:var(--sobre-m)}'
        . '.pf{border-top:1px solid var(--line)}.pf summary{display:grid;grid-template-columns:240px 1fr 124px;gap:10px;align-items:center;padding:10px 4px;margin:0;color:var(--ink);font-size:16px;list-style:none}.pf summary::-webkit-details-marker{display:none}.pf summary:hover{background:var(--hover)}.pf .v{text-align:right;font-weight:700;font-variant-numeric:tabular-nums}.pf .v small{display:block;white-space:nowrap;font-weight:400;color:var(--muted);font-size:12px}'
        . '.tr{height:12px;background:var(--trilho);border-radius:4px;overflow:hidden}.tr i{display:block;height:100%;background:var(--bar);border-radius:0 4px 4px 0}'
        . '.det{background:var(--hover);border-radius:10px;padding:10px 14px;margin:0 0 10px}.det h4{margin:10px 0 4px;font-size:12px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.04em}.det .l2{display:grid;grid-template-columns:232px 1fr 116px;gap:8px;align-items:center;padding:3px 0;font-size:14px}.det .l2 .v{text-align:right;font-variant-numeric:tabular-nums}.det .tr i{background:var(--bar2)}.det .kv{display:flex;justify-content:space-between;font-size:14px;padding:2px 0}'
        . '.cols{display:flex;gap:10px;align-items:flex-end;height:96px;margin:6px 0 2px}.cols div{flex:1;text-align:center;font-size:12px;color:var(--muted);display:flex;flex-direction:column;justify-content:flex-end;height:100%}.cols i{display:block;background:var(--bar);border-radius:4px 4px 0 0;min-height:2px}.cols .parc i{background:var(--bar-p)}.cols b{font-size:12px;color:var(--ink);font-weight:600}'
        . '.dv{display:grid;grid-template-columns:246px 1fr 130px;gap:8px;align-items:center;padding:7px 0;border-top:1px solid var(--line)}.dv .eixo{position:relative;height:14px;background:linear-gradient(var(--eixo),var(--eixo)) center/1px 100% no-repeat}.dv .eixo i{position:absolute;top:0;height:14px}.dv .eixo .p{left:50%;background:var(--verde);border-radius:0 4px 4px 0}.dv .eixo .n{right:50%;background:var(--erro);border-radius:4px 0 0 4px}.dv b{text-align:right;font-variant-numeric:tabular-nums}'
        . '.tot{display:flex;justify-content:space-between;border-top:2px solid var(--ink);padding-top:8px;margin-top:4px;font-weight:800;font-size:18px}'
        . '.pn{display:flex;gap:10px}.pn a{flex:1;text-align:center;font-size:12px;color:var(--muted);text-decoration:none}.pn span{display:flex;flex-direction:column}.pn .up{justify-content:flex-end;border-bottom:1px solid var(--eixo)}.pn .dn{min-height:8px;margin-bottom:4px}.pn i{display:block}.pn .up i{background:var(--verde);border-radius:4px 4px 0 0}.pn .dn i{background:var(--erro);border-radius:0 0 4px 4px}.pn .parc i{opacity:.4}.pn b{font-size:12px}'
        . '.topo .eng{margin-left:auto}.topo .eng.on{border-color:var(--ink);box-shadow:inset 0 0 0 1px var(--ink)}.mesnav{display:flex;align-items:center;gap:4px}.mesnav a{display:inline-flex;width:34px;height:34px;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:50%;background:var(--campo);text-decoration:none}'
        . '@media(max-width:600px){.ini .big{font-size:32px}.pf summary{grid-template-columns:112px 1fr 112px}.det .l2{grid-template-columns:104px 1fr 104px}.dv{grid-template-columns:118px 1fr 118px}}'
        . '.ask{display:flex;flex-wrap:wrap;gap:8px;align-items:center;background:var(--ok-f);border:1px solid var(--ok-b);border-radius:10px;padding:8px 12px;margin:6px 0;font-size:14px}.ask span{flex:1;min-width:220px}'
        . '#lote{position:sticky;bottom:12px;display:flex;flex-wrap:wrap;gap:8px;align-items:center;background:var(--ink);color:var(--sobre);padding:10px 14px;border-radius:14px;box-shadow:0 8px 24px rgba(0,0,0,.2);z-index:5}#lote>span{flex:1}#lote .pick{flex-basis:100%;max-height:55vh;overflow:auto;margin:0 0 4px}'
        . '.cn{display:grid;grid-template-columns:minmax(0,170px) 1fr auto 44px;gap:10px;align-items:center;padding:8px 0;border-top:1px solid var(--line);text-decoration:none}.cn span:first-child{display:flex;gap:8px;align-items:center}.cn .barra{margin:0}.cn small{color:var(--muted);text-align:right}.cn:hover b{text-decoration:underline}'
        . '.divi{display:grid;grid-template-columns:minmax(0,1fr) 124px minmax(0,1.5fr);gap:8px;align-items:center;padding:8px 0;border-top:1px solid var(--line)}.divi form{margin:0;min-width:0}.divi select{width:100%;min-width:0}.divi .apaga select{flex:1}.divi .nome input{width:100%}.divi .apaga{display:flex;gap:6px}.divi.nova{display:flex}.divi.nova input{flex:1;min-width:0}@media(max-width:700px){.divi{grid-template-columns:minmax(0,1fr) 124px}.divi>.apaga,.divi>.dica{grid-column:1/-1}}'
        . '@media(max-width:900px){.lin{grid-template-columns:28px 42px minmax(0,1fr) auto;grid-template-areas:"ck n n v" "ck d cat cat"}.lin>:nth-child(1){grid-area:ck}.lin .d{grid-area:d}.lin .n{grid-area:n}.lin .v{grid-area:v}.lin .cat{grid-area:cat}.lin .m{display:none}.lin.regra{grid-template-columns:minmax(0,1fr) 150px 32px;grid-template-areas:none}.lin .m.tem{display:block;grid-area:certo}#cl .lin{grid-template-areas:"ck n n v" "ck d cat certo"}.lin.regra>*{grid-area:auto}.filtro input{margin-left:0;width:100%}.cn{grid-template-columns:minmax(0,1fr) auto 40px}.cn .barra{display:none}.grande b{font-size:36px}}'
        . '.top{position:sticky;top:0;z-index:20;margin:-20px 0 18px;background:var(--bg);box-shadow:0 0 0 100vmax var(--bg);clip-path:inset(0 -100vmax)}.top::after{content:"";position:absolute;left:calc(50% - 50vw);right:calc(50% - 50vw);bottom:0;border-bottom:1px solid var(--line)}.top .in{display:flex;align-items:center;gap:20px;height:58px}.marca{font-size:13px;color:var(--muted);text-decoration:none;white-space:nowrap}.mes{display:flex;align-items:center;gap:2px}.mes>a,.mes>i{display:inline-flex;width:30px;height:30px;align-items:center;justify-content:center;border-radius:50%;color:var(--muted);text-decoration:none;font-size:18px}.mesrot{position:relative;padding:4px 8px;border-radius:8px;font-size:19px;font-weight:700;white-space:nowrap}.mesrot::first-letter{text-transform:uppercase}.mesrot small{font-weight:400;color:var(--muted);font-size:15px}.mesrot input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;padding:0;border:0}.mes>a:hover,.mesrot:hover,.ic:hover{background:var(--hover)}.top .abas{align-self:stretch;margin:0;border:0;overflow:visible}.top .abas a{display:flex;align-items:center;gap:6px;padding:0 12px;border-bottom-width:2px}.dir{margin-left:auto;display:flex;align-items:center;gap:4px}.ic{display:inline-flex;width:36px;height:36px;align-items:center;justify-content:center;border-radius:50%;background:none;color:var(--muted);font-size:17px;padding:0;text-decoration:none}.ic.on{color:var(--ink);background:var(--hover)}.ass{margin-left:6px;padding:7px 14px;border-radius:999px;background:var(--bar);color:var(--sobre);font-weight:600;font-size:14px}.pe{display:none}@media(max-width:1000px){.marca{display:none}}@media(max-width:760px){.top{margin-bottom:12px}.top .in{height:50px;gap:8px}.top .abas,.ass{display:none}main{padding-bottom:96px}#lote{bottom:74px}.pe{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:30;background:var(--card);border-top:1px solid var(--line);padding:6px 4px calc(6px + env(safe-area-inset-bottom))}.pe a,.pe button{flex:1;position:relative;text-align:center;font-size:11px;color:var(--muted);text-decoration:none;padding:4px 0;background:none;border-radius:8px}.pe i{display:block;font-style:normal;font-size:19px;line-height:1.3}.pe .on{color:var(--ink);font-weight:600}.pe .as{color:var(--bar)}.pe .n{position:absolute;top:0;left:56%;background:var(--ambar);color:var(--sobre);border-radius:10px;padding:0 6px;font-size:11px;font-weight:700}}.ferr{display:flex;flex-wrap:wrap;gap:8px;align-items:center;position:relative;margin-bottom:4px}.ferr .busca{flex:1;min-width:200px;max-width:420px;margin:0}.ferr .busca input{width:100%;padding:9px 12px;border-radius:10px;color:var(--ink)}.seg{display:flex;background:var(--campo);border:1px solid var(--line);border-radius:10px;padding:3px}.seg a{padding:6px 12px;border-radius:7px;font-size:14px;color:var(--muted);text-decoration:none}.seg a.on{background:var(--ink);color:var(--sobre);font-weight:600}.ferr .filtros{margin:0}.ferr .pill{border-radius:10px;min-height:40px}.ferr .fim{margin-left:auto;display:flex;gap:8px}.ferr .fim>button:last-child{border-radius:10px;font-weight:600;font-size:14px}.pop{position:absolute;left:0;right:0;top:calc(100% + 6px);z-index:15;margin:0;padding:12px;background:var(--card);border:1px solid var(--line);border-radius:12px;box-shadow:0 12px 32px rgba(0,0,0,.5)}body.sel .selbt{background:var(--ink);color:var(--sobre);border-color:var(--ink)}#addP{margin:10px 0 4px}#addP~#cl{margin-top:14px}.cont{font-size:13px;color:var(--muted);margin:10px 2px 0}.cont a{color:var(--ink)}.bloco{background:var(--card);border:1px solid var(--line);border-radius:14px;overflow:hidden}#livro .dia{margin:22px 2px 6px}#livro .dia b{color:var(--ink);font-size:14px;font-weight:600}#livro .lin{grid-template-columns:minmax(0,1fr) 250px 60px 118px;grid-template-areas:"n cat m v";gap:12px;padding:10px 16px;font-size:15px}#livro .bloco>.lin:first-child{border-top:0}#livro .lin:hover{background:var(--hover)}#livro .lin>:first-child{display:none;grid-area:ck}#livro .lin .d{display:none}#livro .lin .n{grid-area:n}#livro .lin .cat{grid-area:cat}#livro .lin .m{grid-area:m;display:block}#livro .lin .v{grid-area:v;font-variant-numeric:tabular-nums}body.sel #livro .lin{grid-template-columns:28px minmax(0,1fr) 250px 60px 118px;grid-template-areas:"ck n cat m v"}body.sel #livro .lin>:first-child{display:block}#livro .pick{margin:8px 16px 12px}@media(max-width:900px){#livro .lin{grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"n v" "cat cat";gap:4px 10px;padding:11px 14px}body.sel #livro .lin{grid-template-columns:28px minmax(0,1fr) auto;grid-template-areas:"ck n v" "ck cat cat"}#livro .lin .m,#livro .lin .n small{display:none}#livro .lin .cat{font-size:13px;min-height:30px;padding:3px 10px}#livro .lin .cat::after{content:attr(data-conta);color:var(--muted);font-size:12px;margin-left:4px}.ferr .busca{max-width:none;flex-basis:100%}}.cfx{display:flex;align-items:flex-end;gap:14px 20px;flex-wrap:wrap;margin-bottom:16px}.cfx p{margin:0}.cfx .rot{color:var(--muted);font-size:14px}.cfx .big{font-size:38px;font-weight:800;letter-spacing:-1px;line-height:1.1}.cfx>button{border-radius:10px;font-weight:600;font-size:14px}.cfe{display:flex;gap:8px;flex-wrap:wrap;margin-left:auto}.cfe span{padding:7px 12px;border-radius:10px;border:1px solid var(--line);font-size:14px;color:var(--muted)}.cfe b{color:var(--ink);margin-right:5px}.cfe .al{border-color:var(--areia-b);background:var(--areia);color:var(--ambar)}.cfe .al b{color:var(--ambar)}.cfg{display:flex;justify-content:space-between;font-size:13px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin:22px 2px 6px}.cfg span{text-transform:none;letter-spacing:0;font-weight:400}.cfr,.cfh{display:grid;grid-template-columns:minmax(0,1.4fr) 50px 210px 130px 150px;gap:14px;align-items:center;padding:11px 16px;font-size:15px}.cfh{font-size:12px;color:var(--muted);padding:8px 16px}.cf{border-top:1px solid var(--line)}.bloco>.cf:first-child{border-top:0}.cf>summary{list-style:none;margin:0;color:var(--ink)}.cf>summary::-webkit-details-marker{display:none}.cf>summary:hover{background:var(--hover)}.cfr .nm small{display:none;color:var(--muted);font-size:12.5px}.cfr .m{color:var(--muted);font-size:14px}.cfr .v{text-align:right;font-variant-numeric:tabular-nums}.cfr .v small{color:var(--muted);font-size:13px}.selo{justify-self:end;font-size:13px;padding:4px 10px;border-radius:999px;white-space:nowrap}.selo.s-ok{background:var(--ok-f);color:var(--verde)}.selo.s-at{background:var(--areia);color:var(--ambar)}.selo.s-er{background:var(--erro-f);color:var(--erro)}.selo.s-ne{color:var(--muted);border:1px solid var(--line)}.cfd{margin:0 16px 14px;padding:12px 14px;background:var(--bg);border:1px solid var(--line);border-radius:10px;font-size:14px}.cfd p{margin:0 0 10px;color:var(--muted)}.cfd p:empty{display:none}.cfd .bts{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-start}.cfd .bts form{margin:0}.cfd .bts button,.cfd .edita>summary{padding:7px 12px;font-size:13px;border-radius:8px}.cfd .edita{margin:0}.cfd .edita>summary{display:inline-block;margin:0;border:1px solid var(--line);background:var(--campo);color:var(--ink);list-style:none}.cfd .edita>summary::-webkit-details-marker{display:none}.cfd .edita[open]{flex-basis:100%}.cfo>summary{margin:22px 2px 6px}#novaC>b{display:block;margin-bottom:4px}@media(min-width:720px){.cfd .form,#novaC .form{display:grid;grid-template-columns:1fr 1fr;gap:0 16px;align-items:end}.cfd .form button,#novaC .form button{justify-self:start}}@media(max-width:760px){.cfx .big{font-size:30px}.cfe{margin-left:0}.cfh{display:none}.cfr{grid-template-columns:minmax(0,1fr) auto;gap:2px 10px;padding:11px 14px}.cfr .m{display:none}.cfr .nm{grid-row:1/3}.cfr .nm small{display:block}.cfr .v{grid-column:2;grid-row:1}.cfr .selo{grid-column:2;grid-row:2;font-size:12px;padding:2px 8px}}'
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
if (!$api && empty($_SESSION['ok'])) {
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
// O assistente (coluna da direita): perguntas e conversa saem por assist_porta. O Confirmar de uma proposta troca o POST pelos campos
// que o servidor guardou e segue pelo caminho normal da tela, como se o dono tivesse preenchido o formulário.
if ($post && str_starts_with((string) ($_POST['op'] ?? ''), 'assist_')) {
    if ($_POST['op'] !== 'assist_confirmar') assist_porta($_POST);
    if (!($campos = assist_confirmar((string) ($_POST['pid'] ?? '')))) { header('Content-Type: application/json; charset=utf-8'); exit(json_encode(['ok' => false, 'erro' => 'Esta proposta venceu. Peça de novo.'], JSON_UNESCAPED_UNICODE)); }
    $_POST = $campos + ['csrf' => $_SESSION['csrf']];
}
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
    if ($op === 'cat_grupo' && isset($casa[$chave]) && isset(CASA_GRUPOS[$g = (string) ($_POST['grupo'] ?? '')])) {  // em que grupo a divisão aparece no Início
        $cat = central_ler('categorias');
        $cat['casa'] = $casa; $cat['grupos'][$chave] = $g;
        central_gravar('categorias', $cat); $voltar("mes=$mes&aba=categorias&ok=cat_grupo");
    }
    if ($op === 'cat_nova') {
        if ($nome === '') $msg = 'Escreva o nome da divisão.';
        elseif ($existe($nome)) $msg = 'Já existe uma divisão com esse nome.';
        else { $casa[central_casa_chave($nome, $casa)] = $nome; central_gravar('categorias', ['casa' => $casa] + central_ler('categorias')); $voltar("mes=$mes&aba=categorias&ok=cat_nova"); }
    } elseif ($op === 'cat_nome' && isset($casa[$chave])) {
        if ($nome === '') $msg = 'O nome não pode ficar vazio.';
        elseif ($existe($nome, $chave)) $msg = 'Já existe uma divisão com esse nome.';
        else { $casa[$chave] = $nome; central_gravar('categorias', ['casa' => $casa] + central_ler('categorias')); $voltar("mes=$mes&aba=categorias&ok=cat_nome"); }
    } elseif ($op === 'cat_apagar' && isset($casa[$chave])) {
        $para = (string) ($_POST['para'] ?? '');
        if (isset(PESSOAS[$chave])) $msg = 'Esta divisão é de quem tem cartão: dá para mudar o nome, mas não apagar.';
        elseif ($para === "casa:$chave" || !central_destino_ok($para)) $msg = 'Escolha para onde vão os lançamentos dela.';
        else {
            [$regras, $itens, $lanc] = central_casa_mover($regras, $itens, central_ler('lancamentos'), $chave, $para);
            unset($casa[$chave]);
            central_gravar('regras', $regras); central_gravar('itens', $itens); central_gravar('lancamentos', $lanc);
            central_gravar('categorias', ['casa' => $casa] + central_ler('categorias'));
            $voltar("mes=$mes&aba=categorias&ok=cat_apagada");
        }
    }
}
if ($op === 'nao_assinatura') {  // "não é assinatura": some do radar e dos avisos
    $nao = central_ler('radar_nao');
    $nao[central_norm((string) ($_POST['chave'] ?? ''))] = true;
    central_gravar('radar_nao', $nao);
    $voltar("mes=$mes&aba=fixas");
}
if (in_array($op, ['conta_salvar', 'conta_apagar', 'conta_fora'], true)) {  // cadastro das contas fixas (nunca soma: só o que se espera e como achar)
    $contas = central_ler('contas');
    $id = (string) ($_POST['id'] ?? '');
    if ($op === 'conta_apagar') unset($contas[$id]);
    elseif ($op === 'conta_fora') {  // "Paguei por fora" liga e desliga, só neste mês
        if (isset($contas[$id])) { if (empty($contas[$id]['fora'][$mes])) $contas[$id]['fora'][$mes] = true; else unset($contas[$id]['fora'][$mes]); }
    } else {
        $c = central_conta_limpa($_POST);
        if ($c['conta'] === '') $msg = 'Escreva o nome da conta.';
        else {
            if (!isset($contas[$id])) for ($id = $base = str_replace(' ', '-', central_norm($c['conta'])) ?: 'conta', $i = 2; isset($contas[$id]); $i++) $id = "$base-$i";
            $contas[$id] = $c + ['fora' => (array) ($contas[$id]['fora'] ?? [])];
        }
    }
    if (!$msg) { central_gravar('contas', $contas); $voltar("mes=$mes&aba=fixas&ok=" . ($op === 'conta_apagar' ? 'conta_apagada' : 'conta')); }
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
            $extra = ['vencimento' => $r['vencimento'], 'total' => $r['total'], 'compras_ate' => $r['compras_ate']];
        }
        [$novos, $classe] = central_classificar_aplicar($novos, central_classificar_ia($novos, $regras), $regras);
        central_gravar('lancamentos', central_ler('lancamentos') + $novos);
        $itens = central_ler('itens') + $classe;
        central_gravar('itens', $itens);
        $faturas[$fid] = $extra + ['cartao' => $cartao, 'banco' => $fi['banco'], 'titular' => $fi['titular'], 'pessoa' => $fi['pessoa'], 'final' => $fi['final'], 'mes' => $mesF,
            'soma' => round(array_sum(array_column($r['tipo'] === 'fatura' ? $r['linhas'] : $novos, 'valor')), 2), 'despesas' => central_so_despesas($r['linhas']), 'n' => count($novos),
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
if ($op === 'fatura_linha') {  // linha que a leitura pulou (a IA engole uma repetida): entra na fatura como as outras
    $fid = (string) ($_POST['fatura'] ?? '');
    $faturas = central_ler('faturas');
    $fa = $faturas[$fid] ?? null;
    $v = central_valor_br((string) ($_POST['valor'] ?? ''));
    $desc = trim(mb_substr((string) ($_POST['descricao'] ?? ''), 0, 80));
    $dia = preg_match('~^\d{2}/\d{2}$~', (string) ($_POST['data'] ?? '')) ? (string) $_POST['data'] : '';
    if (!$fa || ($fa['tipo'] ?? '') === 'extrato' || !$v || $desc === '' || $dia === '') $msg = 'Escolha a fatura e diga o dia (dd/mm), o nome e o valor da linha que faltou.';
    else {
        $tudo = central_ler('lancamentos');
        $dela = array_filter($tudo, fn($l) => ($l['fatura'] ?? '') === $fid);
        $id = "$fid-x" . count($dela);
        $nova = ['id' => $id] + current(central_fatura_lancamentos($fid, (string) $fa['cartao'], (string) $fa['mes'], [['data' => $dia, 'descricao' => $desc, 'valor' => $v, 'parcela' => '', 'final' => '']], '', (string) ($fa['pessoa'] ?? '')));
        central_gravar('lancamentos', $tudo + [$id => $nova]);
        $faturas[$fid] = ['soma' => round((float) $fa['soma'] + $v, 2), 'despesas' => round((float) ($fa['despesas'] ?? central_so_despesas($dela)) + max(0.0, $v), 2), 'n' => (int) $fa['n'] + 1] + $fa;
        central_gravar('faturas', $faturas);
        $voltar('mes=' . $fa['mes'] . '&aba=ajustes&ok=fatura_linha');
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

require __DIR__ . '/mes.php';  // monta o mês: $p, $t, $rc, $qp, $radar, $falta, $livro…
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

$pend = array_values(array_filter($livro, fn($l) => $l['conferir']));
$ABAS = ['inicio' => 'Início', 'lancamentos' => 'Lançamentos', 'fixas' => 'Contas fixas', 'classificar' => 'Classificar', 'ajustes' => 'Ajustes', 'categorias' => 'Categorias', 'regras' => 'Regras'];
$vista = in_array($_GET['v'] ?? '', ['negocios', ...array_keys(CENTROS)], true) ? (string) $_GET['v'] : 'tudo';  // tudo, só os negócios, ou um centro só
$um = $vista !== 'casa' && isset(CENTROS[$vista]);
$aba = (string) ($_GET['aba'] ?? (str_starts_with($op, 'cat_') ? 'categorias' : (str_starts_with($op, 'regra') ? 'regras' : (str_starts_with($op, 'tg_') || str_starts_with($op, 'meta_') ? 'ajustes' : '')))) ;
if (!isset($ABAS[$aba])) $aba = 'inicio';  // a resposta primeiro; o antigo ?aba=resumo cai aqui
$MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$mesNome = $MESES[(int) substr($mes, 5) - 1] . ' de ' . substr($mes, 0, 4);
$corDe = fn(string $d) => $d === ESTORNO ? '#7fa9a6' : ($d === LUCROS ? '#b08d57' : ($d === NAO_E_CUSTO ? '#8a8f96' : ($cores[str_starts_with($d, 'casa:') ? 'casa' : $d] ?? (isset(POR_USO[$d]) || $d === IMPOSTO ? '#8a4f7d' : '#8a8f96'))));
$recRotulo = fn(string $d) => $d === 'ignorar' ? 'Transferência / não é receita' : (RECEITA_DESTINOS[$d] ?? $d);
$recOpcoes = function (string $sel) use ($h, $recRotulo) {
    $o = '<option value="">Escolher…</option>';
    foreach (RECEITA_DESTINOS as $k => $n) $o .= '<option value="' . $k . '"' . ($k === $sel ? ' selected' : '') . '>' . $h($recRotulo($k)) . '</option>';
    return $o;
};
// as escolhas do seletor de categoria (o mesmo nas linhas e no lote)
$OPC = ['saida' => [['Negócios', array_map(fn($k) => [$k, CENTROS[$k], $cores[$k], CENTROS[$k]], array_values(array_diff(array_keys(CENTROS), ['casa'])))],
    ['Casa', array_map(fn($k, $n) => ["casa:$k", "Casa · $n", $cores['casa'], $n], array_keys(central_casa()), central_casa())],
    ['Dividido', [['galeria+pousada', 'Galeria + Pousada (dividido)', '#8a4f7d', 'Metade em cada: custo que serve às duas'],
        [IMPOSTO, 'Imposto (Pousada + Galeria)', '#8a4f7d', 'Darf e Receita Federal: dividido pela receita de cada uma nos 3 meses antes']]],
    ['Não é custo', [[ESTORNO, 'Estorno a hóspede', '#7fa9a6', 'Devolução de reserva cancelada ou de caução'], [LUCROS, 'Distribuição de lucros', '#b08d57', 'Retirada do sócio: sai do caixa, não é custo'], [NAO_E_CUSTO, 'Transferência / não é custo', '#8a8f96', 'Transferência, pagamento da fatura, investimento']]]],
    'entrada' => [['Receita de', array_map(fn($k) => [$k, $recRotulo($k), $cores[$k], $recRotulo($k)], ['galeria', 'veterinaria', 'pousada'])],
    ['Entrou sem ser receita de um negócio', [['casa', $recRotulo('casa'), $cores['casa'], 'Dinheiro de fora que entrou na conta pessoal'], ['aet', $recRotulo('aet'), $cores['aet'] ?? '#8a8f96', 'Dinheiro que o sócio pôs na operação']]],
    ['Não é receita', [[LUCROS, $recRotulo(LUCROS), '#b08d57', 'O sócio tirou lucro de uma empresa: não soma de novo'], ['ignorar', $recRotulo('ignorar'), '#8a8f96', 'Transferência entre as suas contas']]]]];
$marca = ['ia' => 'IA', 'regra' => 'regra', 'auto' => 'auto', 'painel' => 'painel', 'duvida' => 'a conferir', 'voce' => ''];
$contaCurta = fn(string $c) => preg_match('~^(\S+) .*(•\S+)$~u', $c, $m) ? "$m[1] $m[2]" : $c;  // "Cartão Santander Leo •5690" -> "Cartão •5690"
$linha = function (array $l) use ($contaCurta, $h, $brl, $corDe, $recRotulo, $marca, $aba) {
    $ent = $l['tipo'] === 'entrada';
    $d = $l['destino'];
    $rot = $d === '' ? '' : ($ent ? $recRotulo($d) : central_rotulo($d));
    $cat = $l['por'] === 'painel' ? '<span class="cat dica" data-conta="' . $h($contaCurta($l['conta'])) . '">Pousada · pelo painel dela</span>'
        : '<button type="button" class="pill cat' . ($d === '' ? ' vaz' : '') . '" data-conta="' . $h($contaCurta($l['conta'])) . '" aria-label="Categoria de ' . $h($l['descricao']) . ': ' . $h($rot ?: 'escolher') . '">'
            . ($d === '' ? 'Escolher categoria' : '<i class="dot" style="background:' . $corDe($d) . '"></i>' . $h($rot)) . '</button>';
    return '<div class="lin' . ($ent ? ' ent' : '') . ($l['conferir'] ? ' conf' : '') . '" id="l-' . $h($l['id']) . '" data-id="' . $h($l['id']) . '" data-tipo="' . $l['tipo'] . '" data-k="' . $h(central_norm($l['descricao']))
        . '" data-nome="' . $h($l['descricao']) . '" data-por="' . $h($d === '' ? '' : $l['por']) . '" data-d="' . $h($d) . '" data-v="' . abs($l['valor']) . '">'
        . ($l['por'] === 'painel' ? '<span></span>' : '<input type="checkbox" class="ck" aria-label="Marcar ' . $h($l['descricao']) . '">')
        . '<span class="d">' . $h(substr($l['data'], 0, 5)) . '</span><span class="n">' . $h($l['descricao']) . '<small>' . $h(implode(' · ', array_filter([$l['conta'], $l['detalhe'], !$ent && $l['valor'] > 0 ? 'estorno: dinheiro de volta' : '']))) . '</small></span>'
        . '<b class="v' . (!$ent && $l['valor'] > 0 ? ' pos' : '') . '">' . ($l['valor'] > 0 ? '+' : '−') . $brl(abs($l['valor'])) . '</b>' . $cat . ($aba === 'classificar' && $l['conferir'] && $d !== ''  // palpite: um toque confirma
            ? '<span class="m tem"><button type="button" class="certo" aria-label="O palpite de ' . $h($l['descricao']) . ' está certo">✓ Certo</button></span>'
            : '<span class="m">' . ($d === '' ? '' : $marca[$l['por']]) . '</span>') . '</div>';
};

topo('Central de custos');
$irMes = fn(int $n, string $s, string $rot) => '<a href="?mes=' . central_mes_soma($mes, $n) . '&amp;aba=' . $aba . ($vista === 'tudo' ? '' : '&amp;v=' . $vista) . '" aria-label="' . $rot . '">' . $s . '</a>';
$mesRot = $MESES[(int) substr($mes, 5) - 1] . ' <small>' . substr($mes, 0, 4) . '</small>';
$abasTopo = ['inicio', 'lancamentos', 'fixas', ...($pend || $aba === 'classificar' ? ['classificar'] : [])];  // "Classificar" só aparece enquanto há o que classificar
$abaLink = fn(string $k, string $ic = '') => '<a href="?mes=' . $mes . '&amp;aba=' . $k . '"' . ($k === $aba ? ' class="on" aria-current="page"' : '') . '>' . ($ic !== '' ? '<i>' . $ic . '</i>' : '') . $ABAS[$k]
    . ($k === 'classificar' && $pend ? ' <span class="n"' . ($ic === '' ? ' id="nAba"' : '') . '>' . count($pend) . '</span>' : '') . '</a>';
// uma barra só, fixa no alto: o mês, as abas e, à direita, atualizar, ajustes (arquivos, avisos, categorias, regras) e o assistente. No celular as abas descem para o pé da tela (.pe)
echo '<header class="top"><form method="get" class="in"><a class="marca" href="?mes=' . $mes . '">Central de custos</a><input type="hidden" name="aba" value="' . $aba . '">' . ($vista === 'tudo' ? '' : '<input type="hidden" name="v" value="' . $vista . '">')
    . '<span class="mes">' . $irMes(-1, '‹', 'Mês anterior') . '<span class="mesrot">' . $mesRot . '<input type="month" name="mes" value="' . $mes . '" max="' . date('Y-m') . '" onclick="try{this.showPicker()}catch(e){}" onchange="this.form.submit()" aria-label="Trocar o mês"></span>'
    . ($mes < date('Y-m') ? $irMes(1, '›', 'Mês seguinte') : '<i></i>') . '</span><nav class="abas" aria-label="Seções">' . implode('', array_map($abaLink, $abasTopo)) . '</nav>'
    . '<span class="dir"><button class="ic" name="atualizar" value="1" title="Atualizar agora" aria-label="Atualizar agora">↻</button><a class="ic' . (in_array($aba, ['ajustes', 'categorias', 'regras'], true) ? ' on' : '') . '" href="?mes=' . $mes . '&amp;aba=ajustes" title="Ajustes" aria-label="Ajustes">⚙</a>'
    . '<button type="button" class="ass" data-as aria-expanded="false" aria-controls="as">✦ Assistente</button></span></form></header>';
$ENG = ['ajustes' => 'Arquivos e avisos', 'categorias' => 'Categorias', 'regras' => 'Regras'];
if (isset($ENG[$aba])) { echo '<div class="filtro">'; foreach ($ENG as $k => $n) echo '<a class="aba' . ($k === $aba ? ' on' : '') . '" href="?mes=' . $mes . '&amp;aba=' . $k . '">' . $n . '</a>'; echo '</div>'; }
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
        $bate = central_fatura_bate($fa['total'], (float) $fa['soma'], (float) ($fa['despesas'] ?? $fa['soma']));
        $conf = (int) ($fa['conferir'] ?? 0);
        echo '<div class="' . ($bate ? 'ok' : 'erro') . '"><b>' . $h($fa['cartao']) . '</b>' . ($fa['vencimento'] ? ' · vence ' . $h(implode('/', array_reverse(explode('-', $fa['vencimento'])))) : '')
            . ' · ' . $fa['n'] . ' itens: ' . ($fa['n'] - $conf) . ' classificados' . ($conf ? ', <a href="?mes=' . $mes . '&amp;aba=classificar">' . $conf . ' para conferir</a>' : '') . ' · ' . $brl($fa['soma'])
            . ($fa['total'] === null ? '' : ($bate ? (abs($fa['soma'] - $fa['total']) > 1 ? ': as despesas batem com o total da fatura (' . $brl($fa['total']) . '); a diferença é estorno, que diminui o custo.' : ', bate com o total da fatura.') : '. O total da fatura é ' . $brl($fa['total']) . ': confira se faltou linha (ou se há saldo anterior ou juros). Se estiver errado, desfaça e envie de novo.'))
            . (($fa['pessoa'] ?? '') === '' ? ' Não achei de quem é o cartão: o que ficou em dúvida está em "A classificar".' : '') . '</div>';
    }
    foreach ((array) ($fl['erros'] ?? []) as $e) echo '<div class="erro">' . $h($e) . '</div>';
} elseif ($ok !== '') echo '<div class="ok">' . $h(['regra' => 'Regra esquecida.', 'desfeita' => 'Arquivo desfeito.', 'dinheiro' => 'Gasto em dinheiro lançado.', 'apagado' => 'Gasto apagado.', 'regra_nova' => 'Regra criada.' . (($n = (int) ($_GET['n'] ?? 0)) ? " $n lançamento(s) que a IA tinha classificado passaram a seguir a regra." : ''), 'regra_mudou' => 'Regra mudada.',
    'tg' => 'Telegram gravado.', 'teste' => 'Mensagem de teste enviada.', 'tg_off' => 'Telegram desligado.', 'meta' => 'Chave da Meta gravada. Confira o negócio de cada conta.', 'meta_contas' => 'Contas de anúncio gravadas.', 'meta_off' => 'Anúncios da Meta desligados.', 'cat_grupo' => 'Grupo mudado.', 'fatura_linha' => 'Linha acrescentada à fatura.', 'cat_nova' => 'Divisão criada.', 'conta' => 'Conta fixa gravada.', 'conta_apagada' => 'Conta fixa apagada.', 'cat_nome' => 'Nome mudado.', 'cat_apagada' => 'Divisão apagada; os lançamentos e as regras dela foram para a escolhida.'][$ok] ?? 'Guardado. As próximas contas do mesmo fornecedor já vão para o lugar certo.') . '</div>';
if ($msg) echo '<div class="erro">' . $h($msg) . '</div>';
if ($aviso) echo '<div class="erro">' . $h($aviso) . '</div>';
if (($p['banco']['erro'] ?? '') !== '') echo '<div class="erro">Banco Inter: ' . $h($p['banco']['erro']) . '</div>';
if ($aba === 'lancamentos' || $aba === 'classificar' && !$pend) {
$cartoes = array_values(array_unique(array_column($faturas, 'cartao')));
$acoesHtml = '<div class="acoes" id="addP"' . ($aba === 'lancamentos' && !$msg ? ' hidden' : '') . '><details class="card"' . ($aba === 'lancamentos' || $msg && str_contains($msg, 'fatura') ? ' open' : '') . '><summary><b>Enviar faturas e extratos</b></summary><form method="post" enctype="multipart/form-data" class="form" id="fat" data-espera="Lendo… (até 1 minuto cada arquivo)">' . $csrf
    . '<input type="hidden" name="op" value="fatura"><label class="solta" id="solta"><input type="file" name="pdf[]" accept=".pdf,.ofx,.csv,.txt,application/pdf" multiple id="pdfs"><b>Arraste as faturas e os extratos aqui</b><span>PDF, OFX ou CSV · ou toque para escolher (um ou vários)</span></label>'
    . '<div id="lista"></div><label>Senha do PDF (só se o banco pôs senha)<input type="password" name="senha" autocomplete="off"></label>'
    . '<button disabled id="ler">Ler</button><p class="dica">A IA vê se é fatura ou extrato, de que banco e de quem é, e classifica os gastos: o que ela tem certeza já entra no lugar; a dúvida vai para "A classificar". A fatura entra no mês do vencimento; o extrato, cada movimento no mês dele, e as entradas também entram na lista. O pagamento da fatura e o dinheiro que só passou de uma conta sua para outra saem da conta sozinhos.</p></form>'
    . '<script>(()=>{const f=document.getElementById("fat"),inp=document.getElementById("pdfs"),z=document.getElementById("solta"),lista=document.getElementById("lista"),ler=document.getElementById("ler");'
    . 'let dt=new DataTransfer();const desenha=()=>{lista.innerHTML="";[...dt.files].forEach((a,i)=>{const d=document.createElement("div");d.className="arq";const n=document.createElement("span");n.className="n";n.textContent=a.name;const x=document.createElement("button");x.type="button";x.className="x";x.textContent="×";x.ariaLabel="Tirar "+a.name;x.onclick=()=>{const m=new DataTransfer();[...dt.files].forEach((b,j)=>{if(j!==i)m.items.add(b)});dt=m;inp.files=dt.files;desenha()};d.append(n,x);lista.append(d)});ler.disabled=!dt.files.length;ler.textContent=dt.files.length>1?"Ler os "+dt.files.length+" arquivos":"Ler o arquivo"};'
    . 'const junta=fl=>{[...fl].filter(a=>/\\.(pdf|ofx|csv|txt)$/i.test(a.name)).forEach(a=>{if(![...dt.files].some(b=>b.name===a.name&&b.size===a.size))dt.items.add(a)});inp.files=dt.files;desenha()};'
    . 'inp.addEventListener("change",()=>junta(inp.files));["dragenter","dragover"].forEach(t=>z.addEventListener(t,e=>{e.preventDefault();z.classList.add("em")}));["dragleave","drop"].forEach(t=>z.addEventListener(t,e=>{e.preventDefault();z.classList.remove("em")}));z.addEventListener("drop",e=>junta(e.dataTransfer.files));'
    . 'addEventListener("dragover",e=>e.preventDefault());addEventListener("drop",e=>{if(!z.contains(e.target)){e.preventDefault();f.closest("details").open=true;f.closest("#addP").hidden=false;junta(e.dataTransfer.files)}})})()</script></details>'
    . '<details class="card"' . ($aba === 'lancamentos' ? ' open' : '') . '><summary><b>Lançar gasto em dinheiro</b></summary><form method="post" class="form">' . $csrf . '<input type="hidden" name="op" value="dinheiro">'
    . '<label>Dia<input type="date" name="data" required value="' . ($mes === date('Y-m') ? date('Y-m-d') : "$mes-01") . '" max="' . date('Y-m-d') . '"></label>'
    . '<label>O que foi<input name="descricao" required maxlength="80" placeholder="ex.: Feira de sábado"></label><label>Valor (R$)<input name="valor" inputmode="decimal" required placeholder="0,00"></label>'
    . '<label>De quem é<select name="destino" required>' . $opcoes() . '</select></label><button>Lançar</button></form></details></div>';
if ($aba !== 'lancamentos') echo $acoesHtml;  // em Lançamentos o painel abre pelo botão "+ Adicionar" da barra
}
echo '<p class="erro" id="erroJs" hidden></p>';
if ($aba === 'classificar') {
    usort($pend, fn($a, $b) => abs($b['valor']) <=> abs($a['valor']));  // o maior primeiro
    $palpites = count(array_filter($pend, fn($l) => $l['destino'] !== ''));
    if ($pend) echo '<section class="ini"><p class="rot">Para classificar em ' . $mesNome . '</p><p class="big"><span id="nGrande">' . count($pend) . '</span> para classificar</p>'
        . '<p>Somam <b id="somaCl">' . $brl(array_sum(array_map(fn($l) => abs($l['valor']), $pend))) . '</b>, do maior para o menor. ' . ($palpites ? 'Onde a central já deu um palpite, toque em <b>✓ Certo</b>; se estiver errado, toque na categoria e troque.' : 'Toque em "Escolher categoria".')
        . ' Para vários de uma vez, marque as caixinhas.</p>' . ($palpites > 1 ? '<p><button type="button" class="sec" id="certoTodos">✓ Os ' . $palpites . ' palpites estão certos</button></p>' : '') . '</section>';
    echo '<section class="card" id="cl">';
    foreach ($pend as $l) echo $linha($l);
    echo '<p class="vazio" id="vazio"' . ($pend ? ' hidden' : '') . '>✓ Tudo classificado em ' . $mesNome . '. <a href="?mes=' . $mes . '&amp;aba=inicio">Ver como o mês ficou</a></p></section>';
}
if ($aba === 'lancamentos') {
    $contas = central_contas($livro);
    $f = $filtroDe($_GET) + ['aba' => 'lancamentos'];
    $f['ver'] ??= 'saidas';  // as saídas primeiro: é o que se procura numa central de custos
    $url = fn(array $muda) => '?' . $h(http_build_query(array_filter($muda + $f, fn($v) => $v !== null && $v !== '')));
    $doNeg = fn(string $d, string $neg) => $neg === 'transf' ? $d === NAO_E_CUSTO : ($neg === ESTORNO ? $d === ESTORNO : ($neg === 'casa' ? str_starts_with($d, 'casa:') : in_array($neg, isset(POR_USO[$d]) ? array_keys($p[POR_USO[$d]]) : explode('+', $d === IMPOSTO ? 'galeria+pousada' : $d), true)));
    $ver = array_filter($livro, function ($l) use ($f, $doNeg) {
        if ($f['ver'] === 'saidas' && $l['valor'] > 0 || $f['ver'] === 'entradas' && $l['valor'] < 0) return false;
        if (isset($f['conta']) && $l['conta'] !== $f['conta']) return false;
        if (isset($f['neg']) && !$doNeg($l['destino'], $f['neg'])) return false;
        if (!isset($f['q'])) return true;
        $qn = central_norm($f['q']); $qv = (string) preg_replace('/[^\d,]/', '', $f['q']);
        return $qn !== '' && str_contains(central_norm($l['descricao'] . ' ' . $l['detalhe'] . ' ' . $l['conta']), $qn)
            || $qv !== '' && (str_contains(number_format(abs((float) $l['valor']), 2, ',', ''), $qv) || str_contains($l['conta'], $qv));
    });
    $negNome = fn(string $k) => $k === 'transf' ? 'Transferências' : ($k === ESTORNO ? 'Estornos a hóspedes' : ($k === LUCROS ? 'Distribuição de lucros' : (CENTROS[$k] ?? $k)));
    $ativos = array_filter([$f['conta'] ?? '', isset($f['neg']) ? $negNome($f['neg']) : '']);
    $chipsConta = ''; $chipsNeg = '';
    foreach ($contas as $nome => $c) $chipsConta .= '<a class="chip' . (($f['conta'] ?? '') === $nome ? ' on' : '') . '" href="' . $url(['conta' => ($f['conta'] ?? '') === $nome ? null : $nome]) . '">' . $h($nome)
        . '<small>' . ($c['saiu'] ? '−' . $brl($c['saiu']) : '') . ($c['saiu'] && $c['entrou'] ? ' · ' : '') . ($c['entrou'] ? '+' . $brl($c['entrou']) : '') . '</small></a>';
    foreach ([...array_keys(CENTROS), ESTORNO, LUCROS, 'transf'] as $k) {
        $on = ($f['neg'] ?? '') === $k;
        $chipsNeg .= '<a class="chip' . ($on ? ' on' : '') . '" href="' . $url(['neg' => $on ? null : $k]) . '"><i style="background:' . ($k === ESTORNO ? '#7fa9a6' : ($k === LUCROS ? '#b08d57' : ($cores[$k] ?? '#8a8f96'))) . '"></i>' . $h($negNome($k)) . '</a>';
    }
    // a barra: procurar, saídas ou entradas, os dois filtros e, à direita, selecionar vários e adicionar (enviar arquivo ou lançar dinheiro)
    echo '<section id="livro"><div class="ferr"><form method="get" class="busca">';
    foreach (array_diff_key($f, ['q' => 1]) as $k => $v) echo '<input type="hidden" name="' . $k . '" value="' . $h($v) . '">';
    echo '<input type="search" name="q" value="' . $h($f['q'] ?? '') . '" placeholder="Procurar nome, valor ou conta" aria-label="Procurar nos lançamentos"></form><div class="seg">';
    foreach (['saidas' => 'Saídas', 'entradas' => 'Entradas', 'tudo' => 'Tudo'] as $k => $n) echo '<a' . ($f['ver'] === $k ? ' class="on" aria-current="true"' : '') . ' href="' . $url(['ver' => $k]) . '">' . $n . '</a>';
    echo '</div><details class="filtros"><summary class="pill' . (isset($f['conta']) ? ' forte' : '') . '">' . $h($f['conta'] ?? 'Conta') . ' ▾</summary><div class="chips pop">' . $chipsConta . '</div></details>'
        . '<details class="filtros"><summary class="pill' . (isset($f['neg']) ? ' forte' : '') . '">' . (isset($f['neg']) ? $h($negNome($f['neg'])) : 'De quem') . ' ▾</summary><div class="chips pop">' . $chipsNeg . '</div></details>'
        . '<span class="fim"><button type="button" class="pill selbt" onclick="if(!document.body.classList.toggle(\'sel\'))document.getElementById(\'loteX\')?.click()">Selecionar</button>'
        . '<button type="button" id="addBt" aria-expanded="' . ($msg ? 'true' : 'false') . '" aria-controls="addP" onclick="const p=document.getElementById(\'addP\');p.hidden=!p.hidden;this.setAttribute(\'aria-expanded\',!p.hidden)">+ Adicionar</button></span></div>'
        . '<script>document.querySelectorAll(".ferr .filtros").forEach(d=>d.addEventListener("toggle",()=>{if(d.open)document.querySelectorAll(".ferr .filtros").forEach(o=>{if(o!==d)o.open=false})}))</script>' . $acoesHtml;
    echo '<p class="cont">' . count($ver) . ' ' . ['saidas' => 'saídas', 'entradas' => 'entradas', 'tudo' => 'lançamentos'][$f['ver']] . ' em ' . $MESES[(int) substr($mes, 5) - 1] . ($ativos || isset($f['q']) ? ' com este filtro · <a href="?mes=' . $mes . '&amp;aba=lancamentos&amp;ver=' . $f['ver'] . '">limpar</a>' : '') . '</p>';
    // um bloco por dia (a data vem "27/11" do cartão e "27/11/2026" do banco: o dia certo é o da ordem), de 30 em 30 lançamentos
    $dias = [];
    foreach ($ver as $l) $dias[substr((string) $l['ordem'], 0, 8)][] = $l;
    $SEM = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
    $n = 0; $corte = 30;
    foreach ($dias as $k => $ls) {
        $k = (string) $k;  // chave só de números vira inteiro
        if ($n >= $corte) { echo ($corte > 30 ? '</div>' : '') . '<div class="mais" hidden>'; $corte = $n + 30; }
        $ts = strtotime(substr($k, 0, 4) . '-' . substr($k, 4, 2) . '-' . substr($k, 6, 2));
        $saiu = array_sum(array_map(fn($l) => $l['valor'] < 0 ? abs($l['valor']) : 0, $ls));
        echo '<h4 class="dia"><b>' . ($ts ? $SEM[(int) date('w', $ts)] . ', ' . (int) date('j', $ts) . ' de ' . $MESES[(int) date('n', $ts) - 1] : $h(substr($ls[0]['data'], 0, 5))) . '</b>' . ($saiu ? '<small>saíram ' . $brl($saiu) . '</small>' : '') . '</h4>'
            . '<div class="bloco">' . implode('', array_map($linha, $ls)) . '</div>';
        $n += count($ls);
    }
    if ($corte > 30) echo '</div><p style="text-align:center;margin:14px 0 0"><button type="button" class="sec" onclick="const m=document.querySelector(\'#livro .mais[hidden]\');if(m)m.hidden=false;if(!document.querySelector(\'#livro .mais[hidden]\'))this.hidden=true">Mostrar mais dias</button></p>'
        . '<script>if(location.hash.startsWith("#l-")&&document.getElementById(location.hash.slice(1))?.closest(".mais"))document.querySelectorAll("#livro .mais").forEach(m=>m.hidden=false)</script>';
    if (!$ver) echo '<p class="vazio">Nada com este filtro.</p>';
    echo '</section>';
}
if ($aba === 'classificar' || $aba === 'lancamentos') {
    echo '<div id="lote" hidden><span id="nLote"></span><button type="button" class="pill" id="loteCat">Classificar como…</button><button type="button" class="pill" id="loteX">Desmarcar</button></div>';
    echo '<script>(()=>{const OPC=' . json_encode($OPC, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ',CSRF="' . $_SESSION['csrf'] . '",MES="' . $mes . '",ABA="' . $aba . '";'
        . 'const norm=t=>t.normalize("NFD").replace(/[̀-ͯ]/g,"").toLowerCase(),$=i=>document.getElementById(i);'
        . 'const erro=m=>{const e=$("erroJs");e.textContent=m;e.hidden=!m;if(m)e.scrollIntoView({block:"center"})};const falhou=()=>erro("Não gravou. Confira a internet e tente de novo.");'
        . 'const post=async d=>{const fd=new FormData();fd.append("csrf",CSRF);fd.append("mes",MES);for(const[k,v]of Object.entries(d))Array.isArray(v)?v.forEach(x=>fd.append(k+"[]",x)):fd.append(k,v);'
        . 'const r=await fetch(location.pathname,{method:"POST",body:fd,credentials:"same-origin"});const j=r.redirected?{ok:true}:r.ok?await r.json():{};if(!j.ok)throw new Error();erro("")};'  // "Só este" (op regra) grava e responde com redirecionamento, não JSON
        . 'const bt=t=>{const b=document.createElement("button");b.type="button";b.className="pill";b.textContent=t;return b};'
        . 'let pick=null;const fecha=()=>{pick?.remove();pick=null};'
        . 'const abre=(ref,tipo,escolhe)=>{fecha();pick=document.createElement("div");pick.className="pick";const s=document.createElement("input");s.type="search";s.placeholder="Procurar categoria";s.setAttribute("aria-label","Procurar categoria");const box=document.createElement("div");'
        . 'const desenha=()=>{box.textContent="";const q=norm(s.value);for(const[g,os]of OPC[tipo]){const f=os.filter(o=>norm(o[1]+" "+o[3]).includes(q));if(!f.length)continue;const t=document.createElement("div");t.className="g";t.textContent=g;const d=document.createElement("div");d.className="opts";'
        . 'for(const o of f){const b=bt("");const i=document.createElement("i");i.className="dot";i.style.background=o[2];b.append(i,g==="Casa"?o[3]:o[1]);if(o[3]!==o[1]&&g!=="Casa")b.title=o[3];b.onclick=()=>{fecha();escolhe(o)};d.append(b)}box.append(t,d)}if(!box.children.length)box.textContent="Nenhuma categoria com esse nome."};'
        . 's.oninput=desenha;s.onkeydown=e=>{if(e.key==="Escape")fecha();if(e.key==="Enter"){e.preventDefault();box.querySelector("button")?.click()}};const x=bt("Fechar");x.onclick=fecha;x.className="pill fechar";pick.append(s,box,x);desenha();ref.id==="lote"?ref.prepend(pick):ref.after(pick);s.focus({preventScroll:true})};'
        . 'const conta=()=>{const ls=[...document.querySelectorAll("#cl .lin")],n=ls.length;for(const i of["nGrande","nAba"])if($(i))$(i).textContent=n;if($("somaCl"))$("somaCl").textContent=ls.reduce((t,l)=>t+ +l.dataset.v,0).toLocaleString("pt-BR",{style:"currency",currency:"BRL"});if($("certoTodos")){const k=document.querySelectorAll("#cl .certo").length;$("certoTodos").hidden=!k;$("certoTodos").textContent=k===1?"✓ O palpite está certo":"✓ Os "+k+" palpites estão certos"}if($("vazio")&&!n)$("vazio").hidden=false};'
        . 'const aplica=(lin,o,por)=>{lin.dataset.por=por;const b=lin.querySelector(".cat");b.classList.remove("vaz");b.textContent="";const i=document.createElement("i");i.className="dot";i.style.background=o[2];b.append(i,o[1]);b.setAttribute("aria-label","Categoria de "+lin.dataset.nome+": "+o[1]);'
        . 'lin.querySelector(".m").textContent=por==="voce"?"":"regra";lin.classList.remove("conf");const c=lin.querySelector(".ck");if(c)c.checked=false;if(ABA==="classificar"){lin.remove();conta()}lote()};'
        . 'const pergunta=(lin,o,outros)=>{document.querySelector(".ask")?.remove();const a=document.createElement("div");a.className="ask";a.setAttribute("role","status");const t=document.createElement("span");'
        . 't.textContent=lin.dataset.nome+" → "+o[1]+". Vale também para "+(outros.length?(outros.length===1?"o outro, ":"os outros "+outros.length+", ")+"":"")+"os outros meses e os próximos.";'
        . 'outros.forEach(x=>aplica(x,o,"regra"));const nao=bt("Só este"),ok=bt("Ok");ok.onclick=()=>a.remove();'
        . 'nao.onclick=async()=>{nao.disabled=true;try{await post({op:"regra",tipo:lin.dataset.tipo,chave:lin.dataset.k,esquecer:"1"})}catch{falhou();nao.disabled=false;return}location.reload()};'
        . 'a.append(t,ok,nao);lin.before(a)};'
        . 'document.addEventListener("click",e=>{const b=e.target.closest(".lin button.cat");if(!b)return;const lin=b.closest(".lin");if(pick&&pick.previousElementSibling===lin){fecha();return}'
        . 'abre(lin,lin.dataset.tipo,o=>escolhe(lin,o))});const escolhe=async(lin,o)=>{try{await post({op:"linha",id:lin.dataset.id,tipo:lin.dataset.tipo,destino:o[0]})}catch{falhou();return}'
        . 'const outros=[...document.querySelectorAll(".lin")].filter(x=>x!==lin&&x.dataset.k===lin.dataset.k&&x.dataset.tipo===lin.dataset.tipo&&["","ia","duvida","regra","auto"].includes(x.dataset.por));pergunta(lin,o,outros);aplica(lin,o,"voce")};'
        . 'const acha=(t,d)=>{for(const[,os]of OPC[t])for(const o of os)if(o[0]===d)return o};'
        . 'document.addEventListener("click",e=>{const b=e.target.closest(".lin .certo");if(!b)return;const lin=b.closest(".lin"),o=acha(lin.dataset.tipo,lin.dataset.d);if(o){b.disabled=true;escolhe(lin,o).finally(()=>b.disabled=false)}});'
        . 'if($("certoTodos"))$("certoTodos").onclick=async function(){this.disabled=true;const g={};document.querySelectorAll("#cl .lin").forEach(l=>{if(l.querySelector(".certo"))(g[l.dataset.tipo+"|"+l.dataset.d]??=[]).push(l)});'
        . 'for(const[k,ls]of Object.entries(g)){const[t,d]=k.split("|"),o=acha(t,d);if(!o)continue;try{await post({op:"lote",tipo:t,destino:d,ids:ls.map(l=>l.dataset.id)})}catch{falhou();this.disabled=false;return}ls.forEach(l=>aplica(l,o,"voce"))}};'
        . 'const marcadas=()=>[...document.querySelectorAll(".lin .ck:checked")].map(c=>c.closest(".lin"));'
        . 'const lote=()=>{const m=marcadas();$("lote").hidden=!m.length;$("nLote").textContent=m.length+(m.length===1?" marcado":" marcados")};'
        . 'document.addEventListener("change",e=>{if(e.target.matches(".lin .ck"))lote()});$("loteX").onclick=()=>{marcadas().forEach(l=>l.querySelector(".ck").checked=false);fecha();lote()};'
        . '$("loteCat").onclick=()=>{const m=marcadas(),tipos=new Set(m.map(l=>l.dataset.tipo));if(tipos.size>1){erro("Marque só saídas ou só entradas: as categorias são diferentes.");return}if(pick&&pick.parentElement===$("lote")){fecha();return}'
        . 'abre($("lote"),[...tipos][0],async o=>{try{await post({op:"lote",tipo:[...tipos][0],destino:o[0],ids:m.map(l=>l.dataset.id)})}catch{falhou();return}m.forEach(l=>aplica(l,o,"voce"))})};'
        . '})()</script>';
}
if ($aba === 'inicio') {
    $r0 = fn(float $v) => 'R$ ' . number_format(abs(round($v)), 0, ',', '.');
    $sinal = fn(float $v) => ($v < 0 ? '−' : '+') . $r0($v);
    $mes3 = fn(string $m) => substr($MESES[(int) substr($m, 5) - 1], 0, 3);
    $antMes = central_mes_soma($mes, -1);
    $ant = (array) ($resumos[$antMes] ?? []);
    $antNome = $MESES[(int) substr($antMes, 5) - 1];
    $ini = central_inicio($resumoMes, $ant, $vista);
    $antIni = $ant ? central_inicio($ant, [], $vista) : null;
    $andamento = $mes === date('Y-m');
    $faltaTxt = fn(array $f) => implode(' e ', array_map(fn($c) => str_starts_with($c, 'Conta ') ? 'o extrato da c' . $h(substr($c, 1)) : 'a fatura de ' . $h($c), $f));
    echo '<div class="filtro vis">';  // uma pílula por negócio (Leonardo, 09/12/2026); no celular a fila rola para o lado
    foreach (['tudo' => 'Tudo', 'negocios' => 'Negócios', 'casa' => 'Casa'] + CENTROS as $k => $n) echo '<a class="aba' . ($vista === $k ? ' on' : '') . '" href="?mes=' . $mes . '&amp;aba=inicio' . ($k === 'tudo' ? '' : '&amp;v=' . $k) . '"' . ($vista === $k ? ' aria-current="true"' : '') . '>' . $n . '</a>' . ($k === 'casa' ? '<i></i>' : '');
    // o alto: a linha do mês e três blocos, Entrou · Saiu · Resultado (Leonardo, 09/12/2026: sem a frase grande; o resultado do mês é o 3º bloco)
    echo '</div><script>document.querySelector(".filtro.vis .on")?.scrollIntoView({block:"nearest",inline:"center"})</script><div class="mesl"><span><b>' . $MESES[(int) substr($mes, 5) - 1] . '</b>' . ($andamento ? ', até o dia ' . (int) date('j') : ' fechou')
        . ($vista === 'negocios' ? ' · só os negócios' : ($vista !== 'tudo' ? ' · só ' . $h(CENTROS[$vista]) : ''))
        . ($andamento && in_array($vista, ['tudo', 'negocios', 'pousada'], true) ? ' · a pousada já conta as noites do mês inteiro' : '') . '</span>'
        . ($pend ? '<a href="?mes=' . $mes . '&amp;aba=classificar">' . count($pend) . ' para classificar →</a>' : '<span class="okc">✓ Tudo classificado</span>') . '</div>';
    $notas = [];  // o que a frase de antes explicava e os blocos não dizem
    if ($vista === 'casa') { if ($ant && !empty($ant['falta'])) $notas[] = 'Não dá para comparar com ' . $antNome . ': falta ' . $faltaTxt($ant['falta']) . ' daquele mês.'; }
    elseif (!$um && !$andamento) {
        if ($ap = (float) ($resumoMes['receitas']['aet'] ?? 0)) $notas[] = 'Do que entrou, ' . $r0($ap) . ' é aporte de sócio.';
        if ($ini['subiu']) $notas[] = 'O que mais subiu em relação a ' . $antNome . ': ' . implode(' e ', array_map(fn($k, $d) => $h(CENTROS[$k]) . ' (+' . $r0($d) . ')', array_keys($ini['subiu']), $ini['subiu'])) . '.'
            . (!empty($ant['falta']) ? ' Cuidado: ' . $antNome . ' está sem ' . $faltaTxt($ant['falta']) . ', então parte dessa alta é só dado que faltava.' : '');
        if ($qp['faltou']) $notas[] = 'Um negócio está sem dado de receita e ficou fora da conta.';
    }
    if ($resumoMes['falta'] && !$andamento) {  // diz o que falta de verdade: o dia até onde foi lido e a fatura que ainda vem (a de novembro enviada não traz 29 e 30/11)
        $lancF = central_ler('lancamentos'); $enviar = false; $dm = fn(string $d, string $mais = '') => date('d/m', strtotime($d . $mais));
        $partes = array_map(function (string $c) use ($faturas, $lancF, $h, $dm, $faltaTxt, &$enviar) {
            $d = central_falta_detalhe($c, $faturas, $lancF);
            if ($d['ate'] === '') { $enviar = true; return 'Falta ' . $faltaTxt([$c]) . '.'; }
            if (str_starts_with($c, 'Conta ')) { $enviar = true; return 'Falta o extrato da c' . $h(substr($c, 1)) . ' de ' . $dm($d['ate'], ' +1 day') . ' em diante.'; }
            $fechou = date('Ymd') >= date('Ymd', strtotime($d['ate'] . ' +1 month'));  // a fatura seguinte fecha perto do mesmo dia do mês
            $enviar = $enviar || $fechou;
            return 'O cartão ' . $h($c) . ' foi lido até ' . $dm($d['ate']) . ': as compras de ' . $dm($d['ate'], ' +1 day') . ' em diante vêm na próxima fatura'
                . ($d['vence'] ? ', a que vence em ' . $dm($d['vence']) : '') . ($fechou ? '.' : ', que ainda não fechou.');
        }, $resumoMes['falta']);
        echo '<div class="aviso">Este mês ainda pode mudar. ' . implode(' ', $partes) . ($enviar ? ' <a href="?mes=' . $mes . '&amp;aba=lancamentos">Enviar agora</a>' : '') . '</div>';
    }
    if ($vetErro !== '') echo '<div class="erro">' . $h($vetErro) . '</div>';
    $tile = fn(string $rot, string $v, string $pe, string $cl = '') => '<div class="card tile"><span class="rot">' . $rot . '</span><b' . ($cl ? ' class="' . $cl . '"' : '') . '>' . $v . '</b><small>' . $pe . '</small></div>';
    $temEntrou = $vista !== 'casa' && !($um && !$ini['entrou']);  // a Casa e o negócio sem receita só têm o que saiu
    echo '<div class="tiles t3">' . ($temEntrou ? $tile($vista === 'aet' ? 'Aporte de sócio' : 'Entrou', $r0($ini['entrou']), $antIni ? 'em ' . $antNome . ': ' . $r0($antIni['entrou']) : '') : '')
        . $tile('Saiu', $r0($ini['saiu']), $antIni ? 'em ' . $antNome . ': ' . $r0($antIni['saiu']) : '')
        . ($temEntrou ? $tile('Resultado do mês', $sinal((float) $ini['resultado']), $antIni ? 'em ' . $antNome . ': ' . $sinal((float) $antIni['resultado']) : '', $ini['resultado'] < 0 ? 'neg' : 'pos') : '') . '</div>'
        . ($notas ? '<p class="dica" style="margin:-4px 2px 14px">' . implode(' ', $notas) . '</p>' : '');

    // para onde foi: do maior para o menor; tocar abre o detalhe
    $custos = $ini['custos'];
    arsort($custos);
    $mx = $custos ? max($custos) : 1;
    $serie = [];
    foreach ([-3, -2, -1, 0] as $n) if (isset($resumos[$m = central_mes_soma($mes, $n)])) $serie[$m] = $resumos[$m];
    $grupos = (array) (central_ler('categorias')['grupos'] ?? []);
    echo '<section class="card"><div class="cab"><span>Para onde foi</span><small>toque para abrir</small></div>';
    foreach ($custos as $k => $v) {
        $dif = round($v - (float) ($ant['custos'][$k] ?? 0));
        $d = $ant && !$andamento ? ($dif ? $sinal($dif) . ' que ' . $mes3($antMes) : 'igual a ' . $mes3($antMes)) : round($v / max($ini['saiu'], 0.01) * 100) . '% do mês';
        echo '<details class="pf"' . ($vista === 'casa' || $um ? ' open' : '') . '><summary><span>' . $h(CENTROS[$k]) . '</span><span class="tr"><i style="width:' . round(max(0, $v) / max($mx, 0.01) * 100, 1) . '%"></i></span><span class="v">' . $r0($v) . '<small>' . $d . '</small></span></summary><div class="det">';
        if ($k === 'casa') {
            if ($qp['renda']) echo '<div class="kv"><span>Renda da casa</span><b>' . $r0($qp['renda']) . '</b></div><div class="kv"><span>Gasto</span><b>' . $r0($v) . '</b></div>'
                . '<div class="kv"><span>Falta os negócios cobrirem</span><b class="' . ($qp['renda'] - $v < 0 ? 'neg' : 'pos') . '">' . $sinal($qp['renda'] - $v) . '</b></div>';
            $porG = [];
            foreach ($t['casa'] as $div => $x) $porG[central_casa_grupo((string) $div, $grupos)][$div] = $x;
            $mxc = max(array_map('abs', $t['casa']) ?: [1]) ?: 1;
            foreach (CASA_GRUPOS as $g => $gn) if (!empty($porG[$g])) {
                arsort($porG[$g]);
                echo '<h4>' . $gn . ' · ' . $r0(array_sum($porG[$g])) . '</h4>';
                foreach ($porG[$g] as $div => $x) echo '<div class="l2"><span>' . $h(central_casa()[$div] ?? $div) . ($x < 0 ? ' (estorno)' : '') . '</span><span class="tr"><i style="width:' . round(max(0, $x) / $mxc * 100, 1) . '%"></i></span><span class="v">' . ($x < 0 ? '−' : '') . $r0(abs($x)) . '</span></div>';
            }
        } else {
            $x = $qp['negocios'][$k] ?? null;
            if ($x && !$x['sem_receita'] && $x['receita'] !== null) echo '<div class="kv"><span>' . ($k === 'aet' ? 'Aporte de sócio' : 'Receita') . '</span><b>' . $r0($x['receita']) . '</b></div><div class="kv"><span>Custo</span><b>' . $r0($x['custo']) . '</b></div>'
                . '<div class="kv"><span>Resultado</span><b class="' . ($x['resultado'] < 0 ? 'neg' : 'pos') . '">' . $sinal((float) $x['resultado']) . '</b></div>';
            if ($um) {  // com um negócio só na tela, os maiores gastos dele no mês (mesmo nome = uma linha)
                $maiores = [];
                foreach ($t['centros'][$k]['linhas'] as $l) $maiores[$l['nome']] = ($maiores[$l['nome']] ?? 0) + $l['valor'];
                arsort($maiores);
                $mxm = max($maiores ?: [1]) ?: 1;
                echo '<h4>Maiores gastos</h4>';
                foreach (array_slice($maiores, 0, 10, true) as $nm => $x) echo '<div class="l2"><span title="' . $h((string) $nm) . '">' . $h((string) $nm) . '</span><span class="tr"><i style="width:' . round(max(0, $x) / $mxm * 100, 1) . '%"></i></span><span class="v">' . ($x < 0 ? '−' : '') . $r0(abs($x)) . '</span></div>';
            }
            if (count($serie) > 1) {
                $mxs = max(array_map(fn($s) => (float) ($s['custos'][$k] ?? 0), $serie)) ?: 1;
                echo '<h4>Custo nos últimos meses</h4><div class="cols">';
                foreach ($serie as $m => $s) { $c = (float) ($s['custos'][$k] ?? 0); echo '<div' . ($m === date('Y-m') ? ' class="parc"' : '') . ' title="' . $r0($c) . '"><b>' . $r0($c) . '</b><i style="height:' . round($c / $mxs * 56) . 'px"></i>' . $mes3($m) . '</div>'; }
                echo '</div>';
            }
        }
        if ($k === 'tecnologia' && ($ach = central_achadinho($mes)) && $ach['pesquisas'] > 0) {
            $usd = (float) $ach['usd'];
            echo '<h4>Achadinho</h4><div class="kv"><span>' . (int) $ach['pesquisas'] . ((int) $ach['pesquisas'] === 1 ? ' pesquisa' : ' pesquisas') . '</span><b>US$ ' . number_format($usd, 2, ',', '.') . '</b></div>'
                . '<p class="dica" style="margin:4px 0 0">Cerca de ' . $brl($usd * (float) ($ach['cotacao'] ?? 5.6)) . ', medido pelo app (OpenAI, Apify e Perplexity). Não soma de novo: o OpenAI já vem na cobrança dividida por projeto, e Apify e Perplexity saem de créditos já pagos.</p>';
        }
        echo '<p class="dica" style="margin:8px 0 0"><a href="?mes=' . $mes . '&amp;aba=lancamentos&amp;neg=' . $k . '">Ver os lançamentos de ' . $h(CENTROS[$k]) . '</a></p></div></details>';
    }
    $fora = array_filter(['Distribuição de lucros' => [$t['lucros'], LUCROS], 'Estornos a hóspedes' => [$t['estorno'], ESTORNO]], fn($x) => $x[0][0]);
    if ($fora && $vista !== 'casa') echo '<p class="dica" style="margin:10px 0 0">Fora da conta: ' . implode(' · ', array_map(fn($n, $x) => '<a href="?mes=' . $mes . '&amp;aba=lancamentos&amp;neg=' . $x[1] . '">' . $n . ' ' . $r0($x[0][1]) . '</a>', array_keys($fora), $fora)) . '</p>';
    echo '</section>';

    // quem põe e quem tira: receita − custo de cada um, para os dois lados do zero
    if ($vista !== 'casa' && !$um) {
        $pt = [];
        foreach ($qp['negocios'] as $n => $x) if ($x['resultado']) $pt[$n] = (float) $x['resultado'];
        if ($qp['tecnologia']) $pt['tecnologia'] = -$qp['tecnologia'];
        if ($vista === 'tudo' && $qp['casa']) $pt['casa'] = $qp['renda'] - $qp['casa'];
        arsort($pt);
        $mxp = max(array_map('abs', $pt) ?: [1]);
        $fim = $vista === 'tudo' ? $qp['final'] : $qp['sobra'];
        echo '<section class="card" id="quem"><div class="cab"><span>Quem põe e quem tira</span><small>receita − custo</small></div><p class="dica" style="margin:4px 0 8px">Para a direita, sobrou. Para a esquerda, consumiu.</p>';
        foreach ($pt as $n => $v) echo '<div class="dv"><span>' . $h(CENTROS[$n]) . '</span><span class="eixo"><i class="' . ($v > 0 ? 'p' : 'n') . '" style="width:' . round(abs($v) / $mxp * 50, 1) . '%"></i></span><b class="' . ($v > 0 ? 'pos' : 'neg') . '">' . $sinal($v) . '</b></div>';
        echo '<div class="tot"><span>' . ($vista === 'tudo' ? ($andamento ? 'Até agora' : 'No fim do mês') : 'Sobra para a casa') . '</span><span class="' . ($fim < 0 ? 'neg' : 'pos') . '">' . $sinal((float) $fim) . '</span></div>'
            . ($andamento ? '<p class="dica" style="margin:8px 0 0">Mês em andamento: a receita da pousada já conta as noites do mês inteiro e os gastos vão só até hoje.</p>' : '') . '</section>';
    }

    // mês a mês: sobrou para cima, faltou para baixo
    $hist = [];
    foreach ([-5, -4, -3, -2, -1, 0] as $n) if (isset($resumos[$m = central_mes_soma($mes, $n)])) $hist[$m] = $resumos[$m];
    if ($vista === 'tudo' && count($hist) > 1) {
        $mxh = max(array_map(fn($s) => abs((float) $s['final']), $hist)) ?: 1;
        $alto = array_filter($hist, fn($s) => $s['final'] > 0) ? 76 : 8;
        echo '<section class="card"><div class="cab"><span>Mês a mês</span><small>sobrou ou faltou</small></div><div class="pn">';
        foreach ($hist as $m => $s) {
            $v = (float) $s['final'];
            $px = round(abs($v) / $mxh * 56);
            $rot = '<b class="' . ($v < 0 ? 'neg' : 'pos') . '">' . $sinal($v) . '</b>';
            echo '<a href="?mes=' . $m . '&amp;aba=inicio"' . ($m === date('Y-m') ? ' class="parc"' : '') . '><span class="up" style="height:' . $alto . 'px">' . ($v >= 0 ? $rot . '<i style="height:' . $px . 'px"></i>' : '') . '</span><span class="dn">' . ($v < 0 ? '<i style="height:' . $px . 'px"></i>' . $rot : '') . '</span>'
                . $mes3($m) . ($m === date('Y-m') ? ' (em andamento)' : (!empty($s['falta']) ? ' (incompleto)' : '')) . '</a>';
        }
        echo '</div></section>';
    }
}
if ($aba === 'categorias') {
    echo '<section class="card"><div class="cab"><span>Negócios</span></div><p class="dica">Os negócios são fixos: o "Quem se paga" depende deles.</p><div class="partes">';
    foreach (CENTROS as $k => $n) echo '<span><i class="dot" style="background:' . $cores[$k] . '"></i> ' . $h($n) . '</span>';
    echo '</div></section><section class="card" id="casa"><div class="cab"><span>Divisões da Casa</span><small>' . count(central_casa()) . '</small></div>'
        . '<p class="dica">Mude o nome direto no campo (grava ao sair dele). O grupo (Pessoas, Dia a dia, Fixas) diz onde ela aparece no Início. Para apagar, escolha para onde vão os lançamentos dela.</p>';
    $catGrupos = (array) (central_ler('categorias')['grupos'] ?? []);
    foreach (central_casa() as $k => $n) {
        echo '<div class="divi"><form method="post" class="nome">' . $csrf . '<input type="hidden" name="op" value="cat_nome"><input type="hidden" name="chave" value="' . $h($k) . '">'
            . '<input name="nome" value="' . $h($n) . '" maxlength="40" required aria-label="Nome da divisão ' . $h($n) . '" onchange="this.form.submit()"></form>';
        echo '<form method="post">' . $csrf . '<input type="hidden" name="op" value="cat_grupo"><input type="hidden" name="chave" value="' . $h($k) . '"><select name="grupo" onchange="this.form.submit()" aria-label="Grupo de ' . $h($n) . ' no Início">'
            . implode('', array_map(fn($g, $gn) => '<option value="' . $g . '"' . (central_casa_grupo((string) $k, $catGrupos) === $g ? ' selected' : '') . '>' . $gn . '</option>', array_keys(CASA_GRUPOS), CASA_GRUPOS)) . '</select></form>';
        if (isset(PESSOAS[$k])) echo '<span class="dica" title="Os cartões dela ou dele caem aqui">dono de cartão</span>';
        else echo '<form method="post" class="apaga">' . $csrf . '<input type="hidden" name="op" value="cat_apagar"><input type="hidden" name="chave" value="' . $h($k) . '">'
            . '<select name="para" required aria-label="Para onde vão os lançamentos de ' . $h($n) . '">' . str_replace('<option value="casa:' . $h($k) . '">', '<option value="casa:' . $h($k) . '" disabled>', $opcoes('', 'Mover para…')) . '</select>'
            . '<button class="sec" onclick="return confirm(\'Apagar a divisão ' . $h(addslashes($n)) . '? Os lançamentos e as regras dela vão para a escolhida.\')">Apagar</button></form>';
        echo '</div>';
    }
    echo '<form method="post" class="divi nova">' . $csrf . '<input type="hidden" name="op" value="cat_nova"><input name="nome" maxlength="40" required placeholder="Pets" aria-label="Nome da nova divisão"><button>Adicionar</button></form></section>';
}
if ($aba === 'regras') {
// ---------- Regras: o que vai sozinho para cada lugar, por destino, com busca ----------
$rcRegras = (array) $rcDados['regras'];
echo '<section class="ini"><p class="rot">Regras</p><p class="big">' . (count($regras) + count($rcRegras)) . ' regras</p><p>É o que a central já classifica sozinha. Cada uma nasce quando você escolhe a categoria de um lançamento.</p></section>'
    . '<section class="card" id="regras"><div class="filtro" style="margin-top:0"><input type="search" id="buscaR" placeholder="Procurar uma regra (ex.: uber)" aria-label="Procurar uma regra" style="margin:0;flex:1"></div>'
    . '<details class="filtros"' . ($op === 'regra_nova' ? ' open' : '') . '><summary class="pill">+ Nova regra</summary>'
    . '<form method="post" class="regra-nova">' . $csrf . '<input type="hidden" name="op" value="regra_nova"><label>Quando o nome tiver<input name="texto" required minlength="3" maxlength="60" placeholder="ex.: uber, mercado livre"></label>'
    . '<label>É<select name="tipo" onchange="this.form.destino.innerHTML=this.form.querySelector(\'template[data-t=\'+this.value+\']\').innerHTML"><option value="saida">gasto</option><option value="entrada">entrada</option></select></label>'
    . '<label>De<select name="destino" required>' . $opcoes() . '</select></label><template data-t="saida">' . $opcoes() . '</template><template data-t="entrada">' . $recOpcoes('') . '</template><button>Criar regra</button></form>'
    . '<p class="dica">A regra comum vale para o nome exato, em todos os meses. A que você cria aqui é "contém": vale para qualquer nome com aquelas palavras; a mais longa ganha. Mudar o destino muda o que vier e o que a IA já tinha classificado.</p></details>';
$linhaR = function (string $k, string $d, string $tipo) use ($h, $csrf, $opcoes, $recOpcoes) {
    $contem = str_starts_with($k, '~');
    $nome = $contem ? substr($k, 1) : $k;
    $sel = $tipo === 'entrada' ? $recOpcoes($d) : $opcoes($d);
    if (!str_contains($sel, ' selected') && $d !== '') $sel .= '<option value="' . $h($d) . '" selected>' . $h(central_rotulo($d)) . '</option>';  // imposto e dividido não estão na lista comum
    return '<form method="post" class="lin regra" data-k="' . $h(central_norm($nome)) . '">' . $csrf . '<input type="hidden" name="op" value="regra"><input type="hidden" name="tipo" value="' . $tipo . '"><input type="hidden" name="chave" value="' . $h($k) . '">'
        . '<span class="n">' . $h($nome) . ($contem ? ' <small class="tag">contém</small>' : '') . '</span>'
        . '<select class="e" name="destino" onchange="this.form.submit()" aria-label="Destino da regra ' . $h($nome) . '">' . $sel . '</select>'
        . '<button class="x" name="esquecer" value="1" title="Esquecer esta regra" aria-label="Esquecer a regra ' . $h($nome) . '" onclick="return confirm(\'Esquecer esta regra?\')">×</button></form>';
};
$grupos = [];
foreach ($regras as $k => $d) $grupos[central_destino_ok((string) $d) ? explode(' · ', central_rotulo((string) $d))[0] : 'Sem destino'][] = [(string) $k, (string) $d, 'saida'];
foreach ($rcRegras as $k => $d) $grupos[isset(RECEITA_DESTINOS[$d]) ? 'Entradas · ' . $recRotulo((string) $d) : 'Sem destino'][] = [(string) $k, (string) $d, 'entrada'];
uksort($grupos, fn($a, $b) => [$b === 'Sem destino', count($grupos[$b])] <=> [$a === 'Sem destino', count($grupos[$a])]);  // o que precisa de você primeiro, depois o maior grupo
foreach ($grupos as $g => $lista) {
    usort($lista, fn($a, $b) => ltrim($a[0], '~') <=> ltrim($b[0], '~'));
    echo '<details class="gr"' . ($g === 'Sem destino' ? ' open data-aberto="1"' : '') . '><summary><span>' . $h($g) . '</span><small>' . count($lista) . '</small></summary>';
    foreach ($lista as [$k, $d, $tipo]) echo $linhaR($k, $d, $tipo);
    echo '</details>';
}
if (!$grupos) echo '<p class="dica">Nenhuma ainda.</p>';
echo '<p class="vazio" id="semR" hidden>Nenhuma regra com esse nome.</p></section>'
    . '<script>(()=>{const b=document.getElementById("buscaR"),n=t=>t.normalize("NFD").replace(/[̀-ͯ]/g,"").toLowerCase();b.oninput=()=>{const q=n(b.value.trim());let total=0;'
    . 'document.querySelectorAll("#regras .gr").forEach(g=>{let tem=0;g.querySelectorAll(".regra").forEach(r=>{const ok=!q||r.dataset.k.includes(q);r.hidden=!ok;tem+=ok});g.hidden=!tem;g.open=q?true:g.dataset.aberto==="1";total+=tem});'
    . 'document.getElementById("semR").hidden=total>0}})()</script>';
}
if ($aba === 'ajustes') {
$doMes = array_filter($faturas, fn($f) => in_array($mes, $f['meses'] ?? [$f['mes']], true));
$dinheiro = array_filter($extras, fn($l) => ($l['origem'] ?? '') === 'dinheiro');
if ($doMes || $dinheiro) {
    echo '<details open class="card"><summary>Arquivos e dinheiro deste mês (' . (count($doMes) + count($dinheiro)) . ')</summary>';
    $lancT = central_ler('lancamentos');  // fatura enviada antes de 09/12/2026 não guardou as despesas: soma das linhas dela
    $desp = fn($fid, $fa) => (float) ($fa['despesas'] ?? central_so_despesas(array_filter($lancT, fn($l) => ($l['fatura'] ?? '') === $fid)));
    foreach ($doMes as $fid => $fa) echo '<form method="post" class="l arqv">' . $csrf . '<input type="hidden" name="op" value="desfazer"><input type="hidden" name="fatura" value="' . $h($fid) . '">'
        . '<span>' . (($fa['tipo'] ?? '') === 'extrato' ? 'Extrato ' : 'Cartão ') . $h($fa['cartao']) . '<small>' . $fa['n'] . (($fa['tipo'] ?? '') === 'extrato' ? ' saídas e ' . $fa['entradas'] . ' entradas · ' . $h($fa['de'] . ' a ' . $fa['ate']) : ' lançamentos')
        . ($fa['vencimento'] ? ' · vence ' . $h(implode('/', array_reverse(explode('-', $fa['vencimento'])))) : '')
        . (!central_fatura_bate($fa['total'] ?? null, (float) $fa['soma'], $desp($fid, $fa)) ? ' · ⚠ não bate com o total da fatura, ' . $brl($fa['total']) : (($fa['total'] ?? null) !== null && abs($fa['soma'] - $fa['total']) > 1 ? ' · bate com a fatura (' . $brl($fa['total']) . ' menos estorno)' : '')) . '</small></span><b>' . $brl($fa['soma']) . '</b>'
        . '<button class="sec" onclick="return confirm(\'Tirar este arquivo e todas as linhas dele?\')">Desfazer</button></form>';
    foreach ($dinheiro as $l) echo '<form method="post" class="l arqv">' . $csrf . '<input type="hidden" name="op" value="apagar"><input type="hidden" name="id" value="' . $h($l['id']) . '">'
        . '<span>' . $h($l['descricao']) . '<small>' . $h($l['data'] . ' · dinheiro · ' . central_rotulo((string) ($itens[$l['id']] ?? ''))) . '</small></span><b>' . $brl((float) $l['valor']) . '</b>'
        . '<button class="sec" onclick="return confirm(\'Apagar este gasto?\')">Apagar</button></form>';
    $semBater = array_filter($doMes, fn($fa, $fid) => ($fa['tipo'] ?? '') !== 'extrato' && !central_fatura_bate($fa['total'] ?? null, (float) $fa['soma'], $desp($fid, $fa)), ARRAY_FILTER_USE_BOTH);
    if ($semBater) {
        echo '<details class="filtros"><summary class="pill">Faltou uma linha numa fatura? ▾</summary><form method="post" class="l">' . $csrf . '<input type="hidden" name="op" value="fatura_linha"><select name="fatura" aria-label="Fatura">';
        foreach ($semBater as $fid => $fa) echo '<option value="' . $h($fid) . '">' . $h($fa['cartao']) . ' · faltam ' . $brl((float) $fa['total'] - (float) $fa['soma']) . '</option>';
        echo '</select><input name="data" placeholder="dd/mm" size="5" required aria-label="Dia da compra"><input name="descricao" placeholder="Nome como está na fatura" required aria-label="Nome"><input name="valor" placeholder="Valor" size="8" inputmode="decimal" required aria-label="Valor"><button>Acrescentar</button></form></details>';
    }
    echo '</details>';
}
}
if ($aba === 'fixas') {
$contas = central_ler('contas');
$hoje = date('Y-m-d');
$est = central_contas_estados($mes, $hoje);  // a mesma conta da mensagem diária
$n = array_count_values(array_column($est, 'estado'));
$doMes = array_filter($est, fn($e) => !in_array($e['estado'], ['outro_mes', 'parada'], true));
$quantos = fn(string $e, string $um, string $varios) => ($q = $n[$e] ?? 0) ? "$q " . ($q === 1 ? $um : $varios) : '';
$chips = '';
foreach ([['pago', 'paga', 'pagas'], ['diferente', 'com valor diferente', 'com valor diferente'], ['fora', 'paga por fora', 'pagas por fora'], ['nao_veio', 'não veio', 'não vieram'], ['vencer', 'a vencer', 'a vencer'], ['fatura', 'esperando a fatura', 'esperando a fatura'],
    ['extrato', 'esperando o extrato', 'esperando o extrato'], ['sem_gasto', 'sem gasto', 'sem gasto'], ['sem_busca', 'sem como conferir', 'sem como conferir']] as [$k, $um, $varios])
    if ($q = $n[$k] ?? 0) $chips .= '<span' . (in_array($k, ['nao_veio', 'diferente'], true) ? ' class="al"' : '') . '><b>' . $q . '</b>' . ($q === 1 ? $um : $varios) . '</span>';
$meses3 = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
$SELO = ['pago' => ['ok', '✓ Pago'], 'diferente' => ['at', 'Valor diferente'], 'fora' => ['ok', '✓ Por fora'], 'vencer' => ['ne', 'A vencer'], 'fatura' => ['ne', 'Espera a fatura'], 'extrato' => ['ne', 'Espera o extrato'],
    'sem_gasto' => ['ne', 'Sem gasto'], 'sem_busca' => ['ne', 'Sem como conferir'], 'nao_veio' => ['er', 'Não veio']];
$porque = function (array $c, array $e) use ($brl, $h): string {  // a frase de dentro da linha: por que a conta está neste estado
    $d = (int) $c['dia'];
    $de = fn() => $h($e['de']) . ($e['n'] > 1 ? ', em ' . $e['n'] . ' pagamentos' : '');
    return match ($e['estado']) {
        'pago' => 'Onde saiu: ' . $de() . '.',
        'diferente' => 'O esperado era ' . $brl((float) $c['valor']) . ' e saíram ' . $brl($e['valor']) . '. Onde saiu: ' . $de() . '.',
        'fora' => 'Você marcou "Paguei por fora" neste mês.',
        'vencer' => 'Ainda vai vencer' . ($d ? ' no dia ' . $d : ' neste mês') . '.',
        'fatura' => 'É conta de cartão, e a fatura com as compras deste mês ainda não chegou.',
        'extrato' => 'O extrato da conta pessoal deste mês ainda não foi enviado.',
        'sem_gasto' => 'Sem cobrança neste mês. Não é alerta: esta conta não tem dia certo.',
        'sem_busca' => 'Falta dizer como esta conta aparece no banco ou no cartão (em Editar).',
        'nao_veio' => ($d ? 'Passou do dia ' . $d . ' e a' : 'A') . ' Central não achou ' . (($c['casa'] ?? '') !== '' ? '"' . $h($c['casa']) . '"' : 'esta conta') . ' no banco nem no cartão.',
        default => '',
    };
};
$form = function (string $id, array $c) use ($csrf, $h): string {
    $campo = fn(string $r, string $n, string $extra = '') => '<label>' . $r . '<input name="' . $n . '" value="' . $h(is_array($c[$n] ?? '') ? implode(',', $c[$n]) : ($n === 'valor' ? (($c[$n] ?? 0) > 0 ? number_format((float) $c[$n], 2, ',', '') : '') : ($n === 'dia' || $n === 'antecedencia' ? (($c[$n] ?? 0) ?: '') : ($c[$n] ?? '')))) . '" ' . $extra . '></label>';
    $donos = '<option value="">Sem dono</option>';  // só negócios e divisões da casa (sem estorno, lucros e "não é custo")
    foreach ([...array_diff_key(CENTROS, ['casa' => 1]), ...array_combine(array_map(fn($k) => "casa:$k", array_keys(central_casa())), array_map(fn($n) => "Casa · $n", central_casa()))] as $k => $n)
        $donos .= '<option value="' . $h($k) . '"' . ($k === ($c['centro'] ?? '') ? ' selected' : '') . '>' . $h($n) . '</option>';
    $formas = '<option value="">Escolher…</option>';
    foreach (CONTA_FORMAS as $f) $formas .= '<option' . ($f === ($c['forma'] ?? '') ? ' selected' : '') . '>' . $f . '</option>';
    return '<form method="post" class="form">' . $csrf . '<input type="hidden" name="op" value="conta_salvar"><input type="hidden" name="id" value="' . $h($id) . '">'
        . $campo('Conta', 'conta', 'required maxlength="80" placeholder="ex.: Luz Celesc"') . '<label>De quem é<select name="centro">' . $donos . '</select></label>'
        . $campo('Dia do vencimento (vazio = sem dia certo)', 'dia', 'inputmode="numeric" maxlength="2"') . $campo('Meses (vazio = todo mês; 1 = só em janeiro; 1,4,7,10 = a cada três meses)', 'meses', 'maxlength="30"')
        . '<label>Como é paga<select name="forma">' . $formas . '</select></label>' . $campo('Valor esperado em R$ (vazio = varia)', 'valor', 'inputmode="decimal"')
        . $campo('Como aparece no banco ou no cartão (um pedaço do nome; "imposto", "whatsapp meta" e "anuncios meta pousada" também valem)', 'casa', 'maxlength="40" placeholder="ex.: celesc"')
        . '<label><input type="checkbox" name="avisar" value="1"' . (!empty($c['avisar']) ? ' checked' : '') . ' style="display:inline;width:auto"> Avisar antes de vencer</label>' . $campo('Avisar quantos dias antes', 'antecedencia', 'inputmode="numeric" maxlength="2"')
        . $campo('Observação', 'obs', 'maxlength="200"')
        . '<label><input type="checkbox" name="parada" value="1"' . (!empty($c['parada']) ? ' checked' : '') . ' style="display:inline;width:auto"> Parada (não renovada ou cancelada: não cobra nem avisa)</label>'
        . '<button>Salvar</button>' . ($id !== '' ? ' <button class="sec" name="op" value="conta_apagar" onclick="return confirm(\'Apagar esta conta do cadastro?\')">Apagar</button>' : '') . '</form>';
};
// uma conta = uma linha que abre: dentro, o porquê do estado, "Paguei por fora", perguntar ao assistente e editar
$dono = fn(array $c) => ($c['centro'] ?? '') !== '' ? explode(' · ', central_rotulo($c['centro']))[0] : 'Sem dono';
$linhaC = function (string $id, array $c, array $e, bool $aberta) use ($h, $brl, $csrf, $form, $porque, $SELO, $meses3, $dono, $mesNome): string {
    $deFora = in_array($e['estado'], ['outro_mes', 'parada'], true);
    $selo = $deFora ? ['ne', $e['estado'] === 'parada' ? 'Parada' : 'Em ' . implode(', ', array_map(fn($m) => $meses3[$m - 1], (array) $c['meses']))] : ($SELO[$e['estado']] ?? ['ne', '']);
    $dia = (int) $c['dia'];
    $vezes = ($e['n'] ?? 0) > 1 ? $e['n'] . ' pagamentos' : '';
    $como = implode(' · ', array_filter([$h($c['forma'] ?? ''), $vezes]));
    $valor = isset($e['valor']) ? '<b>' . $brl($e['valor']) . '</b>' : ((float) $c['valor'] > 0 ? '<small>espera ' . $brl((float) $c['valor']) . '</small>' : '—');
    $marca = in_array($e['estado'], ['vencer', 'fatura', 'extrato', 'sem_busca', 'nao_veio', 'fora'], true)
        ? '<form method="post">' . $csrf . '<input type="hidden" name="op" value="conta_fora"><input type="hidden" name="id" value="' . $h($id) . '"><button class="sec">' . ($e['estado'] === 'fora' ? 'Desmarcar' : 'Paguei por fora') . '</button></form>' : '';
    return '<details class="cf"' . ($aberta ? ' open' : '') . '><summary class="cfr"><span class="nm">' . $h($c['conta']) . '<small>' . implode(' · ', array_filter([$dia ? 'dia ' . $dia : 'sem dia certo', $como, $aberta ? $h($dono($c)) : ''])) . '</small></span>'
        . '<span class="m">' . ($dia ?: '—') . '</span><span class="m">' . ($como ?: '—') . '</span><span class="v">' . $valor . '</span><span class="selo s-' . $selo[0] . '">' . $selo[1] . '</span></summary>'
        . '<div class="cfd"><p>' . implode(' ', array_filter([$deFora ? '' : $porque($c, $e), ($c['obs'] ?? '') !== '' ? 'Observação: ' . $h($c['obs']) . '.' : '']))  . '</p><div class="bts">' . $marca
        . '<button type="button" class="sec" data-as-q="' . $h('Explique a conta fixa "' . $c['conta'] . '" em ' . $mesNome . ': por que está como "' . ltrim($selo[1], '✓ ') . '"?') . '">✦ Perguntar</button>'
        . '<details class="edita"><summary>Editar</summary>' . $form($id, $c) . '</details></div></div></details>';
};
$alerta = array_filter($est, fn($e) => in_array($e['estado'], ['nao_veio', 'diferente'], true));
$grupos = [];
foreach ($contas as $id => $c) $grupos[isset($alerta[$id]) ? 'Precisa de você' : (isset($doMes[$id]) ? $dono($c) : "\u{FFFF}")][$id] = $c;
$ordem = ['Precisa de você' => -1] + array_flip(array_values(CENTROS));
uksort($grupos, fn($a, $b) => ($ordem[$a] ?? ($a === "\u{FFFF}" ? 999 : 99)) <=> ($ordem[$b] ?? ($b === "\u{FFFF}" ? 999 : 99)));
echo '<section class="cfx"><div><p class="rot">Contas fixas de ' . $MESES[(int) substr($mes, 5) - 1] . '</p><p class="big">' . $brl(array_sum(array_column($doMes, 'valor'))) . ' pagos</p></div><div class="cfe">' . ($chips ?: '<span>Nenhuma conta cadastrada</span>') . '</div>'
    . '<button type="button" aria-expanded="' . ($contas ? 'false' : 'true') . '" aria-controls="novaC" onclick="const p=document.getElementById(\'novaC\');p.hidden=!p.hidden;this.setAttribute(\'aria-expanded\',!p.hidden)">+ Nova conta</button></section>'
    . '<div class="card" id="novaC"' . ($contas && !($op === 'conta_salvar' && $msg) ? ' hidden' : '') . '><b>Cadastrar conta</b>' . $form('', ['avisar' => true, 'antecedencia' => 3]) . '</div><section id="contas">';
$cabecalho = '<div class="cfh"><span>Conta</span><span>Dia</span><span>Como paga</span><span style="text-align:right">Pago</span><span style="text-align:right">Estado</span></div>';
foreach ($grupos as $g => $lista) {
    $at = $g === 'Precisa de você'; $outro = $g === "\u{FFFF}";
    $tot = array_sum(array_map(fn($id) => (float) ($est[$id]['valor'] ?? 0), array_keys($lista)));
    echo $outro ? '<details class="cfo"><summary>Não são deste mês · ' . count($lista) . '</summary>' : '<h3 class="cfg">' . $h($g) . ($tot && !$at ? '<span>' . $brl($tot) . '</span>' : '') . '</h3>';
    echo '<div class="bloco">' . ($at || $outro ? '' : $cabecalho);
    if (!$at && !$outro) $cabecalho = '';  // os títulos das colunas só no primeiro grupo
    foreach ($lista as $id => $c) echo $linhaC((string) $id, $c, $est[$id], $at);
    echo '</div>' . ($outro ? '</details>' : '');
}
echo '<p class="dica" style="margin-top:16px">O cadastro não soma nada: diz o que se espera, e a central procura o pagamento nas linhas do banco e do cartão. Toque numa conta para ver de onde saiu, editar ou marcar "Paguei por fora" (só para a conta paga por um caminho que a central não lê).</p></section>';
// o que o radar acha sozinho e ainda não está no cadastro: sugestão
$sug = array_filter($radar['assinaturas'], fn($a) => !array_filter($contas, fn($c) => central_nome_bate((string) ($c['casa'] ?? ''), $a['chave'])));
echo '<section class="card radar" id="assinaturas"><div class="cab" style="margin-bottom:8px"><span>Cobranças que se repetem e não estão no cadastro</span></div>';
foreach ($radar['repetidas'] as $a) echo '<div class="l alerta"><span>⚠ ' . $h($a['nome']) . '<small>cobrou ' . $a['vezes'] . ' vezes o mesmo valor neste mês: confira se não é em dobro</small></span><b>' . $brl($a['valor']) . '</b></div>';
$subiu = array_column($radar['aumentos'], null, 'chave');
foreach ($sug as $a) {
    $x = $subiu[$a['chave']] ?? null;
    echo '<div class="l' . ($x ? ' alerta' : '') . '"><span>' . ($x ? '📈 ' : '') . $h($a['nome']) . '<small>' . $h($a['centro']) . ($x ? ' · subiu de ' . $brl($x['de']) : '') . ' · ' . $brl($a['anual']) . ' por ano</small></span><b>' . $brl($a['valor']) . '</b>'
        . '<form method="post" style="display:inline">' . $csrf . '<input type="hidden" name="op" value="conta_salvar"><input type="hidden" name="id" value=""><input type="hidden" name="conta" value="' . $h($a['nome']) . '"><input type="hidden" name="centro" value="' . $h($a['destino']) . '">'
        . '<input type="hidden" name="dia" value="' . ((int) $a['dia'] >= 28 ? '' : (int) $a['dia']) . '"><input type="hidden" name="valor" value="' . number_format((float) $a['valor'], 2, ',', '') . '"><input type="hidden" name="casa" value="' . $h($a['chave']) . '"><input type="hidden" name="forma" value="Cartão"><button class="sec">Cadastrar</button></form>'
        . '<form method="post" style="display:inline">' . $csrf . '<input type="hidden" name="op" value="nao_assinatura"><input type="hidden" name="chave" value="' . $h($a['chave']) . '"><button class="sec">Não é assinatura</button></form></div>';
}
if (!$sug) echo '<p class="dica">Nenhuma.</p>';
echo '<p class="dica">O radar acha sozinho o mesmo nome em dois meses seguidos, perto do mesmo dia e com quase o mesmo valor (cartão ou débito automático; compra parcelada não conta). "Cadastrar" põe a cobrança no cadastro acima, e lá dá para corrigir. "Em dobro" só avisa quando uma assinatura cobra duas vezes o mesmo valor no mesmo mês da compra.</p>';
echo '</section>';
}
if ($aba === 'ajustes') {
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
    . '<p class="dica">Cada cobrança "FACEBK *…" do cartão é de uma conta de anúncio. Com uma chave de leitura da Meta, a central acha a conta pelo valor e pela data e põe no negócio dono dela. </p>'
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
echo '<details class="card" id="openai"' . ($oaErro !== '' ? ' open' : '') . '><summary><b>OpenAI por marca</b> · ' . (empty($cfg['openai_admin']) ? 'desligado'
    : ($p['openai_partes'] ? $h(implode(' · ', array_map(fn($c, $f) => CENTROS[$c] . ' ' . round($f * 100) . '%', array_keys($oaRv = array_reverse($p['openai_partes'], true)), $oaRv))) : 'sem gasto neste mês')) . '</summary>'
    . '<p class="dica">A cobrança "OPENAI" do cartão é uma recarga de crédito da conta inteira. A central pergunta à OpenAI quanto cada projeto (um por marca) gastou no mês e divide cada recarga nessa proporção. Os projetos antigos, de antes das chaves por marca, contam no negócio anotado na configuração; projeto que a central não conhece conta em Tecnologia.</p>'
    . ($oaErro !== '' ? '<p class="erro">' . $h(rtrim($oaErro, '.')) . '. A divisão usa a última resposta guardada.</p>' : '') . '</details>';
$hgEm = (string) (central_ler('uso_higgsfield')['em'] ?? '');
echo '<details class="card" id="higgsfield"><summary><b>Higgsfield por marca</b> · ' . ($p['higgs_partes'] ? $h(implode(' · ', array_map(fn($c, $f) => CENTROS[$c] . ' ' . round($f * 100) . '%', array_keys($hgRv = array_reverse($p['higgs_partes'], true)), $hgRv))) : 'sem uso registrado neste mês') . '</summary>'
    . '<p class="dica">A cobrança "HIGGSFIELD" do cartão é uma recarga de crédito. Cada vídeo gerado fica registrado com a marca da pasta onde foi salvo; a central pega o custo real de cada modelo no mês e divide cada recarga pelo que cada marca usou. Vídeo sem marca conta em Tecnologia. Mês sem registro fica como você classificou.'
    . ($hgEm !== '' ? ' Último envio do Mac: ' . $h(date('d/m/Y', (int) strtotime($hgEm))) . '.' : ' O Mac ainda não mandou o registro.') . '</p></details>';
}
echo '<p class="dica"><a href="?sair=1">Sair</a></p></main><nav class="pe" aria-label="Seções">' . implode('', array_map($abaLink, $abasTopo, array_slice(['◔', '☰', '▤', '✎'], 0, count($abasTopo)))) . '<button type="button" class="as" data-as aria-expanded="false" aria-controls="as"><i>✦</i>Assistente</button></nav>' . assist_coluna($_SESSION['csrf'], $mes, $aba, $vista, assist_sugestoes($aba, $mesNome, $mes === date('Y-m'), count($pend))) . '</body></html>';
