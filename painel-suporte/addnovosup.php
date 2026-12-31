<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
$filial = $_SESSION['filial'];

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;
include "../conecta.php";
include_once "../func/log.php";
header("Content-type: text/html; charset=utf-8");

/*$sql="SELECT ccusto FROM bdcorp.tbfuncionario WHERE matricula='$matricula'";
$resultado = app_query($sql) or die (app_db_error());
$row = app_fetch_array($resultado);
    $ccusto=$row[0];*/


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
    <?php include "./menu.php"; ?>

    <div id="layoutSidenav_content">

        <main style="width: 100%;">

            <div class="container-fluid px-4" style="width: 100%;">

                <h1 class="h1 pt-2 pb-2"> Novo Supervisor </h1>



                <!--div tabela-->
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-table"></i>
                    </div>

                    <div class="card-body">
                        <!--tabela para entrada de dados-->
                        <table class='table table-bordered'>
                            <thead>
                                <tr>
                                    <th>Matrícula</th>
                                    <th>Coordenador</th>
                                    <th>Adicionar</th>
                                </tr>
                            </thead>

                            <tbody>

                                <tr>
                                    <form action='../control/addnovosup.php' method='post'>
                                        <td>
                                            <input type='text' name='matsup' pattern='[0-9]+'
                                                placeholder='Digite a matricula' title='Apenas números são permitidos'
                                                required>
                                        </td>
                                        <td style='white-space: nowrap;'>
                                            <select name='matriculacoord'>
                                                <?php

                                                // Consulta SQL para obter as matrículas dos coordenadores
                                                $sql = "SELECT matricula FROM bdcorp.tbcoord";
                                                $resultado = app_query($sql) or die(app_db_error());
                                                while ($row = app_fetch_array($resultado)) {
                                                    $matcoord = $row["matricula"];

                                                    $sqlaux = "SELECT nome FROM bdcorp.tbfuncionario where matricula = '$matcoord'";
                                                    $resultadoaux = app_query($sqlaux) or die(app_db_error());
                                                    $rowaux = app_fetch_array($resultadoaux);
                                                    $nome = $rowaux[0];

                                                    echo "<option value='" . $matcoord . "'>" . $nome . "</option>";
                                                }
                                                ?>
                                            </select>
                                        </td>
                                        <td>
                                            <input type='submit' class='btn btn-sm btn-success' value='Adicionar'>
                                        </td>
                                    </form>
                                </tr>
                            </tbody>
                        </table>
                    </div>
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js" crossorigin="anonymous"></script>
    <script src="assets/demo/chart-area-demo.js"></script>
    <script src="assets/demo/chart-bar-demo.js"></script>
    <script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>
    <script src="src/js/datatables-simple-demo.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>

    <script type="text/javascript" charset="utf8"
        src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>

</body>

</html>