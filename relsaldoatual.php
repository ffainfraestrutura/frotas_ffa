<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';
$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
if ($perfil === null || $perfil === '' || $matricula === '') {
    header('Location: index.php');
    exit;
} elseif ((string)$perfil === '0') {
    http_response_code(403);
    exit('Você não tem permissão.');
}
$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$diaf = ($_POST["diaf"] ?? '');
$diai = ($_POST["diai"] ?? '');
$matsup = ($_POST["matsupf"] ?? '');
$tiporelat = ($_POST["tiporelat"] ?? '');
$mattec = ($_POST["mattecf"] ?? '');

// Semana de segunda a domingo, independente do idioma disponível no servidor.
$hoje = new DateTimeImmutable('today');
$inicioSemana = $hoje->modify('-' . ((int)$hoje->format('N') - 1) . ' days');
$fimSemana = $inicioSemana->modify('+7 days');
$data = $hoje->format('Y-m-d');
$segunda = $inicioSemana->format('Y-m-d');
$domingo = $fimSemana->modify('-1 day')->format('Y-m-d');
$inicioSaldo = $inicioSemana->format('Y-m-d H:i:s');
$fimSaldo = $fimSemana->format('Y-m-d H:i:s');

include"conecta.php";
  $pdo = app_db('FROTAS');
include_once"./func/log.php";
// Busca os dados das matrículas filtradas em lotes, sem consultas por técnico.
function carregarSaldosDoRelatorio(PDO $pdo, array $matriculas, string $inicio, string $fim, string $ate, bool $arredondarOrcamento): array
{
    $dados = ['saldos' => [], 'extras' => [], 'veiculos' => [], 'remanejamentos' => []];
    $matriculas = array_values(array_unique(array_map('strval', $matriculas)));
    foreach (array_chunk($matriculas, 500) as $lote) {
        $marcadores = implode(',', array_fill(0, count($lote), '?'));
        $orcamento = $arredondarOrcamento ? 'ROUND(s.orcsemanal,2)' : 's.orcsemanal';
        // Maior data na semana; em caso de empate, maior ID nessa data.
        $sql = "SELECT s.matricula, ROUND(s.saldo,2), s.idtbsaldo, $orcamento,
                    ROUND(s.kmorcsem,0), ROUND(s.kmosatual,0), s.totalextra, s.slddscnt
                FROM bdfrota.tbsaldo s INNER JOIN (
                    SELECT s2.matricula, MAX(s2.idtbsaldo) AS idtbsaldo
                    FROM bdfrota.tbsaldo s2 INNER JOIN (
                        SELECT matricula, MAX(data) AS ultima_data FROM bdfrota.tbsaldo
                        WHERE matricula IN ($marcadores) AND data >= ? AND data < ? GROUP BY matricula
                    ) datas ON s2.matricula = datas.matricula AND s2.data = datas.ultima_data
                    GROUP BY s2.matricula
                ) ultimos ON s.idtbsaldo = ultimos.idtbsaldo AND s.matricula = ultimos.matricula";
        $stmt = app_query_strict($pdo, $sql, array_merge($lote, [$inicio, $fim]));
        while ($linha = $stmt->fetch(PDO::FETCH_NUM)) {
            $dados['saldos'][(string)$linha[0]] = array_slice($linha, 1);
        }
        $stmt = app_query_strict($pdo, "SELECT matricula, ROUND(COALESCE(SUM(valorinserido),0),2) FROM bdfrota.tbcotaextraac WHERE matricula IN ($marcadores) AND data >= ? GROUP BY matricula", array_merge($lote, [$inicio]));
        while ($linha = $stmt->fetch(PDO::FETCH_NUM)) $dados['extras'][(string)$linha[0]] = $linha[1];
        $stmt = app_query_strict($pdo, "SELECT matcond, placa FROM bdfrota.tbveiculo WHERE matcond IN ($marcadores)", $lote);
        while ($linha = $stmt->fetch(PDO::FETCH_NUM)) {
            // Mantém uma placa por técnico, como na consulta anterior.
            $dados['veiculos'][(string)$linha[0]] ??= [$linha[1]];
        }
        $stmt = app_query_strict($pdo, "SELECT matricula,
            COALESCE(SUM(CASE WHEN tipo=1 THEN valor ELSE 0 END),0),
            COALESCE(SUM(CASE WHEN tipo=0 THEN valor ELSE 0 END),0),
            COALESCE(SUM(CASE WHEN tipo=1 AND perfil_autor=4 THEN valor ELSE 0 END),0)
            FROM bdfrota.tbremanejamento WHERE matricula IN ($marcadores) AND data_e_hora BETWEEN ? AND ? GROUP BY matricula", array_merge($lote, [$inicio, $ate]));
        while ($linha = $stmt->fetch(PDO::FETCH_NUM)) $dados['remanejamentos'][(string)$linha[0]] = array_slice($linha, 1);
    }
    return $dados;
}

// A lista completa de técnicos só é consultada quando o campo é utilizado.
if (($_GET['opcoes_tecnicos'] ?? '') === '1') {
    session_write_close();
    header('Content-Type: application/json; charset=utf-8');
    try {
        $sqlTecnicos = "SELECT DISTINCT a.matricula, b.nome, c.matricula AS supervisor FROM bdcorp.tbusuario a JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula JOIN bdcorp.tbsupervisor c ON a.idtbsupervisor = c.idtbsupervisor JOIN bdcorp.tbcoord d ON c.idtbcoordenador = d.idtbcoordenador ORDER BY b.nome";
        echo json_encode(app_query_strict($pdo, $sqlTecnicos)->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (Throwable $e) {
        error_log('Erro ao carregar técnicos do relatório: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['erro' => 'Não foi possível carregar os técnicos.']);
    }
    exit;
}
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
        <title>Rel Saldo - Portal FFA</title>
        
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
        <h1 class="h1 mt-2"> Relatório Saldo Semanal </h1>
        <p class="text-muted">Período utilizado: <strong><?= $inicioSemana->format('d/m/Y') ?> a <?= $fimSemana->modify('-1 day')->format('d/m/Y') ?></strong> (segunda a domingo).
        Dados de saldo: último registro de cada matrícula dentro desta semana.</p>


<form action="./relsaldoatual.php" method="post">
<div class='d-flex'>
    <div id="collapseExample4">
        

        <h5><b>Coordenador:</b></h5>
            <div class="input-group">
            <select class="form-select mb-3" name="coordenador" id="selectcoordenador">
                <option value=" "> Selecione o coordenador </option>

            <?php
            $i=0;

            $sql = "SELECT DISTINCT (a.idtbcoordenador), b.nome FROM bdcorp.tbcoord a, bdcorp.tbfuncionario b where a.matricula = b.matricula ORDER BY b.nome;";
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

            $sql2 = "SELECT DISTINCT (a.matricula), c.idtbcoordenador, b.nome FROM bdcorp.tbsupervisor a, bdcorp.tbfuncionario b, bdcorp.tbcoord c where a.matricula = b.matricula and a.idtbcoordenador = c.idtbcoordenador ORDER BY b.nome;";
             
            $pdoStmt = app_query_strict($pdo, $sql2);
                            $resultado2 = $pdoStmt;
            while($row2 = $resultado2->fetch(PDO::FETCH_BOTH)){
                $matsupf = $row2[0];
                $idcoord = $row2[1];
                $nomesup = $row2[2];

                $addmatriz = array($matsupf => $i );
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


        <!--</form>
    </div>-->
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
                <table id='example' class='table table-bordered'>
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
                            $idtbsupervisor = $row[0] ?? 0;

                            $sql = "SELECT a.matricula, b.nome, b.codempresa, b.ccusto FROM bdcorp.tbusuario a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.idtbsupervisor = :p0";
                                            
                            $pdoStmt = app_prepare_strict($pdo, $sql);
                            app_stmt_execute($pdoStmt, [':p0' => $idtbsupervisor]);
                            $resultado = $pdoStmt;
                            $pessoasRelatorio = $resultado->fetchAll(PDO::FETCH_BOTH);
                            $dadosRelatorio = carregarSaldosDoRelatorio($pdo, array_column($pessoasRelatorio, 'matricula'), $inicioSaldo, $fimSaldo, $data . ' 23:59:59', $tiporelat !== 'tec');
                            foreach ($pessoasRelatorio as $row){
                              $matriculatec = $row[0];
                              $nometec = $row[1];
                              $codempresa = $row[2];
                              $ccusto = $row[3];

                              $row2 = $dadosRelatorio['saldos'][$matriculatec] ?? false;
                              if ($row2 !== false){
                                $saldotec = $row2[0];
                                $saldotec = str_replace(".", ",", (string)($saldotec ?? 0));
                                $idtbsaldo = $row2[1];
                                $orcsemanal = $row2[2];
                                $orcsemanal = str_replace(".", ",", (string)($orcsemanal ?? 0));
                                $kmproj = $row2[3];
                                $kmosatual = $row2[4];
                                $valdesc = $row2[6];

                                $row2 = [$dadosRelatorio['extras'][$matriculatec] ?? 0];
                                $totalextra = $row2[0];
                                if ($totalextra == '') {
                                    $totalextra = 0;
                                }

                                $row2 = $dadosRelatorio['veiculos'][$matriculatec] ?? false;
                                $placa = $row2[0] ?? '';
                                
                                if ($row2 !== false){
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  
                                  $row4 = [$dadosRelatorio['remanejamentos'][$matriculatec][0] ?? 0];
                                  $remanejpositivo = $row4[0];
                                                                                             
                                  $row5 = [$dadosRelatorio['remanejamentos'][$matriculatec][1] ?? 0];
                                  $remanejnegativo = $row5[0];
                                  
                                  $saldoremanej = $remanejpositivo-$remanejnegativo;
                                                      
                                  $row6 = [$dadosRelatorio['remanejamentos'][$matriculatec][2] ?? 0];
                                  $ffrota = $row6[0];
                                  $ffrota = str_replace(".", ",", (string)($ffrota ?? 0));
            
                                  print "
                                  <tr>
                                    <td>$matriculatec</td>
                                    <td style=\"white-space: nowrap;\">$nometec</td>
                                    <td>$ccusto</td>
                                    <td>$placa</td>                                  
                                    <td>$kmproj</td>
                                    <td>$kmosatual</td>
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
                            $idtbsupervisor = $row[0] ?? 0;

                            $sql = "SELECT a.matricula, b.nome, b.codempresa, b.ccusto FROM bdcorp.tbusuario a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.idtbsupervisor <> '0' and a.idtbsupervisor is not null";
                    
                            $pdoStmt = app_query_strict($pdo, $sql);
                            $resultado = $pdoStmt;
                            $pessoasRelatorio = $resultado->fetchAll(PDO::FETCH_BOTH);
                            $dadosRelatorio = carregarSaldosDoRelatorio($pdo, array_column($pessoasRelatorio, 'matricula'), $inicioSaldo, $fimSaldo, $data . ' 23:59:59', $tiporelat !== 'tec');
                            foreach ($pessoasRelatorio as $row){
                              $matriculatec = $row[0];
                              $nometec = $row[1];
                              $codempresa = $row[2];
                              $ccusto = $row[3];

                              $row2 = $dadosRelatorio['saldos'][$matriculatec] ?? false;
                              if ($row2 !== false){
                                $saldotec = $row2[0];
                                $saldotec = str_replace(".", ",", (string)($saldotec ?? 0));
                                $idtbsaldo = $row2[1];
                                $orcsemanal = $row2[2];
                                $orcsemanal = str_replace(".", ",", (string)($orcsemanal ?? 0));
                                $kmproj = $row2[3];
                                $kmosatual = $row2[4];
                                $valdesc = $row2[6];

                                $row2 = [$dadosRelatorio['extras'][$matriculatec] ?? 0];
                                $totalextra = $row2[0];
                                if ($totalextra == '') {
                                    $totalextra = 0;
                                }

                                $row2 = $dadosRelatorio['veiculos'][$matriculatec] ?? false;
                                $placa = $row2[0] ?? '';

                                if ($row2 !== false){
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  
                                  $row4 = [$dadosRelatorio['remanejamentos'][$matriculatec][0] ?? 0];
                                  $remanejpositivo = $row4[0];
                                                                                             
                                  $row5 = [$dadosRelatorio['remanejamentos'][$matriculatec][1] ?? 0];
                                  $remanejnegativo = $row5[0];
                                  
                                  $saldoremanej = $remanejpositivo-$remanejnegativo;
                                                      
                                  $row6 = [$dadosRelatorio['remanejamentos'][$matriculatec][2] ?? 0];
                                  $ffrota = $row6[0];
                                  $ffrota = str_replace(".", ",", (string)($ffrota ?? 0));
            
                                  print "
                                  <tr>
                                    <td>$matriculatec</td>
                                    <td style=\"white-space: nowrap;\">$nometec</td>
                                    <td>$ccusto</td>
                                    <td>$placa</td>                                  
                                    <td>$kmproj</td>
                                    <td>$kmosatual</td>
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
                    
                            $pessoasRelatorio = $resultado->fetchAll(PDO::FETCH_BOTH);
                            $dadosRelatorio = carregarSaldosDoRelatorio($pdo, array_column($pessoasRelatorio, 'matricula'), $inicioSaldo, $fimSaldo, $data . ' 23:59:59', $tiporelat !== 'tec');
                            foreach ($pessoasRelatorio as $row){
                              $matriculatec = $row[0];
                              $nometec = $row[1];
                              $codempresa = $row[2];
                              $ccusto = ($row[3]);

                              $row2 = $dadosRelatorio['saldos'][$matriculatec] ?? false;
                              if ($row2 !== false){
                                $saldotec = $row2[0];
                                $saldotec = str_replace(".", ",", (string)($saldotec ?? 0));
                                $idtbsaldo = $row2[1];
                                $orcsemanal = $row2[2];
                                $orcsemanal = str_replace(".", ",", (string)($orcsemanal ?? 0));
                                $kmproj = $row2[3];
                                $kmosatual = $row2[4];
                                $valdesc = $row2[6];

                                $row2 = [$dadosRelatorio['extras'][$matriculatec] ?? 0];
                                $totalextra = $row2[0];
                                if ($totalextra == '') {
                                  $totalextra = 0;
                                }
                          
                                $row2 = $dadosRelatorio['veiculos'][$matriculatec] ?? false;
                                $placa = $row2[0] ?? '';
                                                         
                                $row4 = [$dadosRelatorio['remanejamentos'][$matriculatec][0] ?? 0];
                                $remanejpositivo = $row4[0];
                                                                                         
                                $row5 = [$dadosRelatorio['remanejamentos'][$matriculatec][1] ?? 0];
                                $remanejnegativo = $row5[0];
                                
                                $saldoremanej = $remanejpositivo-$remanejnegativo;
                                                    
                                $row6 = [$dadosRelatorio['remanejamentos'][$matriculatec][2] ?? 0];
                                $ffrota = $row6[0];
                                $ffrota = str_replace(".", ",", (string)($ffrota ?? 0));
          
                                print "
                                <tr>
                                  <td>$matriculatec</td>
                                  <td style=\"white-space: nowrap;\">$nometec</td>
                                  <td>$ccusto</td>
                                  <td>$placa</td>                                  
                                  <td>$kmproj</td>
                                  <td>$kmosatual</td>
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
                <!--<form action="./control/gerarexcelrelsaldoatual.php" method="post">
              <?php 
              print "<input type='hidden' name='matsupf' value='$matsup'>";
              print "<input type='hidden' name='tiporelat' value='$tiporelat'>";
              print "<input type='hidden' name='mattecf' value='$mattec'>";
              ?>
              <div class="form-group col-md-2">
                <label for="exampleInputEmail1"><b style="color: white">.</b></label>
                <input type="submit" class="form-control form-control-md btn btn-success" value="GERAR EXCEL">
              </div></form>-->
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
<script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>
<script src="src/js/datatables-simple-demo.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>


<script>
        
               let tecnicosCarregados = false;
        let carregamentoTecnicos = null;
        function carregarTecnicosSaldo() {
          if (tecnicosCarregados || carregamentoTecnicos) return;
          const select = document.getElementById('selecttecnico');
          select.options[0].text = 'Carregando técnicos...';
          carregamentoTecnicos = fetch('./relsaldoatual.php?opcoes_tecnicos=1')
            .then(response => {
              if (!response.ok) throw new Error('Falha ao carregar');
              return response.json();
            })
            .then(tecnicos => {
              const supervisores = new Map(Array.from(document.getElementById('selectsupervisor').options)
                .map(option => [option.value, option]));
              tecnicos.forEach((tecnico, i) => {
                const supervisor = supervisores.get(String(tecnico.supervisor));
                if (!supervisor) return;
                const option = new Option(tecnico.nome, tecnico.matricula);
                option.id = supervisor.id + '-' + i;
                select.add(option);
              });
              tecnicosCarregados = true;
              select.options[0].text = 'Selecione o técnico';
              if (document.getElementById('selectsupervisor').value.trim()) $('#selectsupervisor').trigger('change');
              else if (document.getElementById('selectcoordenador').value.trim()) $('#selectcoordenador').trigger('change');
            })
            .catch(() => {
              carregamentoTecnicos = null;
              select.options[0].text = 'Selecione o técnico';
              alert('Não foi possível carregar os técnicos. Clique no campo para tentar novamente.');
            });
        }
        $('#selecttecnico').on('focus pointerdown', carregarTecnicosSaldo);
        $('#selectcoordenador, #selectsupervisor').on('change', carregarTecnicosSaldo);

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
        </script>

<!--script para criar data table-->
<script>
                                
                                                                                            

    new DataTable('#example', {
      order: [[1, 'asc']],
      layout: {
        topStart: {
                                                             
          buttons: ['excel']
        }
      }
    });
</script>
</html>