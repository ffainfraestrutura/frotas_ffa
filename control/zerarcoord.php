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
include_once"../func/log.php";

$matriculaf = $_POST['matriculasup'];
$tipocota = $_POST["tipocota"];

    

    $sql = "SELECT valor FROM bdcorp.tbsupervisor where matricula = '$matriculaf'";
    $resultado = app_query($sql) or die (app_db_error());
    $row = app_fetch_array($resultado);
    $saldosup = $row[0];

    if ($saldosup <= 0) {
        echo"<script language='javascript' type='text/javascript'>alert('Saldo já zerado');window.location=\"../remanejamentocoord.php\"</script>";
    }



            $sql = "UPDATE bdcorp.tbsupervisor SET valor = 0, totorccomp = totorccomp - $saldosup where matricula = '$matriculaf'";
            $resultado = app_query($sql) or die (app_db_error());


$sql = "UPDATE bdcorp.tbcoord SET valor = valor + $saldosup where matricula = '$matricula'";

            $resultado = app_query($sql) or die (app_db_error());

            $acao = 'Saldo Zerado';
            $flag = '2';
            $logresult = enviarlog($hoje, $acao, $flag, $matriculaf, $matricula, $saldotec, '0');

                echo"<script language='javascript' type='text/javascript'>alert('Orçamento zerado com sucesso!');window.location=\"../remanejamentocoord.php\"</script>";


        
?>
