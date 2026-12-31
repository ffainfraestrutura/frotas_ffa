<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];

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

$actionPost = isset($_POST["action"]) ? trim((string)$_POST["action"]) : 'td';

if (app_strftime('%A') == "domingo") {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d');
} elseif (app_strftime('%A') == "segunda") {
    $segunda = date('Y-m-d');
    $domingo = date('Y-m-d', strtotime('next sunday'));
} else {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d', strtotime('next sunday'));
}

include "conecta.php";
include_once "./func/log.php";
include 'conecta05.php';
header("Content-type: text/html; charset=utf-8");

// Processa ações POST antes de consultar a lista
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $acaoForm = trim((string)$_POST['action']);
    $placaForm = strtoupper(trim((string)($_POST['placa'] ?? '')));

    if ($acaoForm === 'editar' && $placaForm !== '' && isset($_POST['valor'])) {
        $valorEdit = (float)$_POST['valor'];

        $stmt = app_prepare_strict(
            $conexao05,
            "UPDATE bdfrota.tbcotafixa SET valor = ? WHERE placa = ?"
        );
        app_stmt_bind_param($stmt, "ds", $valorEdit, $placaForm);

        if (app_stmt_execute($stmt)) {
            app_stmt_close($stmt);
            echo "<script>alert('Cota atualizada com sucesso!');window.location.href='cotafixa.php';</script>";
            exit;
        } else {
            app_stmt_close($stmt);
            echo "<script>alert('Erro ao atualizar');</script>";
        }
    } elseif ($acaoForm === 'adicionar' && $placaForm !== '') {
        $matriculaAdd = trim((string)($_POST['matricula'] ?? ''));
        $nomeAdd = trim((string)($_POST['nome'] ?? ''));
        $valorAdd = (float)($_POST['valor'] ?? 0);

        $stmt = app_prepare_strict(
            $conexao05,
            "INSERT INTO bdfrota.tbcotafixa (placa, matricula, nome, valor) VALUES (?, ?, ?, ?)"
        );
        app_stmt_bind_param($stmt, "sssd", $placaForm, $matriculaAdd, $nomeAdd, $valorAdd);

        if (app_stmt_execute($stmt)) {
            app_stmt_close($stmt);
            echo "<script>alert('Cota adicionada com sucesso!');window.location.href='cotafixa.php';</script>";
            exit;
        } else {
            app_stmt_close($stmt);
            echo "<script>alert('Erro ao adicionar cota');</script>";
        }
    } elseif ($acaoForm === 'remover' && $placaForm !== '') {
        $stmt = app_prepare_strict(
            $conexao05,
            "DELETE FROM bdfrota.tbcotafixa WHERE placa = ?"
        );
        app_stmt_bind_param($stmt, "s", $placaForm);

        if (app_stmt_execute($stmt)) {
            app_stmt_close($stmt);
            echo "<script>alert('Registro excluído com sucesso!');window.location.href='cotafixa.php';</script>";
            exit;
        } else {
            app_stmt_close($stmt);
            echo "<script>alert('Erro ao excluir');</script>";
        }
    }
}

$cotas = [];
$queryCotas = "SELECT * FROM bdfrota.tbcotafixa ORDER BY nome ASC, placa ASC";
$resCotas = app_query($conexao05, $queryCotas);

if ($resCotas) {
    while ($row = app_fetch_array($resCotas)) {
        $cotas[] = [
            'placa'     => (string)($row['placa'] ?? ''),
            'matricula' => (string)($row['matricula'] ?? ''),
            'nome'      => (string)($row['nome'] ?? ''),
            'valor'     => (string)($row['valor'] ?? 0),
        ];
    }
}

app_db_close($conexao05);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Cota Fixa" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Cota Fixa | Portal FFA</title>

    <link href="src/css/styles.css" rel="stylesheet" />
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

    <!-- jQuery e DataTables (Bootstrap 5) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" />
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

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
            margin-bottom: 0.35rem;
        }

        .mobile-touch-input {
            min-height: 44px;
            font-size: 0.95rem;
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

        .table thead th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.04em;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
            padding: 0.75rem 0.6rem;
        }

        .table tbody td {
            vertical-align: middle;
            font-size: 0.82rem;
            color: #1e293b;
            padding: 0.6rem;
        }

        .badge-code {
            background-color: #e2e8f0;
            color: #1e293b;
            font-weight: 600;
            padding: 0.25em 0.55em;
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

        .badge-valor {
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            font-weight: 700;
            padding: 0.28em 0.6em;
            border-radius: 6px;
            display: inline-block;
            white-space: nowrap;
        }

        .mobile-cota-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background-color: #ffffff;
            padding: 1rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }

        @media (max-width: 575.98px) {
            .page-header-card h1 {
                font-size: 1.25rem;
            }

            .header-count-badge {
                width: 100%;
                text-align: center;
                display: block;
            }
        }
    </style>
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
                                <i class="fas fa-thumbtack me-2"></i>Cota Fixa
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Gerencie as cotas fixas cadastradas por placa, adicione novos registros ou remova itens.
                            </p>
                        </div>
                        <div>
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-count-badge">
                                <i class="fas fa-car text-primary me-1"></i>
                                Registros cadastrados: <strong><?= count($cotas) ?></strong>
                            </span>
                        </div>
                    </div>

                    <!-- Card Principal -->
                    <div class="card card-custom">
                        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <a href="./dashboard.php" class="btn btn-outline-secondary mobile-touch-btn">
                                <i class="fa-solid fa-arrow-left"></i>
                                Voltar para Dashboard
                            </a>
                        </div>

                        <div class="card-body p-3 p-md-4">
                            <ul class="nav nav-tabs mb-3" id="cotafixaTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-semibold" id="lista-tab" data-bs-toggle="tab"
                                        data-bs-target="#lista" type="button" role="tab">
                                        <i class="fas fa-list me-1"></i> Lista de Cotas
                                    </button>
                                </li>

                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-semibold" id="adicionar-tab" data-bs-toggle="tab"
                                        data-bs-target="#adicionar" type="button" role="tab">
                                        <i class="fas fa-plus me-1"></i> Adicionar Cota
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content" id="cotafixaTabsContent">
                                <!-- ABA LISTA DE COTAS -->
                                <div class="tab-pane fade show active" id="lista" role="tabpanel">

                                    <!-- VISÃO MOBILE (< 992px) -->
                                    <div class="d-lg-none">
                                        <div class="mb-3">
                                            <label for="mobileSearchCota" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                                                Buscar cota
                                            </label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                                                <input type="search" id="mobileSearchCota" class="form-control mobile-touch-input" placeholder="Placa, matrícula ou nome...">
                                            </div>
                                        </div>

                                        <?php if (empty($cotas)): ?>
                                            <div class="text-center text-muted py-4">
                                                Nenhuma cota fixa cadastrada.
                                            </div>
                                        <?php else: ?>
                                            <div id="mobileCotaList" class="d-flex flex-column gap-3">
                                                <?php foreach ($cotas as $cota):
                                                    $plSafe  = htmlspecialchars($cota['placa'], ENT_QUOTES, 'UTF-8');
                                                    $matSafe = htmlspecialchars($cota['matricula'], ENT_QUOTES, 'UTF-8');
                                                    $nmSafe  = htmlspecialchars($cota['nome'], ENT_QUOTES, 'UTF-8');
                                                    $vlSafe  = htmlspecialchars($cota['valor'], ENT_QUOTES, 'UTF-8');
                                                ?>
                                                    <div class="mobile-cota-card" data-search="<?= mb_strtolower("$plSafe $matSafe $nmSafe", 'UTF-8') ?>">
                                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                                            <div>
                                                                <div class="fw-bold text-dark fs-6"><?= $nmSafe ?></div>
                                                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                                                    <span class="badge-placa"><?= $plSafe ?></span>
                                                                    <span class="badge-code"><?= $matSafe ?></span>
                                                                </div>
                                                            </div>
                                                            <span class="badge-valor">Cota: <?= $vlSafe ?></span>
                                                        </div>

                                                        <form method="POST" class="mb-2">
                                                            <input type="hidden" name="action" value="editar">
                                                            <input type="hidden" name="placa" value="<?= $plSafe ?>">
                                                            <label class="form-label small text-secondary mb-1">Editar Valor da Cota</label>
                                                            <div class="input-group">
                                                                <input name="valor" type="text" inputmode="numeric" class="form-control mobile-touch-input"
                                                                    placeholder="Nova Cota" oninput="formatCurrency(this)" required>
                                                                <button class="btn btn-primary mobile-touch-btn px-3" type="submit">
                                                                    Enviar
                                                                </button>
                                                            </div>
                                                        </form>

                                                        <form method="POST" class="m-0" onsubmit="return confirm('Tem certeza que deseja excluir?')">
                                                            <input type="hidden" name="action" value="remover">
                                                            <input type="hidden" name="placa" value="<?= $plSafe ?>">
                                                            <button type="submit" class="btn btn-outline-danger w-100 mobile-touch-btn">
                                                                <i class="fas fa-trash-alt"></i> Excluir
                                                            </button>
                                                        </form>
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
                                                        <th>Placa</th>
                                                        <th>Matrícula</th>
                                                        <th>Nome</th>
                                                        <th>Valor</th>
                                                        <th>Editar Cota</th>
                                                        <th>Excluir</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($cotas as $cota):
                                                        $plSafe  = htmlspecialchars($cota['placa'], ENT_QUOTES, 'UTF-8');
                                                        $matSafe = htmlspecialchars($cota['matricula'], ENT_QUOTES, 'UTF-8');
                                                        $nmSafe  = htmlspecialchars($cota['nome'], ENT_QUOTES, 'UTF-8');
                                                        $vlSafe  = htmlspecialchars($cota['valor'], ENT_QUOTES, 'UTF-8');
                                                    ?>
                                                        <tr>
                                                            <td class="text-nowrap"><span class="badge-placa"><?= $plSafe ?></span></td>
                                                            <td class="text-nowrap"><span class="badge-code"><?= $matSafe ?></span></td>
                                                            <td class="fw-semibold"><?= $nmSafe ?></td>
                                                            <td class="text-nowrap"><span class="badge-valor"><?= $vlSafe ?></span></td>
                                                            <td class="col-md-3">
                                                                <form method="POST" class="input-group input-group-sm m-0">
                                                                    <input type="hidden" name="action" value="editar">
                                                                    <input type="hidden" name="placa" value="<?= $plSafe ?>">

                                                                    <input name="valor" type="text" class="form-control"
                                                                        placeholder="Nova Cota"
                                                                        oninput="formatCurrency(this)" required>

                                                                    <button class="btn btn-outline-secondary" type="submit">
                                                                        Enviar
                                                                    </button>
                                                                </form>
                                                            </td>
                                                            <td class="col-md-1 text-nowrap">
                                                                <form method="POST" class="m-0" onsubmit="return confirm('Tem certeza que deseja excluir?')">
                                                                    <input type="hidden" name="action" value="remover">
                                                                    <input type="hidden" name="placa" value="<?= $plSafe ?>">

                                                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                                                        Excluir
                                                                    </button>
                                                                </form>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="mt-3 d-flex justify-content-end">
                                        <button id="btnExportExcel" type="button" class="btn btn-success mobile-touch-btn px-4">
                                            <i class="fas fa-file-excel"></i> Gerar Excel
                                        </button>
                                    </div>
                                </div>

                                <!-- ABA ADICIONAR COTA -->
                                <div class="tab-pane fade" id="adicionar" role="tabpanel">
                                    <form method="POST" class="row g-3 mt-1">
                                        <input type="hidden" name="action" value="adicionar">

                                        <div class="col-12 col-sm-6 col-md-3">
                                            <label for="addPlaca" class="form-label">Placa <span class="text-danger">*</span></label>
                                            <input type="text" id="addPlaca" name="placa" class="form-control mobile-touch-input" style="text-transform: uppercase;" required>
                                        </div>

                                        <div class="col-12 col-sm-6 col-md-3">
                                            <label for="addMatricula" class="form-label">Matrícula <span class="text-danger">*</span></label>
                                            <input type="text" id="addMatricula" name="matricula" class="form-control mobile-touch-input" required>
                                        </div>

                                        <div class="col-12 col-md-4">
                                            <label for="addNome" class="form-label">Nome <span class="text-danger">*</span></label>
                                            <input type="text" id="addNome" name="nome" class="form-control mobile-touch-input" required>
                                        </div>

                                        <div class="col-12 col-md-2">
                                            <label for="addValor" class="form-label">Valor <span class="text-danger">*</span></label>
                                            <input type="text" id="addValor" name="valor" inputmode="numeric" class="form-control mobile-touch-input"
                                                oninput="formatCurrency(this)" required>
                                        </div>

                                        <div class="col-12 pt-2">
                                            <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                                                <i class="fas fa-plus-circle"></i> Adicionar Cota
                                            </button>
                                        </div>
                                    </form>
                                </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="src/js/scripts.js"></script>

    <script>
        function formatCurrency(input) {
            let value = input.value.replace(/\D/g, '');
            if (value.length > 3) {
                value = value.substring(0, 3);
            }
            input.value = value;
        }

        function exportTableToExcel(tableID, filename = '') {
            var dataType = 'application/vnd.ms-excel';
            var originalTable = document.getElementById(tableID);
            if (!originalTable) {
                return;
            }

            var tableClone = originalTable.cloneNode(true);
            var rows = tableClone.querySelectorAll('tr');
            rows.forEach(function (row) {
                var cells = row.querySelectorAll('th, td');
                if (cells.length > 0) {
                    cells[cells.length - 1].remove();
                }
            });

            var tableHTML = '<table border="1">' + tableClone.innerHTML + '</table>';
            var blob = new Blob(["\ufeff", tableHTML], { type: dataType + ';charset=utf-8;' });
            var downloadLink = document.createElement("a");

            downloadLink.href = URL.createObjectURL(blob);
            downloadLink.download = filename ? filename + '.xls' : 'excel_data.xls';

            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }

        $(document).ready(function () {
            $('#mobileSearchCota').on('input', function () {
                var termo = $(this).val().toLowerCase().trim();
                $('#mobileCotaList .mobile-cota-card').each(function () {
                    var texto = $(this).data('search') || '';
                    $(this).toggle(texto.indexOf(termo) !== -1);
                });
            });

            if (typeof $.fn.DataTable === 'function') {
                $('#datatablesSimple').DataTable({
                    scrollX: true,
                    pageLength: 15,
                    lengthMenu: [[10, 15, 50, 100, 500, -1], [10, 15, 50, 100, 500, "Todos"]],
                    order: [[2, 'asc']],
                    columnDefs: [
                        { orderable: false, targets: [4, 5] }
                    ],
                    language: {
                        decimal: ",",
                        emptyTable: "Nenhuma cota fixa cadastrada.",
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

            var btnExcel = document.getElementById('btnExportExcel');
            if (btnExcel) {
                btnExcel.addEventListener('click', function () {
                    exportTableToExcel('datatablesSimple', 'excel_saldo_veiculo');
                });
            }
        });
    </script>
</body>

</html>