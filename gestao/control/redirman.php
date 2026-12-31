<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../../config/session.php';
include("../conecta2.php");

$placa = $_GET['placa'];

//print $placa;

$sql="SELECT placa FROM bdfrota.tbmanprev WHERE placa='$placa'";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

//colocar alguma trava de manutenção por mês/data ou status, pra não gerar retrabalho, duas marcaçoes de manutenção dentro de um curto período

$sql1 = "SELECT idtbveiculo FROM bdfrota.tbveiculo WHERE placa='$placa'";
$resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
$row1 = app_fetch_array($resultado, PDO::FETCH_BOTH);
    $idtbveiculo = $row['idtbveiculo'];

print "<script>window.location=\"\" </script>";
 
?>