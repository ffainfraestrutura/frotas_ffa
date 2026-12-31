<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../func/log.php';
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d H:i:s');
$matriculaAutor = (string)($_SESSION['matricula'] ?? '');
if ($matriculaAutor === '') {
    header('Location: ../../index.php');
    exit;
}

require __DIR__ . "/../../conecta2.php";

$unidadef = ($_POST['unidadef'] ?? 'TODOS');

// Definimos o nome do arquivo que será exportado
$arquivo = "rel-cond-ativos.xls";

// Criamos uma tabela HTML com o formato da planilha
$html = "
<table border='1' class='table table-bordered'>
    <tr>
        <th>Matrícula</th>
        <th>Nome</th>
        <th>CPF</th>
        <th>Placa</th>
        <th>Associado em</th>
        <th>Num. CNH</th>
        <th>Categoria</th>
        <th>Venc. CNH</th>
        <th>Status CNH</th>
        <th>Centro de Custo</th>
    </tr>";

if ($unidadef === 'TODOS') {
    $sql = "SELECT * FROM bdfrota.tbcondutor WHERE ativo = 1 AND matricula <> '003535';";
} else {
    $unidadeEscaped = addslashes($unidadef);
    $sql = "SELECT * FROM bdfrota.tbcondutor WHERE ativo = 1 AND matricula <> '003535' AND placaassoc IN (SELECT placa FROM bdfrota.tbveiculo WHERE unidade = '$unidadeEscaped');";
}

$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)) {

    $idtbcondutor = $row['idtbcondutor'];
    $nome = $row['nome'];
    $matricula = $row['matricula'];
    $dataassoc = $row['dataassoc'];
    //$datadissoc = $row['datadissoc'];
    $placaassoc = $row['placaassoc'];

    $matriculaEscaped = addslashes((string)$matricula);

    // Busca validade, número e categoria da CNH de uma só vez
    $sql2 = "SELECT validade, numcnh, categoria FROM bdfrota.tbcnh WHERE matricula = '$matriculaEscaped' LIMIT 1";
    $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
    $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);

    $validadeCNH  = trim((string)($row2['validade'] ?? ''));
    $numCnh       = trim((string)($row2['numcnh'] ?? ''));
    $categoriaCnh = trim((string)($row2['categoria'] ?? ''));

    $statuscnh = 'CNH não cadastrada.';
    if ($validadeCNH !== '') {
        $dataValidade = DateTimeImmutable::createFromFormat('!Y-m-d', substr($validadeCNH, 0, 10));
        if (!$dataValidade || $dataValidade->format('Y-m-d') !== substr($validadeCNH, 0, 10)) {
            $statuscnh = 'Validade da CNH inválida.';
        } else {
            $inicio = new DateTimeImmutable('today');
            if ($inicio >= $dataValidade) {
                $statuscnh = 'Carteira vencida.';
            } elseif ($inicio >= $dataValidade->modify('-30 days')) {
                $statuscnh = 'Data de vencimento em menos de 30 dias.';
            } else {
                $statuscnh = 'Carteira dentro do período de validade.';
            }
        }
    }

    $sql4 = "SELECT ccusto, cpf FROM bdcorp.tbfuncionario WHERE matricula = '$matriculaEscaped' LIMIT 1";
    $resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));
    $row4 = app_fetch_array($resultado4, PDO::FETCH_BOTH);
    $ccusto = ($row4['ccusto'] ?? '');
    $cpf = htmlspecialchars((string)($row4['cpf'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    if ($matricula != '') {
        $html .= "
<tr>
  <td>'$matricula</td>
  <td>$nome</td>
  <td style='mso-number-format: \"\\@\";'>$cpf</td>
  <td>$placaassoc</td>
  <td>$dataassoc</td>
  <td style='mso-number-format: \"\\@\";'>$numCnh</td>
  <td>$categoriaCnh</td>
  <td>$validadeCNH</td>
  <td>$statuscnh</td>
  <td>$ccusto</td>
</tr>";
    }
}

$html .= "</table>";

enviarlog($hoje, 'extraiu relatorio', null, '', $matriculaAutor, '', '');

// Configurações header para forçar o download
header("Expires: Mon, 07 Jul 2016 05:00:00 GMT");
header("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT");
header("Cache-Control: no-cache, must-revalidate");
header("Pragma: no-cache");
header("Content-type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"{$arquivo}\"");
header("Content-Description: PHP Generated Data");
echo '<html><head><meta charset="utf-8"></head><body>', $html, '</body></html>';
exit;