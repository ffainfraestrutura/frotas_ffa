<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? '';
$filial = $_SESSION['filial'] ?? '';

// Lista de matrículas autorizadas
$matriculas_autorizadas = array('601000', '601004', '004607', '086272');

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"telainicio.php\"</script>";
    exit;
} elseif ($perfil <> '3' and $perfil <> '4' and $perfil <> '5') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"telainicio.php\"</script>";
    exit;
} elseif ($perfil == '4' and !in_array($matricula, $matriculas_autorizadas)) {
    echo "<script language='javascript' type='text/javascript'>alert('Sua matrícula não tem permissão para acessar esta tela');window.location=\"telainicio.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;

include "conecta.php";
include_once "./func/log.php";
include_once "./func/consultacartao.php";
header("Content-type: text/html; charset=utf-8");

$data = date('Y-m-d');
$useg = date('Y-m-d', strtotime($data . 'last monday'));

if ((int) date('w') === 0) {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d');
} elseif ((int) date('w') === 1) {
    $segunda = date('Y-m-d');
    $domingo = date('Y-m-d', strtotime('next sunday'));
} else {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d', strtotime('next sunday'));
}

// Consulta única para alimentar tanto a tabela (desktop) quanto os cards (mobile)
$sql = "SELECT 
            p.matricula,
            p.justificativa,
            ROUND(p.valor,2) AS novoorccomp,
            p.idtbpedidoscoordcota,
            p.data,

            c.valor              AS saldocoord,
            c.totcotaextra,

            f.nome,
            f.codempresa,

            v.placa,

            COALESCE(rp.remanejpositivo,0)  AS remanejpositivo,
            COALESCE(rn.remanejnegativo,0)  AS remanejnegativo,
            COALESCE(ff.ffrota,0)           AS ffrota

        FROM bdfrota.tbpedidoscoordcota p

        JOIN bdcorp.tbcoord c 
            ON p.matricula = c.matricula

        JOIN bdcorp.tbfuncionario f 
            ON p.matricula = f.matricula

        LEFT JOIN bdfrota.tbveiculo v 
            ON v.matcond = p.matricula

        LEFT JOIN (
            SELECT matr_autor, SUM(valor) AS remanejpositivo
            FROM bdfrota.tbremanejamento
            WHERE tipo = 1
            AND data_e_hora BETWEEN :remanej_pos_inicio AND :remanej_pos_fim
            GROUP BY matr_autor
        ) rp 
            ON rp.matr_autor = p.matricula

        LEFT JOIN (
            SELECT matr_autor, SUM(valor) AS remanejnegativo
            FROM bdfrota.tbremanejamento
            WHERE tipo = 0
            AND data_e_hora BETWEEN :remanej_neg_inicio AND :remanej_neg_fim
            GROUP BY matr_autor
        ) rn 
            ON rn.matr_autor = p.matricula

        LEFT JOIN (
            SELECT matricula, SUM(valor) AS ffrota
            FROM bdfrota.tbremanejamento
            WHERE tipo = 1 
            AND perfil_autor = 4
            AND data_e_hora BETWEEN :ffrota_inicio AND :ffrota_fim
            GROUP BY matricula
        ) ff 
            ON ff.matricula = p.matricula

        WHERE p.flag = 0
        ORDER BY p.data DESC
";

$stmt = app_prepare_strict(app_db('FROTAS'), $sql);
$stmt->bindValue(':remanej_pos_inicio', $useg . ' 00:00:00', PDO::PARAM_STR);
$stmt->bindValue(':remanej_pos_fim', $data . ' 23:59:59', PDO::PARAM_STR);
$stmt->bindValue(':remanej_neg_inicio', $useg . ' 00:00:00', PDO::PARAM_STR);
$stmt->bindValue(':remanej_neg_fim', $data . ' 23:59:59', PDO::PARAM_STR);
$stmt->bindValue(':ffrota_inicio', $useg . ' 00:00:00', PDO::PARAM_STR);
$stmt->bindValue(':ffrota_fim', $data . ' 23:59:59', PDO::PARAM_STR);
app_stmt_execute($stmt);

$solicitacoes = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $remanejpositivo = (float)$row['remanejpositivo'];
    $remanejnegativo = (float)$row['remanejnegativo'];

    $solicitacoes[] = [
        'matriculacoord' => (string)$row['matricula'],
        'id'             => (int)$row['idtbpedidoscoordcota'],
        'saldocoord'     => str_replace('.', ',', (string)$row['saldocoord']),
        'dataehora'      => date('d/m/Y H:i', strtotime((string)$row['data'])),
        'nomeCoord'      => (string)$row['nome'],
        'orccomp'        => (string)($row['totcotaextra'] ?? 0),
        'justificativa'  => (string)$row['justificativa'],
        'novoorccomp'    => str_replace('.', ',', (string)$row['novoorccomp']),
        'placa'          => (string)($row['placa'] ?? ''),
        'saldoremanej'   => str_replace('.', ',', (string)($remanejpositivo - $remanejnegativo)),
        'ffrota'         => str_replace('.', ',', (string)$row['ffrota']),
        'saldocartao'    => (string)consultacartao($row['codempresa'], $row['placa']),
    ];
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Aprovar Cota Coordenador" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Aprovar Cota Coordenador | Portal FFA</title>

    <!-- Estilos base e ícones -->
    <link href="src/css/styles.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

    <!-- jQuery e DataTables (Bootstrap 5) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" />
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

    <style>
        /* Evita estouro horizontal e garante alinhamento exato entre header, cards e inputs */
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

        /* Estilos da Tabela Desktop */
        .table thead th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.04em;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
            padding: 0.8rem 0.6rem;
        }

        .table tbody td {
            vertical-align: middle;
            font-size: 0.82rem;
            color: #1e293b;
            padding: 0.65rem 0.6rem;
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

        .badge-solicitacao {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            font-weight: 700;
            padding: 0.3em 0.6em;
            border-radius: 6px;
            white-space: nowrap;
            display: inline-block;
        }

        .justificativa-cell {
            max-width: 220px;
            font-size: 0.78rem;
            color: #475569;
            line-height: 1.35;
        }

        .valor-input-desktop {
            width: 105px !important;
            font-size: 0.82rem;
            text-align: right;
            font-weight: 600;
        }

        .btn-icon-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.35rem 0.55rem;
            border-radius: 8px;
        }

        .btn-icon-action .material-symbols-outlined {
            font-size: 18px;
        }

        /* Estilos dos Cards Mobile */
        .mobile-request-card {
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

        .dataTables_wrapper .dataTables_filter input,
        .dataTables_wrapper .dataTables_length select {
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            font-size: 0.82rem;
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

                    <!-- Cabeçalho (mesma largura exata dos cards abaixo) -->
                    <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
                        <div>
                            <h1 class="h3 mb-1 fw-bold">
                                <i class="fas fa-check-double me-2"></i>Aprovar Cota Coordenador
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Analise as solicitações pendentes, informe o novo valor para aprovação ou recuse o pedido.
                            </p>
                        </div>
                        <div>
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-period-badge">
                                <i class="fas fa-calendar-week text-primary me-1"></i>
                                Período: <strong><?= date('d/m/Y', strtotime($useg)) ?></strong> a <strong><?= date('d/m/Y', strtotime($data)) ?></strong>
                            </span>
                        </div>
                    </div>

                    <!-- VISÃO MOBILE (< 992px): Cards empilhados fáceis de tocar -->
                    <div class="d-lg-none">
                        <div class="card card-custom mb-3">
                            <div class="card-body p-3">
                                <label for="mobileSearch" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                                    Filtrar solicitações
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                                    <input type="search" id="mobileSearch" class="form-control mobile-touch-input text-start" placeholder="Buscar por nome, matrícula ou placa...">
                                </div>
                            </div>
                        </div>

                        <?php if (empty($solicitacoes)): ?>
                            <div class="card card-custom">
                                <div class="card-body p-4 text-center text-muted">
                                    Nenhuma solicitação de cota pendente encontrada.
                                </div>
                            </div>
                        <?php else: ?>
                            <div id="mobileCardsList" class="d-flex flex-column gap-3">
                                <?php foreach ($solicitacoes as $item):
                                    $mCoord   = htmlspecialchars($item['matriculacoord'], ENT_QUOTES, 'UTF-8');
                                    $nCoord   = htmlspecialchars($item['nomeCoord'], ENT_QUOTES, 'UTF-8');
                                    $placa    = htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8');
                                    $sCartao  = htmlspecialchars($item['saldocartao'], ENT_QUOTES, 'UTF-8');
                                    $sRemanej = htmlspecialchars($item['saldoremanej'], ENT_QUOTES, 'UTF-8');
                                    $ffrota   = htmlspecialchars($item['ffrota'], ENT_QUOTES, 'UTF-8');
                                    $orccomp  = htmlspecialchars($item['orccomp'], ENT_QUOTES, 'UTF-8');
                                    $dtHora   = htmlspecialchars($item['dataehora'], ENT_QUOTES, 'UTF-8');
                                    $justif   = htmlspecialchars($item['justificativa'], ENT_QUOTES, 'UTF-8');
                                    $novoOrc  = htmlspecialchars($item['novoorccomp'], ENT_QUOTES, 'UTF-8');
                                    $sldCoord = htmlspecialchars($item['saldocoord'], ENT_QUOTES, 'UTF-8');
                                    $idPed    = (int)$item['id'];
                                ?>
                                    <div class="mobile-request-card" data-search="<?= mb_strtolower("$mCoord $nCoord $placa $justif", 'UTF-8') ?>">
                                        <!-- Topo do Card -->
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <div class="fw-bold text-dark fs-6"><?= $nCoord ?></div>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                                    <span class="badge-code"><?= $mCoord ?></span>
                                                    <?php if (!empty($placa)): ?>
                                                        <span class="badge-placa"><?= $placa ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <span class="badge-solicitacao">R$ <?= $novoOrc ?></span>
                                        </div>

                                        <div class="small text-muted mb-3">
                                            <i class="far fa-clock me-1"></i><?= $dtHora ?>
                                        </div>

                                        <!-- Grade 2x2 de Saldos -->
                                        <div class="row g-2 mb-3">
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Sld. Cartão</span>
                                                    <span class="metric-value"><?= $sCartao ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Sld. Remanej.</span>
                                                    <span class="metric-value">R$ <?= $sRemanej ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Fd. Frota</span>
                                                    <span class="metric-value">R$ <?= $ffrota ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Tot. Extra</span>
                                                    <span class="metric-value">R$ <?= $orccomp ?></span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Justificativa -->
                                        <div class="p-2 rounded-3 bg-light border mb-3">
                                            <span class="metric-label">Justificativa</span>
                                            <div class="small text-dark"><?= !empty($justif) ? $justif : 'Sem justificativa informada.' ?></div>
                                        </div>

                                        <!-- Ações Mobile (campos largura total) -->
                                        <form action="./control/aprovacaocotafrotas.php" method="post" class="mb-2">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Novo Valor para Aprovação</label>
                                            <div class="input-group mb-2">
                                                <span class="input-group-text">R$</span>
                                                <input type="text" inputmode="numeric" class="form-control mobile-touch-input" placeholder="0,00" name="valor" onkeyup="formatarMoeda(this);">
                                            </div>
                                            <input type="hidden" name="orcpedido" value="<?= $novoOrc ?>">
                                            <input type="hidden" name="matriculasup" value="<?= $mCoord ?>">
                                            <input type="hidden" name="decisao" value="2">
                                            <input type="hidden" name="id" value="<?= $idPed ?>">
                                            <input type="hidden" name="valor_ant" value="<?= $sldCoord ?>">
                                            <input type="hidden" name="tipocota" value="0">
                                            <input type="hidden" name="dataplantao" value="0">

                                            <button type="submit" class="btn btn-success w-100 mobile-touch-btn">
                                                <span class="material-symbols-outlined">done</span>
                                                Aprovar Solicitação
                                            </button>
                                        </form>

                                        <form action="./control/aprovacaocotafrotas.php" method="post" class="m-0">
                                            <input type="hidden" name="matriculasup" value="<?= $mCoord ?>">
                                            <input type="hidden" name="decisao" value="1">
                                            <input type="hidden" name="id" value="<?= $idPed ?>">
                                            <input type="hidden" name="tipocota" value="0">

                                            <button type="submit" class="btn btn-outline-danger w-100 mobile-touch-btn">
                                                <span class="material-symbols-outlined">close</span>
                                                Recusar Solicitação
                                            </button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- VISÃO DESKTOP (>= 992px): Tabela DataTables completa -->
                    <div class="card card-custom d-none d-lg-block">
                        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark">
                                <i class="fas fa-list-check text-secondary me-2"></i>Solicitações Pendentes de Aprovação
                            </span>
                        </div>

                        <div class="card-body p-4">
                            <div id="containertab" class="table-responsive">
                                <table id="datatablesSimple" class="table table-hover align-middle w-100">
                                    <thead>
                                        <tr>
                                            <th>Matrícula</th>
                                            <th>Nome</th>
                                            <th>Placa</th>
                                            <th>Sld. Cartão</th>
                                            <th>Sld. Remanej.</th>
                                            <th>Fd. Frota</th>
                                            <th>Tot. Extra</th>
                                            <th>Data e Hora</th>
                                            <th>Justificativa</th>
                                            <th>Solicitação</th>
                                            <th>Novo Valor / Ação</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($solicitacoes as $item):
                                            $mCoord   = htmlspecialchars($item['matriculacoord'], ENT_QUOTES, 'UTF-8');
                                            $nCoord   = htmlspecialchars($item['nomeCoord'], ENT_QUOTES, 'UTF-8');
                                            $placa    = htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8');
                                            $sCartao  = htmlspecialchars($item['saldocartao'], ENT_QUOTES, 'UTF-8');
                                            $sRemanej = htmlspecialchars($item['saldoremanej'], ENT_QUOTES, 'UTF-8');
                                            $ffrota   = htmlspecialchars($item['ffrota'], ENT_QUOTES, 'UTF-8');
                                            $orccomp  = htmlspecialchars($item['orccomp'], ENT_QUOTES, 'UTF-8');
                                            $dtHora   = htmlspecialchars($item['dataehora'], ENT_QUOTES, 'UTF-8');
                                            $justif   = htmlspecialchars($item['justificativa'], ENT_QUOTES, 'UTF-8');
                                            $novoOrc  = htmlspecialchars($item['novoorccomp'], ENT_QUOTES, 'UTF-8');
                                            $sldCoord = htmlspecialchars($item['saldocoord'], ENT_QUOTES, 'UTF-8');
                                            $idPed    = (int)$item['id'];
                                        ?>
                                            <tr>
                                                <td><span class="badge-code"><?= $mCoord ?></span></td>
                                                <td class="fw-semibold text-nowrap"><?= $nCoord ?></td>
                                                <td><span class="badge-placa"><?= $placa ?></span></td>
                                                <td class="text-nowrap"><?= $sCartao ?></td>
                                                <td class="text-nowrap">R$ <?= $sRemanej ?></td>
                                                <td class="text-nowrap">R$ <?= $ffrota ?></td>
                                                <td class="text-nowrap">R$ <?= $orccomp ?></td>
                                                <td class="text-nowrap small"><?= $dtHora ?></td>
                                                <td class="justificativa-cell" title="<?= $justif ?>"><?= $justif ?></td>
                                                <td><span class="badge-solicitacao">R$ <?= $novoOrc ?></span></td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2 text-nowrap">
                                                        <form action="./control/aprovacaocotafrotas.php" method="post" class="d-flex align-items-center m-0">
                                                            <div class="input-group input-group-sm">
                                                                <span class="input-group-text">R$</span>
                                                                <input type="text" class="form-control valor-input-desktop" placeholder="0,00" name="valor" onkeyup="formatarMoeda(this);">
                                                                <button class="btn btn-success btn-icon-action" type="submit" title="Aprovar solicitação">
                                                                    <span class="material-symbols-outlined">done</span>
                                                                </button>
                                                            </div>
                                                            <input type="hidden" name="orcpedido" value="<?= $novoOrc ?>">
                                                            <input type="hidden" name="matriculasup" value="<?= $mCoord ?>">
                                                            <input type="hidden" name="decisao" value="2">
                                                            <input type="hidden" name="id" value="<?= $idPed ?>">
                                                            <input type="hidden" name="valor_ant" value="<?= $sldCoord ?>">
                                                            <input type="hidden" name="tipocota" value="0">
                                                            <input type="hidden" name="dataplantao" value="0">
                                                        </form>

                                                        <form action="./control/aprovacaocotafrotas.php" method="post" class="m-0">
                                                            <button type="submit" class="btn btn-outline-danger btn-icon-action" title="Recusar solicitação">
                                                                <span class="material-symbols-outlined">close</span>
                                                            </button>
                                                            <input type="hidden" name="matriculasup" value="<?= $mCoord ?>">
                                                            <input type="hidden" name="decisao" value="1">
                                                            <input type="hidden" name="id" value="<?= $idPed ?>">
                                                            <input type="hidden" name="tipocota" value="0">
                                                        </form>
                                                    </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="src/js/scripts.js"></script>

    <script>
        $(document).ready(function () {
            // Filtro instantâneo dos cards no mobile
            $('#mobileSearch').on('input', function () {
                var termo = $(this).val().toLowerCase().trim();
                $('#mobileCardsList .mobile-request-card').each(function () {
                    var texto = $(this).data('search') || '';
                    $(this).toggle(texto.indexOf(termo) !== -1);
                });
            });

            // Inicializa DataTables na visão desktop
            if (typeof $.fn.DataTable === 'function') {
                $('#datatablesSimple').DataTable({
                    scrollX: true,
                    pageLength: 15,
                    lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Todos"]],
                    order: [[7, 'desc']],
                    columnDefs: [
                        { orderable: false, targets: 10 }
                    ],
                    language: {
                        decimal: ",",
                        emptyTable: "Nenhuma solicitação de cota pendente encontrada.",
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