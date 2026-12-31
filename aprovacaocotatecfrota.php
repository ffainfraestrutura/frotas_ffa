<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
$filial = $_SESSION['filial'];
$ccusto = $_SESSION['ccusto'];

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} elseif ($perfil <> '4') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;
$_SESSION['ccusto'] = $ccusto;

$dataHoje = date('Y-m-d');
$useg = ((int)date('N') === 1) ? $dataHoje : date('Y-m-d', strtotime('last monday'));

include "conecta.php";
include_once "./func/log.php";
include_once "./func/consultacartao.php";

header("Content-type: text/html; charset=utf-8");

if (app_strftime('%A') == "domingo") {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = $dataHoje;
} elseif (app_strftime('%A') == "segunda") {
    $segunda = $dataHoje;
    $domingo = date('Y-m-d', strtotime('next sunday'));
} else {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d', strtotime('next sunday'));
}

function extrairNumeroCartao($valorCartao): float
{
    if (is_numeric($valorCartao)) {
        return (float)$valorCartao;
    }
    $texto = trim((string)$valorCartao);
    if ($texto === '') {
        return 0.0;
    }
    $limpo = str_replace(['R$', ' ', '.'], '', $texto);
    $limpo = str_replace(',', '.', $limpo);
    return is_numeric($limpo) ? (float)$limpo : 0.0;
}

$placasLiberadas = ['SQY0I35', 'SQV8G36', 'SQY0I37', 'RKF8H29', 'SQW8G79', 'SQW8G73'];

$sql = "SELECT a.matricula, b.nome, b.codempresa 
        FROM bdcorp.tbusuario a 
        JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula 
        WHERE a.matricula IN (
            SELECT matricula FROM bdfrota.tbpedidostec WHERE frota = 1 AND data >= '$segunda 00:00:00'
        )";

$resultado = app_query($sql) or die(app_db_error());

$pedidosTec = [];

while ($row = app_fetch_array($resultado)) {
    $matriculatec = (string)$row[0];
    $nometec = (string)$row[1];
    $codempresa = $row[2];

    $sql2 = "SELECT 
                ROUND(saldo, 2) AS saldo,
                idtbsaldo,
                ROUND(orcsemanal, 2),
                ROUND(kmproj, 0),
                ROUND(kmosatual, 0),
                ROUND(valoraplicado - orcsemanal, 2) AS totalextra,
                slddscnt,
                ROUND(kmorcsem, 0),
                ROUND(valoraplicado, 2)
             FROM bdfrota.tbsaldo 
             WHERE matricula = '$matriculatec' 
             ORDER BY data DESC 
             LIMIT 1";

    $resultado2 = app_query($sql2) or die(app_db_error());
    $row2 = app_fetch_array($resultado2);

    $saldotec = str_replace(".", ",", (string)($row2[0] ?? 0));
    $idtbsaldo = $row2[1] ?? null;
    $orcsemanal = str_replace(".", ",", (string)($row2[2] ?? 0));
    $kmproj = (float)($row2[3] ?? 0);
    $kmosatual = (float)($row2[4] ?? 0);
    $totalextra = (float)($row2[5] ?? 0);

    if ($totalextra < 0) {
        $totalextra = 0;
    }

    $valdesc = $row2[6] ?? 0;
    $kmorcsem = $row2[7] ?? 0;
    $valoraplicado = str_replace(".", ",", (string)($row2[8] ?? 0));

    $sqlPlaca = "SELECT placa FROM bdfrota.tbveiculo WHERE matcond = '$matriculatec' LIMIT 1";
    $resPlaca = app_query($sqlPlaca) or die(app_db_error());
    $rowPlaca = app_fetch_array($resPlaca);
    $placa = trim((string)($rowPlaca[0] ?? ''));

    if ($placa !== '') {
        $sqlPedido = "SELECT justificativa, ROUND(valor, 2) AS valor, idtbpedidostec, data, dir, kmhodometro 
                      FROM bdfrota.tbpedidostec 
                      WHERE matricula = '$matriculatec' 
                        AND frota = 1 
                        AND data >= '$segunda 00:00:00' 
                        AND data <= '$dataHoje 23:59:59' 
                        AND desctec IS NULL
                      ORDER BY data DESC
                      LIMIT 1";

        $resPedido = app_query($sqlPedido) or die(app_db_error());

        if (app_num_rows($resPedido) > 0) {
            $rowPed = app_fetch_array($resPedido);
            $justificativa = (string)($rowPed[0] ?? '');
            $novoorccomp = str_replace(".", ",", (string)($rowPed[1] ?? 0));
            $id = (int)($rowPed[2] ?? 0);
            $dataehora = (string)($rowPed[3] ?? '');
            $dirhod = (string)($rowPed[4] ?? '');
            $kmhodometro = (string)($rowPed[5] ?? '');

            $saldocartaov = consultacartao($codempresa, $placa);
            $saldocartaoNum = extrairNumeroCartao($saldocartaov);
            $saldocartaoFormatado = is_string($saldocartaov) && strpos($saldocartaov, 'R$') !== false
                ? trim(str_replace('R$', '', $saldocartaov))
                : str_replace('.', ',', (string)round($saldocartaoNum, 2));

            $kmInsuficiente = (($kmproj * 0.75) > $kmosatual);

            if ($saldocartaoNum >= 40) {
                $status = 'Proibido';
            } elseif ($kmInsuficiente) {
                $status = 'Indevido';
            } else {
                $status = 'Devido';
            }

            if (in_array(strtoupper($placa), $placasLiberadas, true)) {
                $status = 'Devido';
            }

            $sql4 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento WHERE matricula = '$matriculatec' AND data_e_hora BETWEEN '$useg 00:00:00' AND '$dataHoje 23:59:59' AND tipo = 1";
            $resultado4 = app_query($sql4) or die(app_db_error());
            $row4 = app_fetch_array($resultado4);
            $remanejpositivo = (float)($row4[0] ?? 0);

            $sql5 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento WHERE matricula = '$matriculatec' AND data_e_hora BETWEEN '$useg 00:00:00' AND '$dataHoje 23:59:59' AND tipo = 0";
            $resultado5 = app_query($sql5) or die(app_db_error());
            $row5 = app_fetch_array($resultado5);
            $remanejnegativo = (float)($row5[0] ?? 0);

            $saldoremanej = str_replace('.', ',', (string)round($remanejpositivo - $remanejnegativo, 2));

            $sql6 = "SELECT SUM(valor) FROM bdfrota.tbremanejamento WHERE matricula = '$matriculatec' AND data_e_hora BETWEEN '$useg 00:00:00' AND '$dataHoje 23:59:59' AND tipo = 1 AND perfil_autor = 4";
            $resultado6 = app_query($sql6) or die(app_db_error());
            $row6 = app_fetch_array($resultado6);
            $ffrota = str_replace(".", ",", (string)($row6[0] ?? 0));

            $pedidosTec[] = [
                'id'             => $id,
                'matriculatec'   => $matriculatec,
                'nometec'        => $nometec,
                'placa'          => $placa,
                'status'         => $status,
                'kmhodometro'    => $kmhodometro,
                'dirhod'         => $dirhod,
                'kmorcsem'       => (string)$kmorcsem,
                'kmproj'         => (string)$kmproj,
                'kmosatual'      => (string)$kmosatual,
                'kmInsuficiente' => $kmInsuficiente,
                'orcsemanal'     => $orcsemanal,
                'valoraplicado'  => $valoraplicado,
                'saldoremanej'   => $saldoremanej,
                'ffrota'         => $ffrota,
                'saldocartaoNum' => $saldocartaoNum,
                'saldocartao'    => $saldocartaoFormatado,
                'totalextra'     => str_replace('.', ',', (string)round($totalextra, 2)),
                'dataehora'      => $dataehora,
                'justificativa'  => $justificativa,
                'novoorccomp'    => $novoorccomp,
                'idtbsaldo'      => (string)($idtbsaldo ?? ''),
                'valdesc'        => (string)$valdesc,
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
    <meta name="description" content="FFA Infraestrutura - Aprovação de Cota Técnico" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Aprovação de Cota Técnico | Portal FFA</title>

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
            max-width: 1600px;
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

        .report-toolbar .btn {
            min-height: 40px;
            font-weight: 600;
            font-size: 0.85rem;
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
            font-size: 0.7rem;
            letter-spacing: 0.03em;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
            padding: 0.7rem 0.5rem;
        }

        .table tbody td {
            vertical-align: middle;
            font-size: 0.8rem;
            color: #1e293b;
            padding: 0.55rem 0.5rem;
        }

        .badge-code {
            background-color: #e2e8f0;
            color: #1e293b;
            font-weight: 600;
            padding: 0.25em 0.5em;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.78rem;
            display: inline-block;
        }

        .badge-placa {
            background-color: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            font-weight: 700;
            padding: 0.22em 0.5em;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.78rem;
            display: inline-block;
        }

        .badge-solicitacao {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            font-weight: 700;
            padding: 0.25em 0.55em;
            border-radius: 6px;
            white-space: nowrap;
            display: inline-block;
        }

        .justificativa-cell {
            max-width: 200px;
            font-size: 0.76rem;
            color: #475569;
            line-height: 1.3;
        }

        .valor-input-desktop {
            width: 98px !important;
            font-size: 0.8rem;
            text-align: right;
            font-weight: 600;
        }

        .btn-icon-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.3rem 0.5rem;
            border-radius: 8px;
        }

        .btn-icon-action .material-symbols-outlined {
            font-size: 18px;
        }

        /* Cards Mobile (< 992px) */
        .mobile-tec-card {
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
            padding: 0.45rem 0.6rem;
            height: 100%;
        }

        .metric-label {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #64748b;
            font-weight: 600;
            display: block;
            margin-bottom: 2px;
        }

        .metric-value {
            font-size: 0.86rem;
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

        function disableButton(btn) {
            if (btn) {
                btn.disabled = true;
            }
        }

        function handleSubmit(event) {
            var submitBtn = event.target.querySelector('.enviarpedido');
            disableButton(submitBtn);
        }
    </script>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

    <!-- nav -->
    <?php include "./menu.php"; ?>

    <div id="layoutSidenav_content">

        <main class="mb-4">
            <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
                <div class="page-wrapper">

                    <!-- Cabeçalho -->
                    <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
                        <div>
                            <h1 class="h3 mb-1 fw-bold">
                                <i class="fas fa-gas-pump me-2"></i>Aprovação de Cota Técnico
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Analise os pedidos de cota extra dos técnicos, confira rotas/hodômetro e aprove ou recuse.
                            </p>
                        </div>
                        <div>
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-period-badge">
                                <i class="fas fa-calendar-week text-primary me-1"></i>
                                Semana: <strong><?= date('d/m/Y', strtotime($segunda)) ?></strong> a <strong><?= date('d/m/Y', strtotime($domingo)) ?></strong>
                            </span>
                        </div>
                    </div>

                    <!-- Barra de Relatórios / Consultas do Pedido Selecionado -->
                    <div class="card card-custom mb-3 mb-md-4">
                        <div class="card-body p-3">
                            <div class="small fw-bold text-secondary text-uppercase mb-2">
                                <i class="fas fa-route me-1"></i> Consultas do Pedido Selecionado
                            </div>
                            <div class="row g-2 report-toolbar">
                                <div class="col-6 col-md-4 col-xl">
                                    <button type="button" class="btn btn-primary w-100" onclick="endOS()">
                                        <i class="fas fa-clipboard-list"></i> Rota OS
                                    </button>
                                </div>
                                <div class="col-6 col-md-4 col-xl">
                                    <button type="button" class="btn btn-secondary w-100" onclick="endGPS()">
                                        <i class="fas fa-location-dot"></i> Rota GPS
                                    </button>
                                </div>
                                <div class="col-6 col-md-4 col-xl">
                                    <button type="button" class="btn btn-success w-100" onclick="endAniel()">
                                        <i class="fas fa-home"></i> Endereço Aniel
                                    </button>
                                </div>
                                <div class="col-6 col-md-6 col-xl">
                                    <button type="button" class="btn btn-info text-white w-100" onclick="extratoKmProj()">
                                        <i class="fas fa-road"></i> Extrato KM Proj
                                    </button>
                                </div>
                                <div class="col-12 col-md-6 col-xl">
                                    <button type="button" class="btn btn-outline-dark w-100" onclick="enderecoForaTOA()">
                                        <i class="fas fa-briefcase"></i> Outras Atividades
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- VISÃO MOBILE (< 992px) -->
                    <div class="d-lg-none">
                        <div class="card card-custom mb-3">
                            <div class="card-body p-3">
                                <label for="mobileSearchTec" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                                    Buscar técnico ou placa
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                                    <input type="search" id="mobileSearchTec" class="form-control mobile-touch-input text-start" placeholder="Nome, matrícula ou placa...">
                                </div>
                            </div>
                        </div>

                        <?php if (empty($pedidosTec)): ?>
                            <div class="card card-custom">
                                <div class="card-body p-4 text-center text-muted">
                                    Nenhuma solicitação de cota de técnico pendente encontrada.
                                </div>
                            </div>
                        <?php else: ?>
                            <div id="mobileTecList" class="d-flex flex-column gap-3">
                                <?php foreach ($pedidosTec as $ped):
                                    $idPed       = (int)$ped['id'];
                                    $matTec      = htmlspecialchars($ped['matriculatec'], ENT_QUOTES, 'UTF-8');
                                    $nomeTec     = htmlspecialchars($ped['nometec'], ENT_QUOTES, 'UTF-8');
                                    $placaTec    = htmlspecialchars($ped['placa'], ENT_QUOTES, 'UTF-8');
                                    $statusTec   = htmlspecialchars($ped['status'], ENT_QUOTES, 'UTF-8');
                                    $kmHodo      = htmlspecialchars($ped['kmhodometro'], ENT_QUOTES, 'UTF-8');
                                    $dirHod      = htmlspecialchars('.' . $ped['dirhod'], ENT_QUOTES, 'UTF-8');
                                    $kmOrcSem    = htmlspecialchars($ped['kmorcsem'], ENT_QUOTES, 'UTF-8');
                                    $kmProj      = htmlspecialchars($ped['kmproj'], ENT_QUOTES, 'UTF-8');
                                    $kmOsAtual   = htmlspecialchars($ped['kmosatual'], ENT_QUOTES, 'UTF-8');
                                    $orcSem      = htmlspecialchars($ped['orcsemanal'], ENT_QUOTES, 'UTF-8');
                                    $valAplic    = htmlspecialchars($ped['valoraplicado'], ENT_QUOTES, 'UTF-8');
                                    $sldRem      = htmlspecialchars($ped['saldoremanej'], ENT_QUOTES, 'UTF-8');
                                    $ffrota      = htmlspecialchars($ped['ffrota'], ENT_QUOTES, 'UTF-8');
                                    $sldCartao   = htmlspecialchars($ped['saldocartao'], ENT_QUOTES, 'UTF-8');
                                    $totExtra    = htmlspecialchars($ped['totalextra'], ENT_QUOTES, 'UTF-8');
                                    $dtHora      = htmlspecialchars($ped['dataehora'], ENT_QUOTES, 'UTF-8');
                                    $justif      = htmlspecialchars($ped['justificativa'], ENT_QUOTES, 'UTF-8');
                                    $novoOrc     = htmlspecialchars($ped['novoorccomp'], ENT_QUOTES, 'UTF-8');
                                    $idTbSaldo   = htmlspecialchars($ped['idtbsaldo'], ENT_QUOTES, 'UTF-8');
                                    $valDesc     = htmlspecialchars($ped['valdesc'], ENT_QUOTES, 'UTF-8');

                                    $statusBadgeClass = 'bg-secondary text-white';
                                    if ($ped['status'] === 'Devido') {
                                        $statusBadgeClass = 'bg-success text-white';
                                    } elseif ($ped['status'] === 'Indevido') {
                                        $statusBadgeClass = 'bg-warning text-dark';
                                    } elseif ($ped['status'] === 'Proibido') {
                                        $statusBadgeClass = 'bg-danger text-white';
                                    }
                                ?>
                                    <div class="mobile-tec-card" data-search="<?= mb_strtolower("$matTec $nomeTec $placaTec $statusTec $justif", 'UTF-8') ?>">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="idtbpedido_mobile" id="mob_<?= $idPed ?>" value="<?= $idPed ?>">
                                                <label class="form-check-label fw-bold text-dark fs-6" for="mob_<?= $idPed ?>">
                                                    <?= $nomeTec ?>
                                                </label>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                                    <span class="badge-code"><?= $matTec ?></span>
                                                    <span class="badge-placa"><?= $placaTec ?></span>
                                                    <span class="badge <?= $statusBadgeClass ?>"><?= $statusTec ?></span>
                                                </div>
                                            </div>
                                            <span class="badge-solicitacao">R$ <?= $novoOrc ?></span>
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center small text-muted mb-3">
                                            <span><i class="far fa-clock me-1"></i><?= $dtHora ?></span>
                                            <?php if ($ped['dirhod'] !== ''): ?>
                                                <a href="<?= $dirHod ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fa-solid fa-eye me-1"></i> Foto Hodômetro
                                                </a>
                                            <?php endif; ?>
                                        </div>

                                        <div class="row g-2 mb-3">
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Sld. Cartão</span>
                                                    <span class="metric-value">R$ <?= $sldCartao ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Tot. Extra</span>
                                                    <span class="metric-value">R$ <?= $totExtra ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Orç. Inicial / Atual</span>
                                                    <span class="metric-value">R$ <?= $orcSem ?> / R$ <?= $valAplic ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">KM Proj / KM Trab</span>
                                                    <span class="metric-value"><?= $kmProj ?> / <?= $kmOsAtual ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Sld. Remanej.</span>
                                                    <span class="metric-value">R$ <?= $sldRem ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Fd. Frota / Hodôm.</span>
                                                    <span class="metric-value">R$ <?= $ffrota ?> · <?= $kmHodo ?></span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="p-2 rounded-3 bg-light border mb-3">
                                            <span class="metric-label">Justificativa</span>
                                            <div class="small text-dark"><?= $justif !== '' ? $justif : 'Sem justificativa informada.' ?></div>
                                        </div>

                                        <form action="./control/aprovacaocotatecfrota.php" method="post" class="mb-2" onsubmit="handleSubmit(event)">
                                            <label class="form-label small fw-semibold text-secondary mb-1">Novo Valor para Aprovação</label>
                                            <div class="input-group mb-2">
                                                <span class="input-group-text">R$</span>
                                                <input type="text" inputmode="numeric" class="form-control mobile-touch-input" placeholder="0,00" name="valor" onkeyup="formatarMoeda(this)">
                                            </div>
                                            <input type="hidden" name="orcpedido" value="<?= $novoOrc ?>">
                                            <input type="hidden" name="matriculatec" value="<?= $matTec ?>">
                                            <input type="hidden" name="decisao" value="2">
                                            <input type="hidden" name="id" value="<?= $idPed ?>">
                                            <input type="hidden" name="idtbsaldo" value="<?= $idTbSaldo ?>">
                                            <input type="hidden" name="valor_ant" value="<?= $sldCartao ?>">
                                            <input type="hidden" name="valor_desc" value="<?= $valDesc ?>">
                                            <input type="hidden" name="orcsem" value="<?= $orcSem ?>">
                                            <input type="hidden" name="kmproj" value="<?= $kmProj ?>">
                                            <input type="hidden" name="kmos" value="<?= $kmOsAtual ?>">
                                            <input type="hidden" name="kmsem" value="<?= $kmOrcSem ?>">
                                            <input type="hidden" name="totextra" value="<?= $totExtra ?>">
                                            <input type="hidden" name="kmprojini" value="<?= $kmOrcSem ?>">
                                            <input type="hidden" name="orcsematu" value="<?= $valAplic ?>">
                                            <input class="tipocota" type="hidden" name="tipocota" value="extra">
                                            <input class="dataplantao" type="hidden" name="dataplantao" value="">

                                            <button type="submit" class="btn btn-success w-100 mobile-touch-btn enviarpedido">
                                                <span class="material-symbols-outlined">done</span>
                                                Aprovar Solicitação
                                            </button>
                                        </form>

                                        <form action="./control/aprovacaocotatecfrota.php" method="post" class="m-0">
                                            <input type="hidden" name="matriculatec" value="<?= $matTec ?>">
                                            <input type="hidden" name="decisao" value="1">
                                            <input type="hidden" name="id" value="<?= $idPed ?>">
                                            <input type="hidden" name="idtbsaldo" value="<?= $idTbSaldo ?>">
                                            <input class="tipocota" type="hidden" name="tipocota" value="extra">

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

                    <!-- VISÃO DESKTOP (>= 992px) -->
                    <div class="card card-custom d-none d-lg-block">
                        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark">
                                <i class="fas fa-table text-secondary me-2"></i>Pedidos de Cota de Técnicos
                            </span>
                        </div>

                        <div class="card-body p-4">
                            <div id="containertab" class="table-responsive">
                                <table id="datatablesSimple" class="table table-hover align-middle w-100" style="font-size: 12px;">
                                    <thead>
                                        <tr>
                                            <th></th>
                                            <th>Matrícula</th>
                                            <th class="text-nowrap">Nome</th>
                                            <th>Placa</th>
                                            <th>Status</th>
                                            <th>Hodômetro</th>
                                            <th>Foto Hodômetro</th>
                                            <th>KM Proj. Inicial</th>
                                            <th>KM Proj. Atual</th>
                                            <th>KM Trab.</th>
                                            <th>Orç. Inicial</th>
                                            <th>Orç. Atual</th>
                                            <th>Sld. Remanej.</th>
                                            <th>Fd. Frota</th>
                                            <th>Sld. Cartão</th>
                                            <th>Tot. Extra</th>
                                            <th>Data</th>
                                            <th>Justificativa</th>
                                            <th>Solicitação</th>
                                            <th>Novo Valor</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($pedidosTec as $ped):
                                            $idPed       = (int)$ped['id'];
                                            $matTec      = htmlspecialchars($ped['matriculatec'], ENT_QUOTES, 'UTF-8');
                                            $nomeTec     = htmlspecialchars($ped['nometec'], ENT_QUOTES, 'UTF-8');
                                            $placaTec    = htmlspecialchars($ped['placa'], ENT_QUOTES, 'UTF-8');
                                            $statusTec   = htmlspecialchars($ped['status'], ENT_QUOTES, 'UTF-8');
                                            $kmHodo      = htmlspecialchars($ped['kmhodometro'], ENT_QUOTES, 'UTF-8');
                                            $dirHod      = htmlspecialchars('.' . $ped['dirhod'], ENT_QUOTES, 'UTF-8');
                                            $kmOrcSem    = htmlspecialchars($ped['kmorcsem'], ENT_QUOTES, 'UTF-8');
                                            $kmProj      = htmlspecialchars($ped['kmproj'], ENT_QUOTES, 'UTF-8');
                                            $kmOsAtual   = htmlspecialchars($ped['kmosatual'], ENT_QUOTES, 'UTF-8');
                                            $orcSem      = htmlspecialchars($ped['orcsemanal'], ENT_QUOTES, 'UTF-8');
                                            $valAplic    = htmlspecialchars($ped['valoraplicado'], ENT_QUOTES, 'UTF-8');
                                            $sldRem      = htmlspecialchars($ped['saldoremanej'], ENT_QUOTES, 'UTF-8');
                                            $ffrota      = htmlspecialchars($ped['ffrota'], ENT_QUOTES, 'UTF-8');
                                            $sldCartao   = htmlspecialchars($ped['saldocartao'], ENT_QUOTES, 'UTF-8');
                                            $totExtra    = htmlspecialchars($ped['totalextra'], ENT_QUOTES, 'UTF-8');
                                            $dtHora      = htmlspecialchars($ped['dataehora'], ENT_QUOTES, 'UTF-8');
                                            $justif      = htmlspecialchars($ped['justificativa'], ENT_QUOTES, 'UTF-8');
                                            $novoOrc     = htmlspecialchars($ped['novoorccomp'], ENT_QUOTES, 'UTF-8');
                                            $idTbSaldo   = htmlspecialchars($ped['idtbsaldo'], ENT_QUOTES, 'UTF-8');
                                            $valDesc     = htmlspecialchars($ped['valdesc'], ENT_QUOTES, 'UTF-8');

                                            $statusClass = '';
                                            if ($ped['status'] === 'Devido') {
                                                $statusClass = 'text-success fw-bold';
                                            } elseif ($ped['status'] === 'Indevido') {
                                                $statusClass = 'text-warning fw-bold';
                                            } elseif ($ped['status'] === 'Proibido') {
                                                $statusClass = 'text-danger fw-bold';
                                            }

                                            $kmBgClass = $ped['kmInsuficiente'] ? 'bg-danger text-white' : 'bg-success text-white';
                                            $cartaoBgClass = ($ped['saldocartaoNum'] >= 40) ? 'bg-danger text-white' : 'bg-success text-white';
                                        ?>
                                            <tr>
                                                <td><input type="radio" name="idtbpedido" id="desk_<?= $idPed ?>" value="<?= $idPed ?>"></td>
                                                <td><span class="badge-code"><?= $matTec ?></span></td>
                                                <td class="fw-semibold text-nowrap"><?= $nomeTec ?></td>
                                                <td><span class="badge-placa"><?= $placaTec ?></span></td>
                                                <td class="<?= $statusClass ?>"><?= $statusTec ?></td>
                                                <td class="text-nowrap"><?= $kmHodo ?></td>
                                                <td>
                                                    <?php if ($ped['dirhod'] !== ''): ?>
                                                        <a href="<?= $dirHod ?>" target="_blank" class="btn btn-sm btn-link">
                                                            <i class="fa-solid fa-eye"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $kmOrcSem ?></td>
                                                <td class="<?= $kmBgClass ?>"><?= $kmProj ?></td>
                                                <td class="<?= $kmBgClass ?>"><?= $kmOsAtual ?></td>
                                                <td class="text-nowrap">R$ <?= $orcSem ?></td>
                                                <td class="text-nowrap">R$ <?= $valAplic ?></td>
                                                <td class="text-nowrap">R$ <?= $sldRem ?></td>
                                                <td class="text-nowrap">R$ <?= $ffrota ?></td>
                                                <td class="text-nowrap <?= $cartaoBgClass ?>">R$ <?= $sldCartao ?></td>
                                                <td class="text-nowrap">R$ <?= $totExtra ?></td>
                                                <td class="text-nowrap small"><?= $dtHora ?></td>
                                                <td class="justificativa-cell" title="<?= $justif ?>"><?= $justif ?></td>
                                                <td><span class="badge-solicitacao">R$ <?= $novoOrc ?></span></td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-1 text-nowrap">
                                                        <form action="./control/aprovacaocotatecfrota.php" method="post" class="d-flex align-items-center m-0" onsubmit="handleSubmit(event)">
                                                            <div class="input-group input-group-sm">
                                                                <span class="input-group-text">R$</span>
                                                                <input class="form-control valor-input-desktop" type="text" name="valor" placeholder="0,00" onkeyup="formatarMoeda(this)">
                                                                <button class="btn btn-outline-success btn-icon-action enviarpedido" type="submit" title="Aprovar">
                                                                    <span class="material-symbols-outlined">done</span>
                                                                </button>
                                                            </div>
                                                            <input type="hidden" name="orcpedido" value="<?= $novoOrc ?>">
                                                            <input type="hidden" name="matriculatec" value="<?= $matTec ?>">
                                                            <input type="hidden" name="decisao" value="2">
                                                            <input type="hidden" name="id" value="<?= $idPed ?>">
                                                            <input type="hidden" name="idtbsaldo" value="<?= $idTbSaldo ?>">
                                                            <input type="hidden" name="valor_ant" value="<?= $sldCartao ?>">
                                                            <input type="hidden" name="valor_desc" value="<?= $valDesc ?>">
                                                            <input type="hidden" name="orcsem" value="<?= $orcSem ?>">
                                                            <input type="hidden" name="kmproj" value="<?= $kmProj ?>">
                                                            <input type="hidden" name="kmos" value="<?= $kmOsAtual ?>">
                                                            <input type="hidden" name="kmsem" value="<?= $kmOrcSem ?>">
                                                            <input type="hidden" name="totextra" value="<?= $totExtra ?>">
                                                            <input type="hidden" name="kmprojini" value="<?= $kmOrcSem ?>">
                                                            <input type="hidden" name="orcsematu" value="<?= $valAplic ?>">
                                                            <input class="tipocota" type="hidden" name="tipocota" value="extra">
                                                            <input class="dataplantao" type="hidden" name="dataplantao" value="">
                                                        </form>

                                                        <form action="./control/aprovacaocotatecfrota.php" method="post" class="m-0">
                                                            <button class="btn btn-outline-danger btn-icon-action" type="submit" title="Recusar">
                                                                <span class="material-symbols-outlined">close</span>
                                                            </button>
                                                            <input type="hidden" name="matriculatec" value="<?= $matTec ?>">
                                                            <input type="hidden" name="decisao" value="1">
                                                            <input type="hidden" name="id" value="<?= $idPed ?>">
                                                            <input type="hidden" name="idtbsaldo" value="<?= $idTbSaldo ?>">
                                                            <input class="tipocota" type="hidden" name="tipocota" value="extra">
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

    <script>
        function obterPedidoSelecionado() {
            var radios = document.getElementsByName('idtbpedido');
            for (var i = 0; i < radios.length; i++) {
                if (radios[i].checked) {
                    return radios[i].value;
                }
            }
            var mobileRadios = document.getElementsByName('idtbpedido_mobile');
            for (var j = 0; j < mobileRadios.length; j++) {
                if (mobileRadios[j].checked) {
                    return mobileRadios[j].value;
                }
            }
            return null;
        }

        function abrirRelatorioPost(url, mostrarAviso) {
            var idSelecionado = obterPedidoSelecionado();
            if (!idSelecionado) {
                alert('Selecione um item antes de continuar');
                return;
            }

            var form = document.createElement('form');
            form.setAttribute('method', 'post');
            form.setAttribute('action', url);
            form.setAttribute('target', '_blank');

            var input = document.createElement('input');
            input.setAttribute('type', 'hidden');
            input.setAttribute('name', 'idtbpedido');
            input.setAttribute('value', idSelecionado);

            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);

            if (mostrarAviso) {
                alert('Relatório está sendo gerado, por favor, aguarde');
            }
        }

        function endOS() {
            abrirRelatorioPost('../frotas/detalhes-kmoscotaind-sup.php', false);
        }

        function endGPS() {
            abrirRelatorioPost('http://ffasip.ddns.net:4545/gerarelgpsrodado-sup.php', true);
        }

        function endAniel() {
            abrirRelatorioPost('../frotas/detalhes-endcasa-sup.php', false);
        }

        function extratoKmProj() {
            abrirRelatorioPost('../frotas/detalhes-extratokmproj-sup.php', false);
        }

        function enderecoForaTOA() {
            abrirRelatorioPost('../frotas/detalhes-enderecoforatoa-sup.php', false);
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"
        crossorigin="anonymous"></script>
    <script src="src/js/scripts.js"></script>

    <script>
        $(document).ready(function () {
            $('#mobileSearchTec').on('input', function () {
                var termo = $(this).val().toLowerCase().trim();
                $('#mobileTecList .mobile-tec-card').each(function () {
                    var texto = $(this).data('search') || '';
                    $(this).toggle(texto.indexOf(termo) !== -1);
                });
            });

            if (typeof $.fn.DataTable === 'function') {
                $('#datatablesSimple').DataTable({
                    scrollX: true,
                    pageLength: 15,
                    lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Todos"]],
                    order: [[16, 'desc']],
                    columnDefs: [
                        { orderable: false, targets: [0, 6, 19] }
                    ],
                    language: {
                        decimal: ",",
                        emptyTable: "Nenhuma solicitação de cota de técnico pendente encontrada.",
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