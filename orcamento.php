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
    exit;
} elseif ($perfil == '0') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;
$matriculasuper = $_POST['coordenador'] ?? null;

$data = date('Y-m-d');
$useg = date('Y-m-d', strtotime($data . 'last monday'));

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

$sql = "SELECT 
            c.matricula,
            f.nome,
            c.valor         AS saldo,
            c.orcrecebido   AS valrec,

            COALESCE(r.remanejpositivo,0) AS remanejpositivo,
            COALESCE(r.remanejnegativo,0) AS remanejnegativo,
            COALESCE(r.ffrota,0)          AS ffrota

        FROM bdcorp.tbcoord c

        JOIN bdcorp.tbfuncionario f 
            ON c.matricula = f.matricula

        LEFT JOIN (
            SELECT 
                matr_autor,
                SUM(CASE WHEN tipo = 1 THEN valor ELSE 0 END) AS remanejpositivo,
                SUM(CASE WHEN tipo = 0 THEN valor ELSE 0 END) AS remanejnegativo,
                SUM(CASE WHEN tipo = 1 AND perfil_autor = 4 THEN valor ELSE 0 END) AS ffrota
            FROM bdfrota.tbremanejamento
            WHERE data_e_hora BETWEEN '$useg 00:00:00' AND '$data 23:59:59'
            GROUP BY matr_autor
        ) r 
            ON r.matr_autor = c.matricula
        ";

$resultado = app_query($sql) or die(app_db_error());

$coordenadores = [];
while ($row = app_fetch_assoc($resultado)) {
    $remanejpositivo = (float)$row['remanejpositivo'];
    $remanejnegativo = (float)$row['remanejnegativo'];

    $coordenadores[] = [
        'matriculasup' => (string)$row['matricula'],
        'nomesup'      => (string)$row['nome'],
        'saldo'        => (string)round((float)$row['saldo'], 2),
        'valrec'       => (string)round((float)$row['valrec'], 2),
        'saldoremanej' => (string)($remanejpositivo - $remanejnegativo),
        'ffrota'       => str_replace(".", ",", (string)$row['ffrota']),
    ];
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Orçamento Coordenadores" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Orçamento Coordenadores | Portal FFA</title>

    <link href="src/css/styles.css" rel="stylesheet" />
    <!-- Material Symbols -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

    <!-- jQuery, DataTables v2 e Buttons -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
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

    <style>
        html,
        body {
            background-color: #f4f6f9;
            overflow-x: hidden;
        }

        #layoutSidenav_content,
        #layoutSidenav_content main,
        .page-wrapper,
        .page-header-card,
        .card-custom,
        .card-body,
        .row > [class*="col-"] {
            min-width: 0;
            box-sizing: border-box;
        }

        .page-wrapper {
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
        }

        .page-header-card {
            width: 100%;
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: #ffffff;
            border-radius: 12px;
            padding: 1.15rem 1.25rem;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        }

        @media (min-width: 768px) {
            .page-header-card {
                padding: 1.5rem 2rem;
            }
        }

        .card-custom {
            width: 100%;
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            background-color: #ffffff;
        }

        .table thead th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.04em;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
            padding: 0.8rem 0.65rem;
        }

        .table tbody td {
            vertical-align: middle;
            font-size: 0.82rem;
            color: #1e293b;
            padding: 0.65rem;
        }

        .badge-code {
            background-color: #e2e8f0;
            color: #1e293b;
            font-weight: 600;
            padding: 0.28em 0.55em;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.8rem;
            display: inline-block;
        }

        .ivalor-desktop {
            width: 110px !important;
            font-size: 0.82rem;
            text-align: right;
            font-weight: 600;
        }

        .btn-icon-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.35rem 0.6rem;
            border-radius: 8px;
        }

        .btn-icon-action .material-symbols-outlined {
            font-size: 18px;
        }

        /* Cards para telas menores (< 992px) */
        .mobile-coord-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background-color: #ffffff;
            padding: 1rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }

        .metric-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.5rem 0.65rem;
            height: 100%;
        }

        .metric-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #64748b;
            font-weight: 600;
            display: block;
            margin-bottom: 2px;
        }

        .metric-value {
            font-size: 0.88rem;
            font-weight: 700;
            color: #0f172a;
        }

        .mobile-touch-input {
            min-height: 44px;
            font-size: 1rem;
            font-weight: 600;
            text-align: right;
        }

        .mobile-touch-btn {
            min-height: 44px;
            font-weight: 600;
            font-size: 0.9rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
        }

        @media (max-width: 575.98px) {
            .page-header-card h1 {
                font-size: 1.25rem;
            }

            .header-period-badge {
                width: 100%;
                text-align: center;
                display: block;
            }
        }
    </style>

    <script>
        function formatarMoeda(i) {
            var v = i.value.replace(/\D/g, '');
            if (v === '') {
                i.value = '';
                return;
            }
            v = (parseInt(v, 10) / 100).toFixed(2) + '';
            v = v.replace('.', ',');
            v = v.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
            i.value = v;
        }
    </script>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

    <!-- nav -->
    <?php include "menu.php"; ?>

    <div id="layoutSidenav_content">

        <main class="mb-4">
            <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
                <div class="page-wrapper">

                    <!-- Cabeçalho -->
                    <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
                        <div>
                            <h1 class="h3 mb-1 fw-bold">
                                <i class="fas fa-wallet me-2"></i>Orçamento Coordenadores
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Acompanhe saldos, remanejamentos e fundos de frota dos coordenadores e distribua novos valores.
                            </p>
                        </div>
                        <div>
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-period-badge">
                                <i class="fas fa-calendar-week text-primary me-1"></i>
                                Período: <strong><?= date('d/m/Y', strtotime($useg)) ?></strong> a <strong><?= date('d/m/Y', strtotime($data)) ?></strong>
                            </span>
                        </div>
                    </div>

                    <!-- VISÃO MOBILE (< 992px) -->
                    <div class="d-lg-none">
                        <div class="card card-custom mb-3">
                            <div class="card-body p-3">
                                <label for="mobileSearchCoord" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                                    Buscar coordenador
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                                    <input type="search" id="mobileSearchCoord" class="form-control mobile-touch-input text-start" placeholder="Nome ou matrícula...">
                                </div>
                            </div>
                        </div>

                        <?php if (empty($coordenadores)): ?>
                            <div class="card card-custom">
                                <div class="card-body p-4 text-center text-muted">
                                    Nenhum coordenador encontrado.
                                </div>
                            </div>
                        <?php else: ?>
                            <div id="mobileCoordList" class="d-flex flex-column gap-3">
                                <?php foreach ($coordenadores as $coord):
                                    $matSup   = htmlspecialchars($coord['matriculasup'], ENT_QUOTES, 'UTF-8');
                                    $nomeSup  = htmlspecialchars($coord['nomesup'], ENT_QUOTES, 'UTF-8');
                                    $saldo    = htmlspecialchars($coord['saldo'], ENT_QUOTES, 'UTF-8');
                                    $valRec   = htmlspecialchars($coord['valrec'], ENT_QUOTES, 'UTF-8');
                                    $sldRem   = htmlspecialchars($coord['saldoremanej'], ENT_QUOTES, 'UTF-8');
                                    $ffrota   = htmlspecialchars($coord['ffrota'], ENT_QUOTES, 'UTF-8');
                                ?>
                                    <div class="mobile-coord-card" data-search="<?= mb_strtolower("$matSup $nomeSup", 'UTF-8') ?>">
                                        <div class="mb-3">
                                            <div class="fw-bold text-dark fs-6"><?= $nomeSup ?></div>
                                            <span class="badge-code mt-1"><?= $matSup ?></span>
                                        </div>

                                        <div class="row g-2 mb-3">
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Saldo</span>
                                                    <span class="metric-value">R$ <?= $saldo ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Total Orçamento</span>
                                                    <span class="metric-value">R$ <?= $valRec ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Sld. Remanejamento</span>
                                                    <span class="metric-value">R$ <?= $sldRem ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Fd. Frota</span>
                                                    <span class="metric-value">R$ <?= $ffrota ?></span>
                                                </div>
                                            </div>
                                        </div>

                                        <form action="./control/frotacoorddist.php" method="post" class="m-0">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Valor a enviar</label>
                                            <div class="input-group">
                                                <span class="input-group-text">R$</span>
                                                <input type="text" inputmode="numeric" class="form-control mobile-touch-input ivalor" placeholder="0,00" name="valor" onkeyup="formatarMoeda(this);">
                                                <button class="btn btn-success mobile-touch-btn px-3" type="submit" title="Enviar">
                                                    <span class="material-symbols-outlined">done</span>
                                                    Enviar
                                                </button>
                                            </div>
                                            <input type="hidden" name="matriculasup" value="<?= $matSup ?>">
                                            <input class="tipocota" type="hidden" name="tipocota" value="orcdist">
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- VISÃO DESKTOP (>= 992px) -->
                    <div class="card card-custom d-none d-lg-block">
                        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark">
                                <i class="fas fa-table text-secondary me-2"></i>Orçamento por Coordenador
                            </span>
                        </div>

                        <div class="card-body p-4">
                            <div id="containertab" class="table-responsive">
                                <table id="datatablesSimple" class="table table-hover align-middle w-100" style="font-size: 12px;">
                                    <thead>
                                        <tr>
                                            <th class="text-nowrap">Matrícula</th>
                                            <th class="text-nowrap">Nome</th>
                                            <th>Saldo</th>
                                            <th>Total Orçamento</th>
                                            <th>Sld. Remanejamento</th>
                                            <th>Fd. Frota</th>
                                            <th class="text-nowrap">Enviar</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($coordenadores as $coord):
                                            $matSup   = htmlspecialchars($coord['matriculasup'], ENT_QUOTES, 'UTF-8');
                                            $nomeSup  = htmlspecialchars($coord['nomesup'], ENT_QUOTES, 'UTF-8');
                                            $saldo    = htmlspecialchars($coord['saldo'], ENT_QUOTES, 'UTF-8');
                                            $valRec   = htmlspecialchars($coord['valrec'], ENT_QUOTES, 'UTF-8');
                                            $sldRem   = htmlspecialchars($coord['saldoremanej'], ENT_QUOTES, 'UTF-8');
                                            $ffrota   = htmlspecialchars($coord['ffrota'], ENT_QUOTES, 'UTF-8');
                                        ?>
                                            <tr>
                                                <td class="text-nowrap"><span class="badge-code"><?= $matSup ?></span></td>
                                                <td class="fw-semibold text-nowrap"><?= $nomeSup ?></td>
                                                <td class="text-nowrap">R$ <?= $saldo ?></td>
                                                <td class="text-nowrap">R$ <?= $valRec ?></td>
                                                <td class="text-nowrap">R$ <?= $sldRem ?></td>
                                                <td class="text-nowrap">R$ <?= $ffrota ?></td>
                                                <td>
                                                    <form action="./control/frotacoorddist.php" method="post" class="m-0">
                                                        <div class="input-group input-group-sm">
                                                            <span class="input-group-text">R$</span>
                                                            <input type="text" class="form-control ivalor ivalor-desktop" placeholder="0,00" name="valor" onkeyup="formatarMoeda(this);">
                                                            <button class="btn btn-outline-success btn-icon-action" type="submit" title="Enviar">
                                                                <span class="material-symbols-outlined">done</span>
                                                            </button>
                                                        </div>
                                                        <input type="hidden" name="matriculasup" value="<?= $matSup ?>">
                                                        <input class="tipocota" type="hidden" name="tipocota" value="orcdist">
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </main>

        <footer class="py-4 bg-white border-top mt-auto">
            <div class="container-fluid px-3 px-md-4">
                <div class="page-wrapper d-flex align-items-center justify-content-between small">
                    <div class="text-muted">Copyright &copy; FFA Infraestrutura <?= date('Y') ?></div>
                </div>
            </div>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"
        crossorigin="anonymous"></script>
    <script src="src/js/scripts.js"></script>

    <script>
        $(document).ready(function () {
            $('#mobileSearchCoord').on('input', function () {
                var termo = $(this).val().toLowerCase().trim();
                $('#mobileCoordList .mobile-coord-card').each(function () {
                    var texto = $(this).data('search') || '';
                    $(this).toggle(texto.indexOf(termo) !== -1);
                });
            });

            if (typeof DataTable === 'function') {
                new DataTable('#datatablesSimple', {
                    scrollX: true,
                    order: [[1, 'asc']],
                    columnDefs: [
                        { orderable: false, targets: 6 }
                    ],
                    layout: {
                        topStart: {
                            buttons: ['excel']
                        }
                    },
                    language: {
                        decimal: ",",
                        emptyTable: "Nenhum registro encontrado.",
                        info: "Mostrando de _START_ até _END_ de _TOTAL_ registros",
                        infoEmpty: "Mostrando 0 até 0 de 0 registros",
                        infoFiltered: "(filtrado de _MAX_ registros no total)",
                        thousands: ".",
                        lengthMenu: "Exibir _MENU_ registros",
                        loadingRecords: "Carregando...",
                        processing: "Processando...",
                        search: "Buscar:",
                        zeroRecords: "Nenhum resultado encontrado",
                        paginate: {
                            first: "Primeira",
                            last: "Última",
                            next: "Próxima",
                            previous: "Anterior"
                        }
                    }
                });
            } else {
                console.error('DataTable v2 não carregou corretamente.');
            }
        });
    </script>

</body>

</html>