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
} elseif ($perfil <> '3') {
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

$sql = "SELECT codempresa FROM bdcorp.tbfuncionario WHERE matricula='$matricula'; ";
$resultado = app_query($sql) or die(app_db_error());
$row = app_fetch_array($resultado);
$codempresa = $row[0];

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

                <h1 class="h1 pt-2 pb-2"> Visão Força - Gerente </h1>

                <?php
                // Buscar saldo do gerente
                $sql_saldo = "SELECT valor FROM bdcorp.tbgerente WHERE matricula = '$matricula'";
                $resultado_saldo = app_query($sql_saldo) or die(app_db_error());
                $row_saldo = app_fetch_array($resultado_saldo);
                $saldo_gerente = $row_saldo[0];
                ?>
                
                <h6 class="mb-3">Saldo Gerente: R$ <?php echo number_format($saldo_gerente, 2, ',', '.'); ?></h6>

                <?php
                // Buscar dados do gerente logado da tabela bdcorp.tbgerente
                $sql = "SELECT g.idtbgerente, g.matricula, f.nome 
                        FROM bdcorp.tbgerente g
                        JOIN bdcorp.tbfuncionario f ON g.matricula = f.matricula
                        WHERE g.matricula = '$matricula'";
                $resultado = app_query($sql) or die(app_db_error());
                $row = app_fetch_array($resultado);
                $idtbgerente = $row[0];
                $matricula_gerente = $row[1];
                $nome_gerente = $row[2];
                
                // Pega o coordenador e supervisor selecionados via GET
                $coordenador_selecionado = isset($_GET['coordenador']) ? $_GET['coordenador'] : '';
                $supervisor_selecionado = isset($_GET['supervisor']) ? $_GET['supervisor'] : '';
                ?>

                <!--div tabela gerente-->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-user-tie"></i>
                        Informações do Gerente
                    </div>

                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Matrícula</th>
                                    <th>Nome do Gerente</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style='white-space: nowrap;'><?php echo $matricula; ?></td>
                                    <td style='white-space: nowrap;'><?php echo $nome; ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Seletor de Coordenador -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <i class="fas fa-filter me-1"></i>
                        Selecionar Coordenador
                    </div>
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-8">
                                    <label for="coordenadorSelect" class="form-label">Coordenador:</label>
                                    <select class="form-select" id="coordenadorSelect" name="coordenador">
                                        <option value="">Selecione um coordenador...</option>
                                        <?php
                                        // Buscar coordenadores vinculados ao gerente que tenham pelo menos um supervisor ativo
                                        $sql_coord = "SELECT DISTINCT c.idtbcoordenador, c.matricula, f.nome
                                                      FROM bdcorp.tbcoord c
                                                      JOIN bdcorp.tbfuncionario f ON c.matricula = f.matricula
                                                      WHERE c.idtbgerente = '$idtbgerente'
                                                      AND UPPER(TRIM(f.status)) = 'ATIVO'
                                                      AND EXISTS (
                                                          SELECT 1 
                                                          FROM bdcorp.tbsupervisor s
                                                          JOIN bdcorp.tbfuncionario fs ON s.matricula = fs.matricula
                                                          WHERE s.idtbcoordenador = c.idtbcoordenador
                                                          AND UPPER(TRIM(fs.status)) = 'ATIVO'
                                                      )
                                                      ORDER BY f.nome";
                                        $resultado_coord = app_query($sql_coord) or die(app_db_error());
                                        
                                        while($row_coord = app_fetch_array($resultado_coord)) {
                                            $id_coord = $row_coord['idtbcoordenador'];
                                            $mat_coord = $row_coord['matricula'];
                                            $nome_coord = $row_coord['nome'];
                                            
                                            $selected = ($coordenador_selecionado == $id_coord) ? 'selected' : '';
                                            echo "<option value='$id_coord' data-matricula='$mat_coord' $selected>$nome_coord (Mat: $mat_coord)</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-search"></i> Visualizar Supervisores
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($coordenador_selecionado != ''): 
                    // Buscar informações do coordenador selecionado com placa e saldo
                    $sql_coord_info = "SELECT c.matricula, f.nome, c.valor, v.placa
                                       FROM bdcorp.tbcoord c
                                       JOIN bdcorp.tbfuncionario f ON c.matricula = f.matricula
                                       LEFT JOIN bdfrota.tbveiculo v ON f.matricula = v.matcond
                                       WHERE c.idtbcoordenador = '$coordenador_selecionado'
                                       AND UPPER(TRIM(f.status)) = 'ATIVO'";
                    $resultado_coord_info = app_query($sql_coord_info) or die(app_db_error());
                    $row_coord_info = app_fetch_array($resultado_coord_info);
                    $matricula_coordenador = $row_coord_info['matricula'];
                    $nome_coordenador = $row_coord_info['nome'];
                    $saldo_coordenador = $row_coord_info['valor'];
                    $placa_coordenador = $row_coord_info['placa'] ? $row_coord_info['placa'] : 'Sem placa';
                ?>

                <!--div tabela coordenador selecionado-->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <i class="fas fa-user-check"></i>
                        Informações do Coordenador Selecionado
                    </div>

                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Matrícula</th>
                                    <th>Nome do Coordenador</th>
                                    <th>Placa</th>
                                    <th>Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style='white-space: nowrap;'><?php echo $matricula_coordenador; ?></td>
                                    <td style='white-space: nowrap;'><?php echo $nome_coordenador; ?></td>
                                    <td style='white-space: nowrap;'><?php echo $placa_coordenador; ?></td>
                                    <td style='white-space: nowrap;'><?php echo "R$ " . number_format($saldo_coordenador, 2, ',', '.'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Seletor de Supervisor -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <i class="fas fa-filter me-1"></i>
                        Selecionar Supervisor
                    </div>
                    <div class="card-body">
                        <form method="GET" action="">
                            <input type="hidden" name="coordenador" value="<?php echo $coordenador_selecionado; ?>">
                            <div class="row">
                                <div class="col-md-8">
                                    <label for="supervisorSelect" class="form-label">Supervisor:</label>
                                    <select class="form-select" id="supervisorSelect" name="supervisor">
                                        <option value="">Selecione um supervisor...</option>
                                        <?php
                                        // Buscar supervisores vinculados ao coordenador selecionado
                                        $sql_sup = "SELECT DISTINCT s.idtbsupervisor, s.matricula, f.nome, s.valor
                                                    FROM bdcorp.tbsupervisor s
                                                    JOIN bdcorp.tbfuncionario f ON s.matricula = f.matricula
                                                    WHERE s.idtbcoordenador = '$coordenador_selecionado'
                                                    AND UPPER(TRIM(f.status)) = 'ATIVO'
                                                    ORDER BY f.nome";
                                        $resultado_sup = app_query($sql_sup) or die(app_db_error());
                                        
                                        while($row_sup = app_fetch_array($resultado_sup)) {
                                            $id_sup = $row_sup['idtbsupervisor'];
                                            $mat_sup = $row_sup['matricula'];
                                            $nome_sup = $row_sup['nome'];
                                            $saldo_sup = $row_sup['valor'];
                                            
                                            $selected = ($supervisor_selecionado == $id_sup) ? 'selected' : '';
                                            echo "<option value='$id_sup' data-matricula='$mat_sup' data-saldo='$saldo_sup' $selected>$nome_sup (Mat: $mat_sup)</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-search"></i> Visualizar Técnicos
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($supervisor_selecionado != ''): 
                    // Buscar informações do supervisor selecionado com placa
                    $sql_sup_info = "SELECT s.matricula, f.nome, s.valor, v.placa
                                     FROM bdcorp.tbsupervisor s
                                     JOIN bdcorp.tbfuncionario f ON s.matricula = f.matricula
                                     LEFT JOIN bdfrota.tbveiculo v ON f.matricula = v.matcond
                                     WHERE s.idtbsupervisor = '$supervisor_selecionado'
                                     AND UPPER(TRIM(f.status)) = 'ATIVO'";
                    $resultado_sup_info = app_query($sql_sup_info) or die(app_db_error());
                    $row_sup_info = app_fetch_array($resultado_sup_info);
                    $matricula_supervisor = $row_sup_info['matricula'];
                    $nome_supervisor = $row_sup_info['nome'];
                    $saldosup = $row_sup_info['valor'];
                    $placa_supervisor = $row_sup_info['placa'] ? $row_sup_info['placa'] : 'Sem placa';
                ?>

                <!--div tabela supervisor selecionado-->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <i class="fas fa-user-check"></i>
                        Informações do Supervisor Selecionado
                    </div>

                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Matrícula</th>
                                    <th>Nome do Supervisor</th>
                                    <th>Placa</th>
                                    <th>Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style='white-space: nowrap;'><?php echo $matricula_supervisor; ?></td>
                                    <td style='white-space: nowrap;'><?php echo $nome_supervisor; ?></td>
                                    <td style='white-space: nowrap;'><?php echo $placa_supervisor; ?></td>
                                    <td style='white-space: nowrap;'><?php echo "R$ " . number_format($saldosup, 2, ',', '.'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!--div tabela técnicos-->
                <div class="card mb-4">
                    <div class="card-header bg-danger text-white">
                        <i class="fas fa-users"></i>
                        Técnicos Vinculados ao Supervisor: <?php echo $nome_supervisor; ?>
                    </div>

                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Matrícula</th>
                                    <th>Nome do Técnico</th>
                                    <th>Cargo</th>
                                    <th>Placa</th>
                                    <th>Saldo Cartão</th>
                                    <th>Total Orçamento</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php

                                $sql = "SELECT DISTINCT
                                            a.matricula, 
                                            b.nome, 
                                            b.codempresa,
                                            a.perfil
                                        FROM 
                                            bdcorp.tbusuario a
                                        JOIN 
                                            bdcorp.tbfuncionario b ON a.matricula = b.matricula
                                        LEFT JOIN 
                                            bdfrota.tbcondutor c ON a.matricula = c.matricula
                                        WHERE 
                                            a.idtbsupervisor = '$supervisor_selecionado' 
                                            AND a.perfil = 0 
                                            AND UPPER(TRIM(b.status)) = 'ATIVO'
                                        ORDER BY b.nome
                                        ";

                                $resultado = app_query($sql) or die(app_db_error());
                                while ($row = app_fetch_array($resultado)) {
                                    $matriculatec = $row[0];
                                    $nometec = $row[1];
                                    $codemptec = $row[2];
                                    $perfiltec = $row[3];
                                    
                                    // Define o cargo baseado no perfil
                                    if ($perfiltec == 0) {
                                        $cargotec = "Técnico";
                                    } elseif ($perfiltec == 1) {
                                        $cargotec = "Supervisor";
                                    } else {
                                        $cargotec = "Outro";
                                    }

                                    $saldocartao = 0;

                                    $sql2 = "SELECT totalextra, idtbsaldo FROM bdfrota.tbsaldo where matricula = '$matriculatec' order by data desc";
                                    $resultado2 = app_query($sql2) or die(app_db_error());
                                    $row2 = app_fetch_array($resultado2);
                                    $totalextra = $row2[0];
                                    $idtbsaldo = $row2[1];

                                    $sql2 = "SELECT placa FROM bdfrota.tbveiculo where matcond = '$matriculatec'";
                                    $resultado2 = app_query($sql2) or die(app_db_error());
                                    $row2 = app_fetch_array($resultado2);
                                    $placa = $row2[0];

                                    if (app_num_rows($resultado2) >= 1) {
                                        if ($codemptec == 2) {//pesquisar na valecard
                                            $curl = curl_init();
                                            curl_setopt($curl, CURLOPT_URL, 'https://kissapi.valecard.com.br/core/services/frotaCliente/buscarBasedeCartoes');
                                            curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
                                            curl_setopt($curl, CURLOPT_POST, TRUE);
                                            curl_setopt($curl, CURLOPT_HTTPHEADER, array(
                                                'Content-Type: application/json',
                                                'Authorization: Basic NTI0MDczQHdlYlNlcnZpY2U6MDY5NDc=',
                                            ));
                                            curl_setopt($curl, CURLOPT_HEADER, 0);
                                            $body = '{
                                                "contratoCliente" : "524073",
                                                "numeroCartao" : null,
                                                "placa" : "' . $placa . '"
                                            }';

                                            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);

                                            $result = json_decode(curl_exec($curl));

                                            foreach ($result as $itens) {

                                                $statusCartao = $itens->statusCartao;
                                                $saldocartao = $itens->saldo;

                                                if ($statusCartao == 'A') {
                                                    $saldocartao = $itens->saldo;
                                                    $saldocartao = str_replace(".", ",", $saldocartao);


                                                } else {
                                                    $saldocartaov = $statusCartao;
                                                    //$saldocartaov = "Sem cartão vinculado";
                                
                                                }

                                            }

                                        } else {

                                            $curl = curl_init();
                                            curl_setopt($curl, CURLOPT_URL, 'https://srv1.ticketlog.com.br/ticketlog-servicos/ebs/relatorioExtratoSimplificado/search');
                                            curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
                                            curl_setopt($curl, CURLOPT_POST, TRUE);
                                            curl_setopt($curl, CURLOPT_HTTPHEADER, array(
                                                'Content-Type: application/json',
                                                'Accept: application/json',
                                                'Accept-Charset: utf-8',
                                                'Accept-Encoding: gzip',
                                                'Authorization: Basic W09wZXJhZG9yV2ViXWFwcDE4MzA2MjQyNDc6RFhYSm5WejA=',
                                            ));
                                            curl_setopt($curl, CURLOPT_HEADER, 0);
                                            $body = '{
                                            "codigoCliente": 183062,
                                            "codigoProduto": 4,
                                            "numeroCartao": null,
                                            "especieCartao": null,
                                            "numeroMatricula": null,
                                            "nomeCompleto": null,
                                            "placaVeiculo": "' . $placa . '",
                                            "numeroFrota": null,
                                            "codigoTipoFrota": null,
                                            "codigoFamiliaVeiculo": null,
                                            "codigoVeiculoModelo": null,
                                            "codigoCidade": null,
                                            "codigoClienteTCVeiculoResponsavel": null,
                                            "nomeResponsavel": null,
                                            "codigoGrupo": 4,
                                            "codigoTipoCombustivel": null,
                                            "informacoesAdicionais": [
                                                {
                                                "labelIA": null,
                                                "codigoIA": null,
                                                "descricaoIA": null
                                                }
                                            ],
                                            "situacaoCartao": "T",
                                            "ordem": "C",
                                            "quebra": null,
                                            "tipoMotorista": null,
                                            "ativacao": null,
                                            "tipoCartao": null,
                                            "controlaHodometro": null,
                                            "controlaHorimetro": null,
                                            "situacaoVeiculo": null,
                                            "trackOnLine": null
                                            }';

                                            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);

                                            $result = json_decode(curl_exec($curl));

                                            if (count($result->itens)) {

                                                foreach ($result->itens as $itens) {

                                                    $situacao = $itens->situacao;

                                                    if ($situacao == 'A') {
                                                        $saldocartao = $itens->saldo;
                                                        $saldocartao = str_replace(".", ",", $saldocartao);
                                                    }

                                                }
                                            }
                                        }
                                    } else {
                                        $placa = 'Sem placa';
                                        $saldocartao = 0;
                                    }   




                                    print "                        
                            <tr>
                            <td style='white-space: nowrap;'>$matriculatec</td>
                            <td style='white-space: nowrap;'>$nometec</td>
                            <td style='white-space: nowrap;'>$cargotec</td>
                            <td style='white-space: nowrap;'>$placa</td> 
                            <td style='white-space: nowrap;'>R$ $saldocartao</td>
                            <td style='white-space: nowrap;'>$totalextra</td>    
                        </tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php endif; ?>

                <?php endif; ?>

            </div>

        </main>
        <footer class="py-4 bg-light mt-auto">
            <div class="container-fluid px-4">
                <div class="d-flex align-items-center justify-content-between small">
                    <div class="text-muted">Copyright &copy; FFA Infraestrutura</div>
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
