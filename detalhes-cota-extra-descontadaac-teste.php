<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
if ($perfil === null){
  echo"<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
} elseif ($perfil == '0'){
  echo"<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
}
$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$inicio = $_POST["inicio"];
$fim = $_POST["fim"];
$matsup = $_POST["matsupf"];


include"conecta.php";
include_once"./func/log.php";
header("Content-type: text/html; charset=utf-8");
?>

<!DOCTYPE html>
<html lang="pt-br">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="FFA" />
        <meta name="author" content="FFA" />
        <link rel="icon" type="image/png" href="src/images/favicon.png"/>
        <title>Portal FFA</title>
        <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
        <link href="src/css/styles.css" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
    </head>

    <body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
        <!--nav-->
        <?php include"menu.php"; ?>

        <div id="layoutSidenav_content">

        <main>
    <div class="container-fluid px-4">
        <h1 class="h1 mt-2"> Relatório Cotas Extra Indevidas Aceitas </h1>
        <form action='./detalhes-cota-extra-descontadaac.php' method='post'>
        <div class="row mb-3 pb-3 justify-content-start border-bottom align-items-center">
            <h5>Selecione o peíodo</h5>
        <!-- Depois procurar com que a pessoa escreva o endereço pelo cep -->
            <!--input data-->
            <div class="ms-0 mb-1 me-1 d-flex col-sm-2 input-group-sm" style='height: 100%;'>
                <label class="fw-bolder form-label mt-2" for="data">Inicio: </label>
                <input class="ms-1 form-control" style= "width: 200px;" type="date" name="inicio" id="inicio" required> 
            </div>
            
            <div class="ms-0 mb-1 me-1 d-flex col-sm-2 input-group-sm" style='height: 100%;'>
                <label class="fw-bolder form-label mt-2" for="data">Fim: </label>
                <input class="ms-1 form-control" style= "width: 200px;" type="date" name="fim" id="fim" required> 
            </div>

            <!--div botão confirmar-->
            <div class='ms-2 col-sm-2'>
                <button class='btn btn-success mb-1' type='submit'> Confirmar </button>
            </div>
        </div>
    </form>

        <div class="card mt-4 mb-4">
            <div class="card-header">
                <a href="./dashboard.php" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left"></i>
                    Voltar para Dashboard
                </a href="./dashboard.php">
            </div>
             <div class="card-body">
                <!--tabela para entrada de dados-->
                <table id='datatablesSimple' class='table table-bordered'>
                    <thead>
                        <tr>
                            <th>Matricula</th>
                            <th>Nome</th>
                            <th>Centro de Custo</th>
                            <th>Placa</th>
                            <th>Supervisor</th>
                            <th>Valor Pedido</th>
                            <th>Valor Descontado</th>
                            <th>Data</th>                            
                        </tr>
                    </thead>
                    <tbody>
                        <?php     

    $sql = "SELECT matricula, valdesc, idpedidotec, actec FROM bdfrota.tbcotaextraindevida WHERE actec = 1 and dataac >= '$inicio' and dataac <= '$fim'";
        
      $resultado = app_query($sql) or die (app_db_error());
      
      while ($row = app_fetch_array($resultado)){

        $mattec = $row[0];
        $valdesc = $row[1];
        $idpedidotec = $row[2];
        $actec = $row[3];
        if ($actec == '1') {
            $actec = 'Sim';
        } else {
            $actec = 'Não';
        }

$sqla = "SELECT valorinserido FROM bdfrota.tbcotaextraac where idtbpedidostec = '$idpedidotec'";
$resultadoa = app_query($sqla) or die (app_db_error());
    $rowa = app_fetch_array($resultadoa);
$valorinserido  = $rowa[0];

        $sqla = "SELECT valor, data FROM bdfrota.tbpedidostec where idtbpedidostec = '$idpedidotec'";
$resultadoa = app_query($sqla) or die (app_db_error());
        $rowa = app_fetch_array($resultadoa);
        $valorpedido  = $rowa[0];
        $dataped  = $rowa[1];

        $sql2 = "SELECT ds_placa FROM bdfrota.tbcarrosxcolaborador where id_colaborador = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $placa = $row2[0];

        $sql2 = "SELECT nome, ccusto FROM bdcorp.tbfuncionario where matricula = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nometec = $row2[0];
        $ccusto = ($row2[1]);

        $sql2 = "SELECT idtbsupervisor FROM bdcorp.tbusuario where matricula = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $idtbsup = $row2[0];

        $sql2 = "SELECT matricula FROM bdcorp.tbusuario where idtbsupervisor = '$idtbsup'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $matsup = $row2[0];

        $sql2 = "SELECT nome FROM bdcorp.tbusuario where matricula = '$matsup'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nomesup = $row2[0];


        print "<tr>
                <td>$mattec</td>
                <td>$nometec</td>
                <td>$ccusto</td>
                <td>$placa</td>
                <td>$nomesup</td>
                <td>$valorpedido</td>
                <td>$valdesc</td>
                <td>$dataped</td>
               </tr>";

        


      }

      ?>
                        
                    </tbody>
                </table>
                <form action="./control/gerarexcelcota-extra-indevida.php" method="post">
              <?php 
              print "<input type='hidden' name='diai' value='$diai'>";
              print "<input type='hidden' name='diaf' value='$diaf'>";?>
              <div class="form-group col-md-2">
                <label for="exampleInputEmail1"><b style="color: white">.</b></label>
                <input type="submit" class="form-control form-control-md btn btn-success" value="GERAR EXCEL">
              </div></form>
            </div>
        </div>
    </div>

</main>

<footer class="py-4 bg-light mt-auto" style="bottom: 0; start: 0; width: 100%;">
    <div class="container-fluid px-4">
        <div class="d-flex align-items-center justify-content-between small">
            <div class="text-muted">Copyright &copy; FFA Infraestrutura</div>
            <!--<div>
                <a href="#">Privacy Policy</a>
                                &middot;
                <a href="#">Terms &amp; Conditions</a>
            </div>!-->
        </div>
    </div>
</footer>

</div>
</body>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="src/js/scripts.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js" crossorigin="anonymous"></script>
<script src="assets/demo/chart-area-demo.js"></script>
<script src="assets/demo/chart-bar-demo.js"></script>
<script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>
<script src="src/js/datatables-simple-demo.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>

<!--script para criar data table-->
<script>
    //função iniciar data table 
    $(document).ready( function () {
        $('#datatablesSimple').DataTable();
    });
</script>
</html>