<?php
    setlocale(LC_ALL, 'pt_BR.utf8');
    setlocale(LC_TIME, 'pt_BR');
    date_default_timezone_set('America/Sao_Paulo');
    require_once __DIR__ . '/config/session.php';
    $nome = $_SESSION['nome'];
    $usuariof = $_SESSION['usuario'];
    $matricula = $_SESSION['matricula'];
    $perfil = $_SESSION['perfil'];
                           
                                                                                                                                                   
                                
                                                                                                                                          
       
    $_SESSION['perfil'] = $perfil;
    $_SESSION['matricula'] = $matricula;
    $_SESSION['nome'] = $nome;
    $_SESSION['usuario'] = $usuariof;

    $diai = isset($_POST["diai"]) ? $_POST["diai"] : '';
    echo $diai;
    $ccustofi = isset($_POST["ccusto"]) ? $_POST["ccusto"] : '';
    $filialfi = isset($_POST["filial"]) ? $_POST["filial"] : '';
    $empresafi = isset($_POST["empresa"]) ? $_POST["empresa"] : '';
    $coordenadorfi = isset($_POST["coordenador"]) ? $_POST["coordenador"] : '';
    $matsupfi = isset($_POST["matsupf"]) ? $_POST["matsupf"] : '';
    $mattecfi = isset($_POST["mattecf"]) ? $_POST["mattecf"] : '';
    if ($diai == '') {
        if (app_strftime('%A') == "segunda") {
        $$diai = date('Y-m-d');
    } else {
        $diai = date('Y-m-d', strtotime('last monday'));
    }
    }

    $datetime = new DateTime($diai);
                                                                                                
    $datetime->setISODate($datetime->format('Y'), $datetime->format('W'), 7);
                                                           
    $diaf = $datetime->format('Y-m-d');
    $datasem = new DateTime($diai);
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
        <link href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css" rel="stylesheet" />
        <link href="src/css/styles.css" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
        <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.5/xlsx.full.min.js"></script>
    </head>

    <body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
        <!--nav-->
        <?php include"menu.php"; ?>
        <div id="layoutSidenav_content">
            <main>
                <div class="container-fluid px-4">
                    <h1 class="h1 mt-2"> Relatório Apuração Semanal </h1>
                    
                    <form action="./relsaldoatualnovo.php" method="post">
                        <div class="row">
                            <div class="col-md-1">
                                <h5><b>Selecione o Periodo:</b></h5>
                            </div>
                            
                            <div class="col-md-6">
                                <select class="form-select mb-3" name="diai">
                                    <option value=" "> Selecione a data </option>
                                    <?php            
                                        $hoje = time(); // Obtém a data e hora atual
                                        $dia_da_semana = date('w', $hoje); // Obtém o dia da semana (0 é domingo, 1 é segunda-feira, 2 é terça-feira, etc.)

                                        if ($dia_da_semana == 1) {
                                            $segunda_atual = $hoje; // Hoje é uma segunda-feira
                                        } else {
                                            $segunda_atual = strtotime('last Monday', $hoje); // Caso contrário, obtenha a última segunda-feira
                                        }

                                        $contador = 0;

                                        while ($contador < 4) {
                                            $dataval = date('Y-m-d', $segunda_atual);
                                            
                                            $dataFormatada = date('d/m/Y', strtotime($dataval));
                                            print"<option value='$dataval'>$dataFormatada</option>";

                                            $segunda_atual = strtotime('-7 days', $segunda_atual); // Subtrai 7 dias para a próxima segunda-feira
                                            $contador++;
                                        }
 
                                    ?>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <input type="submit" class="btn btn-success form-control mb-3"  value="Filtrar">
                            </div>
                        </div>
                    </form>      

                    <div class="card mt-2 mb-2">
                        <div class="card-header">
                            <a href="./dashboard.php" class="btn btn-secondary">
                                <i class="fa-solid fa-arrow-left"></i>
                                Voltar para Dashboard
                            </a href="./dashboard.php">
                        </div>
                        <div class="card-body">
                            <!--tabela para entrada de dados-->
                            <table id='example' class="display table table-bordered" width="100%">
                                <div class="form-group col-md-2 mb-4">
                                    <label for="exampleInputEmail1"><b style="color: white">.</b></label>
                                    <button class="form-control form-control-md btn btn-success" onclick="exportarParaXLSX()">Exportar para Excel</button>
                                </div>
                                
                        <thead>
                        <?php
                        
                            $datetimesem = new DateTime($diai);
                            
                            $nomesDiasSemana = array(
                                'Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'
                            );

                            $coresDia = array(
                                '#ED8E89', '#F7B685', '#F3EBA5', '#94C691', '#98D694', '#b6c8fc', '#c9bfe8'
                            );

                            echo '<tr style="font-size: 20px;">';
                            echo '<th class="text-center" colspan="11"></th>';

                            for ($i = 0; $i < 7; $i++) {
                                $diaFormatado = $datetimesem->format('l, d/m/Y');
                                $nomeDia = $nomesDiasSemana[$datetimesem->format('w')];
                                $corDia = $coresDia[$i];
                                echo '<th class="text-center" colspan="9" style="background-color: ' . $corDia . ';">' . $nomeDia . ', ' . $datetimesem->format('d/m/Y') . '</th>';
                                $datetimesem->modify('+1 day');
                            }

                            echo '<th class="text-center" colspan="10" style="background-color: #dbdbdb;">Acumulado Semana</th>';
                            echo '<th class="text-center" colspan="5"></th>';
                            echo '</tr>';

                        ?>
                        <tr style="font-size: 11px;">
                            <th>UF</th>
                            <th>Matricula</th>
                            <th>Nome</th>
                            <th>Centro de Custo</th>
                            <th>Placa</th>
                            <th>Supervisor</th>
                            <th>Coordenador</th>
                            <th>Orçamento Semanal R$</th>
                            <th>KM Projetado</th>
                            <th>Tipo Veículo</th>
                            <th>Valor Combustível R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Saldo Tanque R$</th>
                            
                            <th>Valor Gasto R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Projeção Semanal</th>
                            <th>Diferença</th>
                            <th>Projeção R$</th>
                            <th>Diferença R$</th>
                            <th>KM/L Semanal</th>
                        </tr>

                        <tr style="font-size: 11px;">
                            <th>UF</th>
                            <th>Matricula</th>
                            <th>Nome</th>
                            <th>Centro de Custo</th>
                            <th>Placa</th>
                            <th>Supervisor</th>
                            <th>Coordenador</th>
                            <th>Orçamento Semanal  R$</th>
                            <th>KM Projetado</th>
                            <th>Tipo Veículo</th>
                            <th>Valor Combustível R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Valor Gasto R$</th>
                            <th>Sld Remanej R$</th>
                            <th>Fd Frota R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Saldo Inicial R$</th>
                            <th>KM Proj</th>
                            <th>KM OS</th>
                            <th>Cota Extra Devida</th>
                            <th>Cota Extra Indevida</th>
                            <th>Saldo Tanque</th>
                            
                            <th>Valor R$</th>
                            <th>Saldo Final R$</th>
                            
                            <th>Projeção Semanal</th>
                            <th>Diferença</th>
                            <th>Projeção R$</th>
                            <th>Diferença R$</th>
                            <th>KM/L Semanal</th> 
                        </tr>
                    </thead>
                    
                    <tbody>
                        <?php     

                            if ($diai == '' or $diaf == '') {    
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
                                        <td>Sem Dados</td>
                                        <td>Sem Dados</td>
                                        <td>Sem Dados</td>
                                        <td>Sem Dados</td>
                                        <td>Sem Dados</td>
                                        <td>Sem Dados</td>
                                        <td>Sem Dados</td>
                                    </tr>";
                            } else {

                                $sql = "SELECT matricula FROM bdfrota.tbsaldosemanal WHERE dia BETWEEN :p0 AND :p1 GROUP BY matricula order by Matricula";

                                $pdoStmt = app_prepare_strict($pdo, $sql);
                            app_stmt_execute($pdoStmt, [':p0' => $diai, ':p1' => $diaf]);
                            $resultado = $pdoStmt;

                                while ($row = $resultado->fetch(PDO::FETCH_BOTH)) {
                                    $mattec = $row[0];
                                                              
                                    $sql_b = "SELECT estado, nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula = :p0";
                                    $pdoStmt = app_prepare_strict($pdo, $sql_b);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec]);
                            $resultado_b = $pdoStmt;
                                    $row_b = $resultado_b->fetch(PDO::FETCH_BOTH);
                                                              
                                    $sql_c = "SELECT placa FROM bdfrota.tbveiculo WHERE matcond = :p0";
                                    $pdoStmt = app_prepare_strict($pdo, $sql_c);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec]);
                            $resultado_c = $pdoStmt;
                                    $row_c = $resultado_c->fetch(PDO::FETCH_BOTH);
                                                              
                                    $sql_d = "SELECT idtbsupervisor FROM bdcorp.tbusuario WHERE matricula = :p0";
                                    $pdoStmt = app_prepare_strict($pdo, $sql_d);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec]);
                            $resultado_d = $pdoStmt;
                                    $row_d = $resultado_d->fetch(PDO::FETCH_BOTH);
                                                              
                                    $sql_e = "SELECT ROUND(orcsemanal,0) as orcsemanal, ROUND(kmorcsem,0) as kmorcsem, valorcomb FROM bdfrota.tbsaldo WHERE matricula = :p0 and data = :p1";
                                                         
                                    $pdoStmt = app_prepare_strict($pdo, $sql_e);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diai]);
                            $resultado_e = $pdoStmt;
                                    $row_e = $resultado_e->fetch(PDO::FETCH_BOTH);
                                                                        
                                    $estado = $row_b['estado'];
                                    $nome = $row_b['nome'];
                                    $ccusto = $row_b['ccusto'];
                                    $placa = $row_c['placa'];
                                    $idtbsupervisor = $row_d['idtbsupervisor'];
                                    $orcsemanal = $row_e['orcsemanal'];
                                    $kmorcsem = $row_e['kmorcsem'];
                                    $valorcomb = $row_e['valorcomb'];

                                    $orcsemanal = round($orcsemanal,2);
                                    $kmorcsem = round($kmorcsem, 2);
                                    $valorcomb = round($valorcomb,2);
                                    if(strpos($valorcomb,",") !== false){
                                        $valorcomb = str_replace(",",".",$valorcomb );
                                    }

                                    $sql_f = "SELECT a.nome, b.idtbcoordenador FROM bdcorp.tbfuncionario a, bdcorp.tbsupervisor b WHERE a.matricula = b.matricula and b.idtbsupervisor = :p0";
                                    $pdoStmt = app_prepare_strict($pdo, $sql_f);
                            app_stmt_execute($pdoStmt, [':p0' => $idtbsupervisor]);
                            $resultado_f = $pdoStmt;
                                    $row_f = $resultado_f->fetch(PDO::FETCH_BOTH);
                                    $nomesup = $row_f[0];
                                    $idtbcoordenador = $row_f[1];

                                    $sql_g = "SELECT a.nome FROM bdcorp.tbfuncionario a, bdcorp.tbcoord b WHERE a.matricula = b.matricula and b.idtbcoordenador = :p0";
                                    $pdoStmt = app_prepare_strict($pdo, $sql_g);
                            app_stmt_execute($pdoStmt, [':p0' => $idtbcoordenador]);
                            $resultado_g = $pdoStmt;
                                    $row_g = $resultado_g->fetch(PDO::FETCH_BOTH);
                                    $nomecoord = $row_g[0];

                                    $sql_h = "SELECT t2.tipo
                                    FROM bdfrota.tbveiculo AS t1
                                    JOIN bdfrota.tbatipovel AS t2 ON t1.tipovel = t2.idtbatipovel
                                    WHERE t1.matcond = :p0;
                                    ";
                                    $pdoStmt = app_prepare_strict($pdo, $sql_h);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec]);
                            $resultado_h = $pdoStmt;
                                    $row_h = $resultado_h->fetch(PDO::FETCH_BOTH);
                                    $tipovel = $row_h[0];

                                    if ($placa <> '' or $nomesup == '') {
                                        print "
                                            <tr style='font-size: 10px;'>
                                                <td>$estado</td>
                                                <td>$mattec</td>
                                                <td>$nome</td>
                                                <td>$ccusto</td>
                                                <td>$placa</td>
                                                <td>$nomesup</td>
                                                <td>$nomecoord</td>
                                                <td>$orcsemanal</td>
                                                <td>$kmorcsem</td>
                                                <td>$tipovel</td>
                                                <td>$valorcomb</td>";

                                        $sql2 = "SELECT ROUND(sldinicial,2), kmproj, kmos, ctxdevida, ctxindevida, valremanejado, ROUND(valgasto,2), ROUND(sldfinal,2) FROM bdfrota.tbsaldosemanal WHERE dia = :p0 and matricula = :p1";
                                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $diai, ':p1' => $mattec]);
                            $resultado2 = $pdoStmt;
                                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);
                                                                 
                                        $dia2 = strtotime($diai);
                                        $proxdom = date('Y-m-d', strtotime($diai . 'next sunday'));;

                                        $sql4 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql4);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diai . ' 00:00:00', ':p2' => $diai . ' 23:59:59']);
                            $resultado4 = $pdoStmt;
                                        $row4 = $resultado4->fetch(PDO::FETCH_BOTH);
                                        $remanejpositivo = $row4[0];
                                                                                                         
                                        $sql5 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=0; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql5);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diai . ' 00:00:00', ':p2' => $diai . ' 23:59:59']);
                            $resultado5 = $pdoStmt;
                                        $row5 = $resultado5->fetch(PDO::FETCH_BOTH);
                                        $remanejnegativo = $row5[0];
                                        
                                        $saldoremanej = $remanejpositivo-$remanejnegativo;
                                        $saldoremanej = round($saldoremanej,2);
                                        if(strpos($saldoremanej,",") !== false){
                                            $saldoremanej = str_replace(",",".",$saldoremanej);
                                        }
                                                            
                                        $sql6 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1 AND perfil_autor=4; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql6);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diai . ' 00:00:00', ':p2' => $diai . ' 23:59:59']);
                            $resultado6 = $pdoStmt;
                                        $row6 = $resultado6->fetch(PDO::FETCH_BOTH);
                                        $ffrota = $row6[0];
                                        $ffrota = round($ffrota, 2);
                                        if(strpos($ffrota,",") !== false){
                                            $ffrota = str_replace(",",".",$ffrota);
                                        }
                                                                               

                                        print "
                                            <td>$row2[0]</td><!--sld inicial-->
                                            <td>$row2[1] km</td><!--kmproj-->
                                            <td>$row2[2]</td><!--kmos-->
                                            <td>$row2[3]</td><!--ct extra dev-->
                                            <td>$row2[4]</td><!--ct extra indev-->
                                            <td>$row2[6]</td><!--valor gasto-->
                                            <td>$saldoremanej</td>
                                            <td>$ffrota</td>
                                            <td>$row2[7]</td><!--sld final-->";

                                        $diaAdicionado = date('Y-m-d', strtotime($diai . ' +1 day')); 
                                        $proxdom = date('Y-m-d', strtotime($diaAdicionado . 'next sunday'));

                                        $sql2 = "SELECT ROUND(sldinicial,2), kmproj, kmos, ctxdevida, ctxindevida, valremanejado, ROUND(valgasto,2), ROUND(sldfinal,2) FROM bdfrota.tbsaldosemanal WHERE dia = :p0 and matricula = :p1";
                                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $diaAdicionado, ':p1' => $mattec]);
                            $resultado2 = $pdoStmt;
                                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);

                                        $sql4 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql4);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado4 = $pdoStmt;
                                        $row4 = $resultado4->fetch(PDO::FETCH_BOTH);
                                        $remanejpositivo = $row4[0];
                                                                                                         
                                        $sql5 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=0; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql5);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado5 = $pdoStmt;
                                        $row5 = $resultado5->fetch(PDO::FETCH_BOTH);
                                        $remanejnegativo = $row5[0];
                                        
                                        $saldoremanej = $remanejpositivo-$remanejnegativo;
                                        $saldoremanej = round($saldoremanej,2);
                                        if(strpos($saldoremanej,",") !== false){
                                            $saldoremanej = str_replace(",",".",$saldoremanej);
                                        }
                                                            
                                        $sql6 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1 AND perfil_autor=4; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql6);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado6 = $pdoStmt;
                                        $row6 = $resultado6->fetch(PDO::FETCH_BOTH);
                                        $ffrota = $row6[0];
                                        $ffrota =  round($ffrota,2);
                                        if(strpos($ffrota,",") !== false){
                                            $ffrota = str_replace(",",".",$ffrota);
                                        }

                                        print "
                                            <td>$row2[0]</td>
                                            <td>$row2[1]</td>
                                            <td>$row2[2]</td>
                                            <td>$row2[3]</td>
                                            <td>$row2[4]</td>
                                            
                                            <td>$row2[6]</td>
                                            <td>$saldoremanej</td>
                                            <td>$ffrota</td>
                                            <td>$row2[7]</td>";

                                        $diaAdicionado = date('Y-m-d', strtotime($diaAdicionado . ' +1 day'));
                                        $proxdom = date('Y-m-d', strtotime($diaAdicionado . 'next sunday'));

                                        $sql2 = "SELECT ROUND(sldinicial,2), kmproj, kmos, ctxdevida, ctxindevida, valremanejado, ROUND(valgasto,2), ROUND(sldfinal,2) FROM bdfrota.tbsaldosemanal WHERE dia = :p0 and matricula = :p1";
                                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $diaAdicionado, ':p1' => $mattec]);
                            $resultado2 = $pdoStmt;
                                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);

                                        $sql4 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql4);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado4 = $pdoStmt;
                                        $row4 = $resultado4->fetch(PDO::FETCH_BOTH);
                                        $remanejpositivo = $row4[0];
                                                                                                         
                                        $sql5 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=0; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql5);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado5 = $pdoStmt;
                                        $row5 = $resultado5->fetch(PDO::FETCH_BOTH);
                                        $remanejnegativo = $row5[0];
                                        
                                        $saldoremanej = $remanejpositivo-$remanejnegativo;
                                        $saldoremanej = round($saldoremanej,2);
                                        if(strpos($saldoremanej,",") !== false){
                                            $saldoremanej = str_replace(",",".",$saldoremanej);
                                        }
                                                            
                                        $sql6 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1 AND perfil_autor=4; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql6);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado6 = $pdoStmt;
                                        $row6 = $resultado6->fetch(PDO::FETCH_BOTH);
                                        $ffrota = $row6[0];
                                        $ffrota = round($ffrota,2);
                                        if(strpos($ffrota,",") !== false){
                                            $ffrota = str_replace(",",".",$ffrota);
                                        }
                                        

                                        print "
                                            <td>$row2[0]</td>
                                            <td>$row2[1]</td>
                                            <td>$row2[2]</td>
                                            <td>$row2[3]</td>
                                            <td>$row2[4]</td>
                                            
                                            <td>$row2[6]</td>
                                            <td>$saldoremanej</td>
                                            <td>$ffrota</td>
                                            <td>$row2[7]</td>";
                                        
                                        $diaAdicionado = date('Y-m-d', strtotime($diaAdicionado . ' +1 day'));
                                        $proxdom = date('Y-m-d', strtotime($diaAdicionado . 'next sunday'));
                                        
                                        $sql2 = "SELECT ROUND(sldinicial,2), kmproj, kmos, ctxdevida, ctxindevida, valremanejado, ROUND(valgasto,2), ROUND(sldfinal,2) FROM bdfrota.tbsaldosemanal WHERE dia = :p0 and matricula = :p1";
                                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $diaAdicionado, ':p1' => $mattec]);
                            $resultado2 = $pdoStmt;
                                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);

                                        $sql4 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql4);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado4 = $pdoStmt;
                                        $row4 = $resultado4->fetch(PDO::FETCH_BOTH);
                                        $remanejpositivo = $row4[0];
                                                                                                         
                                        $sql5 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=0; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql5);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado5 = $pdoStmt;
                                        $row5 = $resultado5->fetch(PDO::FETCH_BOTH);
                                        $remanejnegativo = $row5[0];
                                        
                                        $saldoremanej = $remanejpositivo-$remanejnegativo;
                                        $saldoremanej = round($saldoremanej, 2);
                                        if(strpos($saldoremanej,",") !== false){
                                            $saldoremanej = str_replace(",",".",$saldoremanej);
                                        }
                                                            
                                        $sql6 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1 AND perfil_autor=4; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql6);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado6 = $pdoStmt;
                                        $row6 = $resultado6->fetch(PDO::FETCH_BOTH);
                                        $ffrota = $row6[0];
                                        
                                        $ffrota = round($ffrota,2);
                                        if(strpos($ffrota,",") !== false){
                                            $ffrota = str_replace(",",".",$ffrota);
                                        }
                                        

                                        print "
                                            <td>$row2[0]</td>
                                            <td>$row2[1]</td>
                                            <td>$row2[2]</td>
                                            <td>$row2[3]</td>
                                            <td>$row2[4]</td>
                                            
                                            <td>$row2[6]</td>
                                            <td>$saldoremanej</td>
                                            <td>$ffrota</td>
                                            <td>$row2[7]</td>";

                                        $diaAdicionado = date('Y-m-d', strtotime($diaAdicionado . ' +1 day'));
                                        $proxdom = date('Y-m-d', strtotime($diaAdicionado . 'next sunday'));

                                        $sql2 = "SELECT ROUND(sldinicial,2), kmproj, kmos, ctxdevida, ctxindevida, valremanejado, ROUND(valgasto,2), ROUND(sldfinal,2) FROM bdfrota.tbsaldosemanal WHERE dia = :p0 and matricula = :p1";
                                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $diaAdicionado, ':p1' => $mattec]);
                            $resultado2 = $pdoStmt;
                                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);

                                        $sql4 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql4);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado4 = $pdoStmt;
                                        $row4 = $resultado4->fetch(PDO::FETCH_BOTH);
                                        $remanejpositivo = $row4[0];
                                                                                                         
                                        $sql5 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=0; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql5);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado5 = $pdoStmt;
                                        $row5 = $resultado5->fetch(PDO::FETCH_BOTH);
                                        $remanejnegativo = $row5[0];
                                        
                                        $saldoremanej = $remanejpositivo-$remanejnegativo;
                                        $saldoremanej = round($saldoremanej,2);
                                        if(strpos($saldoremanej,",") !== false){
                                            $saldoremanej = str_replace(",",".",$saldoremanej);
                                        }
                                                            
                                        $sql6 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1 AND perfil_autor=4; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql6);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado6 = $pdoStmt;
                                        $row6 = $resultado6->fetch(PDO::FETCH_BOTH);
                                        $ffrota = $row6[0];
                                        $ffrota = round($ffrota,2);
                                        if(strpos($ffrota,",") !== false){
                                            $ffrota = str_replace(",",".",$ffrota);
                                        }
                                        

                                        print "
                                            <td>$row2[0]</td>
                                            <td>$row2[1]</td>
                                            <td>$row2[2]</td>
                                            <td>$row2[3]</td>
                                            <td>$row2[4]</td>
                                            
                                            <td>$row2[6]</td>
                                            <td>$saldoremanej</td>
                                            <td>$ffrota</td>
                                            <td>$row2[7]</td>";

                                        $diaAdicionado = date('Y-m-d', strtotime($diaAdicionado . ' +1 day'));
                                        $proxdom = date('Y-m-d', strtotime($diaAdicionado . 'next sunday'));
                                        $sql2 = "SELECT ROUND(sldinicial,2), kmproj, kmos, ctxdevida, ctxindevida, valremanejado, ROUND(valgasto,2), ROUND(sldfinal,2) FROM bdfrota.tbsaldosemanal WHERE dia = :p0 and matricula = :p1";
                                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $diaAdicionado, ':p1' => $mattec]);
                            $resultado2 = $pdoStmt;
                                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);

                                        $sql4 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql4);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado4 = $pdoStmt;
                                        $row4 = $resultado4->fetch(PDO::FETCH_BOTH);
                                        $remanejpositivo = $row4[0];
                                                                                                         
                                        $sql5 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=0; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql5);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado5 = $pdoStmt;
                                        $row5 = $resultado5->fetch(PDO::FETCH_BOTH);
                                        $remanejnegativo = $row5[0];
                                        
                                        $saldoremanej = $remanejpositivo-$remanejnegativo;
                                        $saldoremanej =round($saldoremanej,2);
                                        if(strpos($saldoremanej,",") !== false){
                                            $saldoremanej = str_replace(",",".",$saldoremanej);
                                        }
                                                            
                                        $sql6 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1 AND perfil_autor=4; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql6);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado6 = $pdoStmt;
                                        $row6 = $resultado6->fetch(PDO::FETCH_BOTH);
                                        $ffrota = $row6[0];
                                        $ffrota = round($ffrota,2);
                                        if(strpos($ffrota,",") !== false){
                                            $ffrota = str_replace(",",".",$ffrota);
                                        }
                                        

                                        print "
                                            <td>$row2[0]</td>
                                            <td>$row2[1]</td>
                                            <td>$row2[2]</td>
                                            <td>$row2[3]</td>
                                            <td>$row2[4]</td>
                                            
                                            <td>$row2[6]</td>
                                            <td>$saldoremanej</td>
                                            <td>$ffrota</td>
                                            <td>$row2[7]</td>";

                                        $diaAdicionado = date('Y-m-d', strtotime($diaAdicionado . ' +1 day'));
                                        $proxdom = date('Y-m-d', strtotime($diaAdicionado . 'next sunday'));

                                        $sql2 = "SELECT ROUND(sldinicial,2), kmproj, kmos, ctxdevida, ctxindevida, valremanejado, ROUND(valgasto,2), ROUND(sldfinal,2) FROM bdfrota.tbsaldosemanal WHERE dia = :p0 and matricula = :p1";
                                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $diaAdicionado, ':p1' => $mattec]);
                            $resultado2 = $pdoStmt;
                                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);

                                        $sql4 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql4);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado4 = $pdoStmt;
                                        $row4 = $resultado4->fetch(PDO::FETCH_BOTH);
                                        $remanejpositivo = $row4[0];
                                                                                                         
                                        $sql5 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=0; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql5);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado5 = $pdoStmt;
                                        $row5 = $resultado5->fetch(PDO::FETCH_BOTH);
                                        $remanejnegativo = $row5[0];
                                    
                                        $saldoremanej = $remanejpositivo-$remanejnegativo;
                                        $saldoremanej = round($saldoremanej,2);
                                        if(strpos($saldoremanej,",") !== false){$
                                            $saldoremanej = str_replace(",",".",$saldoremanej);
                                        }
                                                            
                                        $sql6 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento where  matricula=:p0 AND data_e_hora BETWEEN  :p1 AND :p2 AND tipo=1 AND perfil_autor=4; ";                          
                                        $pdoStmt = app_prepare_strict($pdo, $sql6);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec, ':p1' => $diaAdicionado . ' 00:00:00', ':p2' => $diaAdicionado . ' 23:59:59']);
                            $resultado6 = $pdoStmt;
                                        $row6 = $resultado6->fetch(PDO::FETCH_BOTH);
                                        $ffrota = $row6[0];
                                        $ffrota = round($ffrota,2);
                                        if(strpos($ffrota,",") !== false){
                                            $ffrota = str_replace(",",".",$ffrota);
                                        }
                                        
                                        print "
                                            <td>$row2[0]</td>
                                            <td>$row2[1]</td>
                                            <td>$row2[2]</td>
                                            <td>$row2[3]</td>
                                            <td>$row2[4]</td>
                                            
                                            <td>$row2[6]</td>
                                            <td>$saldoremanej</td>
                                            <td>$ffrota</td>
                                            <td>$row2[7]</td>";

                                        $sql2 = "SELECT ROUND(SUM(kmos),2), ROUND(SUM(ctxdevida),2), ROUND(SUM(ctxindevida),2), ROUND(SUM(valremanejado),2), ROUND(SUM(valgasto),2) FROM bdfrota.tbsaldosemanal WHERE dia BETWEEN :p0 AND :p1 and matricula = :p2";
                                        $pdoStmt = app_prepare_strict($pdo, $sql2);
                            app_stmt_execute($pdoStmt, [':p0' => $diai, ':p1' => $diaf, ':p2' => $mattec]);
                            $resultado2 = $pdoStmt;
                                        $row2 = $resultado2->fetch(PDO::FETCH_BOTH);

                                        $saldofinalsemanal = round($orcsemanal + $row2[1] + $row2[2] - $row2[3] - $row2[4],2);

                                        $vallitro = $valorcomb;

                                        $sql3 = "SELECT tipovel FROM bdfrota.tbveiculo where matcond = :p0 and tipovel in ('2','5')";
                                        $pdoStmt = app_prepare_strict($pdo, $sql3);
                            app_stmt_execute($pdoStmt, [':p0' => $mattec]);
                            $resultado3 = $pdoStmt;
                                        if ($resultado3->rowCount() < 1) {
                                            $kmlitro = 11;
                                        } else {
                                            $kmlitro = 8;
                                        }
        

                                        $valkmos =  round((($row2[0] / $kmlitro ) * $vallitro),2);

                                        $valdesc = $row2[4] - $valkmos;

                                        if ($valdesc <= 15) {
                                            $valdesc = 0;
                                        } else {
                                        
                                        $valdesc = str_replace(",", ".", $valdesc);
                                        }

                                        $saldofinalsemanal = str_replace(",", ".", $saldofinalsemanal);

                                        print "             
                                            <td>$orcsemanal</td>
                                            <td>$kmorcsem</td>
                                            <td>$row2[0]</td>
                                            <td>$row2[1]</td>
                                            <td>$row2[2]</td>
                                            <td>$valdesc</td>
                                            <td>$row2[4]</td>
                                            <td>$saldofinalsemanal</td>";

                                        $sql3 = "SELECT max(dia) FROM bdfrota.tbsaldosemanal LIMIT 1";
                                        $pdoStmt = app_query_strict($pdo, $sql3);
                            $resultado3 = $pdoStmt;
                                        $row3 = $resultado3->fetch(PDO::FETCH_BOTH);

                                        $udia = $row3[0];

                                        $diaInicialc = new DateTime($diai);
                                        $diaFinalc = new DateTime($udia);
                                                                       
                                        $diferenca = $diaInicialc->diff($diaFinalc)->days;

                                        $diferenca += 1;

                                        if ($diferenca >= 6) {
                                            $diferenca = 6;
                                        } elseif ($diferenca <= 1) {
                                            $diferenca = 1;
                                        }

                                        $projsem = ROUND(($row2[0] / $diferenca) * 6,2);
                                        $rsprojsem = round((($projsem / $kmlitro ) * $vallitro),2);
                                        $projsem = str_replace(",", ".", $projsem);
                                        $rsprojsem = str_replace(",", ".", $rsprojsem);
                                        $diffproj = $projsem - $kmorcsem;
                                        $rsdiffproj = $rsprojsem - $orcsemanal;
                                        $diffproj = str_replace(",", ".", $diffproj);
                                        $rsdiffproj = str_replace(",", ".", $rsdiffproj);

                                        $sql_abastecimentos = "SELECT 
                                            hodometro,
                                            litros
                                        FROM bdfrota.tbabastecimento
                                        WHERE data >= :p0 AND data <= :p1 AND matricula = :p2
                                        ORDER BY data ASC";

                                        $pdoStmt = app_prepare_strict($pdo, $sql_abastecimentos);
                            app_stmt_execute($pdoStmt, [':p0' => $diai, ':p1' => $diaf, ':p2' => $mattec]);
                            $resultado_abastecimentos = $pdoStmt;
                                        if ($resultado_abastecimentos->rowCount() >= 1) {
                                                                                                             
                                            $litros = array();
                                            $primeiro_hodometro = 0;
                                            $ultimo_hodometro = 0;
                                                                                       
                                            while ($row_abastecimentos = $resultado_abastecimentos->fetch(PDO::FETCH_BOTH)) {
                                                                                                               
                                                $ultimo_hodometro = $row_abastecimentos['hodometro'];
                                                                                                                             
                                                $litros[] = $row_abastecimentos['litros'];
                                                                                                                                                                    
                                                if ($primeiro_hodometro == 0) {
                                                    $primeiro_hodometro = $row_abastecimentos['hodometro'];
                                                }
                                            }
                                                                                                        
                                            array_pop($litros);
                                                                                                                               
                                            $total_litros = array_sum($litros);
                                                                                                                           
                                            $distancia_percorrida = $ultimo_hodometro - $primeiro_hodometro;
                                                                                                                                   
                                            $kpl = ($distancia_percorrida > 0) ? $distancia_percorrida / $total_litros : 0;
                                            $kpl = round($kpl,2);
                                            $kpl = str_replace(",", ".", $kpl);

                                        } else {
                                            $kpl = 0;
                                        }


                                        print "             
                                            <td>$projsem</td>
                                            <td>$diffproj</td>
                                            <td>$rsprojsem</td>
                                            <td>$rsdiffproj</td>
                                            <td>$kpl</td>
                                        </tr>";
                                    }
            

                                }
                            }
                            
                        ?>
                        
                    </tbody>
                </table>
                
                <div class="form-group col-md-2">
                    <label for="exampleInputEmail1"><b style="color: white">.</b></label>
                    <button class="form-control form-control-md btn btn-success" onclick="exportarParaXLSX()">Exportar para Excel</button>
                </div>
                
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
<script src="https://code.jquery.com/jquery-3.7.0.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>



<!--script para criar data table-->
<script>
                                
new DataTable('#example', {
    "lengthMenu": [[10, 50, 100, -1], [10, 50, 100, "Tudo"]],
    "pageLength": 50,
    initComplete: function () {
        this.api()
            .columns()
            .every(function () {
                let column = this;
                                          
                let select = document.createElement('select');
                select.add(new Option(''));
                column.header().replaceChildren(select);
                                                            
                select.addEventListener('change', function () {
                    var val = DataTable.util.escapeRegex(select.value);
 
                    column
                        .search(val ? '^' + val + '$' : '', true, false)
                        .draw();
                });
                                        
                column
                    .data()
                    .unique()
                    .sort()
                    .each(function (d, j) {
                        select.add(new Option(d));
                    });
            });
    }
});
</script>

  <script>
    function exportarParaXLSX() {
                                      
      var tabela = document.getElementById('example');
      var dados = XLSX.utils.table_to_sheet(tabela);

                                                                                 
      var wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, dados, 'Planilha1');

                                
      XLSX.writeFile(wb, 'rel-apuracao-sem.xlsx');
    }
  </script>

</html>