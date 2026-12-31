<?php
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d H:i:s');
require_once __DIR__ . '/../../config/session.php';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
include("../../conecta.php");
include_once "../../func/log.php";

$matriculaf = $_POST['matricula'];
$justificativa = $_POST['justificativa'];

$valor = $_POST['valor'];
$valor = str_replace(".", "", $valor);
$valor = str_replace(",", ".", $valor);
$resultado = app_query_create_quota_request($conexao, 'coordenador', [
    'matricula' => $matriculaf,
    'valor' => $valor,
    'justificativa' => $justificativa,
    'data' => $hoje,
]);


$acao = 'Pediu cota extra';
$flag = '2';
$logresult = enviarlog($hoje, $acao, $flag, $matriculaf, $matricula, '', $valor);
echo "<script language='javascript' type='text/javascript'>alert('Pedido realizado com sucesso');window.location=\"../solicitarcotaextra.php\"</script>";

?>