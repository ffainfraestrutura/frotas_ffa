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
include_once"../../func/log.php";

$matriculaf = $_POST['matricula'];
$justificativa = $_POST['justificativa'];

$valor = $_POST['valor'];
$valor = str_replace(".", "", $valor);
$valor = str_replace(",", ".", $valor);
    $sql = "INSERT INTO bdfrota.tbpedidosgerente (matricula, valor, justificativa, data) values ('$matriculaf', '$valor', '$justificativa', '$hoje')";
    $resultado = app_query($sql) or die (app_db_error());

    $acao = 'Pediu orçamento extra';
    $flag = '2';
    $logresult = enviarlog($hoje, $acao, $flag, $matriculaf, $matricula, '', $valor);
    echo"<script language='javascript' type='text/javascript'>alert('Pedido realizado com sucesso');window.location=\"../pedirorcamento.php\"</script>";
        
?>
