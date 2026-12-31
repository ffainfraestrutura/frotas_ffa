<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null || (string)$perfil === '') {
    echo "<script>alert('Você deve logar para ter acesso'); window.location='index.php';</script>";
    exit;
}

if ((string)$perfil === '0') {
    echo "<script>alert('Você não tem permissão'); window.location='index.php';</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoOrcamentoSemanal($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = function_exists('')
        ? ((string)$valor)
        : (string)$valor;

    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
    }

    return $texto;
}

function escapeSqlOrcamentoSemanal($conn, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($conn, $str);
    }
    return addslashes($str);
}

function validarDataOrcamentoSemanal($dataStr)
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataStr)) {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $dataStr);
    if (!$dt || $dt->format('Y-m-d') !== $dataStr) {
        return '';
    }
    return $dt->format('Y-m-d');
}

function formatarDataBrOrcamentoSemanal($dataStr)
{
    $valida = validarDataOrcamentoSemanal($dataStr);
    if ($valida === '') {
        return '-';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $valida);
    return $dt ? $dt->format('d/m/Y') : $valida;
}

function formatarMoedaBrOrcamentoSemanal($valor)
{
    $num = is_numeric($valor) ? (float)$valor : 0.0;
    return 'R$ ' . number_format($num, 2, ',', '.');
}

$mostrar_dados = isset($_POST['useg']) || isset($_POST['gerente_filter']);
$usegInput = isset($_POST['useg']) ? trim((string)$_POST['useg']) : '';
$gerente_filter = isset($_POST['gerente_filter']) ? trim((string)$_POST['gerente_filter']) : '';

$usegValidada = validarDataOrcamentoSemanal($usegInput);
if ($usegValidada === '') {
    $usegValidada = date('Y-m-d', strtotime('last monday'));
    $datam1 = date('Y-m-d', strtotime('-1 day'));
} else {
    $dtInicio = DateTime::createFromFormat('Y-m-d', $usegValidada);
    $dtFim = clone $dtInicio;
    $dtFim->modify('+6 days');
    $datam1 = $dtFim->format('Y-m-d');
}

$usegEsc = escapeSqlOrcamentoSemanal($conn ?? null, $usegValidada);
$datam1Esc = escapeSqlOrcamentoSemanal($conn ?? null, $datam1);

$filtro_gerente_sql = '';
if ($gerente_filter !== '') {
    $gerenteEsc = escapeSqlOrcamentoSemanal($conn ?? null, $gerente_filter);
    $filtro_gerente_sql = " AND EXISTS (
        SELECT 1 FROM bdcorp.tbusuario u2
        JOIN bdcorp.tbsupervisor s2 ON u2.idtbsupervisor = s2.idtbsupervisor
        JOIN bdcorp.tbcoord c2 ON s2.idtbcoordenador = c2.idtbcoordenador
        JOIN bdcorp.tbgerente g2 ON c2.idtbgerente = g2.idtbgerente
        WHERE u2.matricula = s.matricula AND g2.matricula = '$gerenteEsc'
    )";
}

$periodosOpcoes = [];
$sqlPeriodos = "SELECT DISTINCT data FROM bdfrota.tbsaldo ORDER BY data DESC";
$resPeriodos = app_query($sqlPeriodos) or die(app_db_error());
while ($rowP = app_fetch_array($resPeriodos)) {
    if (!is_array($rowP)) {
        continue;
    }
    $rawData = trim((string)($rowP['data'] ?? ($rowP[0] ?? '')));
    $partes = explode(' ', $rawData);
    $dataBase = validarDataOrcamentoSemanal($partes[0] ?? '');
    if ($dataBase === '') {
        continue;
    }
    $dtP = DateTime::createFromFormat('Y-m-d', $dataBase);
    $dtPFim = clone $dtP;
    $dtPFim->modify('+6 days');
    $periodosOpcoes[] = [
        'value' => $dataBase,
        'label' => $dtP->format('d/m/Y') . ' até ' . $dtPFim->format('d/m/Y'),
    ];
}

$gerentesOpcoes = [];
$sqlGerentes = "SELECT DISTINCT g.matricula, f.nome
                FROM bdcorp.tbgerente g
                JOIN bdcorp.tbfuncionario f ON g.matricula = f.matricula
                WHERE f.status = 'Ativo'
                ORDER BY f.nome";
$resGerentes = app_query($sqlGerentes) or die(app_db_error());
while ($rowG = app_fetch_array($resGerentes)) {
    if (!is_array($rowG)) {
        continue;
    }
    $matG = trim((string)($rowG['matricula'] ?? ($rowG[0] ?? '')));
    $nomeG = trim(normalizarTextoOrcamentoSemanal($rowG['nome'] ?? ($rowG[1] ?? '')));
    if ($matG !== '') {
        $gerentesOpcoes[] = [
            'matricula' => $matG,
            'nome'      => $nomeG !== '' ? $nomeG : $matG,
        ];
    }
}

$linhasOrcamento = [];

if ($mostrar_dados) {
    $cota_extra_map = [];
    $sqlCotaExtra = "SELECT matricula, COALESCE(SUM(valorinserido), 0) AS total_cota_extra
                     FROM bdfrota.tbcotaextraac
                     WHERE data >= '$usegEsc 00:00:00'
                       AND data <= '$datam1Esc 23:59:59'
                     GROUP BY matricula";
    $resCotaExtra = app_query($sqlCotaExtra) or die(app_db_error());
    while ($rowCe = app_fetch_array($resCotaExtra)) {
        if (!is_array($rowCe)) {
            continue;
        }
        $matCe = trim((string)($rowCe['matricula'] ?? ($rowCe[0] ?? '')));
        $valCe = $rowCe['total_cota_extra'] ?? ($rowCe[1] ?? 0);
        if ($matCe !== '') {
            $cota_extra_map[$matCe] = is_numeric($valCe) ? (float)$valCe : 0.0;
        }
    }

    $sqlSaldo = "SELECT
                s.matricula,
                MAX(s.kmproj) AS kmproj,
                MAX(s.kmosatual) AS kmosatual,
                MAX(s.orcsemanal) AS orcsemanal,
                MAX(s.totalextra) AS totalextra,
                MAX(s.kmproj - s.kmosatual) AS diferenca,
                MAX(s.valoraplicado) AS valoraplicado,
                MAX(s.kmorcsem) AS kmorcsem,
                MAX(s.slddscnt) AS slddscnt,
                MAX(s.sldprjtd) AS sldprjtd,
                COALESCE(MAX(s.valorcomb), 0) AS valorcomb,
                MAX(u.nome) AS nometec,
                MAX(u.idtbsupervisor) AS idtbsupervisor,
                MAX(fs.nome) AS nomesup,
                MAX(fc.nome) AS nomecoordenador,
                MAX(fg.nome) AS nomegerente,
                MAX(cxc.ds_placa) AS ds_placa,
                MAX(v.unidade) AS unidade,
                MAX(atv.tipo) AS tipovel_desc,
                MAX(tv.km_litro_previsto) AS km_litro_previsto,
                MAX(v.combustivel) AS combustivel,
                MAX(tv2.km_litro_previsto) AS km_litro_vc,
                MAX(tv2.idtbtipoveiculo) AS id_tipo_vc
             FROM bdfrota.tbsaldo s
             LEFT JOIN bdcorp.tbusuario u ON s.matricula = u.matricula
             LEFT JOIN bdcorp.tbsupervisor sup ON u.idtbsupervisor = sup.idtbsupervisor
             LEFT JOIN bdcorp.tbfuncionario fs ON sup.matricula = fs.matricula
             LEFT JOIN bdcorp.tbcoord coord ON sup.idtbcoordenador = coord.idtbcoordenador
             LEFT JOIN bdcorp.tbfuncionario fc ON coord.matricula = fc.matricula AND fc.status = 'Ativo'
             LEFT JOIN bdcorp.tbgerente ger ON coord.idtbgerente = ger.idtbgerente
             LEFT JOIN bdcorp.tbfuncionario fg ON ger.matricula = fg.matricula AND fg.status = 'Ativo'
             LEFT JOIN bdfrota.tbcarrosxcolaborador cxc ON s.matricula = cxc.id_colaborador
             LEFT JOIN bdfrota.tbveiculo v ON cxc.ds_placa = v.placa
             LEFT JOIN bdfrota.tbatipovel atv ON v.tipovel = atv.idtbatipovel
             LEFT JOIN bdfrota.tbtipoveiculo tv ON v.tipovel = tv.idtbtipoveiculo
             LEFT JOIN bdfrota.tbtipoveiculo tv2 ON UPPER(atv.tipo) = UPPER(tv2.descricao)
                 AND UPPER(CASE WHEN v.combustivel = 'ALCOOL' THEN 'ETANOL' ELSE v.combustivel END) = UPPER(tv2.tipo_combustivel)
             WHERE s.data >= '$usegEsc'
               AND s.data <= '$datam1Esc'
               $filtro_gerente_sql
             GROUP BY s.matricula
             ORDER BY diferenca DESC";

    $resultado = app_query($sqlSaldo) or die(app_db_error());

    $diaSemanaHoje = strtolower((string)date('l'));
    $ehSegunda = ($diaSemanaHoje === 'monday');
    $domingo = date('Y-m-d', strtotime('last sunday'));
    $hoje = date('Y-m-d');
    $domingoEsc = escapeSqlOrcamentoSemanal($conn ?? null, $domingo);
    $hojeEsc = escapeSqlOrcamentoSemanal($conn ?? null, $hoje);

    while ($row = app_fetch_array($resultado)) {
        if (!is_array($row)) {
            continue;
        }

        $nomesup = trim(normalizarTextoOrcamentoSemanal($row['nomesup'] ?? ($row[13] ?? '')));
        if ($nomesup === '') {
            continue;
        }

        $mattec = trim((string)($row['matricula'] ?? ($row[0] ?? '')));
        $cota_inicial_tecnico = isset($row['sldprjtd']) && is_numeric($row['sldprjtd'])
            ? (float)$row['sldprjtd']
            : (isset($row[9]) && is_numeric($row[9]) ? (float)$row[9] : 0.0);

        $orcsem = $cota_inicial_tecnico;
        $orcsem80 = round($cota_inicial_tecnico * 0.80, 2);
        $totcot = isset($cota_extra_map[$mattec]) ? (float)$cota_extra_map[$mattec] : 0.0;

        $valorcomb_num = isset($row['valorcomb']) && is_numeric($row['valorcomb'])
            ? (float)$row['valorcomb']
            : (isset($row[10]) && is_numeric($row[10]) ? (float)$row[10] : 0.0);

        $total_combustivel_disponivel = $orcsem80 + $totcot;
        $qtd_litros = 0.0;
        if ($valorcomb_num > 0 && $total_combustivel_disponivel > 0) {
            $qtd_litros = $total_combustivel_disponivel / $valorcomb_num;
        }

        $nometec = trim(normalizarTextoOrcamentoSemanal($row['nometec'] ?? ($row[11] ?? '')));
        $nomecoordenador = trim(normalizarTextoOrcamentoSemanal($row['nomecoordenador'] ?? ($row[14] ?? 'N/A')));
        $nomegerente = trim(normalizarTextoOrcamentoSemanal($row['nomegerente'] ?? ($row[15] ?? 'N/A')));
        $placa = trim(normalizarTextoOrcamentoSemanal($row['ds_placa'] ?? ($row[16] ?? '')));
        $unidade = trim(normalizarTextoOrcamentoSemanal($row['unidade'] ?? ($row[17] ?? '')));
        $tipovel = trim(normalizarTextoOrcamentoSemanal($row['tipovel_desc'] ?? ($row[18] ?? '')));
        $combustivel = trim(normalizarTextoOrcamentoSemanal($row['combustivel'] ?? ($row[20] ?? '')));
        $km_litro_vc = isset($row['km_litro_vc']) && is_numeric($row['km_litro_vc'])
            ? (float)$row['km_litro_vc']
            : (isset($row[21]) && is_numeric($row[21]) ? (float)$row[21] : 0.0);

        if (strtoupper($tipovel) === 'LEVE') {
            $km_litro_vc = (strtoupper($unidade) === 'SP') ? 8.0 : 10.0;
        }

        $combustivel_exibicao = (strtoupper($combustivel) === 'ALCOOL') ? 'ETANOL' : $combustivel;

        $km_projetado_atual = 0.0;
        if ($km_litro_vc > 0 && $qtd_litros > 0) {
            $km_projetado_atual = $qtd_litros * $km_litro_vc;
        }

        $kmgps = 0.0;
        if ($placa !== '' && function_exists('app_db')) {
            $placaEsc = escapeSqlOrcamentoSemanal($conn ?? null, $placa);
            $conexao5 = app_db('FROTAS');
            if ($conexao5) {
                if ($ehSegunda) {
                    $sql5 = "SELECT ROUND((MAX(kmtotal) - MIN(kmtotal)), 2) AS kmsem
                             FROM bdfrota.tbgps
                             WHERE placa = '$placaEsc'
                               AND datagps >= '$usegEsc'
                               AND datagps <= '$datam1Esc'
                             GROUP BY placa";
                } else {
                    $sql5 = "SELECT ROUND((MAX(kmtotal) - MIN(kmtotal)), 2) AS kmsem
                             FROM bdfrota.tbgps
                             WHERE placa = '$placaEsc'
                               AND datagps >= '$domingoEsc'
                               AND datagps <= '$hojeEsc'
                             GROUP BY placa";
                }
                $resultado5 = app_query($conexao5, $sql5);
                if ($resultado5) {
                    $row5 = app_fetch_array($resultado5, PDO::FETCH_BOTH);
                    if (is_array($row5) && isset($row5[0]) && is_numeric($row5[0])) {
                        $kmgps = (float)$row5[0];
                    }
                }
                if (function_exists('app_db_close')) {
                    app_db_close($conexao5);
                }
            }
        }

        $linhasOrcamento[] = [
            'mattec'             => $mattec,
            'nometec'            => $nometec,
            'nomesup'            => $nomesup,
            'nomecoordenador'    => $nomecoordenador !== '' ? $nomecoordenador : 'N/A',
            'nomegerente'        => $nomegerente !== '' ? $nomegerente : 'N/A',
            'placa'              => $placa,
            'orcsem_fmt'         => formatarMoedaBrOrcamentoSemanal($orcsem),
            'orcsem80_fmt'       => formatarMoedaBrOrcamentoSemanal($orcsem80),
            'totcot_fmt'         => formatarMoedaBrOrcamentoSemanal($totcot),
            'valorcomb_fmt'      => formatarMoedaBrOrcamentoSemanal($valorcomb_num),
            'km_projetado_fmt'   => number_format($km_projetado_atual, 2, ',', '.'),
            'kmgps'              => $kmgps,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Orçamento Semanal" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Orçamento Semanal | Portal FFA</title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
    <link href="src/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

    <style>
        html,
        body {
            background-color: #f4f6f9;
            color: #1e293b;
            overflow-x: hidden;
        }

        #layoutSidenav_content,
        #layoutSidenav_content main,
        .page-wrapper,
        .page-header-card,
        .card-custom,
        .card-body,
        .row>[class*="col-"] {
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
            font-size: 0.9rem;
            color: #1e293b;
            margin-bottom: 0.35rem;
        }

        .mobile-touch-input {
            min-height: 44px;
            font-size: 0.92rem;
        }

        .mobile-touch-btn {
            min-height: 44px;
            font-weight: 600;
            font-size: 0.9rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
        }

        .table-orcamento {
            font-size: 0.84rem;
        }

        .table-orcamento th,
        .table-orcamento td {
            vertical-align: middle;
        }

        @media (max-width: 575.98px) {
            .page-header-card h1 {
                font-size: 1.25rem;
            }

            .mobile-touch-btn {
                width: 100%;
            }
        }
    </style>
</head>

<body class="sb-nav-fixed vsc-initialized">
    <?php include "menu.php"; ?>

    <div id="layoutSidenav_content">
        <main class="mb-4">
            <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
                <div class="page-wrapper">

                    <!-- Cabeçalho -->
                    <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
                        <div>
                            <h1 class="h3 mb-1 fw-bold">
                                <i class="fas fa-calendar-week me-2"></i>Orçamento Semanal
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Período: <strong><?= htmlspecialchars(formatarDataBrOrcamentoSemanal($usegValidada), ENT_QUOTES, 'UTF-8') ?></strong>
                                até <strong><?= htmlspecialchars(formatarDataBrOrcamentoSemanal($datam1), ENT_QUOTES, 'UTF-8') ?></strong>
                            </p>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <a href="dashboard.php" class="btn btn-outline-light mobile-touch-btn px-3">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Dashboard Inicial</span>
                            </a>
                            <button type="button" id="exportExcel" class="btn btn-success mobile-touch-btn px-3">
                                <i class="fas fa-file-excel"></i>
                                <span>Exportar Excel</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card Filtros -->
                    <div class="card card-custom mb-3 mb-md-4">
                        <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
                            <i class="fas fa-filter me-2 text-primary"></i>Filtros de Consulta
                        </div>
                        <div class="card-body p-3 p-md-4">
                            <form action="./detalhes-kmproj-kmos.php" method="post" class="row g-3 align-items-end">
                                <div class="col-12 col-md-5">
                                    <label for="inputGroupSelect04" class="form-label">Período</label>
                                    <select class="form-select mobile-touch-input" id="inputGroupSelect04" name="useg">
                                        <?php foreach ($periodosOpcoes as $periodo): ?>
                                            <?php $isSel = ($periodo['value'] === $usegValidada) ? 'selected' : ''; ?>
                                            <option value="<?= htmlspecialchars($periodo['value'], ENT_QUOTES, 'UTF-8') ?>" <?= $isSel ?>>
                                                <?= htmlspecialchars($periodo['label'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-12 col-md-4">
                                    <label for="gerenteFilter" class="form-label">Gerente</label>
                                    <select class="form-select mobile-touch-input" id="gerenteFilter" name="gerente_filter">
                                        <option value="">Todos os Gerentes</option>
                                        <?php foreach ($gerentesOpcoes as $ger): ?>
                                            <?php $isSelGer = ($ger['matricula'] === $gerente_filter) ? 'selected' : ''; ?>
                                            <option value="<?= htmlspecialchars($ger['matricula'], ENT_QUOTES, 'UTF-8') ?>" <?= $isSelGer ?>>
                                                <?= htmlspecialchars($ger['nome'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-12 col-md-3 d-flex flex-column flex-sm-row gap-2">
                                    <button type="submit" class="btn btn-success mobile-touch-btn flex-fill">
                                        <i class="fas fa-search"></i>
                                        <span>Filtrar</span>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary mobile-touch-btn px-3" onclick="window.location.href='detalhes-kmproj-kmos.php'">
                                        Limpar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Card Tabela -->
                    <div class="card card-custom mb-4">
                        <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
                            <span class="fw-semibold text-dark">
                                <i class="fas fa-table me-2 text-primary"></i>Detalhamento Semanal por Técnico
                            </span>
                            <span class="badge bg-primary rounded-pill px-3 py-2">
                                <?= count($linhasOrcamento) ?> registro(s)
                            </span>
                        </div>

                        <div class="card-body p-3 p-md-4">
                            <div class="table-responsive">
                                <table id="datatablesSimple" class="table table-bordered table-hover table-orcamento align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-nowrap">Matrícula</th>
                                            <th class="text-nowrap">Técnico</th>
                                            <th class="text-nowrap">Supervisor</th>
                                            <th class="text-nowrap">Coordenador</th>
                                            <th class="text-nowrap">Gerente</th>
                                            <th class="text-nowrap">Placa</th>
                                            <th class="text-nowrap text-end">Cota Semanal 100%</th>
                                            <th class="text-nowrap text-end">Cota Semanal 80%</th>
                                            <th class="text-nowrap text-end">Cota Extra</th>
                                            <th class="text-nowrap text-end">Valor Combustível</th>
                                            <th class="text-nowrap text-end">KM Projetado Atual</th>
                                            <th class="text-nowrap text-center">Deslocamento</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!$mostrar_dados): ?>
                                            <tr>
                                                <td colspan="12" class="text-center py-4 text-muted">
                                                    <i class="fas fa-filter fa-lg mb-2 d-block"></i>
                                                    Selecione um <strong>Período</strong> e clique em <strong>Filtrar</strong> para exibir os dados.
                                                </td>
                                            </tr>
                                        <?php elseif (empty($linhasOrcamento)): ?>
                                            <tr>
                                                <td colspan="12" class="text-center py-4 text-muted">
                                                    <i class="fas fa-info-circle fa-lg mb-2 d-block"></i>
                                                    Nenhum registro encontrado para o período e filtro selecionados.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($linhasOrcamento as $item): ?>
                                                <?php
                                                $urlDetalhes = '/painel-suporte/rotaspmatric.php?mattec='
                                                    . urlencode($item['mattec'])
                                                    . '&diai='
                                                    . urlencode($usegValidada);
                                                ?>
                                                <tr>
                                                    <td class="text-nowrap"><?= htmlspecialchars($item['mattec'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap"><?= htmlspecialchars($item['nometec'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap"><?= htmlspecialchars($item['nomesup'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap"><?= htmlspecialchars($item['nomecoordenador'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap"><?= htmlspecialchars($item['nomegerente'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap"><?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap text-end"><?= htmlspecialchars($item['orcsem_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap text-end"><?= htmlspecialchars($item['orcsem80_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap text-end"><?= htmlspecialchars($item['totcot_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap text-end"><?= htmlspecialchars($item['valorcomb_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap text-end fw-semibold"><?= htmlspecialchars($item['km_projetado_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap text-center">
                                                        <a href="<?= htmlspecialchars($urlDetalhes, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm mobile-touch-btn px-2">
                                                            <i class="fas fa-external-link-alt"></i>
                                                            <span>Detalhes</span>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <form id="excelForm" action="./control/gerarexcelorcamentosemanal.php" method="post" class="d-none">
                                <input type="hidden" name="useg" value="<?= htmlspecialchars($usegValidada, ENT_QUOTES, 'UTF-8') ?>" />
                                <input type="hidden" name="datam1" value="<?= htmlspecialchars($datam1, ENT_QUOTES, 'UTF-8') ?>" />
                                <input type="hidden" name="gerente_filter" value="<?= htmlspecialchars($gerente_filter, ENT_QUOTES, 'UTF-8') ?>" />
                            </form>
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
    <script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tabela = document.getElementById('datatablesSimple');
            if (tabela && typeof simpleDatatables !== 'undefined' && typeof simpleDatatables.DataTable === 'function') {
                new simpleDatatables.DataTable(tabela, {
                    perPage: 25,
                    perPageSelect: [10, 25, 50, 100, -1],
                    searchable: true,
                    sortable: true
                });
            }

            const btnExcel = document.getElementById('exportExcel');
            const formExcel = document.getElementById('excelForm');
            if (btnExcel && formExcel) {
                btnExcel.addEventListener('click', function() {
                    formExcel.submit();
                });
            }
        });
    </script>
</body>

</html>