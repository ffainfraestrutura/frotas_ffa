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

  $diaf = $_POST["diaf"];
  $diai = $_POST["diai"];
  $matsup = $_POST["matsupf"];
  $tiporelat = $_POST["tiporelat"];
  $mattec = $_POST["mattecf"];
  $ccustof = $_POST["ccusto"];

  $data = date('Y-m-d');

  if (app_strftime('%A') == "domingo" ){
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d');
  } elseif (app_strftime('%A') == "segunda") {
    $segunda = date('Y-m-d');
    $domingo = date('Y-m-d', strtotime('next sunday'));
  } else {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d', strtotime('next sunday'));
  }

  $data_ontem = date('Y-m-d', strtotime('-1 day'));

  include"conecta.php";
  $pdo = app_db('FROTAS');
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
    
    <link href="src/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

    <!--datatable-->
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://cdn.datatables.net/2.0.3/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.1/js/dataTables.buttons.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.dataTables.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.print.min.js"></script>

    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.3/css/dataTables.dataTables.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.1/css/buttons.dataTables.css">
  </head>

  <body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
    <!--nav-->
    <?php include"menu.php"; ?>

    <div id="layoutSidenav_content">

      <main>
        <div class="container-fluid px-4">
          <h1 class="h1 mt-2"> Relatório Saldo Diário </h1>
          <?php
            $sql = "SELECT consumo_litro, valorcomb FROM bdfrota.tbconsumocombustivel where tipoveiculo = 'LEVE'";
            $pdoStmt = app_query_strict($pdo, $sql);
                            $resultado = $pdoStmt;
            $row = $resultado->fetch(PDO::FETCH_BOTH);
            $kml = $row[0];
            $comb = $row[1];
          ?>
          <h4><b>Valor Combustível: <?php echo "$comb"; ?>  KM/L:  <?php echo "$kml"; ?> </b></h4>

          <form action="./relsaldodiario.php" method="post">
            <div class='d-flex'>
              <div id="collapseExample4">
                <h5><b>Coordenador:</b></h5>
                <div class="input-group">
                  <select class="form-select mb-3" name="coordenador" id="selectcoordenador">
                    <option value=" "> Selecione o coordenador </option>
                    <?php
                      $i=0;

                      $sql = "SELECT DISTINCT (a.idtbcoordenador), b.nome FROM bdcorp.tbcoord a, bdcorp.tbfuncionario b where a.matricula = b.matricula order by b.nome;";
                      $pdoStmt = app_query_strict($pdo, $sql);
                            $resultado = $pdoStmt;
                      while($row = $resultado->fetch(PDO::FETCH_BOTH)){
                        $idcoord = $row[0];
                        $nomecoord = $row[1];

                        $addmatriz = array($idcoord => $i );
                        foreach($addmatriz as $key => $value)
                        {
                            $idselect[$key] = $value;
                        }
                        $i++;
                        print"<option id='$idselect[$idcoord]' value='$idcoord'>$nomecoord</option>";
                      }

                    ?>
                  </select>
                </div>
              </div>

              <!-- tipo de relatório-->
              <div class="ms-5">
                <h5><b>Supervisor:</b></h5>
                <div class="input-group">
                  <select class="form-select mb-3" name="matsupf" id="selectsupervisor">
                    <option value=" "> Selecione o supervisor </option>
                    <?php
                      $i=0;
                      $idselect;

                      $sql2 = "SELECT DISTINCT (a.matricula), c.idtbcoordenador, b.nome FROM bdcorp.tbsupervisor a, bdcorp.tbfuncionario b, bdcorp.tbcoord c where a.matricula = b.matricula and a.idtbcoordenador = c.idtbcoordenador order by b.nome;";
                      
                      $pdoStmt = app_query_strict($pdo, $sql2);
                            $resultado2 = $pdoStmt;
                      while($row2 = $resultado2->fetch(PDO::FETCH_BOTH)){
                        $matsupf = $row2[0];
                        $idcoord = $row2[1];
                        $nomesup = $row2[2];

                        $addmatriz = array($matsup => $i );
                        foreach($addmatriz as $key => $value)
                        {
                            $idselect[$key] = $value;
                        }
                        $i++;
                        print"<option id='$idselect[$idcoord]-$idselect[$matsupf]' value='$matsupf'>$nomesup</option>";
                      }
                    ?>
                  </select>
                </div>
              </div>    
            </div>

            <div class='d-flex'>
              <div class="mt-2" id="collapseExample4" style="width: 28%;">
                <h5><b>Tecnico:</b></h5>
                <div class="input-group">
                  <select class="form-select mb-3" name="mattecf" id="selecttecnico">
                    <option value=" "> Selecione o técnico </option>                    
                    <?php
                      $i=0;

                      $sql3 = "SELECT DISTINCT (a.matricula), b.nome, c.matricula, d.idtbcoordenador FROM bdcorp.tbusuario a, bdcorp.tbfuncionario b, bdcorp.tbsupervisor c, bdcorp.tbcoord d where a.matricula = b.matricula AND a.idtbsupervisor = c.idtbsupervisor AND c.idtbcoordenador = d.idtbcoordenador order by b.nome;";
                      
                      $pdoStmt = app_query_strict($pdo, $sql3);
                            $resultado3 = $pdoStmt;
                      while($row3 = $resultado3->fetch(PDO::FETCH_BOTH)){
                        $mattecf = $row3[0];
                        $nometec = $row3[1];
                        $matsupf = $row3[2];
                        $idcoord = $row3[3];

                        print"<option id='$idselect[$idcoord]-$idselect[$matsupf]-$i' value='$mattecf'>$nometec </option>";
                      }
                      $i++;

                    ?>
                  </select>
                </div>
              </div>
            
              <div class="ms-5 mt-2" id="collapseExample4" style="width: 28%;">
                <h5><b>Empresa:</b></h5>
                <div class="input-group">
                  <select class="form-select mb-3" name="ccusto">
                    <?php
                      $sql3 = "SELECT * FROM bdcorp.tbaempresa";
                      
                      $pdoStmt = app_query_strict($pdo, $sql3);
                            $resultado3 = $pdoStmt;
                      while($row3 = $resultado3->fetch(PDO::FETCH_BOTH)){
                        $empresa = $row3[1];

                        print"<option value='$empresa'> $empresa </option>";
                      }
                    ?>
                   </select>
                </div>
              </div>
              
              <!-- tipo de relatório-->
              <div class="ms-5 mt-2">
                <h5 class="mb-3"><b>Tipo de Relatório:</b></h5>
                <!-- <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="coord" name="tiporelat" value="coord">
                    <label class="form-check-label" for="coord">Coordenador</label>
                </div>-->
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" id="super" name="tiporelat" value="sup">
                  <label class="form-check-label" for="super">Supervisor</label>
                </div>
                
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" id="tecn" name="tiporelat" value="tec">
                  <label class="form-check-label" for="tecn">Técnico</label>
                </div>

                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" id="tecn" name="tiporelat" value="todos">
                  <label class="form-check-label" for="todos">Todos</label>
                </div>
              </div>    
            </div>

            <div class='mt-2' style="width: 50%;">
              <div class="mt-4">
                <input type="submit" class="btn btn-success"  value="Filtrar">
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
                    <th>KM Proj.</th>
                    <th>KM OS</th>
                    <th>Orc. Semanal</th>
                    <th>Sld. Remanej.</th>
                    <th>Fd. Frota</th>
                    <th>Tot. Extra</th>
                  </tr>
                </thead>
                
                <tbody>
                <?php     
                  if ($tiporelat == '') {
                      
                    print "
                      <tr>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                      </tr>";
                  } elseif ($tiporelat == 'sup') {

                    $sql = "SELECT idtbsupervisor FROM bdcorp.tbsupervisor where matricula = :p0";
                    $pdoStmt = app_prepare_strict($pdo, $sql);
                            app_stmt_execute($pdoStmt, [':p0' => $matsup]);
                            $resultado = $pdoStmt;
                    $row = $resultado->fetch(PDO::FETCH_BOTH);
                    $idtbsupervisor = $row[0];

                    $sql = "SELECT a.matricula, b.nome, b.codempresa, b.ccusto FROM bdcorp.tbusuario a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.idtbsupervisor = :p0";
            
                    $pdoStmt = app_prepare_strict($pdo, $sql);
                            app_stmt_execute($pdoStmt, [':p0' => $idtbsupervisor]);
                            $resultado = $pdoStmt;
                    while($row = $resultado->fetch(PDO::FETCH_BOTH)){
                      $matriculatec = $row[0];
                      $nometec = $row[1];
                      $codempresa = $row[2];
                      $ccusto = $row[3];

                      $sql2 = "SELECT ROUND(saldo,2) as saldo, idtbsaldo, ROUND(orcsemanal,2), ROUND(kmorcsem,0), ROUND(kmosatual,0), ROUND((valoraplicado - orcsemanal),2) as totalextra, slddscnt FROM bdfrota.tbsaldo where matricula = :p0 order by data desc";
                      $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec]);
                            $resultado2 = $pdoStmt;
                      
                      if ($resultado2->rowCount()>=1){
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $saldotec = $row2[0];
                        $saldotec = str_replace(".", ",", $saldotec);
                        $idtbsaldo = $row2[1];
                        $orcsemanal = $row2[2];
                        $orcsemanal = str_replace(".", ",", $orcsemanal);
                        $kmproj = $row2[3];
                        
                        $valdesc = $row2[6];

                        $sql2 = "SELECT ROUND(kmsrodados,0) FROM bdfrota.tbkmrodadosdia where dia = :p0 and matricula = :p1";
                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $data_ontem, ':p1' => $matriculatec]);
                            $resultado2 = $pdoStmt;
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $kmosatual = $row2[0];
                        if ($kmosatual == '') {
                            $kmosatual = 0;
                        }

                        $sql2 = "SELECT ROUND(SUM(valorinserido),2) FROM bdfrota.tbcotaextraac where data >= :p0 and data <= :p1 and matricula = :p2";

                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $data_ontem . ' 00:00:00', ':p1' => $data_ontem . ' 23:59:59', ':p2' => $matriculatec]);
                            $resultado2 = $pdoStmt;
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $totalextra = $row2[0];
                        if ($totalextra == '') {
                            $totalextra = 0;
                        }                        

                        $sql2 = "SELECT placa FROM bdfrota.tbveiculo where matcond = :p0";
                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec]);
                            $resultado2 = $pdoStmt;
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $placa = $row2[0];
                        
                        if ($resultado2->rowCount()>=1){
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          
                          $sql4 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1; ";                          
                          $pdoStmt = app_prepare_strict($pdo, $sql4);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec, ':p1' => $segunda . ' 00:00:00', ':p2' => $data . ' 23:59:59']);
                            $resultado4 = $pdoStmt;
                          $row4 = $resultado4->fetch(PDO::FETCH_BOTH);
                          $remanejpositivo = $row4[0];
                                                   
                          $sql5 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=0; ";                          
                          $pdoStmt = app_prepare_strict($pdo, $sql5);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec, ':p1' => $segunda . ' 00:00:00', ':p2' => $data . ' 23:59:59']);
                            $resultado5 = $pdoStmt;
                          $row5 = $resultado5->fetch(PDO::FETCH_BOTH);
                          $remanejnegativo = $row5[0];

                          $saldoremanej = $remanejpositivo-$remanejnegativo;
                                              
                          $sql6 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1 AND perfil_autor=4; ";                          
                          $pdoStmt = app_prepare_strict($pdo, $sql6);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec, ':p1' => $segunda . ' 00:00:00', ':p2' => $data . ' 23:59:59']);
                            $resultado6 = $pdoStmt;
                          $row6 = $resultado6->fetch(PDO::FETCH_BOTH);
                          $ffrota = $row6[0];
                          $ffrota = str_replace(".", ",", $ffrota);

                          print "
                          <tr>
                            <td>$matriculatec</td>
                            <td style=\"white-space: nowrap;\">$nometec</td>
                            <td>$ccusto</td>
                            <td>$placa</td>                            
                            <td>$kmproj km</td>
                            <td>$kmosatual km</td>
                            <td>R$ $orcsemanal</td>
                            <td>R$ $saldoremanej</td>
                            <td>R$ $ffrota</td>
                            <td>R$ $totalextra</td>
                          </tr>";
                        }
                      }
                    }
                    
                  
                  } elseif ($tiporelat == 'todos') {

                    $sql = "SELECT idtbsupervisor FROM bdcorp.tbsupervisor where matricula = :p0";
                    $pdoStmt = app_prepare_strict($pdo, $sql);
                            app_stmt_execute($pdoStmt, [':p0' => $matsup]);
                            $resultado = $pdoStmt;
                    $row = $resultado->fetch(PDO::FETCH_BOTH);
                    $idtbsupervisor = $row[0];

                    $sql = "SELECT a.matricula, b.nome, b.codempresa, b.ccusto FROM bdcorp.tbusuario a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.idtbsupervisor <> '0' and a.idtbsupervisor is not null and b.ccusto like :p0";

            
                    $pdoStmt = app_prepare_strict($pdo, $sql);
                            app_stmt_execute($pdoStmt, [':p0' => '%' . $ccustof . '%']);
                            $resultado = $pdoStmt;
                    while($row = $resultado->fetch(PDO::FETCH_BOTH)){
                      $matriculatec = $row[0];
                      $nometec = $row[1];
                      $codempresa = $row[2];
                      $ccusto = $row[3];

                      $sql2 = "SELECT ROUND(saldo,2) as saldo, idtbsaldo, ROUND(orcsemanal,2), ROUND(kmorcsem,0), ROUND(kmosatual,0), ROUND((valoraplicado - orcsemanal),2) as totalextra, slddscnt FROM bdfrota.tbsaldo where matricula = :p0 order by data desc";
                      $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec]);
                            $resultado2 = $pdoStmt;
                      if ($resultado2->rowCount()>=1){
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $saldotec = $row2[0];
                        $saldotec = str_replace(".", ",", $saldotec);
                        $idtbsaldo = $row2[1];
                        $orcsemanal = $row2[2];
                        $orcsemanal = str_replace(".", ",", $orcsemanal);
                        $kmproj = $row2[3];
                        $valdesc = $row2[6];

                        $sql2 = "SELECT ROUND(kmsrodados,0) FROM bdfrota.tbkmrodadosdia where dia = :p0 and matricula = :p1";
                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $data_ontem, ':p1' => $matriculatec]);
                            $resultado2 = $pdoStmt;
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $kmosatual = $row2[0];
                        if ($kmosatual == '') {
                            $kmosatual = 0;
                        }

                        $sql2 = "SELECT ROUND(SUM(valorinserido),2) FROM bdfrota.tbcotaextraac where data >= :p0 and data <= :p1 and matricula = :p2";
                      
                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $data_ontem . ' 00:00:00', ':p1' => $data_ontem . ' 23:59:59', ':p2' => $matriculatec]);
                            $resultado2 = $pdoStmt;
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $totalextra = $row2[0];
                        if ($totalextra == '') {
                            $totalextra = 0;
                        }

                        $sql2 = "SELECT placa FROM bdfrota.tbveiculo where matcond = :p0";
                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec]);
                            $resultado2 = $pdoStmt;
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $placa = $row2[0];

                        if ($resultado2->rowCount()>=1){
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          
                          $sql4 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1; ";                          
                          $pdoStmt = app_prepare_strict($pdo, $sql4);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec, ':p1' => $segunda . ' 00:00:00', ':p2' => $data . ' 23:59:59']);
                            $resultado4 = $pdoStmt;
                          $row4 = $resultado4->fetch(PDO::FETCH_BOTH);
                          $remanejpositivo = $row4[0];
                                                   
                          $sql5 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=0; ";                          
                          $pdoStmt = app_prepare_strict($pdo, $sql5);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec, ':p1' => $segunda . ' 00:00:00', ':p2' => $data . ' 23:59:59']);
                            $resultado5 = $pdoStmt;
                          $row5 = $resultado5->fetch(PDO::FETCH_BOTH);
                          $remanejnegativo = $row5[0];

                          $saldoremanej = $remanejpositivo-$remanejnegativo;
                                              
                          $sql6 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1 AND perfil_autor=4; ";                          
                          $pdoStmt = app_prepare_strict($pdo, $sql6);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec, ':p1' => $segunda . ' 00:00:00', ':p2' => $data . ' 23:59:59']);
                            $resultado6 = $pdoStmt;
                          $row6 = $resultado6->fetch(PDO::FETCH_BOTH);
                          $ffrota = $row6[0];
                          $ffrota = str_replace(".", ",", $ffrota);

                          print "
                          <tr>
                            <td>$matriculatec</td>
                            <td style=\"white-space: nowrap;\">$nometec</td>
                            <td>$ccusto</td>
                            <td>$placa</td>                            
                            <td>$kmproj km</td>
                            <td>$kmosatual km</td>
                            <td>R$ $orcsemanal</td>
                            <td>R$ $saldoremanej</td>
                            <td>R$ $ffrota</td>
                            <td>R$ $totalextra</td>
                            </tr>";

                        }
                      }
                    }
                  } elseif ($tiporelat == 'tec') {
                    $sql = "SELECT a.matricula, b.nome, b.codempresa, b.ccusto FROM bdcorp.tbusuario a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.matricula = :p0";
            
                    $pdoStmt = app_prepare_strict($pdo, $sql);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec]);
                            $resultado = $pdoStmt;
                    while($row = $resultado->fetch(PDO::FETCH_BOTH)){
                      $matriculatec = $row[0];
                      $nometec = $row[1];
                      $codempresa = $row[2];
                      $ccusto = $row[3];

                      $sql2 = "SELECT ROUND(saldo,2) as saldo, idtbsaldo, orcsemanal, ROUND(kmorcsem,0), ROUND(kmosatual,0), totalextra, slddscnt FROM bdfrota.tbsaldo where matricula = :p0 order by data desc";
                      $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec]);
                            $resultado2 = $pdoStmt;
                      if ($resultado2->rowCount()>=1){
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $saldotec = $row2[0];
                        $saldotec = str_replace(".", ",", $saldotec);
                        $idtbsaldo = $row2[1];
                        $orcsemanal = $row2[2];
                        $orcsemanal = str_replace(".", ",", $orcsemanal);
                        $kmproj = $row2[3];
                        $valdesc = $row2[6];

                        $sql2 = "SELECT ROUND(kmsrodados,0) FROM bdfrota.tbkmrodadosdia where dia = :p0 and matricula = :p1";
                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $data_ontem, ':p1' => $matriculatec]);
                            $resultado2 = $pdoStmt;
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $kmosatual = $row2[0];
                        if ($kmosatual == '') {
                            $kmosatual = 0;
                        }

                        $sql2 = "SELECT ROUND(SUM(valorinserido),2) FROM bdfrota.tbcotaextraac where data >= :p0 and data <= :p1 and matricula = :p2";
                      
                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $data_ontem . ' 00:00:00', ':p1' => $data_ontem . ' 23:59:59', ':p2' => $matriculatec]);
                            $resultado2 = $pdoStmt;
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $totalextra = $row2[0];
                        if ($totalextra == '') {
                            $totalextra = 0;
                        }

                        $sql2 = "SELECT placa FROM bdfrota.tbveiculo where matcond = :p0";
                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec]);
                            $resultado2 = $pdoStmt;
                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                        $placa = $row2[0];
                                                 
                        $sql4 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1; ";                          
                        $pdoStmt = app_prepare_strict($pdo, $sql4);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec, ':p1' => $segunda . ' 00:00:00', ':p2' => $data . ' 23:59:59']);
                            $resultado4 = $pdoStmt;
                        $row4 = $resultado4->fetch(PDO::FETCH_BOTH);
                        $remanejpositivo = $row4[0];
                                                 
                        $sql5 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=0; ";                          
                        $pdoStmt = app_prepare_strict($pdo, $sql5);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec, ':p1' => $segunda . ' 00:00:00', ':p2' => $data . ' 23:59:59']);
                            $resultado5 = $pdoStmt;
                        $row5 = $resultado5->fetch(PDO::FETCH_BOTH);
                        $remanejnegativo = $row5[0];

                        $saldoremanej = $remanejpositivo-$remanejnegativo;
                                            
                        $sql6 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1 AND perfil_autor=4; ";                          
                        $pdoStmt = app_prepare_strict($pdo, $sql6);
                            app_stmt_execute($pdoStmt, [':p0' => $matriculatec, ':p1' => $segunda . ' 00:00:00', ':p2' => $data . ' 23:59:59']);
                            $resultado6 = $pdoStmt;
                        $row6 = $resultado6->fetch(PDO::FETCH_BOTH);
                        $ffrota = $row6[0];
                        $ffrota = str_replace(".", ",", $ffrota);

                        print "
                        <tr>
                          <td>$matriculatec</td>
                          <td style=\"white-space: nowrap;\">$nometec</td>
                          <td>$ccusto</td>
                          <td>$placa</td>                            
                          <td>$kmproj km</td>
                          <td>$kmosatual km</td>
                          <td>R$ $orcsemanal</td>
                          <td>R$ $saldoremanej</td>
                          <td>R$ $ffrota</td>
                          <td>R$ $totalextra</td>
                          </tr>";
                      }
                    }
                  }
                ?>                        
                </tbody>
              </table>
              
              <!--<form action="./control/gerarexcelrelsaldodiario.php" target="_blank" method="post">
                <?php 
                print "<input type='hidden' name='matsupf' value='$matsup'>";
                print "<input type='hidden' name='tiporelat' value='$tiporelat'>";
                print "<input type='hidden' name='mattecf' value='$mattec'>";
                print "<input type='hidden' name='ccusto' value='$ccustof'>";?>
                <div class="form-group col-md-2">
                  <label for="exampleInputEmail1"><b style="color: white">.</b></label>
                  <input type="submit" class="form-control form-control-md btn btn-success" value="GERAR EXCEL">
                </div>
              </form>-->
            </div>
          </div>
        </div>
      </main>

      <footer class="py-4 bg-light mt-auto" style=" bottom: 0; start: 0; width: 100%;">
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
  
  
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>

  <script>          
    $("#selectcoordenador").change(function() {
      var selectcoordenador = document.getElementById('selectcoordenador');
      var idcoordenador = selectcoordenador[selectcoordenador.selectedIndex].id;
      var selectsupervisor = document.getElementById('selectsupervisor');
      var selecttecnico = document.getElementById('selecttecnico');
            
      for (var i = 0; i < selectsupervisor.length; i++) {
        var idsupervisor = selectsupervisor.options[i].id;
        if (!idsupervisor.startsWith(idcoordenador)) {
          $(selectsupervisor.options[i]).attr('disabled', 'disabled').hide();
        } else {
          $(selectsupervisor.options[i]).removeAttr('disabled').show();
        }
      }
            
      for (var i = 0; i < selecttecnico.length; i++) {
        var idtecnico = selecttecnico.options[i].id;
        if (!idtecnico.startsWith(idcoordenador)) {
          $(selecttecnico.options[i]).attr('disabled', 'disabled').hide();
        } else {
          $(selecttecnico.options[i]).removeAttr('disabled').show();
        }
      }
    });

    $("#selectsupervisor").change(function() {
      var selectcoordenador = document.getElementById('selectcoordenador');
      var idcoordenador = selectcoordenador[selectcoordenador.selectedIndex].id;
      var selectsupervisor = document.getElementById('selectsupervisor');
      var idsupervisor = selectsupervisor[selectsupervisor.selectedIndex].id;
      var selecttecnico = document.getElementById('selecttecnico');
      for (var i = 0; i < selecttecnico.length; i++) {
        var idtecnico = selecttecnico.options[i].id;
        if (!idtecnico.startsWith(idsupervisor)) {
          $(selecttecnico.options[i]).attr('disabled', 'disabled').hide();
        } else {
          $(selecttecnico.options[i]).removeAttr('disabled').show();
        }
      }
      const id = idsupervisor.split('-');
      const [coordenador, supervisor] = id;
      for (var i = 0; i < selectcoordenador.length; i++) {
        if (selectcoordenador[i].id == coordenador) {
          selectcoordenador[i].selected = true;
        }else{
          selectcoordenador[i].selected = false;
        }
      }
    });

    $("#selecttecnico").change(function() {
      var selectcoordenador = document.getElementById('selectcoordenador');
      var idcoordenador = selectcoordenador[selectcoordenador.selectedIndex].id;
      var selectsupervisor = document.getElementById('selectsupervisor');
      var idsupervisor = selectsupervisor[selectsupervisor.selectedIndex].id;
      var selecttecnico = document.getElementById('selecttecnico');
      var idtecnico = selecttecnico[selecttecnico.selectedIndex].id;
      const id = idtecnico.split('-');
      const [coordenador, supervisor, tecnico] = id;
      for (var i = 0; i < selectcoordenador.length; i++) {
        if (selectcoordenador[i].id == coordenador) {
          selectcoordenador[i].selected = true;
        }else{
          selectcoordenador[i].selected = false;
        }
      }
      for (var i = 0; i < selectsupervisor.length; i++) {
        if (selectsupervisor[i].id == coordenador+'-'+supervisor) {
          selectsupervisor[i].selected = true;
        }else{
          selectsupervisor[i].selected = false;
        }
      }
    });
                                     
                                                                                            
    new DataTable('#datatablesSimple', {
      order: [[1, 'asc']],
      layout: {
        topStart: {
                                                             
          buttons: ['excel']
        }
      }
    });
  </script>
</html>