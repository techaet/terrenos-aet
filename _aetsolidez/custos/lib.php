<?php
declare(strict_types=1);
// Central de custos da AET Solidez: regras sem efeitos (testadas em scripts/test_central.php) + leitura e gravação dos arquivos de _dados/.

const CENTROS = ['pousada' => 'Pousada', 'tecnologia' => 'Tecnologia', 'casa' => 'Casa', 'veterinaria' => 'Veterinária', 'altavista' => 'Alta Vista', 'galeria' => 'Galeria', 'terrenos' => 'Terrenos AET Solidez', 'aet' => 'AET Solidez'];
const CASA = ['leo' => 'Leo', 'fernanda' => 'Fernanda', 'filhas' => 'Filhas', 'moradia' => 'Moradia', 'contas' => 'Contas da casa', 'mercado' => 'Mercado e feira',
    'saude' => 'Saúde', 'transporte' => 'Transporte', 'servicos' => 'Diarista e serviços', 'lazer' => 'Lazer e viagens'];
const NAO_E_CUSTO = 'ignorar';
// devolução a hóspede (cancelamento ou caução): não é custo, porque a reserva cancelada sai do faturamento do painel e a caução nunca foi receita
const ESTORNO = 'estorno';
const LUCROS = 'lucros';  // distribuição de lucros ao sócio: sai do caixa, não é custo
// imposto da holding (Darf, Receita Federal): dividido entre Pousada e Galeria pela receita de cada uma (central_imposto_partes)
const IMPOSTO = 'imposto';

/** As divisões da Casa: as do dono (categorias.json, tela Categorias) ou as de fábrica (CASA). Leo e Fernanda não saem: são os donos dos
 *  cartões (PESSOAS). */
function central_casa(): array {
    static $c = null;
    return $c ??= ((array) (central_ler('categorias')['casa'] ?? []) ?: CASA);
}

/** Chave nova para uma divisão da Casa ("Pets e veterinário" -> "pets-e-veterinario"), sem repetir uma que existe. Sem efeitos. */
function central_casa_chave(string $nome, array $casa): string {
    $k = str_replace(' ', '-', central_norm($nome)) ?: 'divisao';
    for ($n = 2, $b = $k; isset($casa[$k]); $n++) $k = "$b-$n";
    return $k;
}

/** Apagar a divisão $de da Casa: o que estava nela (regras, decisões e marcas da IA nos lançamentos) passa para $para. -> [regras, itens,
 *  lançamentos]. Sem efeitos. */
function central_casa_mover(array $regras, array $itens, array $lanc, string $de, string $para): array {
    $de = "casa:$de";
    foreach ($regras as $k => $d) if ($d === $de) $regras[$k] = $para;
    foreach ($itens as $k => $d) if ($d === $de) $itens[$k] = $para;
    foreach ($lanc as &$l) foreach (['ia', 'confira', 'padrao'] as $c) if (($l[$c] ?? null) === $de) $l[$c] = $para;
    unset($l);
    return [$regras, $itens, $lanc];
}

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
    if ($d === NAO_E_CUSTO || $d === ESTORNO || $d === LUCROS || $d === IMPOSTO || isset(CENTROS[$d])) return true;
    if (str_contains($d, '+')) return !array_diff($q = explode('+', $d), array_diff(array_keys(CENTROS), ['casa'])) && count(array_unique($q)) === count($q);  // dividido em partes iguais (holding: galeria+pousada)
    return str_starts_with($d, 'casa:') && isset(central_casa()[substr($d, 5)]);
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
    $casa = array_fill_keys(array_keys(central_casa()), 0.0);
    $sem = [];
    $naPousada = $ign = $est = $luc = $pousadaExtra = [0, 0.0];
    $contados = array_flip(array_map('strval', (array) ($p['contados'] ?? [])));
    $contadosFora = array_flip(array_map('strval', (array) ($p['contados_fora'] ?? [])));
    foreach ([...(array) ($p['banco']['saidas'] ?? []), ...$extras] as $s) {
        $v = (float) $s['valor'];
        if (isset($contadosFora[(string) $s['id']])) { $naPousada = [$naPousada[0] + 1, round($naPousada[1] + $v, 2)]; continue; }  // Tecnologia: o painel dela já conta
        $d = isset($contados[(string) $s['id']]) ? 'pousada' : ($itens[(string) $s['id']] ?? central_regra($regras, central_nome($s)));
        if ($d === '' && empty($s['extra'])) $d = central_conhecido((array) ($p['conhecidos'] ?? []), central_nome($s));
        if ($d === '' || !central_destino_ok($d)) { $sem[] = $s; continue; }
        if (str_contains($d, '+') || $d === IMPOSTO) {  // dividido (em partes iguais, ou o imposto pela receita); a parte da pousada não está no painel dela
            $fr = $d === IMPOSTO ? ((array) ($p['imposto_partes'] ?? []) ?: ['pousada' => 0.5, 'galeria' => 0.5]) : array_fill_keys(explode('+', $d), 1 / count(explode('+', $d)));
            $q = array_keys($fr); $feito = 0.0;
            foreach ($q as $i => $x) {
                $parte = $i === count($q) - 1 ? round($v - $feito, 2) : round($v * $fr[$x], 2);
                $feito += $parte;
                if ($x === 'pousada') $pousadaExtra = [$pousadaExtra[0] + 1, round($pousadaExtra[1] + $parte, 2)];
                $soma($x, central_nome($s), $parte, implode(' · ', array_filter([$s['data'] ?? '', central_rotulo($d), $d === IMPOSTO ? round($fr[$x] * 100) . '% de R$ ' . number_format($v, 2, ',', '.') : ''])));
            }
            continue;
        }
        if ($d === 'pousada' && (empty($s['extra']) || isset($contados[(string) $s['id']]))) { $naPousada = [$naPousada[0] + 1, round($naPousada[1] + $v, 2)]; continue; }  // do Inter: o painel dela já conta
        if ($d === NAO_E_CUSTO) { $ign = [$ign[0] + 1, round($ign[1] + $v, 2)]; continue; }
        if ($d === ESTORNO) { $est = [$est[0] + 1, round($est[1] + $v, 2)]; continue; }
        if ($d === LUCROS) { $luc = [$luc[0] + 1, round($luc[1] + $v, 2)]; continue; }
        if ($d === 'pousada') $pousadaExtra = [$pousadaExtra[0] + 1, round($pousadaExtra[1] + $v, 2)];
        $parte = str_starts_with($d, 'casa:') ? substr($d, 5) : '';
        if ($parte !== '') $casa[$parte] = round(($casa[$parte] ?? 0) + $v, 2);
        $falta = preg_match('~^(\d+)/(\d+)$~', (string) ($s['parcela'] ?? ''), $pm) && $pm[2] > $pm[1] ? 'faltam ' . ($pm[2] - $pm[1]) : '';
        $soma($parte !== '' ? 'casa' : $d, central_nome($s), $v, implode(' · ', array_filter([$s['data'] ?? '', !empty($s['extra']) ? $s['historico'] : '', $parte !== '' ? (central_casa()[$parte] ?? $parte) : '',
            $falta, ($s['ia'] ?? '') === $d ? 'IA' : '', isset($s['confira']) ? 'a conferir' : ''])));
    }
    foreach ($c as &$x) usort($x['linhas'], fn($a, $b) => $b['valor'] <=> $a['valor']);
    return ['centros' => $c, 'casa' => array_filter($casa), 'sem_dono' => $sem, 'na_pousada' => $naPousada, 'pousada_extra' => $pousadaExtra, 'ignorado' => $ign, 'estorno' => $est, 'lucros' => $luc,
        'total' => round(array_sum(array_column($c, 'total')), 2)];
}

/** Todas as palavras de $quem (sem "de", "da"…) estão no nome do banco? Palavra de 5 letras ou mais vale como começo de uma palavra do banco
 *  ("Zen Telecom" = "ZEN INTERNET E TELECOMUNICACAO"). Nome de uma palavra só precisa de 3 letras ou mais (Sky, Celesc). */
function central_nome_bate(string $quem, string $nome): bool {
    $a = array_values(array_filter(explode(' ', central_norm($quem)), fn($w) => strlen($w) > 1 && !in_array($w, ['de', 'da', 'do', 'dos', 'das', 'e'], true)));
    $b = explode(' ', central_norm($nome));
    return $a && (count($a) > 1 || strlen($a[0]) >= 3) && !array_filter($a, fn($w) => !in_array($w, $b, true) && (strlen($w) < 5 || !array_filter($b, fn($x) => str_starts_with($x, $w))));
}

/** O que a pousada já sabe de uma saída do Inter (porta: conhecidos = {pousada, hospedes, recusados}): "Não são custo da pousada" = nada;
 *  Pix a quem tem reserva ou pagou a pousada (nome com 2 palavras ou mais) = ESTORNO; executor, item da lista de custos ou conta paga pelo
 *  banco = pousada. -> destino ou ''. Sem efeitos. */
function central_conhecido(array $k, string $nome): string {
    foreach ((array) ($k['recusados'] ?? []) as $q) if (central_nome_bate((string) $q, $nome)) return '';
    foreach ((array) ($k['galeria'] ?? []) as $q) if (central_nome_bate((string) $q, $nome)) return 'galeria';  // inquilino da Galeria
    foreach ((array) ($k['hospedes'] ?? []) as $q) if (substr_count(trim(central_norm((string) $q)), ' ') && central_nome_bate((string) $q, $nome)) return ESTORNO;
    foreach ((array) ($k['pousada'] ?? []) as $q) if (central_nome_bate((string) $q, $nome)) return 'pousada';
    return '';
}

/** Entrada do Inter sem escolha nem regra: Pix de inquilino da Galeria = galeria; o resto é Pix de hóspede, já no painel da pousada. */
function central_entrada_auto(array $p, array $e): string {
    return central_conhecido((array) ($p['conhecidos'] ?? []), central_nome($e)) === 'galeria' ? 'galeria' : 'pousada';
}

/** O destino que as regras dão a um nome: a regra do nome exato vale primeiro; depois as regras "contém" (chave começando por "~"), a
 *  mais longa primeiro. '' = nenhuma. Sem efeitos. */
function central_regra(array $regras, string $nome): string {
    $n = central_norm($nome);
    if (isset($regras[$n])) return (string) $regras[$n];
    // no extrato de outro banco o nome vem depois da operação ("Pix enviado Raisa…"): a regra do nome vale igual
    $sem = (string) preg_replace('~^(pix (enviado|recebido)|pagamento de boleto( outros bancos)?|debito autom empresas conveniadas|ted (enviada|recebida)|transferencia (enviada|recebida)) ~', '', $n);
    if (isset($regras[$sem])) return (string) $regras[$sem];
    $achou = '';
    foreach ($regras as $k => $d) if (str_starts_with((string) $k, '~') && ($t = substr((string) $k, 1)) !== '' && str_contains(" $n ", " $t ") && strlen($t) > strlen($achou)) [$achou, $dest] = [$t, (string) $d];
    return $achou !== '' ? $dest : '';
}

/** "dd/mm" ou "dd/mm/aaaa" -> "aaaammdd" para ordenar; sem ano = o ano do mês $mes, ou o anterior se o mês da data é depois dele. Sem efeitos. */
function central_data_ordem(string $data, string $mes): string {
    if (!preg_match('~^(\d{2})/(\d{2})(?:/(\d{4}))?~', $data, $m)) return '00000000';
    $ano = ($m[3] ?? '') !== '' ? $m[3] : (string) ((int) substr($mes, 0, 4) - ($m[2] > substr($mes, 5, 2) ? 1 : 0));
    return "$ano$m[2]$m[1]";
}

/** Todos os movimentos do mês numa lista só (o "livro"): saídas do Inter, das faturas, dos extratos e do dinheiro, e entradas do Inter e dos
 *  extratos, cada um com a conta, o destino e quem decidiu. Decide na mesma ordem de central_montar e central_receitas (os totais batem):
 *  saída = pousada contada no painel > transferência achada ($transf) > sua escolha ou a da IA ($itens) > pagamento de fatura ($pagFatura) >
 *  regra. Entrada = sua escolha ($rc['itens'], com $transf) > regra; entrada do Inter sem destino = Pix de hóspede, já no painel da pousada.
 *  -> [['id','tipo' => saida|entrada,'data','ordem','conta','descricao','detalhe','valor' (saída negativa),'destino','por' => painel|auto|voce|ia|duvida|regra|'','conferir']]
 *  do mais novo para o mais velho. Sem efeitos. */
function central_livro(array $p, string $mes, array $regras, array $itens, array $transf, array $pagFatura, array $extras, array $rc): array {
    $out = [];
    $contados = array_flip(array_map('strval', (array) ($p['contados'] ?? [])));
    $contadosFora = array_flip(array_map('strval', (array) ($p['contados_fora'] ?? [])));
    foreach ([...(array) ($p['banco']['saidas'] ?? []), ...$extras] as $s) {
        $id = (string) $s['id'];
        [$d, $por] = match (true) {
            isset($contados[$id]) => ['pousada', 'painel'],
            isset($contadosFora[$id]) => ['tecnologia', 'painel'],
            isset($transf[$id]) => [$transf[$id], 'auto'],
            isset($itens[$id]) => [(string) $itens[$id], isset($s['confira']) ? 'duvida' : (($s['ia'] ?? '') === $itens[$id] ? 'ia' : 'voce')],
            isset($pagFatura[$id]) => [$pagFatura[$id], 'auto'],
            default => ($r = central_regra($regras, central_nome($s))) !== '' ? [$r, 'regra']
                : (empty($s['extra']) && ($r = central_conhecido((array) ($p['conhecidos'] ?? []), central_nome($s))) !== '' ? [$r, 'auto'] : ['', '']),
        };
        $falta = preg_match('~^(\d+)/(\d+)$~', (string) ($s['parcela'] ?? ''), $pm) && $pm[2] > $pm[1] ? 'parcela ' . $pm[1] . '/' . $pm[2] : '';
        $out[] = ['id' => $id, 'tipo' => 'saida', 'data' => (string) ($s['data'] ?? ''), 'ordem' => central_data_ordem((string) ($s['data'] ?? ''), $mes),
            'conta' => !empty($s['extra']) ? (string) $s['historico'] : 'Inter PJ', 'descricao' => central_nome($s),
            'detalhe' => implode(' · ', array_filter([empty($s['extra']) ? (string) ($s['historico'] ?? '') : '', $falta, (string) ($s['iof_de'] ?? '')])),
            'valor' => -round((float) $s['valor'], 2), 'destino' => $d, 'por' => $por, 'conferir' => $d === '' || $por === 'duvida'];
    }
    foreach ((array) ($p['banco']['entradas'] ?? []) as $e) {
        $id = (string) $e['id'];
        $doExtrato = ($e['origem'] ?? '') === 'extrato';
        [$d, $por] = isset($rc['itens'][$id]) ? [(string) $rc['itens'][$id], isset($transf[$id]) ? 'auto' : 'voce']
            : ((($r = central_regra((array) ($rc['regras'] ?? []), central_nome($e))) !== '') ? [$r, 'regra'] : ($doExtrato ? ['', ''] : [central_entrada_auto($p, $e), 'auto']));
        $out[] = ['id' => $id, 'tipo' => 'entrada', 'data' => (string) ($e['data'] ?? ''), 'ordem' => central_data_ordem((string) ($e['data'] ?? ''), $mes),
            'conta' => $doExtrato ? (string) $e['historico'] : 'Inter PJ', 'descricao' => central_nome($e), 'detalhe' => $doExtrato ? '' : (string) ($e['historico'] ?? ''),
            'valor' => round((float) $e['valor'], 2), 'destino' => $d, 'por' => $por, 'conferir' => $d === ''];
    }
    usort($out, fn($a, $b) => [$b['ordem'], $a['descricao']] <=> [$a['ordem'], $b['descricao']]);
    return $out;
}

/** As contas que aparecem no livro, com o que saiu e entrou no mês e quantos faltam classificar. Sem efeitos. */
function central_contas(array $livro): array {
    $c = [];
    foreach ($livro as $l) {
        $c[$l['conta']] ??= ['saiu' => 0.0, 'entrou' => 0.0, 'n' => 0, 'conferir' => 0];
        $c[$l['conta']][$l['valor'] < 0 ? 'saiu' : 'entrou'] = round($c[$l['conta']][$l['valor'] < 0 ? 'saiu' : 'entrou'] + abs($l['valor']), 2);
        $c[$l['conta']]['n']++;
        $c[$l['conta']]['conferir'] += (int) $l['conferir'];
    }
    uksort($c, fn($a, $b) => [$a !== 'Inter PJ', $a] <=> [$b !== 'Inter PJ', $b]);
    return $c;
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
    if ($d === NAO_E_CUSTO) return 'Transferência / não é custo';
    if ($d === ESTORNO) return 'Estorno a hóspede';
    if ($d === LUCROS) return 'Distribuição de lucros';
    if ($d === IMPOSTO) return 'Imposto (Pousada + Galeria, pela receita)';
    if (str_contains($d, '+')) return implode(' + ', array_map(fn($q) => CENTROS[$q] ?? $q, explode('+', $d))) . ' (dividido)';
    return str_starts_with($d, 'casa:') ? 'Casa · ' . (central_casa()[substr($d, 5)] ?? '?') : (CENTROS[$d] ?? $d);
}

// ---------- Faturas do cartão, gastos em dinheiro e radar de assinaturas (fase 2) ----------

// ---------- Anúncios da Meta: cada cobrança "FACEBK *…" do cartão é de uma conta de anúncio, e a conta é de um negócio ----------

function central_meta_anuncio(string $nome): bool { return (bool) preg_match('~^(facebk|facebook|meta ads?)( |$)~', central_norm($nome)); }

/** As cobranças da Meta no cartão ($linhas, formato das saídas) casadas com as cobranças das contas de anúncio ($ev = [['centro', 'dia' =>
 *  'AAAAMMDD', 'centavos']]): mesmo valor (com ou sem o imposto da Meta, até 2 centavos), até 3 dias de distância, a mais perto; empate entre negócios diferentes ou nada perto = não decide
 *  (fica para você). Cada cobrança da Meta vale uma vez. -> [id => centro]. Sem efeitos. */
function central_meta_casar(array $linhas, array $ev, string $mes): array {
    $dia = fn(string $ymd) => intdiv(mktime(12, 0, 0, (int) substr($ymd, 4, 2), (int) substr($ymd, 6, 2), (int) substr($ymd, 0, 4)), 86400);
    $out = []; $usado = [];
    foreach ($linhas as $l) {
        $quando = central_data_ordem((string) ($l['data'] ?? ''), $mes);
        if ($quando === '00000000' || !central_meta_anuncio(central_nome($l))) continue;
        $c = (int) round((float) $l['valor'] * 100);
        $perto = []; $dist = 4;
        foreach ($ev as $i => $e) {
            // a conta pós-paga registra o valor sem imposto e o cartão cobra com os 12,15% (R$ 165,12 → R$ 187,95); crédito no saldo vem igual.
            // shortcut: imposto fixo; se a Meta mudar a alíquota, nada casa e as linhas ficam para você
            if (isset($usado[$i]) || min(abs($c - (int) $e['centavos']), abs($c - $e['centavos'] / 0.8785)) > 2) continue;
            $d = abs($dia((string) $e['dia']) - $dia($quando));
            if ($d < $dist) [$dist, $perto] = [$d, [$i]]; elseif ($d === $dist) $perto[] = $i;
        }
        if (!$perto || count(array_unique(array_map(fn($i) => $ev[$i]['centro'], $perto))) > 1) continue;
        $usado[$perto[0]] = true;
        $out[(string) $l['id']] = (string) $ev[$perto[0]]['centro'];
    }
    return $out;
}

/** O WhatsApp da Meta é cobrado em dólar no cartão; o painel da pousada já conta o recibo em reais pela cotação do dia ($recibos =
 *  [['dia' => 'AAAAMMDD', 'valor']]). Cobrança da Meta no cartão até 3 dias do recibo e de 0 a 12% acima dele (IOF e a taxa do banco sobre a
 *  cotação: R$ 287,23 pela cotação viraram R$ 307,32 no cartão) = o mesmo gasto, já no painel. A mais perto de 7% acima; cada recibo vale uma
 *  vez. -> [ids]. Sem efeitos. */
function central_whats_casar(array $linhas, array $recibos, string $mes): array {
    $dia = fn(string $ymd) => intdiv(mktime(12, 0, 0, (int) substr($ymd, 4, 2), (int) substr($ymd, 6, 2), (int) substr($ymd, 0, 4)), 86400);
    $out = []; $usado = [];
    foreach ($linhas as $l) {
        $quando = central_data_ordem((string) ($l['data'] ?? ''), $mes);
        if ($quando === '00000000' || !central_meta_anuncio(central_nome($l))) continue;
        $melhor = null; $nota = 99.0;
        foreach ($recibos as $i => $r) {
            $x = (float) $r['valor'] > 0 ? (float) $l['valor'] / (float) $r['valor'] : 0;
            $d = abs($dia((string) $r['dia']) - $dia($quando));
            if (isset($usado[$i]) || $x < 1 || $x > 1.12 || $d > 3) continue;
            if (abs($x - 1.07) + $d / 100 < $nota) [$nota, $melhor] = [abs($x - 1.07) + $d / 100, $i];
        }
        if ($melhor === null) continue;
        $usado[$melhor] = true;
        $out[] = (string) $l['id'];
    }
    return $out;
}

/** Cada "IOF despesa no exterior" do cartão ligado à compra que o gerou: o IOF é 3,5% da compra em moeda de fora, no mesmo cartão e no mesmo
 *  dia ou no seguinte (160,60 de n8n -> 5,62 de IOF). A compra mais perto dos 3,5% ganha; cada compra vale uma vez. -> [id do IOF => id da compra]. Sem efeitos. */
function central_iof_casar(array $linhas, string $mes): array {
    $dia = fn(array $l) => intdiv(strtotime(central_data_ordem((string) ($l['data'] ?? ''), $mes)) ?: 0, 86400);
    $out = []; $usado = [];
    foreach ($linhas as $l) {
        if (!str_starts_with(central_norm(central_nome($l)), 'iof')) continue;
        $melhor = null; $erro = 99.0;
        foreach ($linhas as $c) {
            $id = (string) $c['id'];
            if (isset($usado[$id]) || str_starts_with(central_norm(central_nome($c)), 'iof') || ($c['historico'] ?? '') !== ($l['historico'] ?? '')) continue;
            $d = $dia($l) - $dia($c);
            $e = abs((float) $c['valor'] * 0.035 - (float) $l['valor']);
            if ($d < 0 || $d > 1 || $e > 0.02 + (float) $l['valor'] * 0.01 || $e + $d / 100 >= $erro) continue;
            [$melhor, $erro] = [$id, $e + $d / 100];
        }
        if ($melhor === null) continue;
        $usado[$melhor] = true;
        $out[(string) $l['id']] = $melhor;
    }
    return $out;
}

/** GET na API da Meta. -> [resposta, erro]. */
function central_meta_get(string $caminho, array $q, string $token): array {
    $ch = curl_init('https://graph.facebook.com/v21.0/' . $caminho . '?' . http_build_query($q + ['access_token' => $token]));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40]);
    $r = json_decode((string) curl_exec($ch), true);
    if (!is_array($r)) return [[], 'A Meta não respondeu.'];
    return isset($r['error']) ? [[], 'A Meta recusou: ' . mb_substr((string) ($r['error']['message'] ?? ''), 0, 160)] : [$r, ''];
}

/** As contas de anúncio que a chave enxerga, com um palpite do negócio pelo nome dela. O nome da empresa dona pediria a permissão
 *  business_management, que a chave só de leitura não tem. -> [[id => ['nome', 'centro']], erro]. */
function central_meta_contas(string $token): array {
    [$r, $erro] = central_meta_get('me/adaccounts', ['fields' => 'account_id,name', 'limit' => 100], $token);
    $out = [];
    foreach ((array) ($r['data'] ?? []) as $a) {
        $n = central_norm((string) ($a['name'] ?? ''));
        $palpite = ['vet' => 'veterinaria', 'alta vista' => 'altavista', 'galeria' => 'galeria', 'campeche' => 'pousada', 'pousada' => 'pousada', 'aet' => 'tecnologia'];
        $centro = '';
        foreach ($palpite as $p => $c) if (str_contains(" $n ", $p)) { $centro = $c; break; }
        $out[(string) $a['account_id']] = ['nome' => trim((string) ($a['name'] ?? '')), 'centro' => $centro];
    }
    return [$out, $erro];
}

/** Cobranças das contas de anúncio ligadas (config meta_contas = [id => centro]) de dois meses antes ao fim do seguinte (a fatura de um mês traz compras do fim do retrasado), pela chave de
 *  leitura (config meta_token): cobrança da conta e crédito posto no saldo (conta pré-paga). Cópia de 6 h (com erro, 1 h). -> [eventos, erro]. */
function central_meta_eventos(string $mes): array {
    $cfg = central_ler('config');
    $contas = array_filter((array) ($cfg['meta_contas'] ?? []), fn($c) => isset(CENTROS[$c]));
    if (empty($cfg['meta_token']) || !$contas) return [[], ''];
    $cache = central_ler("cache/meta-$mes");
    if ($cache && time() - (int) ($cache['em'] ?? 0) < (($cache['erro'] ?? '') === '' ? 21600 : 3600)) return [$cache['ev'], (string) ($cache['erro'] ?? '')];
    $ev = []; $erros = [];
    foreach ($contas as $id => $centro) {
        $q = ['fields' => 'event_type,event_time,extra_data', 'limit' => 500, 'since' => strtotime(central_mes_soma($mes, -2) . '-01'), 'until' => strtotime(central_mes_soma($mes, 2) . '-01')];
        for ($pg = 0, $depois = ''; $pg < 10; $pg++) {
            [$r, $erro] = central_meta_get("act_$id/activities", $q + ($depois !== '' ? ['after' => $depois] : []), (string) $cfg['meta_token']);
            if ($erro !== '') { $erros[] = $erro; break; }
            foreach ((array) ($r['data'] ?? []) as $e) {
                if (!in_array($e['event_type'] ?? '', ['ad_account_billing_charge', 'funding_event_successful'], true)) continue;
                $x = (array) json_decode((string) ($e['extra_data'] ?? ''), true);
                if (($x['currency'] ?? 'BRL') !== 'BRL') continue;
                $t = new DateTime((string) $e['event_time']);
                $t->setTimezone(new DateTimeZone('America/Sao_Paulo'));
                $ev[] = ['centro' => $centro, 'conta' => (string) $id, 'dia' => $t->format('Ymd'), 'centavos' => (int) ($x['new_value'] ?? $x['amount'] ?? 0)];
            }
            if (($depois = (string) ($r['paging']['cursors']['after'] ?? '')) === '' || empty($r['paging']['next'])) break;
        }
    }
    central_gravar("cache/meta-$mes", ['em' => time(), 'ev' => $ev, 'erro' => $erros ? $erros[0] : '']);  // com erro, tenta de novo em 1 h
    return [$ev, $erros ? $erros[0] : ''];
}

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
        [$desc, $v] = central_linha_base($l);
        if ($desc === '' || $v == 0) continue;
        if ($v < 0 && preg_match('/\b(pagamento|pgto|deb autom)/', central_norm($desc))) continue;  // o pagamento da fatura anterior, se a IA deixou passar
        $data = preg_match('~\d{2}/\d{2}~', (string) ($l['data'] ?? ''), $m) ? $m[0] : '';
        if ($data === '' && !str_starts_with(central_norm($desc), 'iof')) continue;  // lançamento de verdade tem data; sem data é tabela explicativa (ex.: "Anuidade - entenda como é calculada")
        $par = trim((string) ($l['parcela'] ?? ''));
        $out[] = ['data' => $data, 'descricao' => mb_substr($desc, 0, 120), 'valor' => $v,
            'parcela' => preg_match('~^\d{1,2}\s*/\s*\d{1,2}$~', $par) ? str_replace(' ', '', $par) : '',
            'final' => preg_match('/(\d{4})\D*$/', (string) ($l['final'] ?? ''), $f) ? $f[1] : ''];
    }
    return $out;
}

/** Descrição limpa e valor de uma linha que a IA devolveu. -> [descricao, valor]. Sem efeitos. */
function central_linha_base(array $l): array {
    $v = is_int($l['valor'] ?? null) || is_float($l['valor'] ?? null) ? round((float) $l['valor'], 2) : central_valor_br((string) ($l['valor'] ?? ''));
    return [trim((string) preg_replace('/\s+/', ' ', (string) ($l['descricao'] ?? ''))), $v];
}

/** A resposta da IA sobre um extrato -> linhas (data DD/MM/AAAA, descrição, valor: saída negativa, entrada positiva). Data sem ano ganha o
 *  ano de $hoje (ou o anterior, se o mês ainda não chegou). Linha sem data, descrição ou valor sai. Sem efeitos. */
function central_extrato_linhas(array $ia, string $hoje): array {
    $out = [];
    foreach ((array) ($ia['linhas'] ?? []) as $l) {
        if (!is_array($l)) continue;
        [$desc, $v] = central_linha_base($l);
        if ($desc === '' || $v == 0 || !preg_match('~(\d{2})/(\d{2})(?:/(\d{2,4}))?~', (string) ($l['data'] ?? ''), $m)) continue;
        $ano = ($m[3] ?? '') !== '' ? (strlen($m[3]) === 2 ? "20$m[3]" : $m[3]) : (string) ((int) substr($hoje, 0, 4) - ("$m[2]" > substr($hoje, 5, 2) ? 1 : 0));
        $out[] = ['data' => "$m[1]/$m[2]/$ano", 'descricao' => mb_substr($desc, 0, 120), 'valor' => $v];
    }
    return $out;
}

/** Arquivo OFX (o extrato que o banco exporta para programas de finanças) -> o mesmo formato do extrato lido pela IA, sem IA. Sem efeitos. */
function central_ofx(string $t): array {
    $t = central_utf8($t);
    $linhas = [];
    preg_match_all('~<STMTTRN>(.*?)(?=</STMTTRN>|<STMTTRN>|</BANKTRANLIST>)~is', $t, $m);
    foreach ($m[1] as $b) {
        $campo = fn(string $k) => preg_match("~<$k>([^<\r\n]*)~i", $b, $x) ? trim(html_entity_decode($x[1])) : '';
        $v = central_valor_br($campo('TRNAMT'));
        if (!preg_match('/^(\d{4})(\d{2})(\d{2})/', $campo('DTPOSTED'), $d) || $v == 0) continue;
        $desc = trim($campo('NAME') . ' ' . $campo('MEMO'));
        $linhas[] = ['data' => "$d[3]/$d[2]/$d[1]", 'descricao' => mb_substr($desc !== '' ? $desc : $campo('TRNTYPE'), 0, 120), 'valor' => $v];
    }
    $campo = fn(string $k) => preg_match("~<$k>([^<\r\n]*)~i", $t, $x) ? trim($x[1]) : '';
    return ['tipo' => 'extrato', 'linhas' => $linhas, 'saldo_inicial' => null, 'saldo_final' => preg_match('~<LEDGERBAL>.*?<BALAMT>([^<\r\n]+)~is', $t, $x) ? central_valor_br($x[1]) : null,
        'ficha' => ['banco' => $campo('ORG') ?: $campo('BANKID'), 'titular' => '', 'final' => substr((string) preg_replace('/\D/', '', $campo('ACCTID')), -4), 'pessoa' => '', 'donos' => []]];
}

/** Texto em UTF-8 (CSV e OFX de banco costumam vir em Windows-1252). */
function central_utf8(string $s): string { return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'Windows-1252'); }

/** As linhas de um extrato viram saídas (lançamentos, como as da fatura) e entradas (para o "Quem se paga"), uma por mês da data.
 *  Id pelo conteúdo: o mesmo movimento lido de novo (extratos que se cruzam) não entra duas vezes ($vistos = ids já guardados).
 *  shortcut: o mesmo movimento lido uma vez do PDF e outra do OFX tem descrição diferente e entra duas vezes; se acontecer, comparar sem a descrição.
 *  -> [saídas, entradas, quantas já estavam]. Sem efeitos. */
function central_extrato_lancamentos(string $eid, string $conta, string $pessoa, array $linhas, array $vistos): array {
    $saidas = $entradas = [];
    $rep = 0;
    $n = [];
    foreach ($linhas as $l) {
        $k = "$pessoa|{$l['data']}|{$l['valor']}|" . central_norm($l['descricao']);
        $n[$k] = ($n[$k] ?? 0) + 1;
        $id = 'x' . substr(sha1("$k|{$n[$k]}"), 0, 12);
        if (isset($vistos[$id])) { $rep++; continue; }
        [, $m, $a] = explode('/', $l['data']);
        $base = ['id' => $id, 'mes' => "$a-$m", 'data' => $l['data'], 'historico' => "Conta $conta", 'descricao' => $l['descricao'], 'valor' => abs($l['valor']), 'fatura' => $eid, 'origem' => 'extrato'];
        if ($l['valor'] < 0) $saidas[$id] = $base + ['extra' => true, 'padrao' => '', 'parcela' => '', 'pessoa' => $pessoa];
        else $entradas[$id] = $base;
    }
    return [$saidas, $entradas, $rep];
}

/** Dinheiro que só mudou de conta (Inter da empresa ↔ conta pessoal, ou entre contas pessoais): uma saída e uma entrada do mesmo valor, em
 *  contas diferentes (uma delas de extrato enviado), a até 3 dias, com o nome de alguém da casa ou da AET numa das descrições.
 *  Os dois lados viram "não é custo" / "não é receita". -> [id => NAO_E_CUSTO]. Sem efeitos. */
function central_transferencias(array $saidas, array $entradas): array {
    $nomes = implode('|', array_merge(['fioravanso', 'aet'], ...array_values(PESSOAS)));
    $nosso = fn(array $x) => (bool) preg_match("/\b($nomes)\b/", central_norm(central_nome($x)));
    $dia = fn(array $x) => ($d = DateTime::createFromFormat('!d/m/Y', (string) ($x['data'] ?? ''))) ? $d->getTimestamp() : null;
    $out = [];
    foreach ($saidas as $s) foreach ($entradas as $e) {
        if (isset($out[$e['id']]) || $s['historico'] === $e['historico'] || (($s['origem'] ?? '') !== 'extrato' && ($e['origem'] ?? '') !== 'extrato')) continue;
        if (abs((float) $s['valor'] - (float) $e['valor']) > 0.01 || ($a = $dia($s)) === null || ($b = $dia($e)) === null || abs($a - $b) > 3 * 86400 || (!$nosso($s) && !$nosso($e))) continue;
        $out[(string) $s['id']] = $out[(string) $e['id']] = NAO_E_CUSTO;
        break;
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
    return trim(($b !== '' ? $b : 'Cartão') . ($pessoa !== '' ? ' ' . (central_casa()[$pessoa] ?? CASA[$pessoa]) : '') . ($final !== '' ? " •$final" : ''));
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
    foreach (array_values($lancs) as $i => $l) if (central_regra($regras, central_nome($l)) === '') $out[] = ['i' => $i, 'descricao' => $l['descricao'], 'valor' => $l['valor'], 'dono' => CASA[$l['pessoa'] ?? ''] ?? ''];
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
        if (($rg = central_regra($regras, $nome)) !== '') { $antes = [$rg, 'alta']; continue; }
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
 *  Assinatura (Leonardo, 08/12/2026) = o mesmo nome em dois meses seguidos, até 3 dias de distância no mês e com o valor até 3% diferente
 *  (cobrança em dólar varia centavos; o contador paga dia 13 num mês e dia 10 no outro); dia 28 em diante vale como o último dia do mês (o dia
 *  31 cai no 30 em novembro). Fica de fora o que você disse que não é assinatura ($nao = [chave => true]) e o que não é custo (transferência,
 *  retirada de lucro, estorno). Compra parcelada e IOF nunca são assinatura (a parcela repete o dia e o valor da
 *  compra). Aumento = era assinatura e, em $mes, o mesmo nome no mesmo dia cobrou mais (5% e R$ 1 ou mais). Repetida = uma assinatura cobrada
 *  duas vezes com o mesmo valor no mesmo mês da compra (a data da linha, não o mês da fatura: a fatura de 27/10 a 26/11 traz a de 27/10 e a de
 *  27/11, e isso é normal; Leonardo, 08/12/2026). Compra comum repetida (duas cervejas de R$ 34) não é erro e não avisa; Pix também não.
 *  -> ['assinaturas' => [[chave, nome, valor, anual, centro]], 'mensal', 'aumentos' => [[chave, nome, de, para]], 'repetidas' => [[chave, nome, valor, vezes]]]. Sem efeitos. */
function central_radar(array $porMes, string $mes, array $regras, array $itens, array $nao = []): array {
    $meses = [central_mes_soma($mes, -2), central_mes_soma($mes, -1), $mes];
    $por = [];
    $rep = [];
    foreach ($meses as $m) foreach ((array) ($porMes[$m] ?? []) as $s) {
        if (($s['origem'] ?? '') === 'dinheiro' || (float) $s['valor'] <= 0) continue;
        $k = central_norm(central_nome($s));
        if ($k === '') continue;
        if ($m === $mes && !str_contains(mb_strtolower((string) ($s['historico'] ?? '')), 'pix')) {
            $rk = $k . '|' . number_format((float) $s['valor'], 2, '.', '') . '|' . (preg_match('~^\d{1,2}/(\d{1,2})~', (string) ($s['data'] ?? ''), $mm) ? (int) $mm[1] : '');
            $rep[$rk] = ['chave' => $k, 'nome' => central_nome($s), 'valor' => round((float) $s['valor'], 2), 'vezes' => ($rep[$rk]['vezes'] ?? 0) + 1];
        }
        if (str_starts_with($k, 'iof') || preg_match('~^\d+/\d+$~', (string) ($s['parcela'] ?? '')) || preg_match('~\(\d{1,2}/\d{1,2}\)~', central_nome($s))) continue;  // IOF segue a compra
        // Pix e boleto não são assinatura: pessoa (ballet, diarista), contador, imposto, recarga (Leonardo, 08/12/2026); assinatura vem no cartão ou em débito automático
        if (preg_match('~\bpix\b|pagamento (efetuado|de titulo|de boleto)~', central_norm(($s['historico'] ?? '') . ' ' . central_nome($s)))) continue;
        if (!preg_match('~^(\d{1,2})/~', (string) ($s['data'] ?? ''), $dm)) continue;
        $dia = (int) $dm[1] >= 28 ? 31 : (int) $dm[1];
        $c = ($itens[(string) $s['id']] ?? '') ?: central_regra($regras, $k);
        if (isset($nao[$k]) || in_array($c, [NAO_E_CUSTO, LUCROS, ESTORNO], true)) continue;
        $por[$k]['nome'] = central_nome($s);
        $por[$k]['centro'] = $c ?: ($por[$k]['centro'] ?? '');
        $por[$k]['c'][$m][$dia][] = round((float) $s['valor'], 2);
    }
    // o par de cobranças de $a e $b com até 3 dias de distância e o valor de $b entre $lo e $hi vezes o de $a -> [valor em $a, valor em $b, dia em $b] ou null
    $par = function (array $x, string $a, string $b, float $lo, float $hi): ?array {
        foreach ($x['c'][$a] ?? [] as $da => $vas) foreach ($x['c'][$b] ?? [] as $db => $vbs)
            if (abs($da - $db) <= 3) foreach ($vas as $va) foreach ($vbs as $vb) if ($vb >= $va * $lo && $vb <= $va * $hi) return [$va, $vb, $db];
        return null;
    };
    $ass = $aum = [];
    foreach ($por as $k => $x) {
        $agora = $par($x, $meses[1], $mes, 0.97, 1.03);
        $antes = $par($x, $meses[0], $meses[1], 0.97, 1.03);
        if (!$agora && !$antes) continue;
        $valor = $agora ? $agora[1] : $antes[1];
        if ($antes && ($up = $par($x, $meses[1], $mes, 1.05, 99)) && $up[1] - $antes[1] >= 1) {
            $aum[] = ['chave' => $k, 'nome' => $x['nome'], 'de' => $antes[1], 'para' => $up[1]];
            $valor = $up[1];
        }
        // estado neste mês (tela Contas fixas): pago = veio com o mesmo valor; diferente = veio com outro; falta = ainda não veio ('dia' = quando costuma vir, 31 = fim do mês)
        $veio = $agora ?? $par($x, $meses[1], $mes, 0.0, 99.0);
        $ass[] = ['chave' => $k, 'nome' => $x['nome'], 'valor' => $valor, 'anual' => round($valor * 12, 2), 'centro' => $x['centro'] !== '' ? central_rotulo($x['centro']) : 'sem dono',
            'estado' => $agora ? 'pago' : ($veio ? 'diferente' : 'falta'), 'dia' => ($veio ?? $antes)[2], 'veio' => $veio[1] ?? null];
    }
    usort($ass, fn($a, $b) => $b['valor'] <=> $a['valor']);
    return ['assinaturas' => $ass, 'mensal' => round(array_sum(array_column($ass, 'valor')), 2), 'aumentos' => $aum,
        'repetidas' => array_values(array_filter($rep, fn($r) => $r['vezes'] > 1 && in_array($r['chave'], array_column($ass, 'chave'), true)))];
}

/** Junta às assinaturas achadas no cartão e no banco as contas fixas que a pousada manda ($p['pousada'] tipo fixo, e $p['fora']), somadas por
 *  nome; a que já apareceu pelo cartão (mesma primeira palavra e valor até 2% diferente) não repete. -> a lista, da maior para a menor. Sem efeitos. */
function central_radar_painel(array $ass, array $p, array $nao): array {
    $soma = [];
    $vezes = array_count_values(array_map(fn($i) => central_norm((string) $i['nome']), [...(array) ($p['pousada'] ?? []), ...(array) ($p['fora'] ?? [])]));
    foreach ([[(array) ($p['pousada'] ?? []), 'pousada'], [(array) ($p['fora'] ?? []), 'tecnologia']] as [$lista, $centro])
        foreach ($lista as $i) {
            if ($centro === 'pousada' && ($i['tipo'] ?? '') !== 'fixo') continue;
            $k = central_norm((string) $i['nome']);
            if ($k === '' || isset($nao[$k])) continue;
            // anual (IPTU, seguro, domínio, VPS de 12 meses) não é assinatura do mês; pago mais de uma vez no mês = cobra pelo uso (WhatsApp, API)
            if (str_contains((string) ($i['detalhe'] ?? ''), 'anual') || ($vezes[$k] ?? 0) > 1) continue;
            $soma[$k] = ['chave' => $k, 'nome' => (string) $i['nome'], 'valor' => round(($soma[$k]['valor'] ?? 0) + (float) $i['valor'], 2), 'centro' => central_rotulo($centro), 'painel' => true,
                'estado' => str_contains((string) ($i['detalhe'] ?? ''), 'previsto') ? 'falta' : 'pago'];
        }
    foreach ($soma as $k => $a) {
        $w = explode(' ', $k)[0];
        foreach ($ass as $b) if (explode(' ', $b['chave'])[0] === $w && abs($b['valor'] - $a['valor']) <= $a['valor'] * 0.02) continue 2;
        $ass[] = $a + ['anual' => round($a['valor'] * 12, 2)];
    }
    usort($ass, fn($a, $b) => $b['valor'] <=> $a['valor']);
    return $ass;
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
const NEGOCIOS = ['pousada', 'veterinaria', 'galeria', 'altavista', 'terrenos', 'aet'];
const SEM_RECEITA = ['altavista', 'terrenos', 'aet'];
/** Destinos de uma entrada do Inter. "pousada" = já está no faturamento do painel dela, não soma de novo. */
// casa = renda da família (Pix recebido na conta pessoal); aet = aporte de sócio na operação da AET (Leonardo, 09/12/2026)
const RECEITA_DESTINOS = ['galeria' => 'Galeria', 'veterinaria' => 'Veterinária', 'pousada' => 'Pousada (já no painel)', 'casa' => 'Renda da casa', 'aet' => 'Aporte de sócio (AET Solidez)', 'ignorar' => 'Não é receita'];

/** Receita de cada negócio no mês: pousada = o faturamento do painel dela; veterinária = os pagamentos do TechVet ($vet; null = não
 *  respondeu); galeria (e outra, se o dono escolher) = as entradas do Inter que ele ensinou ($r = ['regras' => [nome => destino],
 *  'itens' => [id => destino]]). Entrada sem destino fica fora (quase sempre Pix de hóspede, já no painel) e vai para a lista.
 *  -> ['receitas' => [negócio => valor|null], 'sem_dono' => [entradas], 'linhas' => [negócio => [entradas]]]. Sem efeitos. */
function central_receitas(array $p, array $r, ?float $vet): array {
    $rec = ['pousada' => isset($p['receita']) ? (float) $p['receita'] : null, 'veterinaria' => $vet, 'galeria' => 0.0];
    $sem = []; $linhas = [];
    foreach ((array) ($p['banco']['entradas'] ?? []) as $e) {
        $d = $r['itens'][(string) $e['id']] ?? central_regra($r['regras'], central_nome($e));
        if ($d === '' && ($e['origem'] ?? '') !== 'extrato' && central_entrada_auto($p, $e) === 'galeria') $d = 'galeria';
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
        $rec = $sem ? (float) ($receitas[$n] ?? 0) : ($receitas[$n] ?? null);  // negócio sem receita só tem o aporte de sócio, se houver
        $sem = $sem && !$rec;
        if ($rec === null) { $faltou = true; $lin[$n] = ['receita' => null, 'custo' => $custo, 'resultado' => null, 'sem_receita' => false]; continue; }
        $res = round($rec - $custo, 2);
        $soma = round($soma + $res, 2);
        $lin[$n] = ['receita' => $sem ? null : round($rec, 2), 'custo' => $custo, 'resultado' => $res, 'sem_receita' => $sem];
    }
    $tec = (float) $m['centros']['tecnologia']['total'];
    $casa = (float) $m['centros']['casa']['total'];
    $sobra = round($soma - $tec, 2);
    $renda = round((float) ($receitas['casa'] ?? 0), 2);  // a renda da casa paga a casa antes da sobra dos negócios
    return ['negocios' => $lin, 'soma' => $soma, 'tecnologia' => $tec, 'sobra' => $sobra, 'casa' => $casa, 'renda' => $renda, 'final' => round($sobra - $casa + $renda, 2), 'faltou' => $faltou];
}

// ---------- Início: a resposta primeiro (redesenho de 08/12/2026) ----------
const CASA_GRUPOS = ['pessoas' => 'Pessoas', 'dia' => 'Dia a dia', 'fixas' => 'Fixas'];

/** Grupo de uma divisão da Casa na tela Início: o que o dono escolheu em Categorias (categorias.json, 'grupos') ou o palpite pelo nome. Sem efeitos. */
function central_casa_grupo(string $chave, array $escolhidos = []): string {
    if (isset(CASA_GRUPOS[$escolhidos[$chave] ?? ''])) return $escolhidos[$chave];
    if (isset(PESSOAS[$chave]) || $chave === 'filhas') return 'pessoas';
    return preg_match('~moradia|contas|internet|telefon|segur|tarifa|aluguel|condom~', $chave) ? 'fixas' : 'dia';
}

/** O que a tela Início guarda de cada mês para comparar depois (resumos.json). $t = central_montar, $qp = central_quem_se_paga,
 *  $receitas = central_receitas()['receitas']. Só o que não é zero. Sem efeitos. */
function central_resumo(array $t, array $qp, array $receitas): array {
    return ['custos' => array_filter(array_map(fn($c) => (float) $c['total'], $t['centros'])),
        'receitas' => array_filter(array_map('floatval', array_intersect_key($receitas, array_flip([...NEGOCIOS, 'casa'])))), 'final' => (float) $qp['final']];
}

/** Os números do alto da tela Início. $a = central_resumo do mês; $ant = o do mês anterior (ou []); $vista = tudo | negocios | casa.
 *  -> ['entrou', 'saiu', 'resultado', 'custos' => os da vista, 'subiu' => [centro => alta em R$], as 2 maiores]. Sem efeitos. */
function central_inicio(array $a, array $ant, string $vista): array {
    $custos = array_filter($a['custos'], fn($k) => $vista === 'tudo' || ($vista === 'casa') === ($k === 'casa'), ARRAY_FILTER_USE_KEY);
    $entrou = round(array_sum(array_filter($a['receitas'], fn($k) => $vista === 'tudo' || ($vista === 'casa') === ($k === 'casa'), ARRAY_FILTER_USE_KEY)), 2);
    $saiu = round(array_sum($custos), 2);
    $subiu = [];
    if ($ant) foreach ($custos as $k => $v) if (($d = round($v - (float) ($ant['custos'][$k] ?? 0), 2)) > 0) $subiu[$k] = $d;
    arsort($subiu);
    return ['entrou' => $entrou, 'saiu' => $saiu, 'resultado' => round($entrou - $saiu, 2), 'custos' => $custos, 'subiu' => array_slice($subiu, 0, 2, true)];
}

/** Cartões que têm fatura em outro mês e nenhuma em $mes: o mês está incompleto. $faturas = faturas.json. Sem efeitos. */
function central_faltam_faturas(array $faturas, string $mes): array {
    $tem = [];
    foreach ($faturas as $f) if (($f['tipo'] ?? '') !== 'extrato') {
        $c = (string) ($f['cartao'] ?? '');
        $tem[$c] = ($tem[$c] ?? false) || in_array($mes, (array) ($f['meses'] ?? [$f['mes'] ?? '']), true);
    }
    return array_keys(array_filter($tem, fn($x) => !$x));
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

/** Entradas dos extratos enviados num mês, no formato das entradas do Inter. */
function central_entradas(string $mes): array {
    return array_values(array_filter(central_ler('entradas'), fn($l) => ($l['mes'] ?? '') === $mes));
}

/** As cobranças do cartão que o painel da pousada já conta como pagas "fora da pousada" ($pagos = [['dia' => 'AAAAMMDD', 'valor', 'nome']]):
 *  a primeira palavra do item no nome da cobrança, até 3 dias de distância e o cartão entre 2% abaixo e 12% acima (dólar com spread; o IOF vem
 *  em linha própria). Cada pagamento vale uma vez. $semNome = [id => true]: linha que casa só pelo valor igual (até 2 centavos), sem o nome
 *  (o painel chama de "Gas" o Pix a uma pessoa). -> [ids]. Sem efeitos. */
function central_fora_casar(array $linhas, array $pagos, string $mes, array $semNome = []): array {
    $dia = fn(string $ymd) => intdiv(mktime(12, 0, 0, (int) substr($ymd, 4, 2), (int) substr($ymd, 6, 2), (int) substr($ymd, 0, 4)), 86400);
    $out = []; $usado = [];
    foreach ($linhas as $l) {
        $n = central_norm(central_nome($l));
        $quando = central_data_ordem((string) ($l['data'] ?? ''), (string) ($l['mes'] ?? $mes));
        if ($quando === '00000000' || str_starts_with($n, 'iof')) continue;
        $melhor = null; $nota = 99.0;
        foreach ($pagos as $i => $r) {
            $w = explode(' ', central_norm((string) $r['nome']))[0];
            $x = (float) $r['valor'] > 0 ? (float) $l['valor'] / (float) $r['valor'] : 0;
            $d = abs($dia((string) $r['dia']) - $dia($quando));
            $nome = $w !== '' && str_contains(" $n ", " $w ") && $x >= 0.98 && $x <= 1.12;
            $igual = isset($semNome[(string) $l['id']]) && abs((float) $l['valor'] - (float) $r['valor']) <= 0.02;
            if (isset($usado[$i]) || $d > 3 || !$nome && !$igual) continue;
            if (abs($x - 1) + $d / 100 < $nota) [$nota, $melhor] = [abs($x - 1) + $d / 100, $i];
        }
        if ($melhor === null) continue;
        $usado[$melhor] = true;
        $out[] = (string) $l['id'];
    }
    return $out;
}

/** Os custos "fora da pousada" previstos pelo painel dela, sem os que o cartão já trouxe (Leonardo, 08/12/2026: a cobrança de verdade substitui
 *  a prevista). Bate quando a primeira palavra do item ("Claude", "Hostinger", "Apple") é uma palavra do nome da cobrança ("ANTHROPIC* CLAUDE
 *  SUB"). Mensal: compra do mesmo mês; anual (÷ 12): compra nos últimos 12 meses (a data da compra, não o mês da fatura). $lanc = todos os
 *  lançamentos. Sem efeitos. */
function central_fora_sem_cartao(array $fora, array $lanc, string $mes): array {
    return array_values(array_filter($fora, function ($i) use ($lanc, $mes) {
        $det = central_norm((string) ($i['detalhe'] ?? ''));
        if (!str_contains($det, 'previsto')) return true;
        $w = explode(' ', central_norm((string) $i['nome']))[0];
        $de = str_contains($det, 'anual') ? central_mes_soma($mes, -11) : $mes;
        foreach ($lanc as $l) {
            $n = central_norm(central_nome($l));
            $quando = substr(central_data_ordem((string) ($l['data'] ?? ''), (string) ($l['mes'] ?? $mes)), 0, 4) . '-' . substr(central_data_ordem((string) ($l['data'] ?? ''), (string) ($l['mes'] ?? $mes)), 4, 2);
            if ($quando >= $de && $quando <= $mes && !str_starts_with($n, 'iof') && str_contains(" $n ", " $w ")) return false;
        }
        return true;
    }));
}

/** Lançamentos das faturas, dos extratos e do dinheiro de um mês, no formato das saídas do banco. */
/** Quanto do imposto da holding é de cada negócio: a receita da Pousada (painel) e da Galeria (entradas do Inter) nos 3 meses antes de $mes,
 *  porque o Darf pago num mês é do mês ou do trimestre anterior. Sem receita nenhuma = metade cada. -> ['pousada' => fração, 'galeria' => fração]. */
function central_imposto_partes(string $mes): array {
    $r = central_ler('receitas') + ['regras' => [], 'itens' => []];
    $t = ['pousada' => 0.0, 'galeria' => 0.0];
    foreach ([1, 2, 3] as $n) {
        $m = central_mes_soma($mes, -$n);
        if (!$p = (array) (central_ler("cache/$m")['dados'] ?? [])) continue;
        $p['banco']['entradas'] = [...(array) ($p['banco']['entradas'] ?? []), ...central_entradas($m)];
        $rec = central_receitas($p, $r, null)['receitas'];
        foreach ($t as $k => $x) $t[$k] = $x + (float) ($rec[$k] ?? 0);
    }
    return central_imposto_fracoes($t);
}

/** [negócio => receita] -> [negócio => fração da soma]; soma zero = partes iguais. Sem efeitos. */
function central_imposto_fracoes(array $t): array {
    $s = array_sum($t);
    return array_map(fn($x) => $s > 0 ? $x / $s : 1 / count($t), $t);
}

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
    $t = implode("\n", array_map(fn($l) => (string) preg_replace('/\s{3,}/', ' | ', trim($l)), preg_split('/\R/', (string) @file_get_contents($saida))));  // colunas lado a lado viram " | "
    @unlink($saida);
    if (mb_strlen(trim($t)) >= 50) return [$t, ''];
    if (stripos($log, 'password') !== false) return ['', $senha === '' ? 'A fatura tem senha: escreva a senha do PDF e envie de novo.' : 'A senha do PDF não abriu a fatura.'];
    return ['', 'Não consegui ler o texto do PDF (ele pode ser uma foto). Baixe a fatura de novo no app do banco.'];
}

/** Pergunta à IA e devolve o JSON. Com `openai_key` em config.json (a chave da Tecnologia), a OpenAI (`openai_model`, padrão gpt-4.1; $rapido =
 *  gpt-4.1-mini), que também lê o PDF direto ($conteudo = [arquivo]); sem ela, o Groq, só texto (o plano grátis corta faturas grandes,
 *  07/12/2026). Espera e tenta de novo quando o limite por minuto estoura. */
function central_ia_json(string $sistema, string|array $conteudo, bool $rapido = false): array {
    $cfg = central_ler('config');
    $openai = ($cfg['openai_key'] ?? '') !== '';
    if (!$openai && ($cfg['groq_key'] ?? '') === '') throw new RuntimeException('A chave da IA não está configurada no servidor.');
    if (!$openai && is_array($conteudo)) throw new RuntimeException('Ler o PDF direto precisa da chave da OpenAI no servidor.');
    if (is_array($conteudo)) $conteudo = [['type' => 'file', 'file' => ['filename' => 'documento.pdf', 'file_data' => 'data:application/pdf;base64,' . base64_encode((string) file_get_contents($conteudo[0]))]]];
    $groq = $cfg['groq_model'] ?? 'openai/gpt-oss-120b';
    $corpo = $openai ? ['model' => $rapido ? 'gpt-4.1-mini' : ($cfg['openai_model'] ?? 'gpt-4.1')]
        : ['model' => $groq, 'max_completion_tokens' => 8000] + (str_contains($groq, 'gpt-oss') ? ['reasoning_effort' => 'low'] : []);  // senão o raciocínio gasta a resposta inteira
    for ($t = 0; $t < 3; $t++) {
        $ch = curl_init($openai ? 'https://api.openai.com/v1/chat/completions' : 'https://api.groq.com/openai/v1/chat/completions');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 300, CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . ($openai ? $cfg['openai_key'] : $cfg['groq_key'])],
            CURLOPT_POSTFIELDS => json_encode($corpo + ['temperature' => 0, 'response_format' => ['type' => 'json_object'],
                'messages' => [['role' => 'system', 'content' => $sistema], ['role' => 'user', 'content' => $conteudo]]])]);
        $r = json_decode((string) curl_exec($ch), true);
        $j = json_decode((string) ($r['choices'][0]['message']['content'] ?? ''), true);
        if (is_array($j)) return $j;
        if (curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 429) break;
        sleep(20);
    }
    throw new RuntimeException('A IA não respondeu: ' . ($r['error']['message'] ?? 'sem resposta') . '.');
}

const DOC_IA = 'Você lê um documento financeiro brasileiro (o PDF, ou o texto tirado dele, que pode ser só um pedaço): uma FATURA de cartão de crédito ou um EXTRATO de conta bancária. Devolva só JSON: '
    . '{"tipo":"fatura" ou "extrato" ou "outro","banco":"nome do banco ou emissor (ex.: Nubank, Itaú, Santander) ou vazio","titular":"nome do titular como está escrito ou vazio",'
    . '"final":"4 últimos dígitos do cartão do titular (fatura) ou da conta (extrato), ou vazio","cartoes":[{"final":"4 dígitos","nome":"nome impresso nesse cartão"}],'
    . '"vencimento":"AAAA-MM-DD ou vazio","total":número ou null,"saldo_inicial":número ou null,"saldo_final":número ou null,'
    . '"linhas":[{"data":"DD/MM/AAAA, ou DD/MM se o ano não aparece","descricao":"texto","valor":número,"parcela":"N/M ou vazio","final":"4 dígitos do cartão desta compra, se a fatura separa por cartão, ou vazio"}]}. '
    . 'FATURA: em "linhas", cada compra, parcela, assinatura, tarifa, anuidade, juros, multa e IOF lançados NESTA fatura (seções como Despesas, Compras, Parcelamentos, Lançamentos), com o valor em reais; quando há R$ e US$, use o R$. '
    . 'Compra = positivo; estorno ou crédito = negativo. "IOF DESPESA NO EXTERIOR" é uma linha (data = a da compra de antes dela); "COTAÇÃO DOLAR" não é. '
    . 'Linhas repetidas com o mesmo nome e o mesmo valor (dois IOF iguais, duas compras iguais no mesmo dia) são lançamentos diferentes: devolva todas. '
    . 'NÃO inclua: o pagamento da fatura anterior (ex.: "DEB AUTOM DE FATURA", "PAGAMENTO"), saldo anterior, "VALOR TOTAL" de seção, resumo da fatura, histórico de faturas, opções de pagamento, limites, milhas ou pontos, '
    . 'tabelas explicativas (ex.: "Anuidade - entenda como é calculada"), nem as parcelas das próximas faturas. Em "cartoes", cada cartão (titular, adicional, virtual) com nome e final. "total" = o total a pagar desta fatura. '
    . 'EXTRATO: em "linhas", cada movimento que muda o saldo da conta (Pix, TED, boleto, débito, cartão de débito, tarifa, aplicação, resgate, rendimento, salário): saída = negativo, entrada = positivo. '
    . 'NÃO inclua linhas de saldo ("SALDO DO DIA", "SALDO ANTERIOR") nem lançamentos futuros ou agendados. "saldo_inicial" e "saldo_final" = o saldo no começo e no fim do período do extrato. '
    . 'O documento pode ter colunas lado a lado; no texto, uma mesma linha pode ter dois lançamentos separados por " | ": leia cada um. Número solto antes da data (ex.: "3 27/09 MERCADO") é um ícone do banco: ignore. '
    . 'Copie a descrição como está escrita. Não invente nada; o que não aparece fica vazio, e se não há lançamentos, "linhas": [].';

const CLASSIFICA_IA = 'Você classifica gastos (de cartão de crédito ou saídas de conta bancária) de uma família que tem negócios. Para cada item, escolha UM destino: '
    . 'tecnologia = software, nuvem, domínios, hospedagem de sites, IA (OpenAI, ChatGPT, Anthropic, Claude, Groq, Perplexity, Higgsfield, Apify), Google Workspace, Apple iCloud, GitHub, Hostinger, Canva, CapCut, apps de trabalho; '
    . 'pousada = Pousada Campeche Lofts (Florianópolis): limpeza, enxoval, cama e banho, amenities, lavanderia, manutenção e material de construção da pousada, Airbnb, Booking; '
    . 'veterinaria = clínica veterinária da Dra. Fernanda: medicamentos e materiais veterinários, CRMV, cursos e congressos de veterinária; '
    . 'altavista = empreendimento Alta Vista em Marau (RS); galeria = Galeria Primo Fioravanso (salas comerciais alugadas); terrenos = terrenos de Ibiraquera e Imaruí (associação do loteamento, luz da Cooperativa de Paulo Lopes); aet = AET Solidez, a holding (planos de saúde pagos pela empresa, certificado digital, Safe2pay); '
    . 'casa:moradia (aluguel, condomínio e IPTU da casa, móveis, utilidades do lar), casa:contas (luz, água, gás, internet, celular, streaming da família como Netflix e Spotify), '
    . 'casa:mercado (supermercado, feira, padaria, açougue, hortifruti), casa:saude (farmácia, médico, dentista, exames, plano de saúde, academia), '
    . 'casa:transporte (combustível, Uber, 99, estacionamento, pedágio, oficina, seguro do carro), casa:servicos (diarista, jardineiro, consertos da casa), '
    . 'casa:lazer (restaurante, bar, delivery de comida, viagem, hotel, passagem, cinema, show, passeio), casa:filhas (escola, cursos, roupas e coisas das filhas), '
    . 'casa:leo e casa:fernanda (roupas, presentes e gastos pessoais de cada um); ignorar = pagamento de fatura de cartão, transferência para conta própria, aplicação ou resgate de investimento. '
    . 'Pix, TED ou boleto para nome de pessoa = "baixa"; saque em dinheiro = casa:leo ou casa:fernanda (o dono), "baixa". '
    . 'Estorno (valor negativo) vai para o MESMO destino da compra estornada, nunca ignorar. '
    . 'Use o "dono" do cartão para gastos pessoais. certeza "alta" só quando o estabelecimento claramente pertence ao destino; '
    . 'loja genérica ou marketplace (Mercado Livre, Amazon, Shopee, Magalu), nome de pessoa, sigla sem sentido ou qualquer dúvida = "baixa", com o melhor palpite. '
    . 'Devolva só JSON: {"itens":[{"i":número do item,"destino":"um dos destinos acima","certeza":"alta" ou "baixa"}]}.';

/** Lê uma fatura ou um extrato (PDF, OFX, CSV ou TXT). Com a OpenAI, o PDF vai inteiro (ela vê as colunas; o texto do Ghostscript as embaralha);
 *  sem ela, o texto vai ao Groq em pedaços. -> ['tipo' => fatura|extrato, 'linhas', 'ficha' => central_fatura_ficha, + fatura: vencimento,
 *  total; extrato: saldo_inicial, saldo_final] ou ['erro']. */
function central_ler_documento(string $arquivo, string $nome, string $senha = ''): array {
    $ext = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
    if ($ext === 'ofx') { $r = central_ofx((string) file_get_contents($arquivo)); return $r['linhas'] ? $r : ['erro' => 'Não achei movimentos neste OFX.']; }
    $openai = (central_ler('config')['openai_key'] ?? '') !== '';
    $pdf = '';
    if ($ext === 'pdf') {
        [$texto, $erro] = central_pdf_texto($arquivo, $senha);
        if ($erro !== '' && (!$openai || str_contains($erro, 'senha'))) return ['erro' => $erro];
        if ($openai) $pdf = $senha !== '' ? central_pdf_sem_senha($arquivo, $senha) : $arquivo;
    } else $texto = central_utf8((string) file_get_contents($arquivo));
    $paginas = $pdf !== '' ? central_pdf_paginas($pdf) : [];
    $ler = function (string $aviso = '') use ($paginas, $texto, $openai): array {
        $pedacos = [];
        // uma página por vez: com a fatura inteira de uma vez, a IA pulava dezenas de lançamentos
        foreach ($paginas as $pg) $pedacos[] = central_ia_json(DOC_IA . ' Você recebe UMA página do documento.' . $aviso, [$pg]);
        if ($paginas) return central_documento_junta($pedacos);
        else foreach (central_partes($texto, $openai ? 60000 : 9000) as $parte) $pedacos[] = central_ia_json(DOC_IA . $aviso, $parte);
        return central_documento_junta($pedacos);
    };
    try {
        $r = $ler();
        // a IA às vezes pula lançamentos: se a conta não fecha, ela lê de novo sabendo a diferença, e fica a leitura que chega mais perto
        if (($dif = central_documento_diferenca($r)) > 1) {
            $r2 = $ler(' ATENÇÃO: numa leitura anterior deste mesmo documento, ' . ($r['tipo'] === 'fatura' ? 'a soma das linhas deu R$ ' . round(array_sum(array_column($r['linhas'], 'valor')), 2) . ' e o total a pagar é R$ ' . $r['total']
                : 'o saldo inicial mais os movimentos não chegou ao saldo final (diferença de R$ ' . round($dif, 2) . ')') . ': faltaram ou sobraram lançamentos. Leia de novo TODAS as seções de lançamentos de TODAS as páginas, inclusive as do cartão adicional e as colunas da direita.');
            if (isset($r2['tipo']) && central_documento_diferenca($r2) < $dif) $r = $r2;
        }
    } catch (RuntimeException $e) {
        return ['erro' => $e->getMessage()];
    } finally {
        if ($pdf !== '' && $pdf !== $arquivo) @unlink($pdf);
        array_map('unlink', $paginas);
    }
    return $r;
}

/** As respostas da IA (uma por pedaço) -> o documento lido (ver central_ler_documento). Sem efeitos. */
function central_documento_junta(array $pedacos): array {
    $tipos = array_count_values(array_filter(array_map(fn($j) => (string) ($j['tipo'] ?? ''), $pedacos), fn($t) => in_array($t, ['fatura', 'extrato'], true)));
    arsort($tipos);
    $tipo = (string) (array_key_first($tipos) ?? '');
    if ($tipo === '') return ['erro' => 'Não parece fatura de cartão nem extrato de conta.'];
    $r = ['tipo' => $tipo, 'linhas' => [], 'ficha' => central_fatura_ficha($pedacos), 'vencimento' => '', 'total' => null, 'saldo_inicial' => null, 'saldo_final' => null];
    foreach ($pedacos as $j) {
        if ($r['vencimento'] === '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($j['vencimento'] ?? ''))) $r['vencimento'] = $j['vencimento'];
        if ($r['total'] === null && is_numeric($j['total'] ?? null) && $j['total'] > 0) $r['total'] = round((float) $j['total'], 2);
        if ($r['saldo_inicial'] === null && is_numeric($j['saldo_inicial'] ?? null)) $r['saldo_inicial'] = round((float) $j['saldo_inicial'], 2);
        if (is_numeric($j['saldo_final'] ?? null)) $r['saldo_final'] = round((float) $j['saldo_final'], 2);
        $r['linhas'] = [...$r['linhas'], ...($tipo === 'fatura' ? central_fatura_linhas($j) : central_extrato_linhas($j, date('Y-m-d')))];
    }
    return $r['linhas'] ? $r : ['erro' => 'A IA não achou nenhum lançamento neste arquivo.'];
}

/** Quanto a leitura erra a conta do próprio documento: fatura = soma das linhas × total a pagar; extrato = saldo inicial + movimentos × saldo
 *  final. 0 = fecha ou o documento não mostra o número; erro = infinito. Sem efeitos. */
function central_documento_diferenca(array $r): float {
    if (!isset($r['tipo'])) return INF;
    $soma = array_sum(array_column($r['linhas'], 'valor'));
    // crédito (estorno) que o banco já abateu no pagamento da fatura anterior não entra no total a pagar: aí são só as despesas que fecham (Santander, 09/12/2026)
    if ($r['tipo'] === 'fatura') return $r['total'] === null ? 0.0 : min(abs($soma - $r['total']), abs(central_so_despesas($r['linhas']) - $r['total']));
    return $r['saldo_inicial'] === null || $r['saldo_final'] === null ? 0.0 : abs($r['saldo_inicial'] + $soma - $r['saldo_final']);
}

/** Soma só das despesas (linhas positivas) de uma fatura, sem os créditos. Sem efeitos. */
function central_so_despesas(array $linhas): float {
    return round(array_sum(array_map(fn($l) => max(0.0, (float) $l['valor']), $linhas)), 2);
}

/** A fatura fecha com o total a pagar? Pela soma das linhas, ou só pelas despesas quando o crédito já foi abatido antes. Sem efeitos. */
function central_fatura_bate(?float $total, float $soma, float $despesas): bool {
    return $total === null || abs($soma - $total) <= 1 || abs($despesas - $total) <= 1;
}

/** O PDF em um arquivo por página (temporários: quem chama apaga). Até 30 páginas. */
function central_pdf_paginas(string $arquivo): array {
    $base = tempnam(sys_get_temp_dir(), 'pg');
    @unlink($base);
    shell_exec('gs -q -dNOPAUSE -dBATCH -dSAFER -dLastPage=30 -sDEVICE=pdfwrite -o ' . escapeshellarg("$base-%03d.pdf") . ' ' . escapeshellarg($arquivo) . ' 2>&1');
    return glob("$base-*.pdf") ?: [];
}

/** Cópia do PDF sem a senha (a OpenAI não abre PDF trancado). */
function central_pdf_sem_senha(string $arquivo, string $senha): string {
    $saida = tempnam(sys_get_temp_dir(), 'pdf');
    shell_exec('gs -q -dNOPAUSE -dBATCH -dSAFER -sDEVICE=pdfwrite -sPDFPassword=' . escapeshellarg($senha) . ' -o ' . escapeshellarg($saida) . ' ' . escapeshellarg($arquivo) . ' 2>&1');
    return $saida;
}

/** O saldo do extrato fecha? saldo inicial + movimentos = saldo final (até 5 centavos). null = o extrato não mostra os saldos. Sem efeitos. */
function central_saldo_fecha(?float $ini, ?float $fim, array $linhas): ?bool {
    return $ini === null || $fim === null ? null : abs($ini + array_sum(array_column($linhas, 'valor')) - $fim) <= 0.05;
}

/** Pede à IA o destino das linhas sem regra, até 80 por vez. Falhou = tudo em dúvida (vai para Confira). -> [i => [destino, certeza]]. */
function central_classificar_ia(array $lancs, array $regras): array {
    $out = [];
    foreach (array_chunk(central_classificar_pedido($lancs, $regras), 80) as $lote) {
        $novas = array_diff_key(central_casa(), CASA);  // divisões que o dono criou: a IA também pode usar
        $sis = CLASSIFICA_IA . ($novas ? ' Outras divisões da casa: ' . implode(', ', array_map(fn($k, $n) => "casa:$k ($n)", array_keys($novas), $novas)) . '.' : '');
        try { $j = central_ia_json($sis, json_encode(['itens' => $lote], JSON_UNESCAPED_UNICODE), true); } catch (RuntimeException) { continue; }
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
    $r = central_radar(central_radar_dados($mes), $mes, central_ler('regras'), central_ler('itens'), central_ler('radar_nao'));
    [$msgs, $estado] = central_radar_avisos($r, central_ler('radar'), $mes, fn(float $v) => 'R$ ' . number_format($v, 2, ',', '.'));
    if ($msgs && !central_telegram("Central de custos\n\n" . implode("\n\n", $msgs))) return 0;  // sem Telegram, o aviso fica para a próxima
    central_gravar('radar', $estado);
    return count($msgs);
}
