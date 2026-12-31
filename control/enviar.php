<?php
require_once __DIR__ . '/../config/session.php';
$usuariof = $_SESSION['usuario'];
$matriculasup = $_SESSION['matriculasup'];
include("../conecta.php");
$data = date('Y-m-d');


$sql = "SELECT matfunc FROM bdcorp.tbsupfunc where matsup = '".$matriculasup."'";
$resultado = app_query($sql) or die (app_db_error());
while($row = app_fetch_array($resultado)){
  $matriculafunc = $row[0];
  $sqla = "SELECT idtbfuncionario, nome FROM bdcorp.tbfuncionario where matricula = '".$matriculafunc."'";
  $resultadoa = app_query($sqla) or die (app_db_error());
  $rowa = app_fetch_array($resultadoa);
  $id = $rowa[0];
  $matricula = $_POST["matricula$id"];
  $situacau = $_POST["situacau$id"];

  $situacau = app_utf8_to_latin1($situacau);

  $sqlt = "SELECT * FROM bdcorp.tbpresenca where matricula = '".$matriculafunc."' AND data='".$data." 00:00:00'";
  $resultadot = app_query($sqlt) or die (app_db_error());
  if (app_num_rows($resultadot) != 0){ 
    echo"<script language='javascript' type='text/javascript'>alert('ERRO: Presenças já inseridas hoje');window.location=\"../index.php\"</script>";
  }


  $sqla = "INSERT INTO bdcorp.tbpresenca (matricula, situacau, data)
  VALUES ('".$matricula."','".$situacau."','".$data."')";
  $resultadoa = app_query($sqla) or die (app_db_error());
  echo "$sqla";

}

//echo"<script language='javascript' type='text/javascript'>alert('Presenças enviadas com sucesso');window.location=\"../index.php\"</script>";

?>