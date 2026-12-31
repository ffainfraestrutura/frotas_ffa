<?php
  date_default_timezone_set('America/Sao_Paulo');
  // Defina o tempo de vida da sessão para 1 hora
  $lifetime = 3600; // 1 hora em segundos

  // Configurar os parâmetros do cookie da sessão
  session_set_cookie_params($lifetime);

  // Iniciar a sessão
  require_once __DIR__ . '/../config/session.php';

  $hoje = date('Y-m-d');

  $nome = $_SESSION['nome'];
  $usuariof = $_SESSION['usuario'];
  $matricula = $_SESSION['matricula'];
  $perfil = $_SESSION['perfil'];
  $tipo= $_SESSION['tipo'];

  if ($perfil === null){
    echo"<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
  } elseif ($perfil == '0' || $perfil == '1' || $perfil == '2'|| $perfil == '3'){
    echo"<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
  } /*elseif ($perfil <> '5'){
    echo"<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
  }*/

  if ($matricula == '160030'||$matricula == '410109'||$matricula == '501285'||$matricula == '410039' || $matricula=='411425' || $matricula == '003931'){
    $npode = 'não pode';
  }

  $_SESSION['perfil'] = $perfil;
  $_SESSION['matricula'] = $matricula;
  $_SESSION['nome'] = $nome;
  $_SESSION['usuario'] = $usuariof;
  $_SESSION['tipo']=$tipo;

  include"../conecta2.php";
  //include"conecta.php";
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
    <link rel="icon" type="image/png" href="../src/images/favicon.png"/>

    <title> Portal FFA </title>

    <!--link Material Symbols - simbolos do input-->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />

    <!-- datatables - css -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/2.1.4/css/dataTables.dataTables.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/3.1.1/css/buttons.dataTables.css">

    <!-- estilos próprios -->
    <link href="../src/css/styles.css" rel="stylesheet" />

    <style>
      /*.verde{
        background-color: green;
      }

      .vermelho{
        background-color: red;
      }

      .amarelo{
        background-color: yellow;
      }

      .cinza{
        background-color: gray;
      }*/
    </style>

  </head>
  <body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

    <!--nav-->
    <?php include "./menu-teste.php"; ?>

    <div id="layoutSidenav_content">

      <main style="width: 100%;" class="mb-2">

        <div class="container-fluid px-4" style="width: 100%;">
          <h1 class="h1 pt-2 pb-2"> Farol Manutenção Preventiva </h1>

          <!-- div cadastrar nova manutenção-->
          <!--<div class="mt-1 text-rigth d-flex justify-content-end">
            <a class="btn btn-success text-rigth" href="./iniciocadastromanpreventiva.php"> Nova </a>
          </div>-->

          <!--div listagem veículos  manutenção-->
          <div style="width: 100%;" class="mt-4 m-auto">
            <table id="tabela1" class="table table-striped">
              <thead>
                <tr>                
                  <th>Placa </th>
                  <th>Condutor </th>
                  <th>Centro de Custo </th>                
                  <th>Última Manutenção </th>
                  <th>Hodômetro Atual </th>
                  <th>Últ. Man. Hodometro </th>
                  <th>Diferença </th>
                  <th>Locadora </th>
                  <th>Dev. para locadora </th>
                  <th>Status </th>
                  <th>Cadastrar manutenção</th>
                  <th>Data últ. agend. em aberto</th>
                  <th>Obs. últ. manutenção</th>
                  <th>UF</th>
                  <th>Base de gestão</th>
                  <th>Status do veículo</th>
                </tr>
              </thead>

              <tbody>
              <?php
                //query que puxa todos cadastrados na tabela veiculo
                //idtbmanprev, placa, data, tipo, hodometro
                $sql = "SELECT placa, matcond, hodometro, idlocador, dtdisponivelloc, dtdevolucaoloc, uf, basegestao, statusvel FROM bdfrota.tbveiculo WHERE placa NOT IN ('ABC112','ABC1122','ABC1245') AND placa<>'' /*AND statusvel NOT IN (5,13,18)*/ AND status='1' AND tipoposse<>'AGREGADO' AND tipoposse<>'TERCEIRO' AND tipoposse<>'PARTICULAR' /*AND dtdevolucaoloc>'$hoje'*/ ;";
                
                $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

                while($row = app_fetch_array($resultado, PDO::FETCH_BOTH)) {
                  $placa=$row['placa'];
                  $hodometro=$row['hodometro'];
                  $matcond = $row['matcond'];
                  $idlocador = $row['idlocador'];
                  $dtdevolucaoloc = $row['dtdevolucaoloc'];
                  $uf = $row['uf'];
                  //$basegestao = ($row['basegestao']);
                  $basegestao = $row['basegestao'];
                  $statusvel = $row['statusvel'];

                  $sql1="SELECT nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula='$matcond';";
                  $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
                  $row1 = app_fetch_array($resultado1, PDO::FETCH_BOTH);
                    /*$nomecond = ($row1['nome']);
                    $ccusto = ($row1['ccusto']);*/
                    $nomecond = $row1['nome'];
                    $ccusto = $row1['ccusto'];

                  /*$sql1a = "SELECT max(idtbpedidostec) as idtbpedidostec FROM bdfrota.tbpedidostec WHERE matricula='$matcond';";
                  $resultado1a = app_query($conexao, $sql1a) or die(app_db_error($conexao));
                  $row1a = app_fetch_array($resultado1a, PDO::FETCH_BOTH);
                    $idtbpedidostec = ($row1a['idtbpedidostec']);

                  $sql1b = "SELECT kmhodometro FROM bdfrota.tbpedidostec WHERE idtbpedidostec='$idtbpedidostec';";
                  $resultado1b = app_query($conexao, $sql1b) or die(app_db_error($conexao));
                  $row1b = app_fetch_array($resultado1b, PDO::FETCH_BOTH);
                    $hodometro = ($row1b['kmhodometro']);*/


                  $sql2="SELECT max(idtbmanprev) as idtbmanprev FROM bdfrota.tbmanprev WHERE placa='$placa' AND tipo='MP' ";
                  $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
                  $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
                    $idtbmanprev = $row2['idtbmanprev'];

                  $sql3 = "SELECT dataocorrencia,hodometro,observacao, status FROM bdfrota.tbmanprev WHERE idtbmanprev='$idtbmanprev' ";
                  $resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));
                  $row3 = app_fetch_array($resultado3, PDO::FETCH_BOTH);
                    $dataocorrencia = $row3['dataocorrencia'];
                    $hodometroman = $row3['hodometro'];
                    //$obsultman = ($row3['observacao']);
                    $obsultman = $row3['observacao'];
                    $statusman = $row3['status'];
                    

                  $sql4="SELECT fantasia FROM bdfrota.tbfornecedor WHERE idtbfornecedor='$idlocador' ";
                  $resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));
                  $row4 = app_fetch_array($resultado4, PDO::FETCH_BOTH);
                    //$fantasia = ($row4['fantasia']);
                    $fantasia = $row4['fantasia'];

                  $sql5 = "SELECT * FROM bdfrota.tbmanprev WHERE placa='$placa' and tipo='MP' AND status='ABERTO' ORDER BY dataagendamento DESC LIMIT 1;";
                  $resultado5 = app_query($conexao, $sql5) or die(app_db_error($conexao));
                  $row5 = app_fetch_array($resultado5, PDO::FETCH_BOTH);
                    $dataagendamento = $row5['dataagendamento'];

                  $sql6="SELECT status FROM bdfrota.tbastatusvel WHERE idtbastatusvel='$statusvel';";
                  $resultado6 = app_query($conexao, $sql6) or die(app_db_error($conexao));
                  $row6 = app_fetch_array($resultado6, PDO::FETCH_BOTH);
                    //$statusvel = ($row6['status']);
                    $statusvel = $row6['status'];

                  $dif = $hodometro - $hodometroman;

                  if($statusman <> 'ABERTO'){

                    if($dif>=11000){
                      $status="PERDEU A MANUTENÇÃO";
                      $style = "style='background-color: red;' ";
                      // class ='vermelho'
                    }elseif($dif<11000 && $dif>=9000){
                      $status="ENVIAR PARA MANUTENÇÃO PREVENTIVA";
                      $style = "style='background-color: yellow;' ";
                      //class ='amarelo'
                    }elseif($dif<9000){
                      $status="EM INTERVALO";
                      $style = "style='background-color: green;' ";
                      //class ='verde'
                    }

                  }else{
                    
                    $status="AGENDADA";
                    $style = "style='background-color: gray;' ";

                    //class ='cinza'
                  
                  }

                  if(!empty($dtdevolucaoloc)){
                    $dtdevloc1 = explode(" ", $dtdevolucaoloc);
                    $dtdevloc2 = $dtdevloc1[0];
                    $dtdevloc3 = explode("-", $dtdevloc2);
                    $dtdevlocf = $dtdevloc3[2]."/".$dtdevloc3[1]."/".$dtdevloc3[0];
                  }else{
                    $dtdevlocf = "";
                  }
                  
                  if(!empty($dataocorrencia)){
                    $dtocor1 = explode(" ", $dataocorrencia);
                    $dtocor2 = $dtocor1[0];
                    $dtocor3 = explode("-", $dtocor2);
                    $dtocorf = $dtocor3[2]."/".$dtocor3[1]."/".$dtocor3[0];
                  }else{
                    $dtocorf = "";
                  }

                  if(!empty($dataagendamento)){
                    $dtagend1 = explode(" ", $dataagendamento);
                    $dtagend2 = $dtagend1[0];
                    $dtagend3 = explode("-", $dtagend2);
                    $dtagendf = $dtagend3[2]."/".$dtagend3[1]."/".$dtagend3[0];
                  }else{
                    $dtagendf = "";
                  }
                  

                  if($perfil==4 && empty($npode)){
                    $infoplaca="
                    <form method='post' action='https://ffa.frotas.painel-telecom.com/gestao/dadosplaca.php' target='_blank'> 
                      
                      <input type='hidden' name='placa' value='$placa'/> 
                      <button type='submitt' style='border: none; background-color: transparent;' title='Histórico Placa'> <span style='font-size:12px;' class='material-symbols-outlined'>info</span></button> 
                    </form>";

                    $acao= "
                    <form method='post' action='https://ffa.frotas.painel-telecom.com/gestao/cadastromanpreventiva.php' target='_blank'>

                      <input type='hidden' name='placa' id='nome' value='$placa'>
                      <input type='hidden' name='matr_autor' id='matr_autor' value='$matricula'>

                      <button style='border: none; background-color: transparent;' type='submit' title='Cadastrar Manutenção'> <span class='material-symbols-outlined'> edit_note </span> </button>
                    </form>";

                  }else{
                    $infoplaca=" ";

                    $acao= "";

                  }                

                  print"
                  <tr $style>                  
                    <td> $placa$infoplaca </td>                  
                    <td> $nomecond </td>
                    <td> $ccusto </td>
                    <td> $dtocorf </td>
                    <td> $hodometro km</td>
                    <td> $hodometroman km</td>
                    <td> $dif km</td>
                    <td> $fantasia </td>
                    <td> $dtdevlocf </td>
                    <td> $status </td>                             

                    <td style='padding-left: 55px'>$acao</td>
                    <td>$dtagendf</td>
                    <td>$obsultman</td>

                    <td>$uf</td>
                    <td>$basegestao</td>
                    <td>$statusvel</td>
                  </tr>
                  ";
                }
              ?>
              </tbody>             
            </table>
          </div>

          <!-- div listar veículos cadastrados -->
          <!-- div listar veículos cadastrados -->
          <div class="mt-5 text-rigth d-flex justify-content-end">
            <!--<a class="btn btn-secondary text-rigth" href="./listagemveiculos.php"> Veículos Cadastrados </a>-->
            <form method="post" action='https://ffa.frotas.painel-telecom.com/gestao/control/gerarexcelfarol.php'>
              <?php print"<input type='hidden' name='matricula' value='$matricula'>";?>
              <button class='btn btn-success' type='submit'>Gerar Excel</button>
            </form>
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

    <!-- jquery - js -->
    <script type="text/javascript" src='https://code.jquery.com/jquery-3.7.1.js'></script>

    <!-- fonteawesome - js -->
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

    <!--data tables - js-->
    <script type="text/javascript" src='https://cdn.datatables.net/2.1.4/js/dataTables.js'></script>
    <script type="text/javascript" src='https://cdn.datatables.net/buttons/3.1.1/js/dataTables.buttons.js'></script>
    <script type="text/javascript" src='https://cdn.datatables.net/buttons/3.1.1/js/buttons.dataTables.js'></script>
    <script type="text/javascript" src='https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js'></script>
    <script type="text/javascript" src='https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js'></script>
    <script type="text/javascript" src='https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js'></script>
    <script type="text/javascript" src='https://cdn.datatables.net/buttons/3.1.1/js/buttons.html5.min.js'></script>
    <script type="text/javascript" src='https://cdn.datatables.net/buttons/3.1.1/js/buttons.print.min.js'></script>

    <!-- bootstrap - js -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

    <!-- scripts próprios -->
    <script src="../src/js/scripts.js"></script>

    <!-- script local -->
    <script type="text/javascript">
      var width = $(window).width();

      new DataTable('#tabela1', {
        //dom: 'Bfrtip',
        language: {
          decimal:        "",
          
          emptyTable:     "Não há dados disponíveis na tabela",
          info:           "Mostrando _START_ a _END_ de _TOTAL_ entradas",
          infoEmpty:      "Mostrando 0 a 0 de 0 entradas",
          infoFiltered:   "(filtrado de _MAX_ entradas totais)",
          infoPostFix:    "",
          thousands:      ".",
          lengthMenu:     "Mostrar _MENU_ entradas",
          loadingRecords: "Carregando...",
          processing:     "",
          search:         "Buscar:",
          zeroRecords:    "Nenhum registro correspondente encontrado",
          paginate: {
            first:      "Primeiro",
            last:       "Último",
            next:       "Próximo",
            previous:   "Anterior"
          }
        },

        layout: {
          topStart: {
            buttons: [{
              extend: 'excelHtml5',
              //title: 'Relatório Farol de manutenção',
              title: null,          

              customize: function (xlsx) {
                var sheet = xlsx.xl.worksheets['sheet1.xml'];

                // $('row c', sheet).each( function () {
                //   $('c [r^="J"]', sheet).each( function () {
                //     $(this).attr('s', '40');
                //     console.log($(this).text())
                //   });
                // });
              },

              exportOptions: {
                columns: [0,1,2,3,4,5,6,7,8,9,11,12,13,14,15]
              },
            },]
          }
        }      
      });

      
        
    </script>

  </body>
</html>