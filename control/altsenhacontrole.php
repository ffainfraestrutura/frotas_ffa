<?php
require_once __DIR__ . '/../config/session.php';
include("../conecta.php");
$usuariof = $_POST['login'];
$pass = $_POST['pass'];
    $sql = "UPDATE bdcorp.tbusuario set senha = '$pass', pacesso = 1 WHERE usuario = '$usuariof'";
    $resultado = app_query($sql) or die (app_db_error());
    echo"<script language='javascript' type='text/javascript'>alert('Senha alterada com sucesso');window.location=\"../index.php\"</script>";
?>
