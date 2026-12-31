<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../../config/session.php';
include("../conecta.php");

$placa = $_GET['placa'];

if(strpos($placa, "-") !== false){
  $placa = str_replace("-", "", $placa);
} else {
  $placa = str_replace(" ", "", $placa);
}

//print $placa;
$sql = 'SELECT placa FROM bdfrota.tbmanprev WHERE placa = :placa';
$stmt = app_prepare_strict(app_db('FROTAS'), $sql);
$stmt->bindValue(':placa', (string) $placa, PDO::PARAM_STR);
app_stmt_execute($stmt);

//colocar alguma trava de manutenção por mês/data ou status, pra não gerar retrabalho, duas marcaçoes de manutenção dentro de um curto período

$sql1 = 'SELECT idtbveiculo FROM bdfrota.tbveiculo WHERE placa = :placa';
$stmt1 = app_prepare_strict(app_db('FROTAS'), $sql1);
$stmt1->bindValue(':placa', (string) $placa, PDO::PARAM_STR);
app_stmt_execute($stmt1);
$row1 = $stmt1->fetch(PDO::FETCH_ASSOC);
$idtbveiculo = $row1['idtbveiculo'] ?? null;
//print $idtbveiculo;

print "<script>window.location=\"../../gestao/cadastromanpreventiva.php?idtbveiculo=$idtbveiculo\" </script>";

 
?>