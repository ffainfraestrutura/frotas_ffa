<?php
date_default_timezone_set('America/Sao_Paulo');
header('Content-type: text/html; charset=ISO-8859-1');

//include_once"../../func/log.php";
include_once"../../func/log.php";
include("../../conecta2.php");

$hoje= date('Y-m-d H:i:s');

$nome= $_POST['nome'];
$matricula = $_POST['matricula'];
$matr_autor = $_POST['frotas'];
$placa = $_POST['placa'];
$cartao = $_POST['cartao'];
$dataassoc = $_POST['dataassoc'];

if(strpos($placa, "-") !== false){
  $placa = str_replace("-", "", $placa);
} else {
  $placa = str_replace(" ", "", $placa);
}

$sql="SELECT placa FROM bdfrota.tbveiculo WHERE placa='$placa' ";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
$linha = app_num_rows($resultado);

if($linha>0){

  /*$sql1="SELECT MAX(idtbcondutor) AS idtbcondutor FROM bdfrota.tbcondutor WHERE placaassoc='$placa' ";
  $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
  $row1 = app_fetch_array($resultado1, PDO::FETCH_BOTH);
    $idtbcondutor = $row1['idtbcondutor'];*/


  /*$sql2="SELECT datadissoc FROM bdfrota.tbcondutor WHERE idtbcondutor='$idtbcondutor' ";
  $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
  $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
    $datad = $row2['datadissoc'];

    $datad1= explode(" ", $datad);
    $datad2=$datad1[0];*/

  //print $nome."<br>".$matricula."<br>".$placa."<br>".$cartao."<br>".$dataassoc."<br>".$datad2;
  //idtbcondutor, nome, matricula, ativo, placaassoc, cartaoassoc, dataassoc, datadissoc

  /*$sql2="SELECT ativo FROM bdfrota.tbcondutor WHERE idtbcondutor='$idtbcondutor' ";
  $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
  $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
    $ativo = $row2['ativo'];*/

  $sql1="SELECT * FROM bdfrota.tbcondutor WHERE placaassoc='$placa' AND ativo='1' ";
  $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
  $row1 = app_fetch_array($resultado1, PDO::FETCH_BOTH);
  $linha1 = app_num_rows($resultado1);

  //if($datad2 != '0000-00-00'){
  //if($ativo != '1'){
  if($linha1<=0){

    $sql="INSERT INTO bdfrota.tbcondutor (nome, matricula, ativo, placaassoc, cartaoassoc, dataassoc) VALUES ('$nome', '$matricula', '1', '$placa', '$cartao', '$dataassoc'); ";

    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

    $sql4 = "UPDATE bdfrota.tbveiculo SET matcond= '$matricula',  datamovimentacao='$hoje', statusvel='1', status='1' WHERE placa ='$placa' ";
    $resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));

    //enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa)
    $acao='Associou veiculo';
    $tipo = 'cadastro';
    $logresult = enviarlognovo($hoje, $acao, $matricula, $matr_autor, $tipo, $placa);

    //print "$hoje, $acao, $matricula, $matr_autor, $tipo, $placa";


    echo "<script> window.alert('Condutor vinculado com sucesso.');
    				window.location=\"../listagemcondutores.php\" </script>";
  } else {
     echo "<script> window.alert('Placa já vinculada a outro condutor.');
            window.location=\"../listagemcondutores.php\" </script>";
  }

}else {
  echo "<script> window.alert('Placa não cadastrada no sistema.');
          window.location=\"../listagemcondutores.php\" </script>";
}


//app_db_close($conexao);
?>