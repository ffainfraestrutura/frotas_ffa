<?php
require_once __DIR__ . '/../config/session.php';
$usuariof = $_SESSION['usuario'];
$matriculasup = $_SESSION['matriculasup'];
include("../conecta.php");

$matriculafunc = $_POST["matriculafunc"];

$sql = "UPDATE bdcorp.tbsupfunc SET matsup = '".$matriculasup."' where matfunc=".$matriculafunc."";
$resultado = app_query($sql) or die (app_db_error());

echo"<script language='javascript' type='text/javascript'>alert('Opereção realizada com sucesso!');window.location=\"../transferencia.php\"</script>";



?>