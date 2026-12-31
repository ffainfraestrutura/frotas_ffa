<?php
date_default_timezone_set('America/Sao_Paulo');
// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nome1 = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula1 = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];

if ($perfil === null){
  echo"<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
} /*elseif ($perfil<>'1'){
  echo"<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
}*/

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;

$data = date('Y-m-d');

include"conecta.php";
//include_once"./func/log.php";
header("Content-type: text/html; charset=utf-8");
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, , shrink-to-fit=no" />
  <meta name="description" content="FFA" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png"/>

  <title> Visualizar Relatório </title>

  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
  <link href="src/css/styles.css" rel="stylesheet" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- Vendor CSS
  <link href="src/vendor/select2/select2.min.css" rel="stylesheet" media="all">
  <link href="src/vendor/datepicker/daterangepicker.css" rel="stylesheet" media="all">-->

  <!-- Bootstrap core CSS 
  <link href="src/index_files/bootstrap.css" rel="stylesheet">-->

  <!-- Custom styles for this template -->
  <!--<script src="src/index_files/ie-emulation-modes-warning.js.download"></script>
  <script type='text/javascript' src='src/vendor/jquery/jquery-3.2.1.min.js'></script>
  <script type='text/javascript' src='src/vendor/jquery/jquery.min.js'></script>-->

  <!--link Material Symbols - simbolos do input-->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />

  <!-- jquery e masks -->
  <script src='https://code.jquery.com/jquery-3.6.0.min.js' integrity='sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=' crossorigin='anonymous'></script>

  <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

  <!--data tables - css e js-->
  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
  <link href="src/css/styles.css" rel="stylesheet" />
  <!--<script type="text/javascript" src='https://code.jquery.com/jquery-3.5.1.js'></script>-->
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css">
  <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>

</head>
<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

  <!--nav-->
  <?php include "./menu.php"; ?>

  <div id="layoutSidenav_content">

    <main style="width: 100%;" class="mb-2">

      <div class="container-fluid px-4" style="width: 80%;">
        <h1 class="h1 pt-3 pb-2 col-12 text-center"> Visualizar Relatório(s) </h1>

        <p class="text-center"> Insira a placa do veículo para visualizar seu(s) relatório(s) de vistoria.</p>

        <!-- div form-->
        <div class="m-auto" style="width: 100%;">
          <form method="post" action="./gerarrelatorio2.php" class="d-flex justify-content-around align-items-center text-center"> <!--relatoriosadm.php-->
            <!--div dados-->
            <div class="row col-6 justify-content-end">
              <label class="col-2 col-form-label" for="placa"> Placa: </label>
              <div class="col-4" style="width: 80%;">
                <input type="text" name="placa" id="placa" class="form-control" placeholder="Nº da Placa" required>
              </div>
            </div>

            <div class="ms-0 mt-3 col-6 pb-3">
              <button class="col-6 btn btn-success" type='submit'> Visualizar relatório(s) </button>
            </div>
          </form>
        </div>

        <!-- div de resultados-->
        <div class="mt-2 pt-2 border-top border-dark">
          <?php
          $placaveic = $_POST['placa'];
          if(strpos($placaveic, "-") !== false){
            $placacorreta = str_replace("-", "", $placaveic);
          } else {
            $placacorreta = str_replace(" ", "", $placaveic);
          }
          //PRINT TESTE
          //print $placacorreta; 

          $sql1 = "SELECT DISTINCT  placa FROM bdfrota.tbvistoria WHERE placa='$placacorreta'; ";

          $resultado1 = app_query($con, $sql1) or die(app_db_error($con));

          while($row1 = app_fetch_array($resultado1, PDO::FETCH_ASSOC)){
            $placa = $row1['placa'];
          }

          if($placa == null){
            print "
            <!--<p class='text-center'> Nenhuma placa informada. Por favor insira uma placa e clique em Verificar relatório(s).</p>-->
            <p class='text-center'> Não há relatório(s) para a placa informada. </p>";
          } else {
            //MOSTRAR TODOS OS RELATÓRIOS DE UMA DETERMINADA PLACA
            $sql = "SELECT COUNT(*) as numlinhas FROM bdfrota.tbvistoria WHERE placa = '$placacorreta';";

            $resultado = app_query($con, $sql) or die(app_db_error($con));

            while($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)){
              $numlinhas = $row['numlinhas'];
            }

            if($numlinhas=0){
              print "
              <p class='text-center'> Não há relatório(s) para a placa informada. </p>";
            } else {
              print "
              <p class='text-center'> Há relatório(s) de vistoria pedente(s) para a placa informada. Clique no botão abaixo e visualize a versão em PDF.</p>

             <div class='mt-3 col-12'>
                <table id='tabela1' style='width: 100%;'>
                  <thead>
                    <tr>
                      <th>Relatório</th>
                      <th>Data</th>
                      <th>Assinado</th>
                      <th> </th>
                    </tr>
                  </thead>
                  <tbody>";

              $sql1 = "SELECT DISTINCT datavistoria, placa, assinado FROM bdfrota.tbvistoria WHERE placa='$placacorreta'; ";

              $resultado1 = app_query($con, $sql1) or die(app_db_error($con));

              while($row1 = app_fetch_array($resultado1, PDO::FETCH_ASSOC)){
                $placa = $row1['placa'];
                $datavistoria = $row1['datavistoria'];
                $assinado = $row1['assinado'];

                $datavistoria1 = explode("-",$datavistoria);
                $datavistoriareal = $datavistoria1[2] . "/" .$datavistoria1[1] . "/" .$datavistoria1[0];

                if($assinado==1){
                  print "
                    <tr>
                      <td>Relatório veículo placa $placa</td>
                      <td>$datavistoriareal</td>
                      <td>Sim</td>
                      <td class='text-center'>
                        <form method='post' action='././fpdf/relatorio.php' target='_blank'>
                          <input type='hidden' name='datavistoria' value='$datavistoria'/>
                          <input type='hidden' name='placa' value='$placacorreta'/>
                          <button class='btn btn-success' type='submit'> Verificar relatório</button>
                        </form>
                      </td>
                    </tr>";
                  } else {
                print "
                    <tr>
                      <td>Relatório veículo placa $placa</td>
                      <td>$datavistoriareal</td>
                      <td>Não</td>
                      <td><form method='post' action='././fpdf/relatorio.php' target='_blank'>
                          <input type='hidden' name='datavistoria' value='$datavistoria'/>
                          <input type='hidden' name='placa' value='$placacorreta'/>
                          <button class='btn btn-success' type='submit'> Verificar relatório</button>
                          </form>
                      </td>
                    </tr>";
                }
              }
                print "
                </tbody>
              </table>               
            </div>";
            }
          }

      
          ?>

        </div>  
      </div>
    </main>

    <footer class="py-4 bg-light mt-auto">
      <div class="container-fluid px-4">
        <div class="d-flex align-items-center justify-content-between small">
            <div class="text-muted">Copyright &copy; FFA Infraestrutura</div>
            <!--<div>
                <a href="#">Privacy Policy</a>
                &middot;
                <a href="#">Terms &amp; Conditions</a>
            </div>-->
        </div>
      </div>
    </footer>
  </div>
  </div><!--div para fechar a div que fica aberta no menu.php-->

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

  <script src="src/js/scripts.js"></script>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" crossorigin="anonymous"></script>
    
  <script type='text/javascript' src='/var/www/html/presenca/src/vendor/bootstrap/js/bootstrap.min.js'></script>

  <script>window.jQuery || document.write('<script src="src/vendor/jquery/jquery.min.js"><\/script>')</script>

  <!-- Bootstrap JavaScript Libraries -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.min.js"
    integrity="sha384-cVKIPhGWiC2Al4u+LWgxfKTRIcfu0JTxR+EQDz/bgldoEyl4H0zUF0QKbrJ0EcQF" crossorigin="anonymous"></script>

  <script type="text/javascript">
    $(document).ready(function () {
      $('#tabela1').DataTable({
        "searching": false,
        info: true,
        ordering: false,
        paging: true
      });

      //mascara de placa
      $('#placa').mask('AAA0U00', {
        translation: {
            'A': {
                pattern: /[A-Za-z]/
            },
            'U': {
                pattern: /[A-Za-z0-9]/
            },
        },
        onKeyPress: function (value, e, field, options) {
            // Convert to uppercase
            e.currentTarget.value = value.toUpperCase();

            // Get only valid characters
            let val = value.replace(/[^\w]/g, '');

            // Detect plate format
            let isNumeric = !isNaN(parseFloat(val[4])) && isFinite(val[4]);
            let mask = 'AAA 0U00';
            if(val.length > 4 && isNumeric) {
                mask = 'AAA-0000';
            }
            $(field).mask(mask, options);
        }
      });
    });
  </script>

</body>
</html>