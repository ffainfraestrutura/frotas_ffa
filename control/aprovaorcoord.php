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
$id = $_POST['id'];
$decisao = $_POST['decisao'];
$valor = $_POST["valor"];
$valor = str_replace(",", ".", $valor);
$valor_ant = $_POST["valor_ant"];
$valor_ant = str_replace(",", ".", $valor_ant);

    $sql = "SELECT valor FROM bdcorp.tbcoord where matricula = '$matricula'";
    $resultado = app_query($sql) or die (app_db_error());
    $row = app_fetch_array($resultado);
    $saldocoord = $row[0];

    if ($decisao == 2) {

if ($valor > $saldocoord) {
                
                echo"<script language='javascript' type='text/javascript'>alert('Saldo Insuficiente!');window.location=\"../../coordenador.php\"</script>";

            } else {

    $sql = "UPDATE bdfrota.tbpedidossup SET flag = $decisao where idtbpedidossup = $id";
    $resultado = app_query($sql) or die (app_db_error());

            $sql = "UPDATE bdcorp.tbsupervisor SET  valor = valor + $valor, totorccomp = totorccomp + $valor where matricula = '$matriculaf'";
            $resultado = app_query($sql) or die (app_db_error());

            $sql = "UPDATE bdcorp.tbcoord SET valor = valor - $valor where matricula = '$matricula'";
            $resultado = app_query($sql) or die (app_db_error());

            $acao = 'Aceitou orçamento extra';
            $flag = '2';
            $logresult = enviarlog($hoje, $acao, $flag, $matriculaf, $matricula, $valor_ant, $valor);
               echo"<script language='javascript' type='text/javascript'>alert('Pedido Aceito!');window.location=\"../../coordenador.php\"</script>";
            }
    } else {

    $sql = "UPDATE bdfrota.tbpedidossup SET flag = $decisao where idtbpedidossup = $id";
    $resultado = app_query($sql) or die (app_db_error());

            $acao = 'Não aceitou orçamento extra';
            $flag = '2';
            $logresult = enviarlog($hoje, $acao, $flag, $matriculaf, $matricula, $valor_ant, $valor);

                echo"<script language='javascript' type='text/javascript'>alert('Pedido não Aceito!');window.location=\"../../coordenador.php\"</script>";
    }





        
?>
