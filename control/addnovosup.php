<?php
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d H:i:s');
require_once __DIR__ . '/../config/session.php';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
include("../conecta.php");
// Verifica se o formulário foi enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Verifica se os campos estão definidos
    if (isset($_POST['matsup'], $_POST['matriculacoord'])) {
        // Obtém os valores dos campos
        $matsup = $_POST['matsup'];
        $matriculacoord = $_POST['matriculacoord'];

        $sql = "SELECT * FROM bdcorp.tbusuario WHERE matricula = '$matsup '";
    	$resultado = app_query($sql) or die (app_db_error());
      	if (app_num_rows($resultado)<>'0'){ 
      		$sql = "UPDATE bdcorp.tbusuario SET perfil = '1' WHERE matricula = '$matsup '";
    		$resultado = app_query($sql) or die (app_db_error());
      	} else {
      		echo"<script language='javascript' type='text/javascript'>alert('Matricula sem cadastro no sistema');window.location=\"../painel-suporte/addnovosup.php\"</script>";
      	}

      	$sql = "SELECT idtbcoordenador FROM bdcorp.tbcoord where matricula = '$matriculacoord'";
		//echo "$sql";
		$resultado = app_query($sql) or die (app_db_error());
		$row = app_fetch_array($resultado);
		$idtbcoord = $row[0];

      	$sql = "SELECT * FROM bdcorp.tbsupervisor WHERE matricula = '$matsup '";
    	$resultado = app_query($sql) or die (app_db_error());
      	if (app_num_rows($resultado)<>'0'){ 
      		$sql = "UPDATE bdcorp.tbsupervisor SET idtbcoordenador = '$idtbcoord' WHERE matricula = '$matsup'";
    		$resultado = app_query($sql) or die (app_db_error());
    		echo"<script language='javascript' type='text/javascript'>alert('Supervisor alterado com sucesso');window.location=\"../painel-suporte/addnovosup.php\"</script>";
      	} else {
      		$sql = "INSERT INTO bdcorp.tbsupervisor (matricula, valor, idtbcoordenador, saldo, totorccomp, totcotaextra) VALUES ('$matsup', '0', '$idtbcoord', '0', '0', '0')";
    		$resultado = app_query($sql) or die (app_db_error());
      		echo"<script language='javascript' type='text/javascript'>alert('Supervisor Adicionado com sucesso');window.location=\"../painel-suporte/addnovosup.php\"</script>";
      	}

        // Redireciona para outra página após o processamento (se necessário)
        // header("Location: outra_pagina.php");
        // exit;
    } else {
        // Campos não definidos
        echo"<script language='javascript' type='text/javascript'>alert('Erro no envio dos dados');window.location=\"../painel-suporte/addnovosup.php\"</script>";
    }
} else {
    // Formulário não enviado por POST
    
        echo"<script language='javascript' type='text/javascript'>alert('Erro no envio dos dados');window.location=\"../painel-suporte/addnovosup.php\"</script>";
}
?>
