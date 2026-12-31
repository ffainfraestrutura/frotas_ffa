<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null || $perfil === '') {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} elseif ((string)$perfil === '0') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$diai = trim((string)($_GET['diai'] ?? $_POST['diai'] ?? ''));
$diaf = trim((string)($_GET['diaf'] ?? $_POST['diaf'] ?? ''));
$situacaoFiltro = trim((string)($_GET['situacao'] ?? $_POST['situacao'] ?? ''));
$matsup = trim((string)($_GET['matsupf'] ?? $_POST['matsupf'] ?? ''));
$urlRetornoFiltros = 'relatoriodescontousoindevido.php?' . http_build_query([
    'diai' => $diai,
    'diaf' => $diaf,
    'matsupf' => $matsup,
    'situacao' => $situacaoFiltro,
], '', '&', PHP_QUERY_RFC3986);

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoUsoIndevido($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = (string)$valor;
    // O banco atual já devolve UTF-8; converter novamente corrompe os acentos.
    if (preg_match('//u', $texto) === 1) {
        return $texto;
    }
    if (function_exists('app_latin1_to_utf8')) {
        $texto = app_latin1_to_utf8($texto);
    }

    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
    }

    return $texto;
}

function escapeSqlUsoIndevido($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryUsoIndevido($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2 && $connRecurso !== null) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaUsoIndevido($resultado, $modo = null)
{
    if (!$resultado) {
        return null;
    }
    $params = (new ReflectionFunction('app_fetch_array'))->getNumberOfParameters();
    if ($params >= 2 && $modo !== null) {
        return app_fetch_array($resultado, $modo);
    }
    return app_fetch_array($resultado);
}

function formatarDataFiltro($dataStr)
{
    $dt = DateTime::createFromFormat('Y-m-d', $dataStr);
    if ($dt instanceof DateTime) {
        return $dt->format('d/m/Y');
    }
    $ts = strtotime($dataStr);
    return $ts !== false ? date('d/m/Y', $ts) : $dataStr;
}

$filtrosAplicados = [];
if ($matsup !== '') {
    $filtrosAplicados[] = 'Supervisor selecionado';
}
if ($diai !== '') {
    $filtrosAplicados[] = 'Início: ' . formatarDataFiltro($diai);
}
if ($diaf !== '') {
    $filtrosAplicados[] = 'Fim: ' . formatarDataFiltro($diaf);
}
if ($situacaoFiltro !== '') {
    $filtrosAplicados[] = 'Situação: ' . normalizarTextoUsoIndevido($situacaoFiltro);
}
$mostrarAvisoFiltro = count($filtrosAplicados) > 0;

$precos = [
    'gasolina' => 0.0,
    'diesel'   => 0.0,
];

if (function_exists('curl_init')) {
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => 'https://combustivelapi.com.br/api/precos/',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => 0,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $rawCombustivel = curl_exec($curl);
    curl_close($curl);

    if (is_string($rawCombustivel) && $rawCombustivel !== '') {
        $resultadoApi = json_decode($rawCombustivel, true);
        if (is_array($resultadoApi) && isset($resultadoApi['precos']) && is_array($resultadoApi['precos'])) {
            $gasBr = $resultadoApi['precos']['gasolina']['br'] ?? 0;
            $dieBr = $resultadoApi['precos']['diesel']['br'] ?? 0;
            $precos['gasolina'] = (float)str_replace(',', '.', (string)$gasBr);
            $precos['diesel'] = (float)str_replace(',', '.', (string)$dieBr);
        }
    }
}

$dbLink = $conexao ?? ($con ?? ($conn ?? null));
$matEsc = escapeSqlUsoIndevido($dbLink, (string)$matricula);

// Lista de supervisores para o filtro
$supervisores = [];
if ((string)$perfil === '3') {
    $sql2 = "SELECT DISTINCT a.matricula, c.idtbcoordenador, b.nome
             FROM bdcorp.tbsupervisor a
             JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
             JOIN bdcorp.tbcoord c ON a.idtbcoordenador = c.idtbcoordenador
             JOIN bdcorp.tbgerente g ON c.idtbgerente = g.idtbgerente
             WHERE g.matricula = '$matEsc'
             ORDER BY b.nome ASC";
} else {
    $sql2 = "SELECT DISTINCT a.matricula, c.idtbcoordenador, b.nome
             FROM bdcorp.tbsupervisor a
             JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
             JOIN bdcorp.tbcoord c ON a.idtbcoordenador = c.idtbcoordenador
             WHERE c.matricula = '$matEsc'
             ORDER BY b.nome ASC";
}
$resultado2 = executarQueryUsoIndevido($dbLink, $sql2) or die(app_db_error());
$idxSup = 0;
while ($row2 = buscarLinhaUsoIndevido($resultado2)) {
    if (!is_array($row2)) {
        continue;
    }
    $matsupf = trim(normalizarTextoUsoIndevido($row2['matricula'] ?? ($row2[0] ?? '')));
    $idcoord = trim(normalizarTextoUsoIndevido($row2['idtbcoordenador'] ?? ($row2[1] ?? '')));
    $nomesup = mb_strtoupper(trim(normalizarTextoUsoIndevido($row2['nome'] ?? ($row2[2] ?? ''))), 'UTF-8');

    $supervisores[] = [
        'idx'     => $idxSup,
        'mat'     => $matsupf,
        'idcoord' => $idcoord,
        'nome'    => $nomesup,
    ];
    $idxSup++;
}

// Lista de situações distintas
$situacoes = [];
$sqlSit = "SELECT DISTINCT situacao FROM bdfrota.tbdescontousoindevido ORDER BY situacao ASC";
$resSit = executarQueryUsoIndevido($dbLink, $sqlSit) or die(app_db_error());
while ($rowSit = buscarLinhaUsoIndevido($resSit)) {
    if (!is_array($rowSit)) {
        continue;
    }
    $sitVal = trim(normalizarTextoUsoIndevido($rowSit['situacao'] ?? ($rowSit[0] ?? '')));
    if ($sitVal !== '') {
        $situacoes[] = $sitVal;
    }
}

// Consulta de ocorrências quando período inicial informado
$registrosRelatorio = [];
$exportacaoExcel = [];
$dataAtualObj = new DateTime();

if ($diai !== '') {
    $diaiEsc = escapeSqlUsoIndevido($dbLink, $diai);
    $diafEsc = escapeSqlUsoIndevido($dbLink, $diaf !== '' ? $diaf : $diai);
    $whereSituacao = $situacaoFiltro !== '' ? "td.situacao = '" . escapeSqlUsoIndevido($dbLink, $situacaoFiltro) . "' AND " : '';
    $whereSupervisor = $matsup !== '' ? " AND a.matricula = '" . escapeSqlUsoIndevido($dbLink, $matsup) . "'" : '';

    $sql = "SELECT td.*, tc.tipocombustivel, tc.consumo_litro
            FROM bdfrota.tbdescontousoindevido td
            JOIN bdfrota.tbveiculo tv ON td.placa = tv.placa
            JOIN bdfrota.tbconsumocombustivel tc ON tv.tipovel = tc.idtbconsumocombustivel
            WHERE {$whereSituacao} td.data_ocorrencia >= '$diaiEsc'
              AND td.data_ocorrencia <= '$diafEsc'
              AND td.matricula IN (
                  SELECT b.matricula
                  FROM bdcorp.tbsupervisor a
                  JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
                  JOIN bdcorp.tbcoord c ON a.idtbcoordenador = c.idtbcoordenador
                  WHERE c.matricula = '$matEsc'{$whereSupervisor}
                    AND b.status != 'demitido'

                  UNION

                  SELECT t.matricula
                  FROM bdcorp.tbusuario t
                  JOIN bdcorp.tbsupervisor a ON t.idtbsupervisor = a.idtbsupervisor
                  JOIN bdcorp.tbcoord c ON a.idtbcoordenador = c.idtbcoordenador
                  WHERE c.matricula = '$matEsc'{$whereSupervisor}
              )";

    $resultado = executarQueryUsoIndevido($dbLink, $sql) or die(app_db_error());
    while ($row = buscarLinhaUsoIndevido($resultado)) {
        if (!is_array($row)) {
            continue;
        }

        if ($row['valor_desconto'] === null || $row['valor_desconto'] === '') {
            $consumoLitro = (float)str_replace(',', '.', (string)($row['consumo_litro'] ?? 0));
            $tipoCombustivel = strtolower(normalizarTextoUsoIndevido($row['tipocombustivel'] ?? ''));
            $precoComb = strpos($tipoCombustivel, 'gasolina') !== false ? $precos['gasolina'] : $precos['diesel'];
            $custoKM = $consumoLitro > 0 ? ($precoComb / $consumoLitro) : 0.0;
            $kmTotal = (float)str_replace(',', '.', (string)($row['kmtotal'] ?? 0));
            $custoTotal = round($kmTotal * $custoKM, 2, PHP_ROUND_HALF_UP);
        } else {
            $custoTotal = (float)str_replace(',', '.', (string)$row['valor_desconto']);
        }

        // Regra de negócio: exibe somente quando o custo total for maior que 15
        if ($custoTotal > 15) {
            $matFunc = trim(normalizarTextoUsoIndevido($row['matricula'] ?? ''));
            $matFuncEsc = escapeSqlUsoIndevido($dbLink, $matFunc);
            $sqlFunc = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '$matFuncEsc' LIMIT 1";
            $resFunc = executarQueryUsoIndevido($dbLink, $sqlFunc) or die(app_db_error());
            $funcRow = buscarLinhaUsoIndevido($resFunc, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null);
            $nomeFunc = is_array($funcRow) ? trim(normalizarTextoUsoIndevido($funcRow['nome'] ?? ($funcRow[0] ?? ''))) : '';

            $dataOcorStr = trim((string)($row['data_ocorrencia'] ?? ''));
            $maisDe5Dias = false;
            if ($dataOcorStr !== '') {
                $dtOcor = new DateTime($dataOcorStr);
                $maisDe5Dias = $dataAtualObj->diff($dtOcor)->days > 5;
            }

            $idVal = trim(normalizarTextoUsoIndevido($row['id'] ?? ''));
            $placaVal = trim(normalizarTextoUsoIndevido($row['placa'] ?? ''));
            $kmVal = trim(normalizarTextoUsoIndevido($row['kmtotal'] ?? ''));
            $tipoUsoVal = trim(normalizarTextoUsoIndevido($row['tipo_uso_indevido'] ?? ''));
            $sitVal = trim(normalizarTextoUsoIndevido($row['situacao'] ?? ''));
            $custoFmt = number_format((float)$custoTotal, 2, ',', '.');

            $registrosRelatorio[] = [
                'id'                => $idVal,
                'matricula'         => $matFunc,
                'nome'              => $nomeFunc,
                'data_ocorrencia'   => $dataOcorStr,
                'placa'             => $placaVal,
                'kmtotal'           => $kmVal,
                'tipo_uso_indevido' => $tipoUsoVal,
                'custo_total'       => $custoTotal,
                'situacao'          => $sitVal,
                'mais_de_5_dias'    => $maisDe5Dias,
            ];

            $exportacaoExcel[] = [
                'Matrícula'            => $matFunc,
                'Nome'                 => $nomeFunc,
                'Data'                 => $dataOcorStr,
                'Placa'                => $placaVal,
                'KM Rodados'           => $kmVal,
                'Tipo de Uso Indevido' => $tipoUsoVal,
                'Custo'                => 'R$ ' . $custoFmt,
                'Situação'             => $sitVal,
            ];
        }
    }
}

if (isset($conexao) && function_exists('app_db_close')) {
    app_db_close($conexao);
}

$nomeUserSafe = htmlspecialchars(normalizarTextoUsoIndevido($nome), ENT_QUOTES, 'UTF-8');
$matUserSafe = htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8');
$diaiSafe = htmlspecialchars($diai, ENT_QUOTES, 'UTF-8');
$diafSafe = htmlspecialchars($diaf, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Relatório de uso indevido de veículos" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Relatório de Uso Indevido | Portal FFA</title>
    <link href="src/css/styles.css" rel="stylesheet" />
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css" />
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>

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
        .row>[class*="col-"] {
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

        .form-label {
            font-weight: 600;
            font-size: 0.92rem;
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
            font-size: 0.88rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
        }

        #tabelaUsoIndevido {
            font-size: 0.86rem;
            width: 100% !important;
        }

        #tabelaUsoIndevido th,
        #tabelaUsoIndevido td {
            vertical-align: middle;
        }

        @media (max-width: 575.98px) {
            .page-header-card h1 {
                font-size: 1.25rem;
            }

            .acoes-linha {
                flex-direction: column;
                gap: 0.4rem !important;
            }

            .acoes-linha .btn {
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
                                <i class="fas fa-car-crash me-2"></i>Relatório de Uso Indevido de Veículos
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Gestor: <strong><?= $nomeUserSafe ?></strong>
                            </p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                                <i class="fas fa-gas-pump text-primary me-1"></i>
                                Gasolina: <strong>R$ <?= htmlspecialchars(number_format($precos['gasolina'], 2, ',', '.'), ENT_QUOTES, 'UTF-8') ?></strong>
                            </span>
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                                <i class="fas fa-oil-can text-secondary me-1"></i>
                                Diesel: <strong>R$ <?= htmlspecialchars(number_format($precos['diesel'], 2, ',', '.'), ENT_QUOTES, 'UTF-8') ?></strong>
                            </span>
                            <?php if (!empty($exportacaoExcel)): ?>
                                <button type="button" class="btn btn-success mobile-touch-btn px-3" onclick="exportarUsoIndevidoExcel()">
                                    <i class="fas fa-file-excel"></i>
                                    <span>Exportar Excel</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Card de Filtros -->
                    <div class="card card-custom mb-3 mb-md-4">
                        <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
                            <i class="fas fa-filter me-2 text-primary"></i>Filtros de Pesquisa
                        </div>
                        <div class="card-body p-3 p-md-4">
                            <form method="get">
                                <div class="row g-3">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="selectsupervisor">Supervisor</label>
                                        <select class="form-select mobile-touch-input" name="matsupf" id="selectsupervisor">
                                            <option value="" <?= $matsup === '' ? 'selected' : '' ?>>Todos</option>
                                            <?php foreach ($supervisores as $sup): ?>
                                                <?php
                                                $supMatSafe = htmlspecialchars($sup['mat'], ENT_QUOTES, 'UTF-8');
                                                $supNomeSafe = htmlspecialchars($sup['nome'], ENT_QUOTES, 'UTF-8');
                                                $selSup = $matsup === $sup['mat'] ? 'selected' : '';
                                                ?>
                                                <option id="<?= (int)$sup['idx'] ?>" value="<?= $supMatSafe ?>" <?= $selSup ?>><?= $supNomeSafe ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label" for="diai">Início <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control mobile-touch-input" name="diai" id="diai" value="<?= $diaiSafe ?>" required />
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-4">
                                        <label class="form-label" for="diaf">Fim <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control mobile-touch-input" name="diaf" id="diaf" value="<?= $diafSafe ?>" required />
                                    </div>

                                    <div class="col-12 col-md-4">
                                        <label class="form-label" for="Situacao">Situação</label>
                                        <select class="form-select mobile-touch-input" name="situacao" id="Situacao">
                                            <option value="" <?= $situacaoFiltro === '' ? 'selected' : '' ?>>Todos</option>
                                            <?php foreach ($situacoes as $sit): ?>
                                                <?php
                                                $sitSafe = htmlspecialchars($sit, ENT_QUOTES, 'UTF-8');
                                                $selSit = $situacaoFiltro === $sit ? 'selected' : '';
                                                ?>
                                                <option value="<?= $sitSafe ?>" <?= $selSit ?>><?= $sitSafe ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-8 d-flex align-items-end">
                                        <button type="submit" class="btn btn-success mobile-touch-btn px-4 w-100 w-sm-auto">
                                            <i class="fas fa-search"></i>
                                            <span>Filtrar</span>
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <?php if ($mostrarAvisoFiltro): ?>
                                <div class="alert alert-warning mt-3 mb-0 py-2 px-3 d-flex align-items-center gap-2 small" role="alert" style="overflow-x: auto;">
                                    <strong class="text-nowrap">Filtros aplicados:</strong>
                                    <span class="text-nowrap"><?= htmlspecialchars(implode(' | ', $filtrosAplicados), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Card do Relatório -->
                    <div class="card card-custom mb-4">
                        <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="fw-semibold text-dark">
                                <i class="fas fa-table me-2 text-primary"></i>Ocorrências (Custo acima de R$ 15,00)
                            </span>
                            <a href="dashboard.php" class="btn btn-secondary mobile-touch-btn px-3">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Voltar para Dashboard Inicial</span>
                            </a>
                        </div>

                        <div class="card-body p-3 p-md-4">
                            <div class="table-responsive">
                                <table id="tabelaUsoIndevido" class="table table-striped table-bordered align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-nowrap">Matrícula</th>
                                            <th class="text-nowrap">Nome</th>
                                            <th class="text-nowrap">Data</th>
                                            <th class="text-nowrap">Placa</th>
                                            <th class="text-nowrap">KM Rodados</th>
                                            <th class="text-nowrap">Tipo de Uso Indevido</th>
                                            <th class="text-nowrap">Custo</th>
                                            <th class="text-nowrap">Situação</th>
                                            <th class="text-nowrap">Detalhes Trajeto</th>
                                            <th class="text-nowrap">Histórico</th>
                                            <th class="text-nowrap">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($registrosRelatorio as $reg): ?>
                                            <?php
                                            $idSafe = htmlspecialchars($reg['id'], ENT_QUOTES, 'UTF-8');
                                            $matFuncSafe = htmlspecialchars($reg['matricula'], ENT_QUOTES, 'UTF-8');
                                            $nomeFuncSafe = htmlspecialchars($reg['nome'], ENT_QUOTES, 'UTF-8');
                                            $dataOcorSafe = htmlspecialchars($reg['data_ocorrencia'], ENT_QUOTES, 'UTF-8');
                                            $placaSafe = htmlspecialchars($reg['placa'], ENT_QUOTES, 'UTF-8');
                                            $kmSafe = htmlspecialchars($reg['kmtotal'], ENT_QUOTES, 'UTF-8');
                                            $tipoUsoSafe = htmlspecialchars($reg['tipo_uso_indevido'], ENT_QUOTES, 'UTF-8');
                                            $custoFmt = number_format((float)$reg['custo_total'], 2, ',', '.');
                                            $custoAttr = htmlspecialchars((string)$reg['custo_total'], ENT_QUOTES, 'UTF-8');
                                            $sitLinhaSafe = htmlspecialchars($reg['situacao'], ENT_QUOTES, 'UTF-8');
                                            $disabledAttr = $reg['mais_de_5_dias'] ? 'disabled' : '';
                                            ?>
                                            <tr>
                                                <td class="text-nowrap"><?= $matFuncSafe ?></td>
                                                <td class="text-nowrap"><?= $nomeFuncSafe ?></td>
                                                <td class="text-nowrap"><?= $dataOcorSafe ?></td>
                                                <td class="text-nowrap"><?= $placaSafe ?></td>
                                                <td class="text-nowrap"><?= $kmSafe ?></td>
                                                <td><?= $tipoUsoSafe ?></td>
                                                <td class="text-nowrap">R$ <?= htmlspecialchars($custoFmt, ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="text-nowrap"><?= $sitLinhaSafe ?></td>
                                                <td class="text-nowrap">
                                                    <form action="./detalhes-gpsxfolga.php" method="post" class="m-0">
                                                        <input type="hidden" name="matriculatec" value="<?= $matFuncSafe ?>" />
                                                        <input type="hidden" name="nometec" value="<?= $nomeFuncSafe ?>" />
                                                        <input type="hidden" name="placatec" value="<?= $placaSafe ?>" />
                                                        <input type="hidden" name="diaf" value="<?= $dataOcorSafe ?>" />
                                                        <input type="hidden" name="diai" value="<?= $dataOcorSafe ?>" />
                                                        <input type="hidden" name="matsupf" value="<?= $matUserSafe ?>" />
                                                        <button type="submit" class="btn btn-sm btn-success mobile-touch-btn px-2">
                                                            <i class="fas fa-route"></i>
                                                            <span>Detalhes</span>
                                                        </button>
                                                    </form>
                                                </td>
                                                <td class="text-nowrap text-center">
                                                    <a href="historico_uso_indevido.php?matricula=<?= urlencode($reg['matricula']) ?>" class="btn btn-outline-secondary mobile-touch-btn px-2" title="Histórico de Uso Indevido">
                                                        <i class="fa-solid fa-eye"></i>
                                                    </a>
                                                </td>
                                                <td class="text-nowrap">
                                                    <?php if ($reg['situacao'] === 'Aguardando Avaliação do Gestor'): ?>
                                                        <div class="d-flex gap-2 acoes-linha">
                                                            <button type="button" class="btn btn-primary mobile-touch-btn px-2" <?= $disabledAttr ?> data-id="<?= $idSafe ?>" data-custo="<?= $custoAttr ?>" onclick="descontar(this.dataset.id, this.dataset.custo)">
                                                                Enviar para Desconto
                                                            </button>
                                                            <button type="button" class="btn btn-primary mobile-touch-btn px-2" <?= $disabledAttr ?> data-id="<?= $idSafe ?>" data-custo="<?= $custoAttr ?>" onclick="justificar(this.dataset.id, this.dataset.custo)">
                                                                Justificar
                                                            </button>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-muted small">-</span>
                                                    <?php endif; ?>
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

    <!-- Modal Justificativa -->
    <div class="modal fade" id="modalJustificativa" tabindex="-1" aria-labelledby="modalJustificativaLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="modalJustificativaLabel">Justificativa</h5>
                    <button type="button" class="btn-close btn-close-white" onclick="cancel()" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <textarea class="form-control" name="justificativa" id="justificativaText" rows="4" placeholder="Digite a justificativa..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary mobile-touch-btn px-3" onclick="cancel()">Cancelar</button>
                    <button type="button" class="btn btn-primary mobile-touch-btn px-3" id="btnConfirmarJustificativa" onclick="confirm()">Confirmar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js" crossorigin="anonymous"></script>
    <script src="src/js/scripts.js"></script>

    <script>
        let action = null;
        let id = null;
        let custoTotal = null;
        let modalJustificativaInst = null;
        let enviandoJustificativa = false;

        function obterModalJustificativa() {
            const el = document.getElementById('modalJustificativa');
            if (!el || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                return null;
            }
            if (!modalJustificativaInst) {
                modalJustificativaInst = bootstrap.Modal.getOrCreateInstance(el);
            }
            return modalJustificativaInst;
        }

        function abrirModalJustificativa() {
            const inst = obterModalJustificativa();
            if (inst) {
                inst.show();
            } else if (window.jQuery) {
                $('#modalJustificativa').modal('show');
            }
        }

        function fecharModalJustificativa() {
            const inst = obterModalJustificativa();
            if (inst) {
                inst.hide();
            } else if (window.jQuery) {
                $('#modalJustificativa').modal('hide');
            }
        }

        function justificar(itemId, valorCusto) {
            $('#modalJustificativaLabel').text('Justifique o motivo do não desconto');
            action = 0;
            id = itemId;
            custoTotal = valorCusto;
            abrirModalJustificativa();
        }

        function descontar(itemId, valorCusto) {
            $('#modalJustificativaLabel').text('Justifique o desconto');
            action = 1;
            id = itemId;
            custoTotal = valorCusto;
            abrirModalJustificativa();
        }

        function confirm() {
            if (action === null || enviandoJustificativa) {
                return;
            }

            const justificativa = ($('#justificativaText').val() || '').trim();
            if (justificativa === '') {
                alert('Por favor, informe a justificativa.');
                return;
            }

            enviandoJustificativa = true;
            const btnConf = document.getElementById('btnConfirmarJustificativa');
            if (btnConf) btnConf.disabled = true;

            const payload = {
                id: id,
                matricula: '<?= $matUserSafe ?>',
                valor: custoTotal,
                justificativa: justificativa,
                aval: action
            };

            fetch('./control/decisaousoindevido.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                })
                .then(function(response) {
                    return response.json()
                        .catch(function() {
                            throw new Error('O servidor retornou uma resposta inválida. Atualize a página e tente novamente.');
                        })
                        .then(function(result) {
                            if (!response.ok) {
                                throw new Error(result.message || 'Não foi possível registrar a justificativa.');
                            }
                            return result;
                        });
                })
                .then(function(result) {
                    alert((result && result.message) ? result.message : 'Operação concluída.');
                    window.location.href = <?= json_encode($urlRetornoFiltros, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                })
                .catch(function(error) {
                    console.error('Erro na requisição:', error);
                    alert(error.message || 'Ocorreu um erro ao enviar a justificativa. Tente novamente.');
                    enviandoJustificativa = false;
                    if (btnConf) btnConf.disabled = false;
                });
        }

        function cancel() {
            $('#justificativaText').val('');
            fecharModalJustificativa();
            action = null;
            id = null;
            custoTotal = null;
            enviandoJustificativa = false;
            const btnConf = document.getElementById('btnConfirmarJustificativa');
            if (btnConf) btnConf.disabled = false;
        }

        $(document).ready(function() {
            if ($.fn.DataTable) {
                $('#tabelaUsoIndevido').DataTable({
                    scrollX: true,
                    language: {
                        url: 'https://cdn.datatables.net/plug-ins/1.13.1/i18n/pt-BR.json',
                        emptyTable: 'Sem dados'
                    }
                });
            }
        });
    </script>
</body>

</html>