<?php
declare(strict_types=1);
// O mês da central montado: tudo o que as telas e o assistente (assistente.php) leem. Entra por require: no index.php corre no escopo da
// página; no assistente, dentro de uma função. Precisa de $mes, $regras, $itens, $brl e $api. Nada aqui é função: são só as contas do mês.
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
// A Meta é quem diz de quem é a conta, então vale mais que uma escolha (Leonardo, 08/12/2026)
[$metaEv, $metaErro] = central_meta_eventos($mes);
$metaCasadas = central_meta_casar([...$extras, ...(array) ($p['banco']['saidas'] ?? [])], $metaEv, $mes);
foreach ($metaCasadas as $id => $centro) { if ($centro === 'pousada') $p['contados'][] = $id; else $transf[$id] ??= $centro; }
// o resto da Meta pode ser o WhatsApp da pousada, em dólar: o recibo dele (aba Custos variáveis dela, deste mês e do anterior) diz que a cobrança é dela
$semConta = array_filter($extras, fn($l) => !isset($metaCasadas[(string) $l['id']]) && central_meta_anuncio(central_nome($l)));
if ($semConta) {
    $recibos = [];
    foreach ((array) ($p['recibos'] ?? []) as $r)
        if (str_contains(central_norm(($r['nome'] ?? '') . ' ' . ($r['fixo'] ?? '')), 'whatsapp')) $recibos[] = ['dia' => (string) $r['dia'], 'valor' => (float) $r['valor']];
    foreach (central_whats_casar($semConta, $recibos, $mes) as $id) $p['contados'][] = $id;
}
// recarga da OpenAI: dividida pelo uso de cada negócio no mês, que a OpenAI informa por projeto (Leonardo, 09/12/2026). Só quando o mês tem
// pelo menos uma marca: mês em que tudo saiu por chave sem marca (até novembro/2026) fica como estava. Vale mais que a escolha, como a Meta.
[$p['openai_partes'], $oaErro] = central_openai_partes($mes);
if (array_diff_key($p['openai_partes'], ['tecnologia' => 1]))
    foreach ([...$extras, ...(array) ($p['banco']['saidas'] ?? [])] as $l) if (central_openai_linha(central_nome($l))) $transf[(string) $l['id']] = OPENAI;
// recarga do Higgsfield: dividida pelo uso de cada negócio no mês, que o Mac manda todo dia (registro de cada geração, com a marca)
if ($p['higgs_partes'] = central_higgs_partes($mes))
    foreach ([...$extras, ...(array) ($p['banco']['saidas'] ?? [])] as $l) if (central_higgs_linha(central_nome($l))) $transf[(string) $l['id']] = HIGGS;
// o IOF vai para o mesmo negócio da compra que o gerou, e a linha diz de qual compra ele é
$contadosId = array_flip(array_map('strval', (array) ($p['contados'] ?? [])));
$porId = array_column($extras, null, 'id');
foreach (central_iof_casar($extras, $mes) as $iof => $compra) {
    $c = $porId[$compra];
    $dest = isset($contadosId[$compra]) ? 'pousada' : ($transf[$compra] ?? (isset($itens[$compra]) ? (isset($c['confira']) ? '' : $itens[$compra]) : ($pagFatura[$compra] ?? central_regra($regras, central_nome($c)))));
    if ($dest !== '') $transf[$iof] = $dest;  // compra em dúvida: o IOF espera por ela
    foreach ($extras as $k => $l) if ((string) $l['id'] === $iof) $extras[$k]['iof_de'] = 'IOF de ' . central_nome($c) . ' (' . substr((string) $c['data'], 0, 5) . ', ' . $brl((float) $c['valor']) . ')';
}
// imposto: o Darf pago de verdade, dividido pela receita (Leonardo, 08/12/2026)
$p['imposto_partes'] = central_imposto_partes($mes);
$t = central_montar($p, $regras, $transf + $itens + $pagFatura, $extras);
$falta = central_faltam_faturas($faturas, $mes, central_ler('lancamentos'));
if ($api) {  // o custo da Pousada, linha a linha, para a aba Custos e o Resultado do painel dela: lá nada se soma, só se mostra
    $ln = array_map(fn($l) => $l + ['imposto' => str_contains((string) $l['detalhe'], central_rotulo(IMPOSTO))], $t['centros']['pousada']['linhas']);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['ok' => true, 'mes' => $mes, 'aviso' => $aviso, 'total' => $t['centros']['pousada']['total'],
        'imposto' => round(array_sum(array_column(array_filter($ln, fn($l) => $l['imposto']), 'valor')), 2),  // a parte dela do Darf pago, já dentro do total
        'falta' => $mes === date('Y-m') ? [] : central_falta_cartoes($falta), 'linhas' => $ln], JSON_UNESCAPED_UNICODE));
}
[$vet, $vetErro] = central_receita_vet($mes);
$rc = central_receitas($p, ['itens' => $rcDados['itens'] + $transf] + $rcDados, $vet);
$qp = central_quem_se_paga($t, $rc['receitas']);
$radarNao = central_ler('radar_nao');
$radarDados = central_radar_dados($mes);
$radar = central_radar($radarDados, $mes, $regras, $itens, $radarNao);
// o resumo do mês fica guardado para a tela Início comparar com os outros meses
// shortcut: só os meses já abertos têm resumo; se a comparação precisar de mês nunca aberto, calcular no cron.php
$resumos = central_ler('resumos');
$resumoMes = central_resumo($t, $qp, $rc['receitas']) + ['falta' => $falta];
if (($resumos[$mes] ?? null) != $resumoMes) { $resumos[$mes] = $resumoMes; central_gravar('resumos', $resumos); }
$livro = central_livro($p, $mes, $regras, $itens, $transf, $pagFatura, $extras, ['itens' => $rcDados['itens'] + $transf, 'regras' => $rcDados['regras']]);
