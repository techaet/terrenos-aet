<?php
declare(strict_types=1);
// Rodada diária da Central de custos (cron da VPS, /etc/cron.d/central-custos): lê o banco do mês de novo e manda pelo Telegram o que o
// radar de assinaturas achou de novo; às segundas, lembra quantas saídas estão sem dono. Só pela linha de comando.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/lib.php';
date_default_timezone_set('America/Sao_Paulo');
$mes = date('Y-m');
[$p, $aviso] = central_buscar($mes, true);
$n = central_radar_avisar($mes);
if (date('N') === '1' && !$aviso) {
    $sem = central_montar($p, central_ler('regras'), central_ler('itens'), central_extras($mes))['sem_dono'];
    if ($sem) central_telegram('Central de custos: ' . count($sem) . ' saída(s) de ' . date('m/Y') . " sem dono.\nhttps://aetsolidez.com.br/custos/");
}
echo date('c'), " radar=$n", $aviso ? " aviso=$aviso" : '', PHP_EOL;
