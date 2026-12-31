<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

function normalizarTextoProcessosUsoIndevido($valor)
{
    if ($valor === null) {
        return '';
    }

    // Preserve UTF-8 válido; reconverter gerava valores diferentes dos gravados no banco.
    $texto = (string)$valor;

    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
    }

    return $texto;
}

function escapeSqlProcessosUsoIndevido($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        $params = (new ReflectionFunction('app_escape_string'))->getNumberOfParameters();
        if ($params >= 2 && $connRecurso !== null) {
            return app_escape_string($connRecurso, $str);
        }
        return app_escape_string($str);
    }
    return addslashes($str);
}

function executarQueryProcessosUsoIndevido($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2 && $connRecurso !== null) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaProcessosUsoIndevido($resultado, $modo = null)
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

function buscarTodasLinhasProcessosUsoIndevido($connRecurso, $sql)
{
    $res = executarQueryProcessosUsoIndevido($connRecurso, $sql);
    $linhas = [];
    if ($res) {
        while ($row = buscarLinhaProcessosUsoIndevido($res, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($row)) {
                $linhas[] = $row;
            }
        }
    }
    return $linhas;
}

$nome = normalizarTextoProcessosUsoIndevido($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoProcessosUsoIndevido($_SESSION['usuario'] ?? '');
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null || $perfil === '') {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
}

if ((string)$perfil === '0') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$diai = trim((string)($_GET['diai'] ?? $_POST['diai'] ?? ''));
$diaf = trim((string)($_GET['diaf'] ?? $_POST['diaf'] ?? ''));
$situacao = trim((string)($_GET['situacao'] ?? $_POST['situacao'] ?? ''));
$motivoRaw = $_GET['tipo_uso_indevido'] ?? $_POST['tipo_uso_indevido'] ?? '';
$motivoUsoIndevido = trim(normalizarTextoProcessosUsoIndevido((string)$motivoRaw));

if ($diai === '' || $diaf === '') {
    $segunda = new DateTimeImmutable('monday this week');
    $domingo = new DateTimeImmutable('sunday this week');
    $diai = $diai !== '' ? $diai : $segunda->format('Y-m-d');
    $diaf = $diaf !== '' ? $diaf : $domingo->format('Y-m-d');
}

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? ($conexao ?? null));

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
    $rawApi = curl_exec($curl);
    curl_close($curl);

    if (is_string($rawApi) && $rawApi !== '') {
        $resultadoApi = json_decode($rawApi, true);
        if (is_array($resultadoApi) && isset($resultadoApi['precos']) && is_array($resultadoApi['precos'])) {
            $gasBr = $resultadoApi['precos']['gasolina']['br'] ?? 0;
            $dieBr = $resultadoApi['precos']['diesel']['br'] ?? 0;
            $precos['gasolina'] = (float)str_replace(',', '.', (string)$gasBr);
            $precos['diesel'] = (float)str_replace(',', '.', (string)$dieBr);
        }
    }
}

$situacoesRows = buscarTodasLinhasProcessosUsoIndevido(
    $dbLink,
    "SELECT DISTINCT situacao FROM bdfrota.tbdescontousoindevido ORDER BY situacao ASC"
);
$listaSituacoes = [];
foreach ($situacoesRows as $rs) {
    $valSit = trim(normalizarTextoProcessosUsoIndevido($rs['situacao'] ?? ($rs[0] ?? '')));
    if ($valSit !== '') {
        $listaSituacoes[] = $valSit;
    }
}

$motivosRows = buscarTodasLinhasProcessosUsoIndevido(
    $dbLink,
    "SELECT DISTINCT tipo_uso_indevido
     FROM bdfrota.tbdescontousoindevido
     WHERE tipo_uso_indevido IS NOT NULL AND tipo_uso_indevido <> ''
     ORDER BY tipo_uso_indevido ASC"
);
$listaMotivos = [];
foreach ($motivosRows as $rm) {
    $valMot = trim(normalizarTextoProcessosUsoIndevido($rm['tipo_uso_indevido'] ?? ($rm[0] ?? '')));
    if ($valMot !== '') {
        $listaMotivos[] = $valMot;
    }
}

$registros = [];
$exportacaoExcel = [];

if ($diai !== '') {
    $diaiEsc = escapeSqlProcessosUsoIndevido($dbLink, $diai);
    $diafEsc = escapeSqlProcessosUsoIndevido($dbLink, $diaf !== '' ? $diaf : $diai);
    $sitEsc = escapeSqlProcessosUsoIndevido($dbLink, $situacao);
    $motEsc = escapeSqlProcessosUsoIndevido($dbLink, $motivoUsoIndevido);

    $sql = "SELECT
                td.*,
                tc.tipocombustivel,
                tc.consumo_litro,
                f.nome AS nome_funcionario,
                f.ccusto,
                f.status,
                c.nome AS nome_coordenador,
                c.matricula AS matricula_coord
            FROM bdfrota.tbdescontousoindevido td
            JOIN bdfrota.tbveiculo tv ON td.placa = tv.placa
            JOIN bdfrota.tbconsumocombustivel tc ON tv.tipovel = tc.idtbconsumocombustivel
            LEFT JOIN bdcorp.tbfuncionario f ON td.matricula = f.matricula
            LEFT JOIN bdcorp.tbfuncionario c ON td.matricula_coordenador = c.matricula
            WHERE td.data_ocorrencia >= '$diaiEsc'
              AND td.data_ocorrencia <= '$diafEsc'
              AND td.situacao LIKE '%$sitEsc%'"
        . ($motivoUsoIndevido !== '' ? " AND td.tipo_uso_indevido LIKE '%$motEsc%'" : '')
        . " AND (f.status IS NULL OR f.status != 'Demitido')";

    $rows = buscarTodasLinhasProcessosUsoIndevido($dbLink, $sql);

    foreach ($rows as $row) {
        if ($row['valor_desconto'] === null || $row['valor_desconto'] === '') {
            $consumoLitro = (float)str_replace(',', '.', (string)($row['consumo_litro'] ?? 0));
            $tipoCombustivel = strtolower(normalizarTextoProcessosUsoIndevido($row['tipocombustivel'] ?? ''));
            $precoComb = strpos($tipoCombustivel, 'gasolina') !== false ? $precos['gasolina'] : $precos['diesel'];
            $custoKM = $consumoLitro > 0 ? ($precoComb / $consumoLitro) : 0.0;
            $kmTotalNum = (float)str_replace(',', '.', (string)($row['kmtotal'] ?? 0));
            $custoTotal = round($kmTotalNum * $custoKM, 2, PHP_ROUND_HALF_UP);
        } else {
            $custoTotal = (float)str_replace(',', '.', (string)$row['valor_desconto']);
        }

        if ($custoTotal <= 15) {
            continue;
        }

        $sitLinha = trim(normalizarTextoProcessosUsoIndevido($row['situacao'] ?? ''));
        if ($sitLinha !== '') {
            $avalCoord = (string)($row['aval_coordenador'] ?? '');
            if ($avalCoord === '1') {
                $decisao = 'Descontar';
            } elseif ($avalCoord === '0') {
                $decisao = 'Não Descontar';
            } else {
                $decisao = 'Pendente';
            }
        } else {
            $decisao = '';
        }

        $idVal = trim((string)($row['id'] ?? ''));
        $matFunc = trim(normalizarTextoProcessosUsoIndevido($row['matricula'] ?? ''));
        $nomeFunc = trim(normalizarTextoProcessosUsoIndevido($row['nome_funcionario'] ?? ''));
        $statusFunc = trim(normalizarTextoProcessosUsoIndevido($row['status'] ?? ''));
        $ccustoFunc = trim(normalizarTextoProcessosUsoIndevido($row['ccusto'] ?? ''));
        $dataOcor = trim((string)($row['data_ocorrencia'] ?? ''));
        $kmPerc = trim((string)($row['kmtotal'] ?? ''));
        $motivoLinha = trim(normalizarTextoProcessosUsoIndevido($row['tipo_uso_indevido'] ?? ''));
        $placaVal = trim(normalizarTextoProcessosUsoIndevido($row['placa'] ?? ''));
        $matCoord = trim(normalizarTextoProcessosUsoIndevido($row['matricula_coord'] ?? ''));
        $nomeCoord = trim(normalizarTextoProcessosUsoIndevido($row['nome_coordenador'] ?? ''));
        $justCoord = trim(normalizarTextoProcessosUsoIndevido($row['justificativa_coordenador'] ?? ''));
        $bloqueioVal = (int)($row['bloqueio'] ?? 0);
        $custoFmt = 'R$ ' . number_format((float)$custoTotal, 2, ',', '.');
        $gestorFmt = trim($matCoord . ($matCoord !== '' && $nomeCoord !== '' ? '-' : '') . $nomeCoord);

        $registros[] = [
            'id'           => $idVal,
            'matricula'    => $matFunc,
            'nome'         => $nomeFunc,
            'status'       => $statusFunc,
            'ccusto'       => $ccustoFunc,
            'data_ocor'    => $dataOcor,
            'km_perc'      => $kmPerc,
            'motivo'       => $motivoLinha,
            'placa'        => $placaVal,
            'custo_fmt'    => $custoFmt,
            'situacao'     => $sitLinha,
            'gestor'       => $gestorFmt,
            'decisao'      => $decisao,
            'justificativa'=> $justCoord,
            'bloqueio'     => $bloqueioVal,
        ];

        $exportacaoExcel[] = [
            'Matricula'          => $matFunc,
            'Nome'               => $nomeFunc,
            'Status'             => $statusFunc,
            'Centro de Custo'    => $ccustoFunc,
            'Data da Ocorrência' => $dataOcor,
            'Km Percorridos'     => $kmPerc,
            'Motivo Uso Indevido'=> $motivoLinha,
            'Placa'              => $placaVal,
            'Custo'              => $custoFmt,
            'Situação'           => $sitLinha,
            'Gestor'             => $gestorFmt,
            'Decisão Gestor'     => $decisao,
            'Justificativa Gestor'=> $justCoord,
        ];
    }
}

$dataFormatadaInicio = '';
$dataFormatadaFim = '';
if ($diaf !== '') {
    $partesF = explode('-', $diaf);
    $dataFormatadaFim = count($partesF) === 3 ? ($partesF[2] . '/' . $partesF[1] . '/' . $partesF[0]) : $diaf;
}
if ($diai !== '') {
    $partesI = explode('-', $diai);
    $dataFormatadaInicio = count($partesI) === 3 ? ($partesI[2] . '/' . $partesI[1] . '/' . $partesI[0]) : $diai;
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Processos de Uso Indevido Aguardando Desconto" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>Rel Desconto Uso Indevido | Portal FFA</title>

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
    .row > [class*="col-"] {
      min-width: 0;
      box-sizing: border-box;
    }

    .page-wrapper {
      width: 100%;
      max-width: 1480px;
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
      font-size: 0.88rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
    }

    .table-processos-indevidos {
      font-size: 0.82rem;
    }

    .table-processos-indevidos th,
    .table-processos-indevidos td {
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
                <i class="fas fa-car-crash me-2"></i>Processos de Uso Indevido Aguardando Desconto
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                <?php if ($diaf !== '' && $diai !== ''): ?>
                  Dados dos dias <?= htmlspecialchars($dataFormatadaInicio, ENT_QUOTES, 'UTF-8') ?> até <?= htmlspecialchars($dataFormatadaFim, ENT_QUOTES, 'UTF-8') ?>
                <?php else: ?>
                  Consulta e bloqueio de solicitações por ocorrência
                <?php endif; ?>
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-gas-pump text-primary me-1"></i>
                Gasolina: <strong>R$ <?= htmlspecialchars((string)($precos['gasolina'] ?? '0,00'), ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-oil-can text-secondary me-1"></i>
                Diesel: <strong>R$ <?= htmlspecialchars((string)($precos['diesel'] ?? '0,00'), ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-3" onclick="gerarExcel()">
                  <i class="fas fa-file-excel"></i>
                  <span>Gerar Excel</span>
                </button>
              <?php endif; ?>
            </div>
          </div>

          <!-- Card Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Selecione o Período (Data da Ocorrência) e Filtros
            </div>
            <div class="card-body p-3 p-md-4">
              <form method="get" action="" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="diai">Início <span class="text-danger">*</span></label>
                  <input
                    min="2023-03-17"
                    type="date"
                    class="form-control mobile-touch-input"
                    name="diai"
                    id="diai"
                    value="<?= htmlspecialchars($diai, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="diaf">Fim <span class="text-danger">*</span></label>
                  <input
                    min="2023-03-17"
                    type="date"
                    class="form-control mobile-touch-input"
                    name="diaf"
                    id="diaf"
                    value="<?= htmlspecialchars($diaf, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="Situacao">Situação</label>
                  <select class="form-select mobile-touch-input" name="situacao" id="Situacao">
                    <option value="" <?= $situacao === '' ? 'selected' : '' ?>>TODOS</option>
                    <?php foreach ($listaSituacoes as $sitItem): ?>
                      <?php $sitEscAttr = htmlspecialchars($sitItem, ENT_QUOTES, 'UTF-8'); ?>
                      <option value="<?= $sitEscAttr ?>" <?= ($situacao === $sitItem) ? 'selected' : '' ?>>
                        <?= $sitEscAttr ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="tipo_uso_indevido">Motivo Uso Indevido</label>
                  <select class="form-select mobile-touch-input" name="tipo_uso_indevido" id="tipo_uso_indevido">
                    <option value="" <?= $motivoUsoIndevido === '' ? 'selected' : '' ?>>TODOS</option>
                    <?php foreach ($listaMotivos as $motItem): ?>
                      <?php $motEscAttr = htmlspecialchars($motItem, ENT_QUOTES, 'UTF-8'); ?>
                      <option value="<?= $motEscAttr ?>" <?= (mb_strtolower($motItem, 'UTF-8') === mb_strtolower($motivoUsoIndevido, 'UTF-8')) ? 'selected' : '' ?>>
                        <?= $motEscAttr ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12">
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                  </button>
                </div>
              </form>

              <?php if ($diaf !== '' && $diai !== ''): ?>
                <div class="mt-3 small fw-bold text-danger">
                  Dados dos dias <?= htmlspecialchars($dataFormatadaInicio, ENT_QUOTES, 'UTF-8') ?> até <?= htmlspecialchars($dataFormatadaFim, ENT_QUOTES, 'UTF-8') ?>
                  <br>Situação: <?= htmlspecialchars($situacao !== '' ? $situacao : 'TODOS', ENT_QUOTES, 'UTF-8') ?>
                  | Motivo Uso Indevido: <?= htmlspecialchars($motivoUsoIndevido !== '' ? $motivoUsoIndevido : 'TODOS', ENT_QUOTES, 'UTF-8') ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Ocorrências Registradas
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registros) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-striped table-bordered table-hover table-processos-indevidos align-middle mb-0 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matricula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Status</th>
                      <th class="text-nowrap">Centro de Custo</th>
                      <th class="text-nowrap">Data da Ocorrência</th>
                      <th class="text-nowrap text-end">Km Percorridos</th>
                      <th class="text-nowrap">Motivo Uso Indevido</th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap text-end">Custo</th>
                      <th class="text-nowrap">Situação</th>
                      <th class="text-nowrap">Gestor</th>
                      <th class="text-nowrap">Decisão Gestor</th>
                      <th class="text-nowrap">Justificativa Gestor</th>
                      <th class="text-nowrap text-center">Detalhes Trajeto</th>
                      <th class="text-nowrap text-center">Visualizar PDF</th>
                      <th class="text-nowrap">Ação</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if ($diai === ''): ?>
                      <tr>
                        <td colspan="16" class="text-center text-muted py-3">Sem Dados</td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($registros as $reg): ?>
                        <tr>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['status'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['data_ocor'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap text-end"><?= htmlspecialchars($reg['km_perc'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($reg['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap text-end"><?= htmlspecialchars($reg['custo_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['situacao'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['gestor'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['decisao'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($reg['justificativa'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap text-center">
                            <form action="./detalhes-gpsxfolga.php" method="post" target="_blank" class="m-0">
                              <input type="hidden" name="matriculatec" value="<?= htmlspecialchars($reg['matricula'], ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="nometec" value="<?= htmlspecialchars($reg['nome'], ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="placatec" value="<?= htmlspecialchars($reg['placa'], ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="diaf" value="<?= htmlspecialchars($reg['data_ocor'], ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="diai" value="<?= htmlspecialchars($reg['data_ocor'], ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="matsupf" value="<?= htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') ?>" />
                              <button type="submit" class="btn btn-sm btn-success mobile-touch-btn px-2">
                                <i class="fas fa-route"></i>
                                <span>detalhes</span>
                              </button>
                            </form>
                          </td>
                          <td class="text-nowrap text-center">
                            <a href="./pdfdescontousoindevido.php?id=<?= urlencode($reg['id']) ?>" target="_blank" class="btn btn-sm btn-outline-danger mobile-touch-btn px-2" title="Visualizar PDF">
                              <i class="fa-solid fa-file-pdf"></i>
                            </a>
                          </td>
                          <td class="text-nowrap">
                            <?php if ((string)$perfil === '4'): ?>
                              <?php if ($reg['situacao'] === 'Aguardando Avaliação do Gestor' && $reg['bloqueio'] !== 1): ?>
                                <button
                                  type="button"
                                  class="btn btn-primary mobile-touch-btn px-2"
                                  id="blockbutton-<?= (int)$reg['id'] ?>"
                                  onclick="toggleBloqueio(<?= (int)$reg['id'] ?>)"
                                >
                                  Bloquear Solicitação de Combustível
                                </button>
                              <?php elseif ($reg['bloqueio'] === 1): ?>
                                <button
                                  type="button"
                                  class="btn btn-primary mobile-touch-btn px-2"
                                  id="blockbutton-<?= (int)$reg['id'] ?>"
                                  onclick="toggleBloqueio(<?= (int)$reg['id'] ?>)"
                                >
                                  Desbloquear Solicitação de Combustível
                                </button>
                              <?php endif; ?>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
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

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
  <script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>

  <script>
    const DADOS_EXCEL_PROCESSOS_INDEVIDOS = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const MATRICULA_USUARIO_PROCESSOS = <?= json_encode($matricula, JSON_UNESCAPED_UNICODE) ?>;

    document.addEventListener('DOMContentLoaded', function () {
      const tabela = document.querySelector('#datatablesSimple');
      if (tabela && window.simpleDatatables && typeof window.simpleDatatables.DataTable === 'function') {
        const dt = new window.simpleDatatables.DataTable(tabela, {
          perPage: 10,
          perPageSelect: [10, 25, 50, 100, -1],
          searchable: true,
          sortable: true
        });

        const container = tabela.closest('.dataTable-container');
        const select = container ? container.querySelector('select') : null;
        if (select && select.options) {
          for (let i = 0; i < select.options.length; i++) {
            if (select.options[i].value == -1) {
              select.options[i].text = 'Todos';
            }
          }
        }
      }
    });

    function toggleBloqueio(id) {
      const data = {
        matricula: MATRICULA_USUARIO_PROCESSOS,
        id: id
      };

      fetch('./control/bloquearsolicitacaocombustivel.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
      })
        .then(function (response) {
          if (!response.ok) {
            throw new Error('Erro HTTP ' + response.status);
          }
          return response.json();
        })
        .then(function (result) {
          if (result.status === 200) {
            const botao = document.getElementById('blockbutton-' + id);
            if (botao) {
              if (result.bloqueio === 1) {
                botao.textContent = 'Desbloquear Solicitação de Combustível';
                alert('Solicitação de Combustível bloqueada com sucesso!');
              } else {
                botao.textContent = 'Bloquear Solicitação de Combustível';
                alert('Solicitação de Combustível desbloqueada com sucesso!');
              }
            }
          } else if (result.status === 204) {
            alert('Nenhuma alteração foi realizada.');
          } else {
            alert('Erro: ' + (result.message || 'Não foi possível completar a operação.'));
          }
        })
        .catch(function (error) {
          console.error('Erro na requisição:', error);
          alert('Ocorreu um erro ao alternar o bloqueio da solicitação de combustível!');
        });
    }

    function gerarExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      if (!Array.isArray(DADOS_EXCEL_PROCESSOS_INDEVIDOS) || DADOS_EXCEL_PROCESSOS_INDEVIDOS.length === 0) {
        alert('Não há dados para exportar.');
        return;
      }

      const worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_PROCESSOS_INDEVIDOS);
      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Relatório');

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const link = document.createElement('a');
      link.href = url;
      link.download = 'relatorio-uso-indevido-processos.xlsx';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);

      setTimeout(function () {
        URL.revokeObjectURL(url);
      }, 1000);
    }
  </script>
</body>

</html>