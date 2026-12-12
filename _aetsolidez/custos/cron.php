<?php
declare(strict_types=1);
// Rodada diária da Central de custos (cron da VPS, /etc/cron.d/central-custos, 8h): lê o banco do mês de novo e manda UMA mensagem pelo
// bot da central (central_aviso_diario): contas fixas que vencem, atrasadas e as que saíram sozinhas, novidades do radar de assinaturas e
// quantas saídas estão sem dono. Dia sem nada a dizer não manda nada. Só pela linha de comando. "php cron.php ensaio" só mostra o texto.
// "php cron.php copias" só renova as cópias do mês e do anterior (painel da pousada, Meta, OpenAI) que a porta da pousada usa.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/lib.php';
date_default_timezone_set('America/Sao_Paulo');
$ensaio = ($argv[1] ?? '') === 'ensaio';
if (($argv[1] ?? '') === 'copias') {  // /etc/cron.d/central-copias, de 20 em 20 min: renova as cópias que a porta da pousada usa (central_so_copia)
    foreach ([date('Y-m'), date('Y-m', strtotime('first day of -1 month'))] as $m) {  // o mês anterior ainda muda nos primeiros dias (recibos, faturas)
        $t = microtime(true);
        $erros = array_filter([central_buscar($m, true)[1], central_meta_eventos($m, true)[1], central_openai_partes($m, true)[1]]);
        echo date('c'), " $m ", round(microtime(true) - $t, 1), 's ', $erros ? implode(' | ', $erros) : 'ok', PHP_EOL;
    }
    exit;
}
$mes = date('Y-m');
[$p, $aviso] = central_buscar($mes, !$ensaio);
$sem = $aviso ? 0 : count(central_montar($p, central_ler('regras'), central_ler('itens'), central_extras($mes))['sem_dono']);
$texto = central_aviso_diario($ensaio ? ($argv[2] ?? date('Y-m-d')) : date('Y-m-d'), $sem, !$ensaio);
echo $ensaio ? ($texto ?: '(nada a dizer)') : date('c') . ' linhas=' . max(0, substr_count($texto, "\n") - 1) . ($aviso ? " aviso=$aviso" : ''), PHP_EOL;
