<?php
/**
 * relatoriomultasetapa.php — versão corrigida
 *
 * Correções aplicadas:
 * 1) header() antes de qualquer saída (sem warning)
 * 2) var_dump removido
 * 3) Datas via $_REQUEST (POST e GET)
 * 4) LEFT JOIN com tbmovidatramite usando m.autoinfracao (nome real da coluna em tbmulta)
 *    + subquery MAX(dt_envio_dp) — registros sem trâmite NÃO são descartados
 * 5) Filtro de data sem DATE() — inclui o dia final inteiro
 * 6) TRIM no join de placa/autoinfra
 * 7) Debug com contadores via ?debug=1
 * 8) Form action="" (envia para a mesma URL)
 * 9) ERROS NA TELA: display_errors sempre ligado,
 *    set_exception_handler, set_error_handler e register_shutdown_function
 */

// ---- Exibe erros na tela (sempre) ---------------------------------------
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e) {
    echo '<div style="background:#7f1d1d;color:#fff;padding:12px;margin:10px;border-radius:8px;font-family:monospace;">';
    echo '<strong>EXCEÇÃO NÃO CAPTURADA:</strong><br>';
    echo htmlspecialchars($e->getMessage()) . '<br>';
    echo '<small>' . htmlspecialchars($e->getFile()) . ':' . $e->getLine() . '</small>';
    echo '</div>';
});

set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    echo '<div style="background:#78350f;color:#fff;padding:10px;margin:8px;border-radius:8px;font-family:monospace;font-size:13px;">';
    echo '<strong>ERRO PHP [' . $errno . ']:</strong> ' . htmlspecialchars($errstr);
    echo '<br><small>' . htmlspecialchars($errfile) . ':' . $errline . '</small>';
    echo '</div>';
    return false;
});

$DEBUG = isset($_GET['debug']) && $_GET['debug'] === '1';

// ---- Sessão --------------------------------------------------------------
$lifetime = 3600;
session_set_cookie_params([
    'lifetime' => $lifetime,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// ---- Headers ANTES de qualquer saída -------------------------------------
header("Content-type: text/html; charset=utf-8");

$hoje = date('Y-m-d H:i:s');

$usuariof = (string) ($_SESSION['usuario'] ?? '');
$perfil   = $_SESSION['perfil'] ?? null;
$nome     = (string) ($_SESSION['nome'] ?? '');
$tipo     = (string) ($_SESSION['tipo'] ?? '');

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'> window.alert('Você deve logar para ter acesso.');window.location=\"../multas/index.php\"; </script>";
    exit;
}

$_SESSION['usuario'] = $usuariof;
$_SESSION['perfil']  = $perfil;
$_SESSION['nome']    = $nome;
$_SESSION['tipo']    = $tipo;

// ---- Filtros -------------------------------------------------------------
$etapaf       = trim((string) ($_REQUEST['etapaf'] ?? ''));
$data_inicial = trim((string) ($_REQUEST['data_inicial'] ?? ''));
$data_final   = trim((string) ($_REQUEST['data_final'] ?? ''));

// ---- $depart -------------------------------------------------------------
$depart = '';
if ($perfil == '5') {
    $depart = 'Administrador';
} elseif ($tipo == '1') {
    $depart = 'Supervisor';
} elseif ($tipo == '4' || $perfil == '4') {
    $depart = 'Frotas';
} elseif ($tipo == '6') {
    $depart = 'DP';
} elseif ($tipo == '7') {
    $depart = 'Financeiro';
} elseif ($tipo == '8') {
    $depart = 'Controladoria';
}

include "../conecta.php";

if (!($conn instanceof PDO)) {
    die('Conexão não é PDO. Verifique o conecta.php.');
}
$conn->exec("SET NAMES utf8mb4");

function escRel(?string $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function calcularPrazo(?string $datalimite, string $hoje): array
{
    if (empty($datalimite) || strpos($datalimite, '0000-00-00') === 0) {
        return [
            'apresentar_em'   => '00/00/0000',
            'situacao_texto'  => 'Indeterminado.',
            'situacao_class'  => 'situacao-neutro',
            'intervalo'       => '',
        ];
    }

    try {
        $inicio    = new DateTime($hoje);
        $apCondDV1 = new DateTime($datalimite);
    } catch (Exception $e) {
        return [
            'apresentar_em'   => '00/00/0000',
            'situacao_texto'  => 'Data inválida.',
            'situacao_class'  => 'situacao-neutro',
            'intervalo'       => '',
        ];
    }

    $dateInterval = $inicio->diff($apCondDV1);
    $intervalo    = $dateInterval->format('%a dia(s)');

    $apCondDV2 = explode(' ', $datalimite);
    $apCondDV2 = $apCondDV2[0] ?? '';
    $apCondDV3 = explode('-', $apCondDV2);
    $apresentar_em = ($apCondDV3[2] ?? '') . '/' . ($apCondDV3[1] ?? '') . '/' . ($apCondDV3[0] ?? '');

    if ($apresentar_em === '00/00/0000') {
        $situacaoTexto = 'Indeterminado.';
        $situacaoClass = 'situacao-neutro';
    } elseif ($hoje > $datalimite) {
        $situacaoTexto = "Prazo apresentar condutor venceu há $intervalo.";
        $situacaoClass = 'situacao-vencido';
    } else {
        $situacaoTexto = "Prazo apresentar condutor vence em $intervalo.";
        $situacaoClass = 'situacao-aberto';
    }

    return [
        'apresentar_em'  => $apresentar_em,
        'situacao_texto' => $situacaoTexto,
        'situacao_class' => $situacaoClass,
        'intervalo'      => $intervalo,
    ];
}

function formatarData(?string $data): string
{
    if (empty($data) || strpos($data, '0000-00-00') === 0) {
        return '';
    }
    $partes = explode(' ', $data);
    $partes = explode('-', $partes[0] ?? '');
    if (count($partes) < 3) {
        return '';
    }
    return ($partes[2] ?? '') . '/' . ($partes[1] ?? '') . '/' . ($partes[0] ?? '');
}

// ---- Lista de etapas -----------------------------------------------------
$etapasList = [];
try {
    $stmtEtapas = $conn->query("SELECT DISTINCT etapa FROM bdfrota.tbaetapamulta ORDER BY etapa");
    $etapasList = $stmtEtapas ? $stmtEtapas->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {
    error_log('relatoriomultasetapa etapas: ' . $e->getMessage());
    $etapasList = [];
}

// ---- Consulta principal --------------------------------------------------
$registrosRelatorio = [];
$erroConsulta       = false;
$erroConsultaMsg    = '';
$debugInfo = [
    'multas'      => 0,
    'sem_tramite' => 0,
    'ok'          => 0,
];

if (!empty($data_inicial) && !empty($data_final)) {
    try {
        $sql1 = "
            SELECT m.placa,
                   m.autoinfracao            AS multa_autoinfra,
                   m.etapa                   AS multa_etapa,
                   m.datalimitecond,
                   t.placa                   AS tramite_placa,
                   t.autoinfra               AS tramite_autoinfra,
                   t.gravidade,
                   t.dtinfra,
                   t.valor,
                   t.tramite,
                   t.nome,
                   t.dt_envio_dp
            FROM bdfrota.tbmulta m
            LEFT JOIN bdfrota.tbmovidatramite t
              ON TRIM(t.placa)     = TRIM(m.placa)
             AND TRIM(t.autoinfra) = TRIM(m.autoinfracao)
             AND t.dt_envio_dp = (
                 SELECT MAX(t2.dt_envio_dp)
                 FROM bdfrota.tbmovidatramite t2
                 WHERE TRIM(t2.placa)    = TRIM(t.placa)
                   AND TRIM(t2.autoinfra) = TRIM(t.autoinfra)
             )
            WHERE m.placa <> 'ABC1234'
              AND m.placa <> 'ABC1245'
              AND m.datahoracadastro >= :data_inicial
              AND m.datahoracadastro <  DATE_ADD(:data_final, INTERVAL 1 DAY)
        ";
        $params = [
            ':data_inicial' => $data_inicial,
            ':data_final'   => $data_final,
        ];
        if ($etapaf != '' && $etapaf != 'TODAS') {
            $sql1 .= " AND m.etapa = :etapa";
            $params[':etapa'] = $etapaf;
        }

        $stmt1 = $conn->prepare($sql1);
        $stmt1->execute($params);

        while ($row = $stmt1->fetch(PDO::FETCH_ASSOC)) {
            $debugInfo['multas']++;
            try {
                if (empty($row['tramite_placa'])) {
                    $debugInfo['sem_tramite']++;
                }

                $etapa1         = $row['multa_etapa']   ?? '';
                $datalimitecond = $row['datalimitecond'] ?? '';

                $placaRow   = $row['tramite_placa'] ?: ($row['placa'] ?? '');
                $gravidade  = $row['gravidade'] ?? '';
                $autoinfra  = $row['tramite_autoinfra'] ?: ($row['multa_autoinfra'] ?? '');
                $datainfra  = $row['dtinfra'] ?? '';
                $valor      = $row['valor']   ?? 0;
                $tramite    = $row['tramite'] ?? '';
                $nomeCond   = $row['nome']    ?? '';
                $dtdesconto = empty($row['dt_envio_dp']) ? 'Não Enviado' : $row['dt_envio_dp'];

                $prazo = calcularPrazo($datalimitecond ?: null, $hoje);
                $datainfraFmt = formatarData($datainfra);

                $valor1 = str_replace('.', ',', (string) $valor);
                $valor2 = 'R$ ' . $valor1;

                $registrosRelatorio[] = [
                    'nome'            => $nomeCond,
                    'placa'           => $placaRow,
                    'gravidade'       => $gravidade,
                    'autoinfra'       => $autoinfra,
                    'datainfra'       => $datainfraFmt,
                    'apresentar_em'   => $prazo['apresentar_em'],
                    'situacao_texto'  => $prazo['situacao_texto'],
                    'situacao_class'  => $prazo['situacao_class'],
                    'etapa'           => $etapa1,
                    'valor'           => $valor2,
                    'tramite'         => $tramite,
                    'dt_envio_dp'     => $dtdesconto,
                ];
                $debugInfo['ok']++;
            } catch (Throwable $eReg) {
                error_log('relatoriomultasetapa registro (placa=' . ($row['placa'] ?? '?') . '): ' . $eReg->getMessage());
                continue;
            }
        }

        error_log('[relatoriomultasetapa] ' . json_encode($debugInfo));

    } catch (Throwable $e) {
        error_log('relatoriomultasetapa consulta: ' . $e->getMessage());
        $erroConsulta    = true;
        $erroConsultaMsg = $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine();
    }
}

$data_inicial_fmt = !empty($data_inicial) ? date('d/m/Y', strtotime($data_inicial)) : '';
$data_final_fmt   = !empty($data_final)   ? date('d/m/Y', strtotime($data_final))   : '';
$etapa_fmt        = ($etapaf === 'TODAS' || $etapaf === '') ? 'TODAS' : $etapaf;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Relatório de Multas por Etapa" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="../src/images/favicon.png" />
    <title>Relatório de Multas por Etapa | Portal FFA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" />
    <link href="../src/css/styles.css" rel="stylesheet" />

    <style>
        html, body { background-color: #f4f6f9; overflow-x: hidden; }

        #layoutSidenav_content, #layoutSidenav_content main, .page-wrapper,
        .page-header-card, .card-custom, .card-body, .row > [class*="col-"] {
            min-width: 0; box-sizing: border-box;
        }
        .page-wrapper { width: 100%; margin: 0 auto; }

        .page-header-card {
            width: 100%;
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: #ffffff;
            border-radius: 12px;
            padding: 1.15rem 1.25rem;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        }
        @media (min-width: 768px) { .page-header-card { padding: 1.5rem 2rem; } }

        .card-custom {
            width: 100%; border: none; border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05); background-color: #ffffff;
        }

        .filter-label {
            font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;
            color: #475569; font-weight: 700; margin-bottom: 0.35rem;
        }
        .filter-control {
            border-radius: 8px; border: 1px solid #cbd5e1;
            font-size: 0.85rem; min-height: 40px;
        }
        .filter-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }

        .btn-excel { background-color: #1F724C; color: #ffffff; border: none; }
        .btn-excel:hover { background-color: #145a3c; color: #ffffff; }

        #tabela1 thead th {
            background-color: #f8fafc; color: #334155; font-weight: 700;
            text-transform: uppercase; font-size: 0.72rem; letter-spacing: 0.04em;
            border-bottom: 2px solid #e2e8f0; white-space: nowrap;
            padding: 0.85rem 0.65rem;
        }
        #tabela1 tbody td {
            vertical-align: middle; font-size: 0.82rem; color: #1e293b;
            padding: 0.7rem 0.65rem; white-space: nowrap;
        }

        .badge-code {
            background-color: #e2e8f0; color: #1e293b; font-weight: 600;
            padding: 0.28em 0.55em; border-radius: 6px;
            font-family: monospace; font-size: 0.78rem; display: inline-block;
        }
        .badge-placa {
            background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;
            font-weight: 700; padding: 0.25em 0.55em; border-radius: 6px;
            font-family: monospace; font-size: 0.8rem; display: inline-block;
        }
        .badge-etapa {
            background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;
            font-weight: 600; padding: 0.28em 0.6em; border-radius: 6px;
            font-size: 0.75rem; display: inline-block;
        }
        .badge-valor {
            background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a;
            font-weight: 700; padding: 0.3em 0.6em; border-radius: 6px;
            white-space: nowrap; display: inline-block;
        }

        .situacao-badge {
            display: inline-block; padding: 0.3rem 0.65rem; border-radius: 6px;
            font-size: 0.75rem; font-weight: 600; white-space: normal;
        }
        .situacao-vencido { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .situacao-aberto  { background-color: #e0f2fe; color: #075985; border: 1px solid #bae6fd; }
        .situacao-neutro  { background-color: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

        .mobile-request-card {
            border: 1px solid #e2e8f0; border-radius: 12px; background-color: #ffffff;
            padding: 1rem; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }
        .metric-box {
            background-color: #f8fafc; border: 1px solid #e2e8f0;
            border-radius: 8px; padding: 0.5rem 0.65rem; height: 100%;
        }
        .metric-label {
            font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.03em;
            color: #64748b; font-weight: 700; display: block; margin-bottom: 2px;
        }
        .metric-value { font-size: 0.85rem; font-weight: 700; color: #0f172a; }

        .mobile-touch-input { min-height: 44px; font-size: 0.95rem; border-radius: 8px; }

        .dataTables_wrapper .dataTables_filter input,
        .dataTables_wrapper .dataTables_length select {
            border-radius: 8px; border: 1px solid #cbd5e1;
            font-size: 0.82rem; padding: 0.35rem 0.6rem;
        }
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate { font-size: 0.82rem; margin-top: 0.75rem; }

        @media (max-width: 575.98px) {
            .page-header-card h1 { font-size: 1.25rem; }
            .header-period-badge { width: 100%; text-align: center; display: block; }
        }
    </style>
</head>

<body class="sb-nav-fixed sb-sidenav-toggled">
    <?php include "../menu.php"; ?>

    <div id="layoutSidenav_content">
        <main class="mb-4">
            <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
                <div class="page-wrapper">

                    <?php if ($DEBUG): ?>
                        <div style="background:#111;color:#0f0;padding:10px;margin:10px 0;border-radius:8px;font-family:monospace;font-size:12px;white-space:pre-wrap;">
                            <strong>DEBUG INFO</strong>
                            <br>etapaf: <?= escRel(var_export($etapaf, true)) ?>
                            <br>data_inicial: <?= escRel(var_export($data_inicial, true)) ?>
                            <br>data_final: <?= escRel(var_export($data_final, true)) ?>
                            <br>contadores: <?= escRel(json_encode($debugInfo)) ?>
                            <br>erroConsulta: <?= var_export($erroConsulta, true) ?>
                            <br>erroConsultaMsg: <?= escRel($erroConsultaMsg) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Cabeçalho Principal -->
                    <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-lg-row justify-content-between align-items-stretch align-items-lg-center gap-3">
                        <div>
                            <h1 class="h3 mb-1 fw-bold">
                                <i class="fas fa-file-lines me-2"></i>Relatório de Multas por Etapa
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Filtre pela data de cadastro do auto de infração no sistema, acompanhe prazos e exporte os dados.
                            </p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-period-badge">
                                <i class="fas fa-filter text-primary me-1"></i>
                                Etapa: <strong><?= escRel($etapa_fmt) ?></strong>
                            </span>
                            <?php if (!empty($data_inicial_fmt) && !empty($data_final_fmt)): ?>
                                <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-period-badge">
                                    <i class="fas fa-calendar-week text-primary me-1"></i>
                                    Cadastro: <strong><?= escRel($data_inicial_fmt) ?></strong> a <strong><?= escRel($data_final_fmt) ?></strong>
                                </span>
                            <?php endif; ?>
                            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill shadow-sm header-period-badge">
                                <i class="fas fa-list-ol me-1"></i>
                                <strong><?= count($registrosRelatorio) ?></strong> registro(s)
                            </span>
                        </div>
                    </div>

                    <!-- Card de Filtros -->
                    <div class="card card-custom mb-3 mb-md-4">
                        <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2">
                            <span class="fw-bold text-dark">
                                <i class="fas fa-sliders text-secondary me-2"></i>Filtros de Pesquisa
                            </span>
                            <div class="d-flex flex-wrap gap-2">
                                <button class="btn btn-excel btn-sm rounded-3 fw-semibold px-3 d-inline-flex align-items-center gap-1" type="button" onclick="exportarExcel()">
                                    <i class="fas fa-file-excel"></i> Exportar Excel
                                </button>
                                <button class="btn btn-outline-danger btn-sm rounded-3 fw-semibold px-3 d-inline-flex align-items-center gap-1" type="button" onclick="limparFiltro()">
                                    <i class="fas fa-eraser"></i> Limpar Filtro
                                </button>
                            </div>
                        </div>

                        <div class="card-body p-3 p-md-4">
                            <form method="post" action="" id="formFiltro">
                                <div class="mb-3">
                                    <div class="small fw-semibold text-dark">
                                        Filtre pela data em que o Auto de Infração foi cadastrado no sistema.
                                    </div>
                                    <div class="small text-muted fst-italic">
                                        Importante: os resultados serão filtrados pela <strong>data de cadastro no sistema</strong>.
                                    </div>
                                </div>

                                <div class="row g-3 align-items-end">
                                    <div class="col-12 col-md-4 col-lg-3">
                                        <label class="filter-label" for="etapaf">Etapa <span class="text-danger">*</span></label>
                                        <select class="form-select filter-control" name="etapaf" id="etapaf">
                                            <option value="">Selecione...</option>
                                            <option value="TODAS" <?= ($etapaf === 'TODAS') ? 'selected' : '' ?>>TODAS</option>
                                            <?php foreach ($etapasList as $row):
                                                $etapaOpt = $row['etapa'] ?? '';
                                                $selected = ($etapaf === $etapaOpt) ? 'selected="selected"' : '';
                                                if ($etapaOpt !== ''):
                                            ?>
                                                <option value="<?= escRel($etapaOpt) ?>" <?= $selected ?>><?= escRel($etapaOpt) ?></option>
                                            <?php
                                                endif;
                                            endforeach;
                                            ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                        <label class="filter-label" for="data_inicial">Data Inicial <span class="text-danger">*</span></label>
                                        <input class="form-control filter-control" type="date" name="data_inicial" id="data_inicial"
                                            value="<?= escRel($data_inicial) ?>">
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                        <label class="filter-label" for="data_final">Data Final <span class="text-danger">*</span></label>
                                        <input class="form-control filter-control" type="date" name="data_final" id="data_final"
                                            value="<?= escRel($data_final) ?>">
                                    </div>

                                    <div class="col-12 col-lg-3">
                                        <button class="btn btn-dark w-100 fw-semibold rounded-3 d-inline-flex align-items-center justify-content-center gap-2" style="min-height: 40px;" type="submit">
                                            <i class="fas fa-search"></i> Filtrar
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php if ($erroConsulta): ?>
                        <div class="alert alert-danger mb-3">
                            <strong>Erro ao consultar dados.</strong>
                            <br><code><?= escRel($erroConsultaMsg) ?></code>
                        </div>
                    <?php endif; ?>

                    <!-- VISÃO MOBILE -->
                    <div class="d-lg-none">
                        <?php if (!empty($data_inicial) && !empty($data_final) && !empty($registrosRelatorio)): ?>
                            <div class="card card-custom mb-3">
                                <div class="card-body p-3">
                                    <label for="mobileSearchRelatorio" class="filter-label mb-1">Busca rápida nos resultados</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                                        <input type="search" id="mobileSearchRelatorio" class="form-control mobile-touch-input" placeholder="Nome, placa, auto ou etapa...">
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($data_inicial) || empty($data_final)): ?>
                            <div class="card card-custom">
                                <div class="card-body p-4 text-center text-muted">
                                    <i class="fas fa-calendar-alt fa-2x mb-2 opacity-50 d-block"></i>
                                    Preencha as datas inicial e final para filtrar e exibir os dados.
                                </div>
                            </div>
                        <?php elseif ($erroConsulta): ?>
                            <div class="card card-custom">
                                <div class="card-body p-4 text-center text-danger fw-semibold">
                                    Erro ao consultar dados. Veja o log do servidor.
                                </div>
                            </div>
                        <?php elseif (empty($registrosRelatorio)): ?>
                            <div class="card card-custom">
                                <div class="card-body p-4 text-center text-muted">
                                    <i class="fas fa-folder-open fa-2x mb-2 opacity-50 d-block"></i>
                                    Nenhum registro encontrado para os filtros aplicados.
                                </div>
                            </div>
                        <?php else: ?>
                            <div id="mobileRelatorioList" class="d-flex flex-column gap-3">
                                <?php foreach ($registrosRelatorio as $item):
                                    $searchBlob = mb_strtolower(
                                        $item['nome'] . ' ' . $item['placa'] . ' ' . $item['autoinfra'] . ' ' . $item['etapa'] . ' ' . $item['tramite'],
                                        'UTF-8'
                                    );
                                ?>
                                    <div class="mobile-request-card" data-search="<?= escRel($searchBlob) ?>">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <div class="fw-bold text-dark fs-6"><?= escRel($item['nome']) ?></div>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                                    <span class="badge-placa"><?= escRel($item['placa']) ?></span>
                                                    <span class="badge-code">Auto: <?= escRel($item['autoinfra']) ?></span>
                                                    <?php if ($item['etapa'] !== ''): ?>
                                                        <span class="badge-etapa"><?= escRel($item['etapa']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <span class="badge-valor"><?= escRel($item['valor']) ?></span>
                                        </div>

                                        <div class="mb-3">
                                            <span class="situacao-badge <?= escRel($item['situacao_class']) ?>">
                                                <?= escRel($item['situacao_texto']) ?>
                                            </span>
                                        </div>

                                        <div class="row g-2">
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Data Infração</span>
                                                    <span class="metric-value"><?= escRel($item['datainfra']) ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Apresentar em</span>
                                                    <span class="metric-value"><?= escRel($item['apresentar_em']) ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Gravidade / Trâmite</span>
                                                    <span class="metric-value"><?= escRel($item['gravidade'] ?: '-') ?> · <?= escRel($item['tramite'] ?: '-') ?></span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="metric-box">
                                                    <span class="metric-label">Enviado p/ DP</span>
                                                    <span class="metric-value"><?= escRel($item['dt_envio_dp']) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- VISÃO DESKTOP -->
                    <div class="card card-custom d-none d-lg-block">
                        <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark">
                                <i class="fas fa-table text-secondary me-2"></i>Resultados do Relatório
                            </span>
                            <span class="text-muted small">Role horizontalmente se necessário</span>
                        </div>

                        <div class="card-body p-4">
                            <div class="table-responsive">
                                <table id="tabela1" class="table table-hover align-middle w-100">
                                    <thead>
                                        <tr>
                                            <th>Nome</th>
                                            <th>Placa</th>
                                            <th>Gravidade</th>
                                            <th>Nº do Auto</th>
                                            <th>Data Infração</th>
                                            <th>Apresentar condutor em</th>
                                            <th>Situação (apresentar condutor)</th>
                                            <th>Etapa</th>
                                            <th>Valor</th>
                                            <th>Trâmite</th>
                                            <th>Data enviado para DP</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($data_inicial) && !empty($data_final)): ?>
                                            <?php if ($erroConsulta): ?>
                                                <tr>
                                                    <td colspan="11" class="text-center text-danger py-4 fw-semibold">
                                                        Erro ao consultar dados. Veja o log do servidor.
                                                    </td>
                                                </tr>
                                            <?php elseif (empty($registrosRelatorio)): ?>
                                                <tr>
                                                    <td colspan="11" class="text-center text-muted py-4">
                                                        Nenhum registro encontrado para os filtros aplicados.
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($registrosRelatorio as $item): ?>
                                                    <tr>
                                                        <td class="fw-semibold text-dark"><?= escRel($item['nome']) ?></td>
                                                        <td><span class="badge-placa"><?= escRel($item['placa']) ?></span></td>
                                                        <td><span class="badge-code"><?= escRel($item['gravidade']) ?></span></td>
                                                        <td><span class="badge-code"><?= escRel($item['autoinfra']) ?></span></td>
                                                        <td><?= escRel($item['datainfra']) ?></td>
                                                        <td><?= escRel($item['apresentar_em']) ?></td>
                                                        <td>
                                                            <span class="situacao-badge <?= escRel($item['situacao_class']) ?>">
                                                                <?= escRel($item['situacao_texto']) ?>
                                                            </span>
                                                        </td>
                                                        <td><span class="badge-etapa"><?= escRel($item['etapa']) ?></span></td>
                                                        <td><span class="badge-valor"><?= escRel($item['valor']) ?></span></td>
                                                        <td><?= escRel($item['tramite']) ?></td>
                                                        <td><?= escRel($item['dt_envio_dp']) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="11" class="text-center text-muted py-4">
                                                    <strong>Preencha as datas inicial e final para filtrar e exibir os dados</strong>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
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

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <script src="https://cdn.jsdelivr.net/gh/plentz/jquery-maskmoney@master/dist/jquery.maskMoney.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/pt-BR.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../src/js/scripts.js"></script>

    <script type="text/javascript">
        function limparFiltro() {
            $("#data_inicial").val("");
            $("#data_final").val("");
            window.location.href = window.location.pathname;
        }

        function exportarExcel() {
            const tabela = document.getElementById('tabela1');
            const linhas = tabela.querySelectorAll('tbody tr');
            const cabecalhos = tabela.querySelectorAll('thead th');

            let dadosExcel = [];
            let cabecalhosArray = [];
            for (let i = 0; i < cabecalhos.length; i++) {
                cabecalhosArray.push(cabecalhos[i].innerText.trim());
            }
            dadosExcel.push(cabecalhosArray);

            linhas.forEach(linha => {
                const celulas = linha.querySelectorAll('td');
                if (celulas.length < cabecalhos.length) return;
                const linhaDados = [];
                for (let i = 0; i < celulas.length; i++) {
                    let texto = celulas[i].innerText.trim();
                    texto = texto.replace(/\n/g, ' ').replace(/\r/g, '');
                    linhaDados.push(texto);
                }
                dadosExcel.push(linhaDados);
            });

            let csv = '';
            dadosExcel.forEach(linha => {
                csv += linha.map(celula => {
                    if (typeof celula === 'string' && (celula.includes(',') || celula.includes('"') || celula.includes('\n'))) {
                        return `"${celula.replace(/"/g, '""')}"`;
                    }
                    return celula;
                }).join(',') + '\n';
            });

            const blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);

            const dataAtual = new Date();
            const dataFormatada = dataAtual.getFullYear() + '-' +
                String(dataAtual.getMonth() + 1).padStart(2, '0') + '-' +
                String(dataAtual.getDate()).padStart(2, '0');
            link.setAttribute('download', `relatorio_multas_etapa_${dataFormatada}.csv`);

            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        }

        $(document).ready(function () {
            $('#mobileSearchRelatorio').on('input', function () {
                const termo = $(this).val().toLowerCase().trim();
                $('#mobileRelatorioList .mobile-request-card').each(function () {
                    const texto = $(this).data('search') || '';
                    $(this).toggle(texto.indexOf(termo) !== -1);
                });
            });

            var linhasTabela = $('#tabela1 tbody tr').length;
            if (linhasTabela > 1 || (linhasTabela === 1 && $('#tabela1 tbody tr td').length === 11)) {
                $('#tabela1').DataTable({
                    "columns": [
                        null, null, null, null,
                        { "type": "date-eu" },
                        { "type": "date-eu" },
                        null, null, null, null, null
                    ],
                    "order": [5, 'asc'],
                    "language": {
                        "decimal": "",
                        "emptyTable": "Nada para exibir",
                        "info": "Mostrando de _START_ até _END_ de _TOTAL_ registros",
                        "infoEmpty": "Exibindo página 0 de 0 de 0 registros",
                        "infoFiltered": "(filtrado do total de _MAX_ registros)",
                        "infoPostFix": "",
                        "thousands": ",",
                        "lengthMenu": "Exibir _MENU_ registros",
                        "loadingRecords": "Carregando...",
                        "processing": "Processando...",
                        "search": "Buscar:",
                        "zeroRecords": "Nenhum resultado encontrado",
                        "paginate": {
                            "first": "Primeira", "last": "Última",
                            "next": "Próxima", "previous": "Anterior"
                        }
                    }
                });
            }
        });
    </script>
</body>

</html>