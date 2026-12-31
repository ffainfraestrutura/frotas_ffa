<?php
include("../conecta.php");
$senha     =  addslashes($_POST['pass']);
require_once __DIR__ . '/../config/session.php';
$matricula = $_SESSION['matricula'];
$_SESSION['matricula'] = $matricula;


if ($matricula == '' or $senha == '') {
    echo "<script>alert('Erro na criação');</script>";
  echo "<script>window.location=\"../\"</script>";
} else {

  $sql = "SELECT matriculasup FROM bdfrota.tbtecnico where matricula = '$matricula'";
  $resultado = app_query($sql) or die (app_db_error());
  $row = app_fetch_array($resultado);
  $matriculasup = $row[0];

  $sql = "SELECT idtbsupervisor FROM bdcorp.tbsupervisor where matricula = '$matriculasup'";
  $resultado = app_query($sql) or die (app_db_error());
  $row = app_fetch_array($resultado);
  $idtbsupervisor = $row[0];

  $sql = "SELECT nome, codempresa, codfilial FROM bdcorp.tbfuncionario where matricula = '$matricula'";
  $resultado = app_query($sql) or die (app_db_error());
  $row = app_fetch_array($resultado);
  $nome = $row[0];
  $codempresa = $row[1];
  $codfilial = $row[2];

  if ($codempresa == '2') {
    $filial = '2';
  } elseif ($codfilial == '11' or $codfilial == '10') {
    $filial = '3';
  } else {
    $filial = '1';
  }

  $perfil = 0;


  $sql = "SELECT * FROM bdcorp.tbsupervisor where matricula = '$matricula'";
  $resultado = app_query($sql) or die (app_db_error());
  if (app_num_rows($resultado)>0)
      {
        $perfil = "1";
      }


  $sql = "SELECT * FROM bdcorp.tbcoord where matricula = '$matricula'";
  $resultado = app_query($sql) or die (app_db_error());
  if (app_num_rows($resultado)>0)
      {
        $perfil = "2";
      }

  $sql = "INSERT INTO bdcorp.tbusuario (matricula, usuario, senha, idtbsupervisor, nome, perfil, pacesso, filial) VALUES ('".$matricula."','".$matricula."','".$senha."','".$idtbsupervisor."','".$nome."','".$perfil."', '1', '".$filial."')";
  $resultado = app_query($sql) or die (app_db_error());

    echo "<script>alert('Usuário criado com sucesso');</script>";
  echo "<script>window.location=\"../\"</script>";
}


?>
