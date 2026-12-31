<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../func/log.php';
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d H:i:s');
$matricula = (string)($_SESSION['matricula'] ?? '');
if ($matricula === '') {
    header('Location: ../../index.php');
    exit;
}
$datainicial = is_string($_POST['datain'] ?? null) ? trim($_POST['datain']) : '';
$datafinal = is_string($_POST['datafi'] ?? null) ? trim($_POST['datafi']) : '';
$tipoFiltro = is_string($_POST['tipofim'] ?? null) ? trim($_POST['tipofim']) : '';
$inicioPeriodo = DateTimeImmutable::createFromFormat('!Y-m-d', $datainicial);
$fimPeriodo = DateTimeImmutable::createFromFormat('!Y-m-d', $datafinal);
if (!$inicioPeriodo || !$fimPeriodo || $inicioPeriodo->format('Y-m-d') !== $datainicial
    || $fimPeriodo->format('Y-m-d') !== $datafinal || $datainicial > $datafinal
    || !in_array($tipoFiltro, ['', 'MP', 'MC', 'OS', 'SS'], true)) {
    $_SESSION['manutencao_exportacao_erro'] = 'Aplique um período válido na listagem antes de exportar o Excel.';
    header('Location: ../listagemmanutencao.php');
    exit;
}
require __DIR__ . '/../../conecta2.php';

    // Definimos o nome do arquivo que será exportado
    $arquivo = "rel-todas-manutencoes.xls";


    // Criamos uma tabela HTML com o formato da planilha
    $html = "
    <table border='1' class='table table-bordered'>
        <tr>
            <th>Num. OS </th>
            <th>Protocolo </th>

            <th>Placa </th>
            <th>Data de Agendamento </th>
            <th>Data de Cadastro </th>
            <th>Tipo </th>
            <th>Entrada na oficina </th>
            <th>Status </th>
            
            <th>Oficina</th>
            <th>Centro Custo</th>
            <th>Descrição</th>
            <th>Previsão de saída</th>
            <th>Data de retirada</th>
            <th>Reembolso aprovado</th>
            <th>Valor oficina</th>
            <th>Valor mão de obra</th>
            <th>Valor material</th>
            <th>Observação</th>
            <th>Descontado do condutor</th>
            <th>Hodometro Últ. Abast.</th>
        </tr>";

$sql = "SELECT m.*, (
    SELECT p.kmhodometro FROM bdfrota.tbveiculo v
    INNER JOIN bdfrota.tbpedidostec p ON p.matricula = v.matcond
    WHERE v.placa = m.placa AND v.matcond <> ''
    ORDER BY p.idtbpedidostec DESC LIMIT 1
) AS hodometro_ult_abast
FROM bdfrota.tbmanprev m
WHERE m.tipo <> 'Desativada' AND m.placa <> 'ABC1234' AND m.placa <> ''
  AND m.data >= :inicio AND m.data < :fim";
$params = [':inicio' => $inicioPeriodo->format('Y-m-d H:i:s'), ':fim' => $fimPeriodo->modify('+1 day')->format('Y-m-d H:i:s')];
if ($tipoFiltro !== '') {
    $sql .= ' AND m.tipo = :tipo';
    $params[':tipo'] = $tipoFiltro;
}
$resultado = app_query($conexao, $sql, $params) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)){
$idtbmanprev = $row['idtbmanprev'] ?? '';
$placa = $row['placa'] ?? '';
$data = $row['data'] ?? '';
$tipo = $row['tipo'] ?? '';
$dataagendamento = $row['dataagendamento'] ?? '';
$status = $row['status'] ?? '';
$oficina = $row['oficina'] ?? '';
$ccusto = $row['ccusto'] ?? '';
$descricao = $row['descricao'] ?? '';
$prevsaida = $row['prevsaida'] ?? '';
$dataentrada = $row['dataentrada'] ?? '';
$dataretirada = $row['dataretirada'] ?? '';
$reembolsoaprov = $row['reembolsoaprov'] ?? '';
$valoroficina = $row['valoroficina'] ?? '';
$valormaoobra = $row['valormaoobra'] ?? '';
$valormaterial = $row['valormaterial'] ?? '';
$descontarcond = $row['descontarcond'] ?? '';
$protocolo = $row['protocolo'] ?? '';
$observacao = $row['observacao'] ?? '';
$hodometroUltAbast = htmlspecialchars((string)($row['hodometro_ult_abast'] ?? ''), ENT_QUOTES, 'UTF-8');

    //tratando tipo
    if($tipo=='MP'){
      $tipo='Manutenção Preventiva';
    } elseif($tipo=='OS'){
      $tipo='Ordem de Serviço';
    } elseif($tipo=='MC'){
      $tipo='Manutenção Corretiva';
    } elseif($tipo=='SS'){
      $tipo='Sinistro';
    }

    if($status == 1){
        $status =  'ABERTO';
    }elseif($status==2){
        $status =  'CONCLUIDO';
    }

    if($reembolsoaprov == 0){
        $reembolsoaprov =  'NÃO';
    }elseif($reembolsoaprov==1){
        $reembolsoaprov =  'SIM';
    }

    if($descontarcond == 0){
        $descontarcond =  'NÃO';
    }elseif($descontarcond==1){
        $descontarcond =  'SIM';
    }

$html .="
    <tr>
        <td>$idtbmanprev </td>
        <td>'$protocolo</td>

        <td>$placa</td>
        <td>$dataagendamento</td>
        <td>$data</td>
        <td>$tipo </td>
        <td>$dataentrada</td>
        <td>$status </td>

        <td>$oficina</td>
        <td>$ccusto</td>
        <td>$descricao</td>
        <td>$prevsaida</td>
        <td>$dataretirada</td>
        <td>$reembolsoaprov</td>
        <td>$valoroficina</td>
        <td>$valormaoobra</td>
        <td>$valormaterial</td>
        <td>$observacao</td>
        <td>$descontarcond</td>
        <td>$hodometroUltAbast</td>

</tr>";

}
              
$html .= "</table>";

    
    enviarlog($hoje, 'extraiu relatorio', null, '', $matricula, '', '');

    // Configurações header para forçar o download
    header ("Expires: Mon, 07 Jul 2016 05:00:00 GMT");
    header ("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT");
    header ("Cache-Control: no-cache, must-revalidate");
    header ("Pragma: no-cache");
    header ("Content-type: application/vnd.ms-excel; charset=utf-8");
    header ("Content-Disposition: attachment; filename=\"{$arquivo}\"" );
    header ("Content-Description: PHP Generated Data" );
    echo '<html><head><meta charset="utf-8"></head><body>', $html, '</body></html>';
    exit;