<?php
date_default_timezone_set('America/Sao_Paulo');
header('Content-type: text/html; charset=ISO-8859-1');

include_once"../../func/log.php";
include("../../conecta2.php");


$hoje= date('Y-m-d H:i:s');

$idtbcondutor = $_POST['idtbcondutor'];
$datadissoc = $_POST['datad'];
$placa = $_POST['placa'];
$matr_autor = $_POST['matr_autor'];
$matricula = $_POST['matricula'];

//print $idtbcondutor."<br>".$datadissoc."<br>";
/*$sql1="SELECT placaassoc FROM bdfrota.tbcondutor WHERE idtbcondutor = '".$idtbcondutor."'; ";
$resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
$row1 = app_fetch_array($resultado1, PDO::FETCH_BOTH);
$placa = $row1[0];*/

//print "$idtbcondutor; $datadissoc; $matr_autor";

$sql="UPDATE bdfrota.tbcondutor SET datadissoc ='$datadissoc', ativo = 0 WHERE idtbcondutor='$idtbcondutor'; ";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

$sql4 = "UPDATE bdfrota.tbveiculo SET datamovimentacao='$hoje', dtdevolucao='$datadissoc', matcond='', statusvel='2' WHERE placa ='$placa' ";
$resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));

//enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa)
$acao='Desvinculou veículo';
$tipo = 'cadastro';
$logresult = enviarlognovo($hoje, $acao, $matricula, $matr_autor, $tipo, $placa);
//print "$hoje, $acao, $matricula, $matr_autor, $tipo, $placa";

echo "<script> window.alert('Condutor disvinculado com sucesso.');
				window.location=\"../listagemcondutores.php\" </script>";
?>