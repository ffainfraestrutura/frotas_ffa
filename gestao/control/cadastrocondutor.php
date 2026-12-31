<?php
date_default_timezone_set('America/Sao_Paulo');
//header('Content-type: text/html; charset=ISO-8859-1');
//include("../conecta.php");

include_once"../../func/log.php";
include("../../conecta2.php");


$hoje=date('Y-m-d H:i:s');

$id= app_utf8_to_latin1($_POST['idtbcnh']);
$escolha=$_POST['escolha'];
$matr_autor=$_POST['matr_autor'];

//print "$id, $escolha";

$sql="SELECT doc1, doc2, matricula FROM bdfrota.tbcnh WHERE idtbcnh='$id';";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
$row = app_fetch_array($resultado, PDO::FETCH_BOTH);
  $doc1 = $row['doc1'];
  $doc2 = $row['doc2'];
  $matricula = $row['matricula'];

if($escolha == 1){
  if(!empty($doc2)){  
    $sql1 = "UPDATE bdfrota.tbcnh SET doc2='' WHERE idtbcnh = '$id'";
  
  }else{
    $sql1 = "UPDATE bdfrota.tbcnh SET  doc1='' WHERE idtbcnh = '$id'";
  }

$resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));

  //enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa)
  $acao='Apagou arquivo de cnh';
  $tipo = 'cadastro';
  $logresult = enviarlognovo($hoje, $acao, $matricula, $matr_autor, $tipo, '');
  //print "$hoje, $acao, $matricula, $matr_autor, $tipo, $placa";
//print $sql1;

  echo "<script language='javascript' type='text/javascript'> alert('Cadastro de CNH editado com sucesso.');window.close();   </script>";
}else{

}

echo "<script language='javascript' type='text/javascript'>alert('Sem alteração.'); window.close();  </script>";


//echo "<script language='javascript' type='text/javascript'> alert('Cadastro de CNH editado com sucesso.');window.location=\"../listagemgeralcondutores.php\"	</script>";
?>