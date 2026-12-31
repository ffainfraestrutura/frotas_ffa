<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
$filial = $_SESSION['filial'];
if ($perfil === null) {
        echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
} elseif ($perfil != '1' && $perfil != '2' && $perfil != '3') {
        echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
}
$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;
include "conecta.php";
include_once "./func/log.php";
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
        <link rel="icon" type="image/png" href="src/images/favicon.png" />
        <title>Portal FFA</title>
        <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
        <link href="src/css/styles.css" rel="stylesheet" />

        <!--link Material Symbols - simbolos do input-->
        <link rel="stylesheet"
                href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />

        <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

        <!-- vendor jquery js -->
        <script type='text/javascript' src='src/vendor/jquery/jquery-3.2.1.min.js'></script>
        <script type='text/javascript' src='src/vendor/jquery/jquery.min.js'></script>

        <!--data tables - css e js-->
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css">
        <script type="text/javascript" charset="utf8"
                src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>
</head>

<body class="sb-nav-fixed vsc-initialized">

        <!--nav-->
        <?php include "menu.php"; ?>

        <div id="layoutSidenav_content">

                <main style="width: 100%;">

                        <div class="container-fluid px-4" style="width: 100%;">
                                <!-- Arquivo original, servidor 05  -->
                                <h1 class="h1 pt-2 pb-2"> Transferir Funcionário </h1>

                                <?php if ($perfil == '1'): ?>
                                <!--div tabela para técnicos - Perfil 1 (Supervisor)-->
                                <div class="card mb-4">
                                        <div class="card-header">
                                                <i class="fas fa-user-tie me-1"></i>
                                                Transferir para Supervisor - Técnicos 
                                        </div>

                                        <div class="card-body">
                                                <!--tabela para entrada de dados-->
                                                <table id='datatablesSimple' class='table table-bordered'>
                                                        <thead>
                                                                <tr>
                                                                        <th>Matrícula</th>
                                                                        <th>Nome</th>
                                                                        <th>Supervisor Atual</th>
                                                                        <th>Transferir</th>
                                                                </tr>
                                                        </thead>

                                                        <tbody>
                                                                <?php
                                                                $sqlaux = "SELECT ccusto FROM bdcorp.tbfuncionario where matricula = '$matricula'";
                                                                $resultadoaux = app_query($sqlaux) or die(app_db_error());
                                                                $rowaux = app_fetch_array($resultadoaux);
                                                                $ccusto = $rowaux[0];

                                                                // Verifica se o valor de $ccusto contém "TIM"
                                                                if (strpos($ccusto, 'IHS') !== false) {
                                                                        $ccusto = 'IHS';
                                                                }
                                                                // Verifica se o valor de $ccusto contém "CLARO"
                                                                elseif (strpos($ccusto, 'CLARO') !== false) {
                                                                        $ccusto = 'CLARO';
                                                                } elseif (strpos($ccusto, 'LIGGA') !== false) {
                                                                        $ccusto = 'LIGGA';
                                                                }

                                                                $sql = "SELECT a.matricula, a.nome, a.idtbsupervisor FROM bdcorp.tbusuario a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.perfil = 0 and b.status = 'Ativo' and (b.ccusto like '%$ccusto%' or b.ccusto is null or a.idtbsupervisor = 0 or b.ccusto REGEXP '^[0-9]+$')";


                                                                $resultado = app_query($sql) or die(app_db_error());
                                                                while ($row = app_fetch_array($resultado)) {
                                                                        $matriculatec = $row[0];
                                                                        $nometec = $row[1];
                                                                        $idtbsup = $row[2];

                                                                        $sql2 = "SELECT a.matricula, b.nome FROM bdcorp.tbsupervisor a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.idtbsupervisor = '$idtbsup'"; // CONSULTA PRODUÇÃO - linha 120
                                                                        $resultado2 = app_query($sql2) or die(app_db_error());
                                                                        $row2 = app_fetch_array($resultado2);
                                                                        $nomesup = $row2[1];


                                                                        print "                        
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  <tr>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              <td >$matriculatec</td>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          <td style='white-space: nowrap;'>$nometec</td>            
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      <td >$nomesup</td>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  <td>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              <form action='./control/transferirfuncionario.php' method='post'>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 <input type='hidden' name='matriculatec' value='$matriculatec'>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             <input type='submit' class='btn btn-sm btn-success' value='Transferir'>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             </form>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         </td>

                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 </tr>";


                                                                }

                                                                ?>
                                                        </tbody>
                                                </table>
                                        </div>
                                </div>
                                <?php endif; ?>

                                <?php if ($perfil == '2'): ?>
                                <!-- Segunda tabela - Supervisores - Perfil 2 (Coordenador)-->
                                <div class="card mb-4">
                                        <div class="card-header">
                                                <i class="fas fa-user-tie me-1"></i>
                                                Transferir para Coordenador - Supervisores
                                        </div>
                                        
                                        <div class="card-body">
                                        <!--tabela para supervisores-->
                                                <table id='datatablesSimple2' class='table table-bordered'>
                                                        <thead>
                                                                <tr>
                                                                        <th>Matrícula</th>
                                                                        <th>Nome</th>
                                                                        <th>Coordenador Atual</th>            
                                                                        <th>Transferir</th>
                                                                </tr>
                                                        </thead>

                                                        <tbody>
                                                                <?php
                                                                $sqlaux = "SELECT ccusto FROM bdcorp.tbfuncionario where matricula = '$matricula'";
                                                                $resultadoaux = app_query($sqlaux) or die(app_db_error());
                                                                $rowaux = app_fetch_array($resultadoaux);
                                                                $ccusto = $rowaux[0];

                                                                // Verifica se o valor de $ccusto contém "IHS"
                                                                if (strpos($ccusto, 'IHS') !== false) {
                                                                        $ccusto = 'IHS';
                                                                }
                                                                // Verifica se o valor de $ccusto contém "CLARO"
                                                                elseif (strpos($ccusto, 'CLARO') !== false) {
                                                                        $ccusto = 'CLARO';
                                                                } elseif (strpos($ccusto, 'LIGGA') !== false) {
                                                                        $ccusto = 'LIGGA';
                                                                }

                                                                // Consulta para buscar supervisores da tabela tbusuario com perfil = 1
                                                                $sql_sup = "SELECT u.matricula, f.nome, f.cargo, s.idtbcoordenador FROM bdcorp.tbusuario u, bdcorp.tbfuncionario f, bdcorp.tbsupervisor s WHERE u.matricula = f.matricula AND u.matricula = s.matricula AND u.perfil = 1 AND f.status = 'Ativo' AND (f.ccusto LIKE '%$ccusto%' OR f.ccusto IS NULL OR s.idtbcoordenador = 0 OR f.ccusto REGEXP '^[0-9]+$')";
                                                                
                                                                $resultado_sup = app_query($sql_sup) or die (app_db_error());
                                                                while($row_sup = app_fetch_array($resultado_sup)){
                                                                        $matricula_sup = $row_sup[0];
                                                                        $nome_sup = $row_sup[1];
                                                                        $cargo_sup = $row_sup[2];
                                                                        $idtbcoordenador_sup = $row_sup[3];
                                                                        
                                                                        // Buscar nome do coordenador atual do supervisor
                                                                        $nomecoordenador_sup = '';
                                                                        if($idtbcoordenador_sup) {
                                                                                // Busca matrícula do coordenador na tbcoord
                                                                                $sql_coord = "SELECT c.matricula FROM bdcorp.tbcoord c WHERE c.idtbcoordenador = '$idtbcoordenador_sup'";
                                                                                $resultado_coord = app_query($sql_coord) or die (app_db_error());
                                                                                $row_coord = app_fetch_array($resultado_coord);
                                                                                
                                                                                if($row_coord[0]) {
                                                                                        $matricula_coord = $row_coord[0];
                                                                                        // Busca nome na tbfuncionario
                                                                                        $sql_nome = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '$matricula_coord'";
                                                                                        $resultado_nome = app_query($sql_nome) or die (app_db_error());
                                                                                        $row_nome = app_fetch_array($resultado_nome);
                                                                                        $nomecoordenador_sup = $row_nome[0] ? $row_nome[0] : 'Sem coordenador';
                                                                                } else {
                                                                                        $nomecoordenador_sup = 'Sem coordenador';
                                                                                }
                                                                        } else {
                                                                                $nomecoordenador_sup = 'Sem coordenador';
                                                                        }
                                                                
                                                                print"                        
                                                                <tr>
                                                                <td >$matricula_sup</td>
                                                                <td style='white-space: nowrap;'>$nome_sup</td>
                                                                <td >$nomecoordenador_sup</td>            
                                                                <td>
                                                                <form action='./control/transferirfuncionario.php' method='post'>
                                                                               
                                                                <input type='hidden' name='matricula_sup' value='$matricula_sup'>
                                                                <input type='submit' class='btn btn-sm btn-success' value='Transferir'>
                                                                </form>
                                                                </td>
                                                                </tr>
                                                                ";
                                                                
                                                                }
                                                                ?>
                                                        </tbody>
                                                </table>
                                        </div>
                                </div>
                                <?php endif; ?>

                                <?php if ($perfil == '3'): ?>
                                <!-- Terceira tabela - Coordenadores - Perfil 3 (Gerente)-->
                                <div class="card mb-4">
                                        <div class="card-header">
                                                <i class="fas fa-user-tie me-1"></i>
                                                Transferir para Gerente - Coordenadores 
                                        </div>
                                        
                                        <div class="card-body">
                                        <!--tabela para coordenadores-->
                                                <table id='datatablesSimple3' class='table table-bordered'>
                                                        <thead>
                                                                <tr>
                                                                        <th>Matrícula</th>
                                                                        <th>Nome</th>
                                                                        <th>Gerente Atual</th>            
                                                                        <th>Transferir</th>
                                                                </tr>
                                                        </thead>

                                                        <tbody>
                                                                <?php
                                                                $sqlaux = "SELECT ccusto FROM bdcorp.tbfuncionario where matricula = '$matricula'";
                                                                $resultadoaux = app_query($sqlaux) or die(app_db_error());
                                                                $rowaux = app_fetch_array($resultadoaux);
                                                                $ccusto = $rowaux[0];

                                                                // Verifica se o valor de $ccusto contém "IHS"
                                                                if (strpos($ccusto, 'IHS') !== false) {
                                                                        $ccusto = 'IHS';
                                                                }
                                                                // Verifica se o valor de $ccusto contém "CLARO"
                                                                elseif (strpos($ccusto, 'CLARO') !== false) {
                                                                        $ccusto = 'CLARO';
                                                                } elseif (strpos($ccusto, 'LIGGA') !== false) {
                                                                        $ccusto = 'LIGGA';
                                                                }

                                                                // Consulta para buscar coordenadores da tabela tbcoord
                                                                $sql_coord = "SELECT c.matricula, f.nome, f.cargo, c.idtbgerente FROM bdcorp.tbcoord c, bdcorp.tbfuncionario f WHERE c.matricula = f.matricula AND f.status = 'Ativo' AND (f.ccusto LIKE '%$ccusto%' OR f.ccusto IS NULL OR c.idtbgerente = 0 OR f.ccusto REGEXP '^[0-9]+$')";
                                                                
                                                                $resultado_coord = app_query($sql_coord) or die (app_db_error());
                                                                while($row_coord = app_fetch_array($resultado_coord)){
                                                                        $matricula_coord = $row_coord[0];
                                                                        $nome_coord = $row_coord[1];
                                                                        $cargo_coord = $row_coord[2];
                                                                        $idtbgerente_coord = $row_coord[3];
                                                                        
                                                                        // Buscar nome do gerente atual do coordenador
                                                                        $nomegerente_coord = '';
                                                                        if($idtbgerente_coord) {
                                                                                $sql_ger = "SELECT f.nome FROM bdcorp.tbgerente g, bdcorp.tbfuncionario f WHERE g.matricula = f.matricula AND g.idtbgerente = '$idtbgerente_coord'";
                                                                                $resultado_ger = app_query($sql_ger) or die (app_db_error());
                                                                                $row_ger = app_fetch_array($resultado_ger);
                                                                                $nomegerente_coord = $row_ger[0] ? $row_ger[0] : 'Sem gerente';
                                                                        } else {
                                                                                $nomegerente_coord = 'Sem gerente';
                                                                        }
                                                                
                                                                print"                        
                                                                <tr>
                                                                <td >$matricula_coord</td>
                                                                <td style='white-space: nowrap;'>$nome_coord</td>
                                                                <td >$nomegerente_coord</td>            
                                                                <td>
                                                                <form action='./control/transferirfuncionario.php' method='post'>
                                                                               
                                                                <input type='hidden' name='matricula_coord' value='$matricula_coord'>
                                                                <input type='submit' class='btn btn-sm btn-success' value='Transferir'>
                                                                </form>
                                                                </td>
                                                                </tr>
                                                                ";
                                                                
                                                                }
                                                                ?>
                                                        </tbody>
                                                </table>
                                        </div>
                                </div>
                                <?php endif; ?>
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
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            </div>!-->
                                </div>
                        </div>
                </footer>

        </div>

        <script language="javascript">
                //função para formatar valor do input - moeda
                function formatarMoeda(i) {
                        var v = i.value.replace(/\D/g, '');
                        v = (v / 100).toFixed(2) + '';
                        v = v.replace(".", ",");
                        v = v.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
                        i.value = v;
                }
        </script>


        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"
                crossorigin="anonymous"></script>
        <script src="src/js/scripts.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js"
                crossorigin="anonymous"></script>
        <script src="assets/demo/chart-area-demo.js"></script>
        <script src="assets/demo/chart-bar-demo.js"></script>
        <script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>
        <script src="src/js/datatables-simple-demo.js"></script>
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>

        <script type="text/javascript" charset="utf8"
                src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>

</body>

</html>