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
 *  dela, não soma de novo (o painel da pousada é quem conta). "Fora da pousada" do painel dela entra em Tecnologia.
 *  -> ['centros' => [c => ['total', 'linhas' => [[nome, valor, detalhe]]]], 'casa' => [parte => total], 'sem_dono' => [saídas],
 *      'na_pousada' => [qtd, valor], 'ignorado' => [qtd, valor], 'total']. Sem efeitos. */
function central_montar(array $p, array $regras, array $itens): array {
    $c = array_map(fn() => ['total' => 0.0, 'linhas' => []], CENTROS);
    $soma = function (string $centro, string $nome, float $valor, string $detalhe) use (&$c) {
        $c[$centro]['linhas'][] = ['nome' => $nome, 'valor' => round($valor, 2), 'detalhe' => $detalhe];
        $c[$centro]['total'] = round($c[$centro]['total'] + $valor, 2);
    };
    foreach ((array) ($p['pousada'] ?? []) as $i) $soma('pousada', (string) $i['nome'], (float) $i['valor'], (string) ($i['detalhe'] ?? ''));
    foreach ((array) ($p['fora'] ?? []) as $i) $soma('tecnologia', (string) $i['nome'], (float) $i['valor'], trim('painel da pousada · ' . ($i['detalhe'] ?? ''), ' ·'));
    $casa = array_fill_keys(array_keys(CASA), 0.0);
    $sem = [];
    $naPousada = $ign = [0, 0.0];
    $contados = array_flip(array_map('strval', (array) ($p['contados'] ?? [])));
    foreach ((array) ($p['banco']['saidas'] ?? []) as $s) {
        $v = (float) $s['valor'];
        $d = isset($contados[(string) $s['id']]) ? 'pousada' : ($itens[(string) $s['id']] ?? $regras[central_norm(central_nome($s))] ?? '');
        if ($d === '' || !central_destino_ok($d)) { $sem[] = $s; continue; }
        if ($d === 'pousada') { $naPousada = [$naPousada[0] + 1, round($naPousada[1] + $v, 2)]; continue; }
        if ($d === NAO_E_CUSTO) { $ign = [$ign[0] + 1, round($ign[1] + $v, 2)]; continue; }
        $parte = str_starts_with($d, 'casa:') ? substr($d, 5) : '';
        if ($parte !== '') $casa[$parte] = round($casa[$parte] + $v, 2);
        $soma($parte !== '' ? 'casa' : $d, central_nome($s), $v, trim(($s['data'] ?? '') . ($parte !== '' ? ' · ' . CASA[$parte] : ''), ' ·'));
    }
    foreach ($c as &$x) usort($x['linhas'], fn($a, $b) => $b['valor'] <=> $a['valor']);
    return ['centros' => $c, 'casa' => array_filter($casa), 'sem_dono' => $sem, 'na_pousada' => $naPousada, 'ignorado' => $ign,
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

// ---------- Arquivos (_dados/, gravável no servidor) ----------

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
