<?php
declare(strict_types=1);
// Central de custos da AET Solidez: regras sem efeitos (testadas em scripts/test_central.php) + leitura e gravação dos arquivos de _dados/.

const CENTROS = ['pousada' => 'Pousada', 'tecnologia' => 'Tecnologia', 'casa' => 'Casa', 'veterinaria' => 'Veterinária', 'altavista' => 'Alta Vista', 'galeria' => 'Galeria'];
const CASA = ['leo' => 'Leo', 'fernanda' => 'Fernanda', 'filhas' => 'Filhas', 'moradia' => 'Moradia', 'contas' => 'Contas da casa', 'mercado' => 'Mercado e feira',
    'saude' => 'Saúde', 'transporte' => 'Transporte', 'servicos' => 'Diarista e serviços', 'lazer' => 'Lazer e viagens'];
const NAO_E_CUSTO = 'ignorar';

/** Nome do fornecedor para a regra: sem acento, minúsculo, sem números (o mesmo fornecedor muda o número da fatura). */
function central_norm(string $s): string {
    $s = mb_strtolower(trim($s));
    $s = strtr($s, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c']);
    return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^a-z ]+/', ' ', $s)));
}

/** O nome que a saída do banco mostra e que a regra guarda. */
function central_nome(array $s): string { return trim((string) ($s['descricao'] ?? '')) ?: trim((string) ($s['historico'] ?? '')); }

/** Destino válido: um centro, "casa:<parte>" ou NAO_E_CUSTO. */
function central_destino_ok(string $d): bool {
    if ($d === NAO_E_CUSTO || isset(CENTROS[$d])) return true;
    return str_starts_with($d, 'casa:') && isset(CASA[substr($d, 5)]);
}

/** Junta o que a pousada mandou (central_api.php) com as decisões do dono. Decisão de um lançamento ($itens[id]) vale mais que a regra do
 *  fornecedor ($regras[nome normalizado]). Pousada = a conta do painel dela; uma saída do banco que ela já conta, ou que o dono diz ser
 *  dela, não soma de novo (o painel da pousada é quem conta). Do cartão ou do dinheiro marcado Pousada soma nela (o painel não vê). "Fora da pousada" do painel dela entra em Tecnologia.
 *  -> ['centros' => [c => ['total', 'linhas' => [[nome, valor, detalhe]]]], 'casa' => [parte => total], 'sem_dono' => [saídas],
 *      'na_pousada' => [qtd, valor], 'ignorado' => [qtd, valor], 'total']. $extras = as linhas das faturas do cartão e os gastos em
 *  dinheiro do mês (mesmo formato das saídas do banco). Sem efeitos. */
function central_montar(array $p, array $regras, array $itens, array $extras = []): array {
    $c = array_map(fn() => ['total' => 0.0, 'linhas' => []], CENTROS);
    $soma = function (string $centro, string $nome, float $valor, string $detalhe) use (&$c) {
        $c[$centro]['linhas'][] = ['nome' => $nome, 'valor' => round($valor, 2), 'detalhe' => $detalhe];
        $c[$centro]['total'] = round($c[$centro]['total'] + $valor, 2);
    };
    foreach ((array) ($p['pousada'] ?? []) as $i) $soma('pousada', (string) $i['nome'], (float) $i['valor'], (string) ($i['detalhe'] ?? ''));
    foreach ((array) ($p['fora'] ?? []) as $i) $soma('tecnologia', (string) $i['nome'], (float) $i['valor'], trim('painel da pousada · ' . ($i['detalhe'] ?? ''), ' ·'));
    $casa = array_fill_keys(array_keys(CASA), 0.0);
    $sem = [];
    $naPousada = $ign = $pousadaExtra = [0, 0.0];
    $contados = array_flip(array_map('strval', (array) ($p['contados'] ?? [])));
    foreach ([...(array) ($p['banco']['saidas'] ?? []), ...$extras] as $s) {
        $v = (float) $s['valor'];
        $d = isset($contados[(string) $s['id']]) ? 'pousada' : ($itens[(string) $s['id']] ?? $regras[central_norm(central_nome($s))] ?? '');
        if ($d === '' || !central_destino_ok($d)) { $sem[] = $s; continue; }
        if ($d === 'pousada' && empty($s['extra'])) { $naPousada = [$naPousada[0] + 1, round($naPousada[1] + $v, 2)]; continue; }  // do Inter: o painel dela já conta
        if ($d === NAO_E_CUSTO) { $ign = [$ign[0] + 1, round($ign[1] + $v, 2)]; continue; }
        if ($d === 'pousada') $pousadaExtra = [$pousadaExtra[0] + 1, round($pousadaExtra[1] + $v, 2)];
        $parte = str_starts_with($d, 'casa:') ? substr($d, 5) : '';
        if ($parte !== '') $casa[$parte] = round($casa[$parte] + $v, 2);
        $falta = preg_match('~^(\d+)/(\d+)$~', (string) ($s['parcela'] ?? ''), $pm) && $pm[2] > $pm[1] ? 'faltam ' . ($pm[2] - $pm[1]) : '';
        $soma($parte !== '' ? 'casa' : $d, central_nome($s), $v, implode(' · ', array_filter([$s['data'] ?? '', !empty($s['extra']) ? $s['historico'] : '', $parte !== '' ? CASA[$parte] : '',
            $falta, ($s['ia'] ?? '') === $d ? 'IA' : '', isset($s['confira']) ? 'a conferir' : ''])));
    }
    foreach ($c as &$x) usort($x['linhas'], fn($a, $b) => $b['valor'] <=> $a['valor']);
    return ['centros' => $c, 'casa' => array_filter($casa), 'sem_dono' => $sem, 'na_pousada' => $naPousada, 'pousada_extra' => $pousadaExtra, 'ignorado' => $ign,
        'total' => round(array_sum(array_column($c, 'total')), 2)];
}

/** Grava as escolhas da caixa "sem dono": $escolhas = [id => [destino, sempre (bool), nome]]. Sempre = regra do fornecedor (vale para os
 *  próximos meses); senão, só este lançamento. Destino inválido ou vazio é ignorado. -> [regras, itens]. Sem efeitos. */
function central_decidir(array $regras, array $itens, array $escolhas): array {
    foreach ($escolhas as $id => [$destino, $sempre, $nome]) {
        if (!central_destino_ok((string) $destino)) continue;
        $k = central_norm((string) $nome);
        if ($sempre && $k !== '') { $regras[$k] = $destino; unset($itens[(string) $id]); }
        else $itens[(string) $id] = $destino;
    }
    return [$regras, $itens];
}

function central_rotulo(string $d): string {
    if ($d === NAO_E_CUSTO) return 'Não é custo';
    return str_starts_with($d, 'casa:') ? 'Casa · ' . (CASA[substr($d, 5)] ?? '?') : (CENTROS[$d] ?? $d);
}

// ---------- Faturas do cartão, gastos em dinheiro e radar de assinaturas (fase 2) ----------

/** 'AAAA-MM' + n meses. */
function central_mes_soma(string $mes, int $n): string { return date('Y-m', strtotime("$mes-01 " . ($n >= 0 ? '+' : '') . "$n month")); }

/** "1.234,56", "R$ -12,30", "99.90" -> número. */
function central_valor_br(string $v): float {
    $v = (string) preg_replace('/[^\d,.\-]/', '', $v);
    return round((float) (str_contains($v, ',') ? str_replace(['.', ','], ['', '.'], $v) : $v), 2);
}

/** A resposta da IA sobre a fatura -> linhas limpas (data dd/mm, descrição, valor, parcela N/M). Linha sem descrição ou valor zero sai.
 *  Estorno e crédito vêm negativos e ficam negativos. Sem efeitos. */
function central_fatura_linhas(array $ia): array {
    $out = [];
    foreach ((array) ($ia['linhas'] ?? []) as $l) {
        if (!is_array($l)) continue;
        $desc = trim((string) preg_replace('/\s+/', ' ', (string) ($l['descricao'] ?? '')));
        $v = is_int($l['valor'] ?? null) || is_float($l['valor'] ?? null) ? round((float) $l['valor'], 2) : central_valor_br((string) ($l['valor'] ?? ''));
        if ($desc === '' || $v == 0) continue;
        $par = trim((string) ($l['parcela'] ?? ''));
        $out[] = ['data' => preg_match('~\d{2}/\d{2}~', (string) ($l['data'] ?? ''), $m) ? $m[0] : '', 'descricao' => mb_substr($desc, 0, 120), 'valor' => $v,
            'parcela' => preg_match('~^\d{1,2}\s*/\s*\d{1,2}$~', $par) ? str_replace(' ', '', $par) : '',
            'final' => preg_match('/(\d{4})\D*$/', (string) ($l['final'] ?? ''), $f) ? $f[1] : ''];
    }
    return $out;
}

/** As linhas de uma fatura viram lançamentos do mês da fatura, no formato das saídas do banco. $padrao = centro sugerido para o que
 *  não tem regra (já vem marcado na caixa "sem dono"). $donos = [final do cartão => pessoa] (cartão adicional dentro da fatura);
 *  a linha sem final, ou de final desconhecido, é do titular ($pessoa). Sem efeitos. */
function central_fatura_lancamentos(string $fid, string $cartao, string $mes, array $linhas, string $padrao, string $pessoa = '', array $donos = []): array {
    $out = [];
    foreach (array_values($linhas) as $i => $l) {
        $out["$fid-$i"] = ['id' => "$fid-$i", 'mes' => $mes, 'data' => $l['data'], 'historico' => "Cartão $cartao", 'extra' => true, 'fatura' => $fid,
            'descricao' => $l['descricao'] . ($l['parcela'] !== '' && !str_contains($l['descricao'], $l['parcela']) ? " ({$l['parcela']})" : ''), 'valor' => $l['valor'],
            'padrao' => central_destino_ok($padrao) ? $padrao : '', 'parcela' => $l['parcela'], 'pessoa' => $donos[$l['final'] ?? ''] ?? $pessoa];
    }
    return $out;
}

// ---------- Quem é o dono da fatura e classificação dos itens (07/12/2026) ----------

/** Quem pode ser titular de cartão: chave da parte da Casa => primeiros nomes. */
const PESSOAS = ['leo' => ['leonardo', 'leo'], 'fernanda' => ['fernanda']];

/** Nome escrito na fatura ("LEONARDO S FIORAVANSO") -> chave da pessoa, ou '' se não for de casa. Sem efeitos. */
function central_pessoa(string $nome): string {
    $primeiro = explode(' ', central_norm($nome))[0] ?? '';
    foreach (PESSOAS as $k => $nomes) if (in_array($primeiro, $nomes, true)) return $k;
    return '';
}

/** "Nubank Leo •1234". Sem efeitos. */
function central_cartao_nome(string $banco, string $pessoa, string $final): string {
    $b = trim(mb_convert_case(mb_strtolower(trim($banco)), MB_CASE_TITLE));
    return trim(($b !== '' ? $b : 'Cartão') . ($pessoa !== '' ? ' ' . CASA[$pessoa] : '') . ($final !== '' ? " •$final" : ''));
}

/** O que cada pedaço da fatura disse sobre ela (banco, titular, final, cartões) -> uma ficha só (vale o primeiro que achou).
 *  -> ['banco', 'titular', 'final', 'pessoa', 'donos' => [final => pessoa]]. Sem efeitos. */
function central_fatura_ficha(array $pedacos): array {
    $f = ['banco' => '', 'titular' => '', 'final' => '', 'donos' => []];
    foreach ($pedacos as $j) {
        foreach (['banco', 'titular'] as $k) if ($f[$k] === '' && is_string($j[$k] ?? null)) $f[$k] = mb_substr(trim($j[$k]), 0, 40);
        if ($f['final'] === '' && preg_match('/(\d{4})\D*$/', (string) ($j['final'] ?? ''), $m)) $f['final'] = $m[1];
        foreach ((array) ($j['cartoes'] ?? []) as $c) if (is_array($c) && preg_match('/(\d{4})\D*$/', (string) ($c['final'] ?? ''), $m) && ($p = central_pessoa((string) ($c['nome'] ?? ''))) !== '')
            $f['donos'][$m[1]] = $p;
    }
    $f['pessoa'] = central_pessoa($f['titular']);
    return $f;
}

/** O que mandar à IA para classificar: as linhas sem regra aprendida. -> [[i, descricao, valor, pessoa]]. Sem efeitos. */
function central_classificar_pedido(array $lancs, array $regras): array {
    $out = [];
    foreach (array_values($lancs) as $i => $l) if (!isset($regras[central_norm(central_nome($l))])) $out[] = ['i' => $i, 'descricao' => $l['descricao'], 'valor' => $l['valor'], 'dono' => CASA[$l['pessoa'] ?? ''] ?? ''];
    return $out;
}

/** Aplica a resposta da IA ($ia = [i => [destino, certeza]]) aos lançamentos de uma fatura. Certeza alta = já classificado (marca "ia");
 *  dúvida = vai para o genérico do dono do cartão (casa:leo, casa:fernanda) e para a caixa Confira com a sugestão (marca "confira");
 *  sem dono conhecido, fica sem destino (cai no "sem dono", com a sugestão marcada). Pousada nunca é certeza (o painel dela só conta o que
 *  foi lançado lá). IOF vai junto com a compra de antes dele. Linha com regra aprendida não muda. -> [lancs, itens novos]. Sem efeitos. */
function central_classificar_aplicar(array $lancs, array $ia, array $regras): array {
    $itens = [];
    $ids = array_keys($lancs);
    $antes = null;
    foreach ($ids as $i => $id) {
        $l = &$lancs[$id];
        $nome = central_norm(central_nome($l));
        if (isset($regras[$nome])) { $antes = [$regras[$nome], 'alta']; continue; }
        [$dest, $certeza] = str_starts_with($nome, 'iof') && $antes ? $antes : ($ia[$i] ?? ['', 'baixa']);
        if (!central_destino_ok((string) $dest) || $dest === 'casa') $dest = '';
        if ($dest === 'pousada' || ($dest === NAO_E_CUSTO && $l['valor'] < 0)) $certeza = 'baixa';  // estorno abate da compra, não some
        $antes = [$dest, $certeza];
        if ($dest !== '' && $certeza === 'alta') { $itens[$id] = $dest; $l['ia'] = $dest; continue; }
        $l['confira'] = $dest;
        $l['padrao'] = $dest;
        if (($l['pessoa'] ?? '') !== '') $itens[$id] = 'casa:' . $l['pessoa'];
    }
    unset($l);
    return [$lancs, $itens];
}

/** O pagamento de uma fatura que sai do Inter não é custo (as linhas da fatura já contam): saída com o valor do total (até R$ 1) e data a
 *  até 7 dias do vencimento. -> [id da saída => NAO_E_CUSTO]. Sem efeitos. */
function central_pagamentos_fatura(array $saidas, array $faturas): array {
    $out = [];
    foreach ($faturas as $f) {
        $total = $f['total'] ?? $f['soma'] ?? null;
        if ($total === null || ($f['vencimento'] ?? '') === '') continue;
        $venc = strtotime($f['vencimento']);
        foreach ($saidas as $s) {
            $d = DateTime::createFromFormat('d/m/Y', (string) ($s['data'] ?? ''));
            if (!$d || isset($out[$s['id']]) || abs((float) $s['valor'] - (float) $total) > 1 || abs($d->getTimestamp() - $venc) > 7 * 86400) continue;
            $out[(string) $s['id']] = NAO_E_CUSTO;
            break;
        }
    }
    return $out;
}

/** Texto em pedaços de até $max caracteres, sem quebrar linha (a IA recebe um pedaço por vez). Sem efeitos. */
function central_partes(string $texto, int $max = 9000): array {
    $partes = [''];
    foreach (preg_split('/\R/', $texto) as $l) {
        $l = rtrim($l);
        if (trim($l) === '') continue;
        if (mb_strlen(end($partes)) + mb_strlen($l) + 1 > $max) $partes[] = '';
        $partes[count($partes) - 1] .= mb_substr($l, 0, $max) . "\n";
    }
    return array_values(array_filter($partes, fn($p) => trim($p) !== ''));
}

/** Radar de assinaturas, olhando o mês $mes e os dois anteriores. $porMes = ['AAAA-MM' => saídas] (banco e cartões; dinheiro não entra).
 *  Assinatura = o mesmo fornecedor em dois meses seguidos com valor parecido (até 25% de diferença). Aumento = subiu 5% e R$ 1 ou mais do
 *  mês anterior para $mes. Repetida = o mesmo fornecedor com o mesmo valor duas vezes em $mes (fora Pix, que se repete de propósito).
 *  -> ['assinaturas' => [[chave, nome, valor, anual, centro]], 'mensal', 'aumentos' => [[chave, nome, de, para]], 'repetidas' => [[chave, nome, valor, vezes]]]. Sem efeitos. */
function central_radar(array $porMes, string $mes, array $regras, array $itens): array {
    $meses = [central_mes_soma($mes, -2), central_mes_soma($mes, -1), $mes];
    $por = [];
    $rep = [];
    foreach ($meses as $m) foreach ((array) ($porMes[$m] ?? []) as $s) {
        if (($s['origem'] ?? '') === 'dinheiro' || (float) $s['valor'] <= 0) continue;
        $k = central_norm(central_nome($s));
        if ($k === '') continue;
        $por[$k]['nome'] = central_nome($s);
        $por[$k]['centro'] = $itens[(string) $s['id']] ?? $regras[$k] ?? ($por[$k]['centro'] ?? '');
        $por[$k]['v'][$m] = max($por[$k]['v'][$m] ?? 0, round((float) $s['valor'], 2));
        if ($m === $mes && !str_contains(mb_strtolower((string) ($s['historico'] ?? '')), 'pix')) {
            $rk = $k . '|' . number_format((float) $s['valor'], 2, '.', '');
            $rep[$rk] = ['chave' => $k, 'nome' => central_nome($s), 'valor' => round((float) $s['valor'], 2), 'vezes' => ($rep[$rk]['vezes'] ?? 0) + 1];
        }
    }
    $parecido = fn(float $a, float $b) => abs($a - $b) <= 0.25 * max($a, $b);
    $ass = $aum = [];
    foreach ($por as $k => $x) {
        $e = false;
        for ($i = 0; $i < 2; $i++) if (isset($x['v'][$meses[$i]], $x['v'][$meses[$i + 1]]) && $parecido($x['v'][$meses[$i]], $x['v'][$meses[$i + 1]])) $e = true;
        if (!$e) continue;
        $valor = $x['v'][$mes] ?? $x['v'][$meses[1]];
        $ass[] = ['chave' => $k, 'nome' => $x['nome'], 'valor' => $valor, 'anual' => round($valor * 12, 2), 'centro' => $x['centro'] !== '' ? central_rotulo($x['centro']) : 'sem dono'];
        [$de, $para] = [$x['v'][$meses[1]] ?? 0, $x['v'][$mes] ?? 0];
        if ($de > 0 && $para > $de * 1.05 && $para - $de >= 1) $aum[] = ['chave' => $k, 'nome' => $x['nome'], 'de' => $de, 'para' => $para];
    }
    usort($ass, fn($a, $b) => $b['valor'] <=> $a['valor']);
    return ['assinaturas' => $ass, 'mensal' => round(array_sum(array_column($ass, 'valor')), 2), 'aumentos' => $aum,
        'repetidas' => array_values(array_filter($rep, fn($r) => $r['vezes'] > 1))];
}

/** Os avisos do radar que ainda não foram dados. A 1ª vez só guarda o que já existe (senão todas as assinaturas chegariam como "novas").
 *  -> [mensagens, estado novo]. Sem efeitos. */
function central_radar_avisos(array $r, array $estado, string $mes, callable $brl): array {
    $msgs = [];
    $base = empty($estado['base']);
    $estado += ['vistas' => [], 'avisados' => []];
    foreach ($r['assinaturas'] as $a) {
        if (!isset($estado['vistas'][$a['chave']]) && !$base) $msgs[] = "🆕 Assinatura nova: {$a['nome']} · " . $brl($a['valor']) . ' por mês (' . $brl($a['anual']) . " por ano) · {$a['centro']}";
        $estado['vistas'][$a['chave']] = $mes;
    }
    foreach ($r['aumentos'] as $a) {
        if (!isset($estado['avisados']["a|{$a['chave']}|$mes"]) && !$base) $msgs[] = "📈 {$a['nome']} subiu de " . $brl($a['de']) . ' para ' . $brl($a['para']) . '.';
        $estado['avisados']["a|{$a['chave']}|$mes"] = 1;
    }
    foreach ($r['repetidas'] as $a) {
        $k = "r|{$a['chave']}|{$a['valor']}|$mes";
        if (!isset($estado['avisados'][$k]) && !$base) $msgs[] = "⚠ {$a['nome']} cobrou " . $brl($a['valor']) . " {$a['vezes']} vezes em " . substr($mes, 5) . '/' . substr($mes, 0, 4) . '. Confira se não é cobrança em dobro.';
        $estado['avisados'][$k] = 1;
    }
    $estado['base'] = true;
    return [$msgs, $estado];
}

// ---------- Arquivos (_dados/, gravável no servidor) ----------

// ---------- Quem se paga (fase 3) ----------

/** Negócios que têm receita; Alta Vista só tem custos (Leonardo, 07/12/2026). */
const NEGOCIOS = ['pousada', 'veterinaria', 'galeria', 'altavista'];
const SEM_RECEITA = ['altavista'];
/** Destinos de uma entrada do Inter. "pousada" = já está no faturamento do painel dela, não soma de novo. */
const RECEITA_DESTINOS = ['galeria' => 'Galeria', 'veterinaria' => 'Veterinária', 'pousada' => 'Pousada (já no painel)', 'ignorar' => 'Não é receita'];

/** Receita de cada negócio no mês: pousada = o faturamento do painel dela; veterinária = os pagamentos do TechVet ($vet; null = não
 *  respondeu); galeria (e outra, se o dono escolher) = as entradas do Inter que ele ensinou ($r = ['regras' => [nome => destino],
 *  'itens' => [id => destino]]). Entrada sem destino fica fora (quase sempre Pix de hóspede, já no painel) e vai para a lista.
 *  -> ['receitas' => [negócio => valor|null], 'sem_dono' => [entradas], 'linhas' => [negócio => [entradas]]]. Sem efeitos. */
function central_receitas(array $p, array $r, ?float $vet): array {
    $rec = ['pousada' => isset($p['receita']) ? (float) $p['receita'] : null, 'veterinaria' => $vet, 'galeria' => 0.0];
    $sem = []; $linhas = [];
    foreach ((array) ($p['banco']['entradas'] ?? []) as $e) {
        $d = $r['itens'][(string) $e['id']] ?? $r['regras'][central_norm(central_nome($e))] ?? '';
        if (!isset(RECEITA_DESTINOS[$d])) { $sem[] = $e; continue; }
        if ($d === 'pousada' || $d === 'ignorar') continue;
        $rec[$d] = round((float) ($rec[$d] ?? 0) + (float) $e['valor'], 2);
        $linhas[$d][] = $e;
    }
    return ['receitas' => $rec, 'sem_dono' => $sem, 'linhas' => $linhas];
}

/** Receita − custo de cada negócio; depois a soma dos resultados paga a Tecnologia (custo comum, sem dividir) e o que sobra paga a Casa.
 *  $m = central_montar. Receita null (fonte fora do ar) = resultado null e o negócio não entra na soma. Sem efeitos. */
function central_quem_se_paga(array $m, array $receitas): array {
    $lin = []; $soma = 0.0; $faltou = false;
    foreach (NEGOCIOS as $n) {
        $custo = (float) $m['centros'][$n]['total'];
        $sem = in_array($n, SEM_RECEITA, true);
        $rec = $sem ? 0.0 : ($receitas[$n] ?? null);
        if ($rec === null) { $faltou = true; $lin[$n] = ['receita' => null, 'custo' => $custo, 'resultado' => null, 'sem_receita' => false]; continue; }
        $res = round($rec - $custo, 2);
        $soma = round($soma + $res, 2);
        $lin[$n] = ['receita' => $sem ? null : round($rec, 2), 'custo' => $custo, 'resultado' => $res, 'sem_receita' => $sem];
    }
    $tec = (float) $m['centros']['tecnologia']['total'];
    $casa = (float) $m['centros']['casa']['total'];
    $sobra = round($soma - $tec, 2);
    return ['negocios' => $lin, 'soma' => $soma, 'tecnologia' => $tec, 'sobra' => $sobra, 'casa' => $casa, 'final' => round($sobra - $casa, 2), 'faltou' => $faltou];
}

const DADOS = __DIR__ . '/_dados';

function central_ler(string $nome): array {
    $f = DADOS . "/$nome.json";
    return is_file($f) ? (array) json_decode((string) file_get_contents($f), true) : [];
}

function central_gravar(string $nome, array $d): void {
    if (!is_dir(dirname(DADOS . "/$nome.json"))) mkdir(dirname(DADOS . "/$nome.json"), 0770, true);
    $tmp = DADOS . "/$nome.json." . bin2hex(random_bytes(4));
    file_put_contents($tmp, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    rename($tmp, DADOS . "/$nome.json");
}

/** O mês pedido à pousada (cópia de 30 min; $forcar = agora). Falhou = a última cópia, com o aviso. -> [dados, aviso]. */
function central_buscar(string $mes, bool $forcar = false): array {
    $cache = central_ler("cache/$mes");
    if (!$forcar && $cache && time() - (int) ($cache['em'] ?? 0) < 1800) return [$cache['dados'], ''];
    $cfg = central_ler('config');
    $ch = curl_init((string) ($cfg['pousada_url'] ?? ''));
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['mes' => $mes]), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 120,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Central-Key: ' . ($cfg['pousada_chave'] ?? '')]]);
    $r = json_decode((string) curl_exec($ch), true);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if (is_array($r) && !empty($r['ok'])) { central_gravar("cache/$mes", ['em' => time(), 'dados' => $r]); return [$r, '']; }
    $erro = 'O painel da pousada não respondeu (' . ($http ?: 'sem conexão') . ').';
    return $cache ? [$cache['dados'], "$erro Mostrando a cópia de " . date('d/m H:i', (int) $cache['em']) . '.'] : [[], $erro];
}

/** Lançamentos das faturas e do dinheiro de um mês, no formato das saídas do banco. */
function central_extras(string $mes): array {
    return array_values(array_filter(central_ler('lancamentos'), fn($l) => ($l['mes'] ?? '') === $mes));
}

/** Receita da veterinária no mês: os pagamentos recebidos no TechVet (data do pagamento), lidos pelo usuário só de leitura
 *  (config techvet: host, banco, usuario, senha, organizacao). Cópia de 30 min. -> [valor|null, erro]. */
function central_receita_vet(string $mes): array {
    $cache = central_ler("cache/vet-$mes");
    if ($cache && time() - (int) ($cache['em'] ?? 0) < 1800) return [(float) $cache['valor'], ''];
    $t = (array) (central_ler('config')['techvet'] ?? []);
    if (empty($t['host'])) return [null, 'O TechVet não está ligado na central.'];
    try {
        $db = new PDO("mysql:host={$t['host']};dbname={$t['banco']};charset=utf8mb4", (string) $t['usuario'], (string) $t['senha'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
        $q = $db->prepare('SELECT COALESCE(SUM(p.amountCents), 0) FROM billingPayments p JOIN billingCharges c ON c.id = p.chargeId
            WHERE c.organizationId = ? AND p.paidAt >= ? AND p.paidAt < ?');
        $q->execute([(int) $t['organizacao'], "$mes-01", central_mes_soma($mes, 1) . '-01']);
        $v = round((int) $q->fetchColumn() / 100, 2);
        central_gravar("cache/vet-$mes", ['em' => time(), 'valor' => $v]);
        return [$v, ''];
    } catch (Throwable $e) {
        return $cache ? [(float) $cache['valor'], 'O TechVet não respondeu; mostrando a cópia de ' . date('d/m H:i', (int) $cache['em']) . '.'] : [null, 'O TechVet não respondeu.'];
    }
}

/** Texto do PDF pelo Ghostscript. -> [texto, erro]. */
function central_pdf_texto(string $arquivo, string $senha = ''): array {
    $saida = tempnam(sys_get_temp_dir(), 'fat');
    $log = (string) shell_exec('gs -q -dNOPAUSE -dBATCH -dSAFER -sDEVICE=txtwrite ' . ($senha !== '' ? '-sPDFPassword=' . escapeshellarg($senha) . ' ' : '')
        . '-o ' . escapeshellarg($saida) . ' ' . escapeshellarg($arquivo) . ' 2>&1');
    $t = (string) @file_get_contents($saida);
    @unlink($saida);
    if (mb_strlen(trim($t)) >= 50) return [$t, ''];
    if (stripos($log, 'password') !== false) return ['', $senha === '' ? 'A fatura tem senha: escreva a senha do PDF e envie de novo.' : 'A senha do PDF não abriu a fatura.'];
    return ['', 'Não consegui ler o texto do PDF (ele pode ser uma foto). Baixe a fatura de novo no app do banco.'];
}

/** Pergunta ao Groq (chave e modelo em config.json) e devolve o JSON. Espera e tenta de novo quando o limite por minuto estoura. */
function central_ia_json(string $sistema, string $texto): array {
    $cfg = central_ler('config');
    if (($cfg['groq_key'] ?? '') === '') throw new RuntimeException('A chave da IA não está configurada no servidor.');
    for ($t = 0; $t < 3; $t++) {
        $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90, CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $cfg['groq_key']],
            CURLOPT_POSTFIELDS => json_encode(['model' => $cfg['groq_model'] ?? 'llama-3.3-70b-versatile', 'temperature' => 0, 'response_format' => ['type' => 'json_object'],
                'messages' => [['role' => 'system', 'content' => $sistema], ['role' => 'user', 'content' => $texto]]])]);
        $r = json_decode((string) curl_exec($ch), true);
        $j = json_decode((string) ($r['choices'][0]['message']['content'] ?? ''), true);
        if (is_array($j)) return $j;
        if (curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 429) break;
        sleep(20);
    }
    throw new RuntimeException('A IA não respondeu: ' . ($r['error']['message'] ?? 'sem resposta') . '.');
}

const FATURA_IA = 'Você lê o texto (pode ser só um pedaço) de uma fatura de cartão de crédito brasileira. Devolva só JSON: '
    . '{"banco":"nome do banco ou emissor (ex.: Nubank, Itaú, Inter) ou vazio","titular":"nome do titular como está escrito ou vazio","final":"4 últimos dígitos do cartão do titular ou vazio",'
    . '"cartoes":[{"final":"4 dígitos","nome":"nome impresso nesse cartão"}],"vencimento":"AAAA-MM-DD ou vazio","total":número ou null,'
    . '"linhas":[{"data":"DD/MM","descricao":"texto","valor":número,"parcela":"N/M ou vazio","final":"4 dígitos do cartão desta compra, se a fatura separa por cartão, ou vazio"}]}. '
    . 'Em "cartoes", cada cartão (titular, adicional, virtual) que aparece com nome e final. '
    . 'Em "linhas", cada compra, assinatura, tarifa, anuidade, juros, multa e IOF lançados NESTA fatura, com o valor em reais (compra em dólar: o valor já convertido em reais). '
    . 'Estorno ou crédito: valor negativo. NÃO inclua: o pagamento da fatura anterior, saldo anterior, total, limites, resumo, nem as parcelas das próximas faturas. '
    . 'Copie a descrição como está escrita. Não invente nada; o que não aparece neste pedaço fica vazio, e se não há lançamentos, "linhas": []. "total" = o valor total desta fatura, se aparecer.';

const CLASSIFICA_IA = 'Você classifica gastos de cartão de crédito de uma família que tem negócios. Para cada item, escolha UM destino: '
    . 'tecnologia = software, nuvem, domínios, hospedagem de sites, IA (OpenAI, ChatGPT, Anthropic, Claude, Groq, Perplexity, Higgsfield, Apify), Google Workspace, Apple iCloud, GitHub, Hostinger, Canva, CapCut, apps de trabalho; '
    . 'pousada = Pousada Campeche Lofts (Florianópolis): limpeza, enxoval, cama e banho, amenities, lavanderia, manutenção e material de construção da pousada, Airbnb, Booking; '
    . 'veterinaria = clínica veterinária da Dra. Fernanda: medicamentos e materiais veterinários, CRMV, cursos e congressos de veterinária; '
    . 'altavista = empreendimento Alta Vista em Marau (RS); galeria = Galeria Primo Fioravanso (salas comerciais alugadas); '
    . 'casa:moradia (aluguel, condomínio e IPTU da casa, móveis, utilidades do lar), casa:contas (luz, água, gás, internet, celular, streaming da família como Netflix e Spotify), '
    . 'casa:mercado (supermercado, feira, padaria, açougue, hortifruti), casa:saude (farmácia, médico, dentista, exames, plano de saúde, academia), '
    . 'casa:transporte (combustível, Uber, 99, estacionamento, pedágio, oficina, seguro do carro), casa:servicos (diarista, jardineiro, consertos da casa), '
    . 'casa:lazer (restaurante, bar, delivery de comida, viagem, hotel, passagem, cinema, show, passeio), casa:filhas (escola, cursos, roupas e coisas das filhas), '
    . 'casa:leo e casa:fernanda (roupas, presentes e gastos pessoais de cada um); ignorar = pagamento de fatura, transferência. '
    . 'Estorno (valor negativo) vai para o MESMO destino da compra estornada, nunca ignorar. '
    . 'Use o "dono" do cartão para gastos pessoais. certeza "alta" só quando o estabelecimento claramente pertence ao destino; '
    . 'loja genérica ou marketplace (Mercado Livre, Amazon, Shopee, Magalu), nome de pessoa, sigla sem sentido ou qualquer dúvida = "baixa", com o melhor palpite. '
    . 'Devolva só JSON: {"itens":[{"i":número do item,"destino":"um dos destinos acima","certeza":"alta" ou "baixa"}]}.';

/** Lê a fatura inteira, um pedaço por vez. -> ['vencimento', 'total', 'linhas', 'ficha' => central_fatura_ficha] ou ['erro']. */
function central_ler_fatura(string $arquivo, string $senha = ''): array {
    [$texto, $erro] = central_pdf_texto($arquivo, $senha);
    if ($erro !== '') return ['erro' => $erro];
    $venc = '';
    $total = null;
    $linhas = $pedacos = [];
    try {
        foreach (central_partes($texto) as $parte) {
            $j = central_ia_json(FATURA_IA, $parte);
            $pedacos[] = $j;
            if ($venc === '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($j['vencimento'] ?? ''))) $venc = $j['vencimento'];
            if ($total === null && is_numeric($j['total'] ?? null) && $j['total'] > 0) $total = round((float) $j['total'], 2);
            $linhas = [...$linhas, ...central_fatura_linhas($j)];
        }
    } catch (RuntimeException $e) {
        return ['erro' => $e->getMessage()];
    }
    return $linhas ? ['vencimento' => $venc, 'total' => $total, 'linhas' => $linhas, 'ficha' => central_fatura_ficha($pedacos)] : ['erro' => 'A IA não achou nenhum lançamento nesta fatura.'];
}

/** Pede à IA o destino das linhas sem regra, até 80 por vez. Falhou = tudo em dúvida (vai para Confira). -> [i => [destino, certeza]]. */
function central_classificar_ia(array $lancs, array $regras): array {
    $out = [];
    foreach (array_chunk(central_classificar_pedido($lancs, $regras), 80) as $lote) {
        try { $j = central_ia_json(CLASSIFICA_IA, json_encode(['itens' => $lote], JSON_UNESCAPED_UNICODE)); } catch (RuntimeException) { continue; }
        foreach ((array) ($j['itens'] ?? []) as $x) if (is_array($x) && isset($x['i'])) $out[(int) $x['i']] = [(string) ($x['destino'] ?? ''), ($x['certeza'] ?? '') === 'alta' ? 'alta' : 'baixa'];
    }
    return $out;
}

/** Manda uma mensagem pelo bot da central (token e chat em config.json). */
function central_telegram(string $texto, ?array $cfg = null): bool {
    $cfg ??= central_ler('config');
    if (($cfg['tg_token'] ?? '') === '' || ($cfg['tg_chat'] ?? '') === '') return false;
    $ch = curl_init('https://api.telegram.org/bot' . $cfg['tg_token'] . '/sendMessage');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => ['chat_id' => $cfg['tg_chat'], 'text' => $texto, 'disable_web_page_preview' => 'true']]);
    return !empty(json_decode((string) curl_exec($ch), true)['ok']);
}

/** As saídas de cada um dos 3 meses até $mes para o radar: banco (cópia guardada) + cartões. Mês do banco sem cópia é buscado agora. */
function central_radar_dados(string $mes, bool $buscar = true): array {
    $out = [];
    for ($i = -2; $i <= 0; $i++) {
        $m = central_mes_soma($mes, $i);
        $c = central_ler("cache/$m");
        if (!$c && $buscar) { [$p] = central_buscar($m); $c = ['dados' => $p]; }
        $out[$m] = [...(array) ($c['dados']['banco']['saidas'] ?? []), ...central_extras($m)];
    }
    return $out;
}

/** Roda o radar de $mes e manda pelo Telegram o que é novo. -> quantos avisos saíram. */
function central_radar_avisar(string $mes): int {
    $r = central_radar(central_radar_dados($mes), $mes, central_ler('regras'), central_ler('itens'));
    [$msgs, $estado] = central_radar_avisos($r, central_ler('radar'), $mes, fn(float $v) => 'R$ ' . number_format($v, 2, ',', '.'));
    if ($msgs && !central_telegram("Central de custos\n\n" . implode("\n\n", $msgs))) return 0;  // sem Telegram, o aviso fica para a próxima
    central_gravar('radar', $estado);
    return count($msgs);
}
