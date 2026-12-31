<?php
require_once __DIR__ . '/../config/session.php';
include("../conecta.php");
$usuariof = $_POST['login'];
$pass = $_POST['pass'];
$cpf = $_POST['cpf'];

$sql = "SELECT cpf FROM bdcorp.tbfuncionario WHERE matricula = '$usuariof'";
    $resultado = app_query($sql) or die (app_db_error());
$row = app_fetch_array($resultado);
     
    if ($cpf == $row[0]) {
    	$sql = "UPDATE bdcorp.tbusuario set senha = '$pass' WHERE usuario = '$usuariof'";
    $resultado = app_query($sql) or die (app_db_error());
    echo"<script language='javascript' type='text/javascript'>alert('Senha alterada com sucesso');window.location=\"../index.php\"</script>";
    } else {
    	 echo"<script language='javascript' type='text/javascript'>alert('CPF e Matricula divergentes');window.location=\"../recsenha.php\"</script>";
    }

?>
