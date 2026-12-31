<?php
//include("../conecta.php");

$senha     =  addslashes($_POST['pass']);

require_once __DIR__ . '/../../config/session.php';
$servidor="10.27.0.100";
$usuario="blvp";
$senhacon="qrdrps";
//$db="bdfrota";,'$db';

$conexao=mysqlI_connect($servidor,$usuario,$senhacon) or die(app_db_error());

$matricula = $_SESSION['matricula'];
$_SESSION['matricula'] = $matricula;

if ($matricula == '' or $senha == '') {
  echo "<script>alert('Erro na criação');</script>";
  echo "<script>window.location=\"../\"</script>";
} else {

  $sql = "SELECT matriculasup FROM bdfrota.tbtecnico where matricula = '$matricula'";
  $resultado = app_query($conexao, $sql) or die (app_db_error());
  $row = app_fetch_array($resultado, PDO::FETCH_ASSOC);
  $matriculasup = $row['matriculasup'];

  $sql = "SELECT idtbsupervisor FROM bdcorp.tbsupervisor where matricula = '$matriculasup'";
  $resultado = app_query($conexao, $sql) or die (app_db_error());
  $row = app_fetch_array($resultado, PDO::FETCH_ASSOC);
  $idtbsupervisor = $row['idtbsupervisor'];

  $sql = "SELECT nome FROM bdcorp.tbfuncionario where matricula = '$matricula'";
  $resultado = app_query($conexao, $sql) or die (app_db_error());
  $row = app_fetch_array($resultado, PDO::FETCH_ASSOC);
  $nome = $row['nome'];

  $perfil = 0;


  $sql = "SELECT * FROM bdcorp.tbsupervisor where matricula = '$matricula'";
  $resultado = app_query($conexao, $sql) or die (app_db_error());
  if (app_num_rows($resultado)>0)
      {
        $perfil = "1";
      }


  $sql = "SELECT * FROM bdcorp.tbcoord where matricula = '$matricula'";
  $resultado = app_query($conexao, $sql) or die (app_db_error());
  if (app_num_rows($resultado)>0)
      {
        $perfil = "2";
      }

  $sql = "INSERT INTO bdcorp.tbusuario (matricula, usuario, senha, idtbsupervisor, nome, perfil) VALUES ('".$matricula."','".$matricula."','".$senha."','".$idtbsupervisor."','".$nome."','".$perfil."')";
  $resultado = app_query($conexao, $sql) or die (app_db_error());

    echo "<script>alert('Usuário criado com sucesso');</script>";
  echo "<script>window.location=\"../\"</script>";
}


?>
