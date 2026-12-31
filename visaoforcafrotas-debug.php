<?php
// Cópia temporária de diagnóstico da escolha de operadora.
$diagnosticoOperadoras = [];
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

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

include "conecta.php";
include_once "./func/log.php";
include_once "./func/consultacartao.php";
header("Content-type: text/html; charset=utf-8");

$matsup = trim((string)($_POST['mattec'] ?? ''));

$sqlEmp = "SELECT codempresa FROM bdcorp.tbfuncionario WHERE matricula = '$matricula' LIMIT 1";
$resEmp = app_query($sqlEmp) or die(app_db_error());
$rowEmp = app_fetch_array($resEmp);
$codempresa = $rowEmp[0] ?? null;

// Lista de supervisores para o Select2
$sqlSupList = "SELECT 
                    s.matricula,
                    f.nome,
                    ROUND(COALESCE(s.valor, 0), 2) AS saldo_sup
               FROM bdcorp.tbsupervisor s
               JOIN bdcorp.tbfuncionario f
                 ON s.matricula = f.matricula
               WHERE COALESCE(f.status, '') <> 'demitido'
               ORDER BY f.nome ASC";
$resSupList = app_query($sqlSupList) or die(app_db_error());

$supervisores = [];
while ($supRow = app_fetch_assoc($resSupList)) {
    $supervisores[] = [
        'matricula' => (string)$supRow['matricula'],
        'nome'      => (string)$supRow['nome'],
        'saldo_sup' => str_replace('.', ',', (string)$supRow['saldo_sup']),
    ];
}

// Saldo do supervisor selecionado
$saldosup = '0,00';
$nomeSupSelecionado = '';
$idtbsupervisor = null;
$equipe = [];

if ($matsup !== '') {
    $matsupEscaped = addslashes($matsup);
    $sqlSup = "SELECT 
                    s.idtbsupervisor,
                    ROUND(COALESCE(s.valor, 0), 2) AS valor,
                    f.nome
               FROM bdcorp.tbsupervisor s
               LEFT JOIN bdcorp.tbfuncionario f
                 ON s.matricula = f.matricula
               WHERE s.matricula = '$matsupEscaped'
               LIMIT 1";
    $resSup = app_query($sqlSup) or die(app_db_error());
    $rowSup = app_fetch_assoc($resSup);

    if ($rowSup) {
        $idtbsupervisor = $rowSup['idtbsupervisor'];
        $saldosup = str_replace('.', ',', (string)($rowSup['valor'] ?? 0));
        $nomeSupSelecionado = (string)($rowSup['nome'] ?? '');
    }

    if (!empty($idtbsupervisor)) {
        $idtbsupervisorEscaped = addslashes((string)$idtbsupervisor);
        $sqlEquipe = "SELECT 
                        a.matricula,
                        b.nome,
                        b.codempresa,
                        s.totalextra,
                        s.idtbsaldo,
                        v.placa
                      FROM bdcorp.tbusuario a
                      JOIN bdcorp.tbfuncionario b 
                        ON a.matricula = b.matricula
                      LEFT JOIN (
                        SELECT s1.matricula, s1.totalextra, s1.idtbsaldo
                        FROM bdfrota.tbsaldo s1
                        INNER JOIN (
                            SELECT matricula, MAX(data) AS max_data
                            FROM bdfrota.tbsaldo
                            GROUP BY matricula
                        ) s2 
                            ON s1.matricula = s2.matricula 
                            AND s1.data = s2.max_data
                      ) s 
                        ON s.matricula = a.matricula
                      LEFT JOIN bdfrota.tbveiculo v 
                        ON v.matcond = a.matricula
                      WHERE 
                        a.idtbsupervisor = '$idtbsupervisorEscaped'
                        AND a.perfil = 0
                        AND b.status <> 'demitido'
                      ORDER BY b.nome ASC";

        $resEquipe = app_query($sqlEquipe) or die(app_db_error());

        while ($rowEq = app_fetch_assoc($resEquipe)) {
            $matriculatec = (string)$rowEq['matricula'];
            $nometec = (string)$rowEq['nome'];
            $codemptec = $rowEq['codempresa'];
            $totalextra = str_replace('.', ',', (string)round((float)($rowEq['totalextra'] ?? 0), 2));
            $placaRaw = trim((string)($rowEq['placa'] ?? ''));

            if ($placaRaw !== '') {
                $placaExibicao = $placaRaw;
                $saldocartao = (string)consultacartao(1, $placaRaw); // Temporário: sempre TicketLog.
                $diagnosticoOperadoras[] = ['placa' => $placaRaw, 'codempresa' => $codemptec, 'valecard_antes' => ($codemptec == 2), 'saldo' => $saldocartao];
            } else {
                $placaExibicao = 'Sem placa';
                $saldocartao = '0,00';
            }

            $equipe[] = [
                'matricula'   => $matriculatec,
                'nome'        => $nometec,
                'placa'       => $placaExibicao,
                'saldocartao' => $saldocartao,
                'totalextra'  => $totalextra,
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Visão Força SUP" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Visão Força SUP | Portal FFA</title>

    <link href="src/css/styles.css" rel="stylesheet" />
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

    <!-- jQuery, DataTables (Bootstrap 5) e Select2 -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" />
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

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

        .form-label {
            font-weight: 600;
            font-size: 0.88rem;
            color: #1e293b;
            margin-bottom: 0.4rem;
        }

        /* Ajuste visual do Select2 para combinar com Bootstrap 5 */
        .select2-container {
            width: 100% !important;
        }

        .select2-container--default .select2-selection--single {
            min-height: 44px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            display: flex;
            align-items: center;
            padding: 0 0.75rem;
            background-color: #ffffff;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            padding-left: 0;
            padding-right: 1.5rem;
            color: #1e293b;
            font-size: 0.92rem;
            font-weight: 500;
            line-height: 1.3;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 42px;
            right: 8px;
        }

        .select2-dropdown {
            border-color: #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.1);
        }

        .mobile-touch-input {
            min-height: 44px;
            font-size: 1rem;
        }

        .mobile-touch-btn {
            min-height: 44px;
            font-weight: 600;
            font-size: 0.92rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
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

        .badge-placa {
            background-color: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            font-weight: 700;
            padding: 0.25em 0.55em;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.8rem;
            display: inline-block;
        }

        .mobile-eq-card {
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

        @media (max-width: 575.98px) {
            .page-header-card h1 {
                font-size: 1.25rem;
            }

            .header-saldo-badge {
                width: 100%;
                text-align: center;
                display: block;
            }

            .filter-submit-btn {
                width: 100%;
            }
        }
    </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

    <!-- nav -->
    <?php include "menu.php"; ?>

    <div id="layoutSidenav_content">

        <main class="mb-4">
            <section class="container-fluid px-4 pt-3" aria-label="Diagnóstico da operadora">
                <div class="alert alert-warning">
                    <strong>Cópia de diagnóstico — consulta forçada para TicketLog (parâmetro 1).</strong>
                    A regra anterior era <code>codempresa == 2</code>: verdadeira usava Valecard; falsa usava TicketLog.
                    A escolha da operadora não confirma que o cartão se comunicou com a API.
                </div>
                <div class="table-responsive mb-3"><table class="table table-sm table-bordered bg-white">
                    <thead><tr><th>Placa</th><th>codempresa</th><th>Condição anterior (== 2)</th><th>Operadora anterior</th><th>Consulta atual</th><th>Retorno</th></tr></thead>
                    <tbody>
                    <?php foreach ($diagnosticoOperadoras as $diagnostico): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)$diagnostico['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(var_export($diagnostico['codempresa'], true), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $diagnostico['valecard_antes'] ? 'Verdadeira' : 'Falsa' ?></td>
                            <td><?= $diagnostico['valecard_antes'] ? 'Valecard' : 'TicketLog' ?></td>
                            <td>TicketLog (parâmetro 1)</td>
                            <td><?= htmlspecialchars((string)$diagnostico['saldo'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$diagnosticoOperadoras): ?><tr><td colspan="6">Nenhuma placa consultada neste carregamento. Aplique os filtros da tela.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </section>

            <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
                <div class="page-wrapper">

                    <!-- Cabeçalho -->
                    <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
                        <div>
                            <h1 class="h3 mb-1 fw-bold">
                                <i class="fas fa-users-cog me-2"></i>Visão Força SUP
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Selecione um supervisor para consultar o saldo disponível e os cartões/orçamentos da equipe.
                            </p>
                        </div>
                        <div>
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-saldo-badge">
                                <i class="fas fa-wallet text-primary me-1"></i>
                                Saldo Supervisor: <strong>R$ <?= htmlspecialchars($saldosup, ENT_QUOTES, 'UTF-8') ?></strong>
                            </span>
                        </div>
                    </div>

                    <!-- Card de Filtro com Select2 -->
                    <div class="card card-custom mb-3 mb-md-4">
                        <div class="card-header bg-white border-bottom py-3 px-4">
                            <span class="fw-bold text-dark">
                                <i class="fas fa-filter text-primary me-2"></i>Selecionar Supervisor
                            </span>
                        </div>

                        <div class="card-body p-3 p-md-4">
                            <form id="mainForm" action="./visaoforcafrotas-debug.php" method="post">
                                <div class="row g-3 align-items-end">
                                    <div class="col-12 col-md-8 col-lg-6">
                                        <label for="selectSupervisor" class="form-label">
                                            Supervisor (Nome ou Matrícula) <span class="text-danger">*</span>
                                        </label>
                                        <select id="selectSupervisor" name="mattec" class="form-select" required>
                                            <option value="">Digite o nome ou matrícula do supervisor...</option>
                                            <?php foreach ($supervisores as $sup):
                                                $matOption = htmlspecialchars($sup['matricula'], ENT_QUOTES, 'UTF-8');
                                                $nomeOption = htmlspecialchars($sup['nome'], ENT_QUOTES, 'UTF-8');
                                                $selected = ($matsup !== '' && $matsup === $sup['matricula']) ? 'selected' : '';
                                            ?>
                                                <option value="<?= $matOption ?>" <?= $selected ?>>
                                                    <?= $nomeOption ?> (<?= $matOption ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-4 col-lg-3">
                                        <button type="submit" class="btn btn-success mobile-touch-btn filter-submit-btn px-4">
                                            <i class="fas fa-search"></i> Filtrar
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Card de Resultados -->
                    <div class="card card-custom">
                        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                            <span class="fw-bold text-dark">
                                <i class="fas fa-table text-secondary me-2"></i>
                                <?php if ($matsup !== '' && $nomeSupSelecionado !== ''): ?>
                                    Equipe de <?= htmlspecialchars($nomeSupSelecionado, ENT_QUOTES, 'UTF-8') ?>
                                <?php else: ?>
                                    Condutores e Saldos da Equipe
                                <?php endif; ?>
                            </span>
                            <span class="badge bg-secondary-subtle text-dark border">
                                Saldo Supervisor: R$ <?= htmlspecialchars($saldosup, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="card-body p-3 p-md-4">
                            <?php if ($matsup === ''): ?>
                                <div class="text-center text-muted py-4">
                                    Selecione um supervisor acima e clique em <strong>Filtrar</strong> para visualizar os dados.
                                </div>
                            <?php else: ?>

                                <!-- VISÃO MOBILE (< 992px) -->
                                <div class="d-lg-none">
                                    <div class="mb-3">
                                        <label for="mobileSearchEquipe" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                                            Buscar na equipe
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                                            <input type="search" id="mobileSearchEquipe" class="form-control mobile-touch-input" placeholder="Nome, matrícula ou placa...">
                                        </div>
                                    </div>

                                    <?php if (empty($equipe)): ?>
                                        <div class="text-center text-muted py-4">
                                            Nenhum registro encontrado para este supervisor.
                                        </div>
                                    <?php else: ?>
                                        <div id="mobileEquipeList" class="d-flex flex-column gap-3">
                                            <?php foreach ($equipe as $tec):
                                                $matTec   = htmlspecialchars($tec['matricula'], ENT_QUOTES, 'UTF-8');
                                                $nomeTec  = htmlspecialchars($tec['nome'], ENT_QUOTES, 'UTF-8');
                                                $placaTec = htmlspecialchars($tec['placa'], ENT_QUOTES, 'UTF-8');
                                                $sldCart  = htmlspecialchars($tec['saldocartao'], ENT_QUOTES, 'UTF-8');
                                                $totExtra = htmlspecialchars($tec['totalextra'], ENT_QUOTES, 'UTF-8');
                                            ?>
                                                <div class="mobile-eq-card" data-search="<?= mb_strtolower("$matTec $nomeTec $placaTec", 'UTF-8') ?>">
                                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                                        <div>
                                                            <div class="fw-bold text-dark fs-6"><?= $nomeTec ?></div>
                                                            <span class="badge-code mt-1"><?= $matTec ?></span>
                                                        </div>
                                                        <span class="badge-placa"><?= $placaTec ?></span>
                                                    </div>

                                                    <div class="row g-2">
                                                        <div class="col-6">
                                                            <div class="metric-box">
                                                                <span class="metric-label">Saldo Cartão</span>
                                                                <span class="metric-value">R$ <?= $sldCart ?></span>
                                                            </div>
                                                        </div>
                                                        <div class="col-6">
                                                            <div class="metric-box">
                                                                <span class="metric-label">Total Orçamento</span>
                                                                <span class="metric-value">R$ <?= $totExtra ?></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- VISÃO DESKTOP (>= 992px) -->
                                <div class="d-none d-lg-block">
                                    <div class="table-responsive">
                                        <table id="datatablesSimple" class="table table-bordered table-hover align-middle w-100" style="font-size: 12px;">
                                            <thead>
                                                <tr>
                                                    <th>Matrícula</th>
                                                    <th>Nome</th>
                                                    <th>Placa</th>
                                                    <th>Saldo</th>
                                                    <th>Total Orçamento</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($equipe as $tec):
                                                    $matTec   = htmlspecialchars($tec['matricula'], ENT_QUOTES, 'UTF-8');
                                                    $nomeTec  = htmlspecialchars($tec['nome'], ENT_QUOTES, 'UTF-8');
                                                    $placaTec = htmlspecialchars($tec['placa'], ENT_QUOTES, 'UTF-8');
                                                    $sldCart  = htmlspecialchars($tec['saldocartao'], ENT_QUOTES, 'UTF-8');
                                                    $totExtra = htmlspecialchars($tec['totalextra'], ENT_QUOTES, 'UTF-8');
                                                ?>
                                                    <tr>
                                                        <td class="text-nowrap"><span class="badge-code"><?= $matTec ?></span></td>
                                                        <td class="fw-semibold text-nowrap"><?= $nomeTec ?></td>
                                                        <td class="text-nowrap"><span class="badge-placa"><?= $placaTec ?></span></td>
                                                        <td class="text-nowrap">R$ <?= $sldCart ?></td>
                                                        <td class="text-nowrap">R$ <?= $totExtra ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                            <?php endif; ?>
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
            if (typeof $.fn.select2 === 'function') {
                $('#selectSupervisor').select2({
                    placeholder: 'Digite o nome ou matrícula do supervisor...',
                    allowClear: true,
                    width: '100%',
                    language: {
                        noResults: function () {
                            return 'Nenhum supervisor encontrado';
                        },
                        searching: function () {
                            return 'Buscando...';
                        }
                    }
                });
            }

            $('#mobileSearchEquipe').on('input', function () {
                var termo = $(this).val().toLowerCase().trim();
                $('#mobileEquipeList .mobile-eq-card').each(function () {
                    var texto = $(this).data('search') || '';
                    $(this).toggle(texto.indexOf(termo) !== -1);
                });
            });

            if (typeof $.fn.DataTable === 'function' && $('#datatablesSimple').length) {
                $('#datatablesSimple').DataTable({
                    scrollX: true,
                    pageLength: 15,
                    lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Todos"]],
                    order: [[1, 'asc']],
                    language: {
                        decimal: ",",
                        emptyTable: "Nenhum registro encontrado para este supervisor.",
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
            }
        });
    </script>

</body>

</html>