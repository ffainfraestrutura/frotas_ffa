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

$diai = isset($_POST['diai']) ? trim((string)$_POST['diai']) : '';
$diaf = isset($_POST['diaf']) ? trim((string)$_POST['diaf']) : '';
$situacao = "Aguardando Avaliação do Gestor";

$urgenciasValidas = ['normal', 'atencao', 'urgente'];
$urgencia_filtro = (isset($_POST['urgencia']) && in_array((string)$_POST['urgencia'], $urgenciasValidas, true))
    ? (string)$_POST['urgencia']
    : '';

$matsup = isset($_POST['matsupf']) ? trim((string)$_POST['matsupf']) : '';

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoUsoIndevido($valor)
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

function escapeSqlUsoIndevido($conn, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($conn, $str);
    }
    return addslashes($str);
}

function validarDataUsoIndevido($dataStr)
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

function formatarDataBrUsoIndevido($dataValor)
{
    $str = trim((string)$dataValor);
    if ($str === '' || $str === '0000-00-00' || strpos($str, '0000-00-00') === 0) {
        return '-';
    }
    $ts = strtotime($str);
    if ($ts === false) {
        return $str;
    }
    return date('d/m/Y', $ts);
}

$precos = [
    'gasolina' => 0.0,
    'diesel'   => 0.0,
];

if (function_exists('curl_init')) {
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => "https://combustivelapi.com.br/api/precos/",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => false,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
    ]);
    $rawBody = curl_exec($curl);
    if (is_string($rawBody) && $rawBody !== '') {
        $decoded = json_decode($rawBody, true);
        if (is_array($decoded) && isset($decoded['precos']) && is_array($decoded['precos'])) {
            $gasVal = $decoded['precos']['gasolina']['br'] ?? 0;
            $dieVal = $decoded['precos']['diesel']['br'] ?? 0;
            $precos['gasolina'] = is_numeric($gasVal) ? (float)$gasVal : 0.0;
            $precos['diesel'] = is_numeric($dieVal) ? (float)$dieVal : 0.0;
        }
    }
    if (PHP_VERSION_ID < 80000 && is_resource($curl)) {
        curl_close($curl);
    }
}

$diaiValida = validarDataUsoIndevido($diai);
$diafValida = validarDataUsoIndevido($diaf);
$periodoAtivo = ($diaiValida !== '' && $diafValida !== '');

$labelsUrgencia = [
    'normal'  => 'Normal (até 2 dias)',
    'atencao' => 'Atenção (3 a 5 dias)',
    'urgente' => 'Expirado (mais de 5 dias)',
];

$linhasProcessos = [];
$dadosParaExportar = [];

if ($periodoAtivo) {
    $diaiEsc = escapeSqlUsoIndevido($conn ?? null, $diaiValida);
    $diafEsc = escapeSqlUsoIndevido($conn ?? null, $diafValida);
    $situacaoEsc = escapeSqlUsoIndevido($conn ?? null, $situacao);

    $sql = "SELECT
                td.*,
                tc.tipocombustivel,
                tc.consumo_litro,
                f.nome AS nome_funcionario,
                f.ccusto,
                f.status AS status_func,
                c.nome AS nome_coordenador,
                c.matricula AS matricula_coord
            FROM bdfrota.tbdescontousoindevido td
            JOIN bdfrota.tbveiculo tv
                ON td.placa = tv.placa
            JOIN bdfrota.tbconsumocombustivel tc
                ON tv.tipovel = tc.idtbconsumocombustivel
            LEFT JOIN bdcorp.tbfuncionario f
                ON td.matricula = f.matricula
            LEFT JOIN bdcorp.tbfuncionario c
                ON td.matricula_coordenador = c.matricula
            WHERE td.data_ocorrencia >= '$diaiEsc'
              AND td.data_ocorrencia <= '$diafEsc'
              AND td.situacao LIKE '%$situacaoEsc%'
              AND (f.status IS NULL OR f.status != 'Demitido')";

    $resultado = app_query($sql) or die(app_db_error());
    $rowsCandidatos = [];
    $dataAtual = new DateTime();

    while ($row = app_fetch_array($resultado)) {
        if (!is_array($row)) {
            continue;
        }

        if (!isset($row['valor_desconto']) || $row['valor_desconto'] === null || $row['valor_desconto'] === '') {
            $consumoLitro = isset($row['consumo_litro']) && is_numeric($row['consumo_litro']) ? (float)$row['consumo_litro'] : 0.0;
            $tipoCombustivel = strtolower(trim((string)($row['tipocombustivel'] ?? '')));
            $kmTotal = isset($row['kmtotal']) && is_numeric($row['kmtotal']) ? (float)$row['kmtotal'] : 0.0;

            if ($consumoLitro > 0) {
                $precoCombustivel = (strpos($tipoCombustivel, 'gasolina') !== false)
                    ? $precos['gasolina']
                    : $precos['diesel'];
                $custoKM = $precoCombustivel / $consumoLitro;
                $custoTotal = round($kmTotal * $custoKM, 2, PHP_ROUND_HALF_UP);
            } else {
                $custoTotal = 0.0;
            }
        } else {
            $custoTotal = is_numeric($row['valor_desconto']) ? round((float)$row['valor_desconto'], 2) : 0.0;
        }

        if ($custoTotal >= 24.0) {
            $row['custo_calculado'] = $custoTotal;
            $rowsCandidatos[] = $row;
        }
    }

    foreach ($rowsCandidatos as $row) {
        $dataOcorStr = trim((string)($row['data_ocorrencia'] ?? ''));
        $diasDecorridos = 0;
        if ($dataOcorStr !== '') {
            $tsOcor = strtotime($dataOcorStr);
            if ($tsOcor !== false) {
                $dataOcorDt = (new DateTime())->setTimestamp($tsOcor);
                $diasDecorridos = (int)$dataAtual->diff($dataOcorDt)->days;
            }
        }

        if ($diasDecorridos <= 2) {
            $nivel_urgencia = 'normal';
            $badgeUrgencia = "<span class='badge bg-success'>Normal ({$diasDecorridos} dias)</span>";
            $classeRow = '';
        } elseif ($diasDecorridos <= 5) {
            $nivel_urgencia = 'atencao';
            $badgeUrgencia = "<span class='badge bg-warning text-dark'>Atenção ({$diasDecorridos} dias)</span>";
            $classeRow = 'table-warning';
        } else {
            $nivel_urgencia = 'urgente';
            $badgeUrgencia = "<span class='badge bg-danger'>Expirado ({$diasDecorridos} dias)</span>";
            $classeRow = 'table-danger';
        }

        if ($urgencia_filtro !== '' && $nivel_urgencia !== $urgencia_filtro) {
            continue;
        }

        $urgencia_texto = ($nivel_urgencia === 'normal' ? 'Normal' : ($nivel_urgencia === 'atencao' ? 'Atenção' : 'Expirado')) . " ({$diasDecorridos} dias)";
        $custoTotal = (float)($row['custo_calculado'] ?? 0.0);
        $custoFormatado = 'R$ ' . number_format($custoTotal, 2, ',', '.');

        $situacao_raw = $row['situacao'] ?? null;
        $situacao_display = $situacao_raw !== null ? trim(normalizarTextoUsoIndevido($situacao_raw)) : '';

        if ($situacao_raw !== null) {
            $aval = isset($row['aval_coordenador']) ? (string)$row['aval_coordenador'] : '';
            if ($aval === '1') {
                $decisao = 'Descontar';
            } elseif ($aval === '0') {
                $decisao = 'Não Descontar';
            } else {
                $decisao = 'Pendente';
            }
        } else {
            $decisao = '';
        }

        $matItem = trim((string)($row['matricula'] ?? ''));
        $nomeItem = trim(normalizarTextoUsoIndevido($row['nome_funcionario'] ?? ''));
        $ccustoItem = trim(normalizarTextoUsoIndevido($row['ccusto'] ?? ''));
        $kmItem = trim((string)($row['kmtotal'] ?? ''));
        $motivoItem = trim(normalizarTextoUsoIndevido($row['tipo_uso_indevido'] ?? ''));
        $placaItem = trim(normalizarTextoUsoIndevido($row['placa'] ?? ''));
        $matCoordItem = trim((string)($row['matricula_coord'] ?? ''));
        $nomeCoordItem = trim(normalizarTextoUsoIndevido($row['nome_coordenador'] ?? ''));
        $gestorItem = trim($matCoordItem . ($nomeCoordItem !== '' ? '-' . $nomeCoordItem : ''));
        $justItem = trim(normalizarTextoUsoIndevido($row['justificativa_coordenador'] ?? ''));
        $idItem = (int)($row['id'] ?? 0);
        $bloqueioItem = isset($row['bloqueio']) && (int)$row['bloqueio'] === 1 ? 1 : 0;

        $linhasProcessos[] = [
            'id'              => $idItem,
            'matricula'       => $matItem,
            'nome'            => $nomeItem,
            'status_fixo'     => $situacao,
            'ccusto'          => $ccustoItem,
            'data_ocorrencia' => $dataOcorStr,
            'badge_urgencia'  => $badgeUrgencia,
            'classe_row'      => $classeRow,
            'kmtotal'         => $kmItem,
            'motivo'          => $motivoItem,
            'placa'           => $placaItem,
            'custo_fmt'       => $custoFormatado,
            'situacao'        => $situacao_display,
            'gestor'          => $gestorItem,
            'decisao'         => $decisao,
            'justificativa'   => $justItem,
            'bloqueio'        => $bloqueioItem,
        ];

        $dadosParaExportar[] = [
            'matricula'         => $matItem,
            'nome'              => $nomeItem,
            'status'            => $situacao,
            'ccusto'            => $ccustoItem,
            'data_ocorrencia'   => $dataOcorStr,
            'urgencia'          => $urgencia_texto,
            'kmtotal'           => $kmItem,
            'tipo_uso_indevido' => $motivoItem,
            'placa'             => $placaItem,
            'custo'             => $custoFormatado,
            'situacao'          => $situacao_display,
            'gestor'            => $gestorItem,
            'decisao_gestor'    => $decisao,
            'justificativa'     => $justItem,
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
  <meta name="description" content="FFA Infraestrutura - Processos de Uso Indevido" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Relatório Uso Indevido | Portal FFA</title>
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
      font-size: 0.9rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
    }

    .table-danger {
      background-color: rgba(220, 53, 69, 0.1) !important;
    }

    .table-warning {
      background-color: rgba(255, 193, 7, 0.12) !important;
    }

    .badge.bg-danger {
      animation: pulse-red 2s infinite;
    }

    @keyframes pulse-red {
      0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.65); }
      70% { box-shadow: 0 0 0 6px rgba(220, 53, 69, 0); }
      100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
    }

    .table-uso-indevido {
      font-size: 0.82rem;
    }

    .table-uso-indevido th,
    .table-uso-indevido td {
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
                <i class="fas fa-triangle-exclamation me-2"></i>Processos de Uso Indevido
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Aguardando Avaliação do Gestor — acompanhamento por período e tempo decorrido
              </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-calendar-day text-primary me-1"></i>
                <strong><?= date('d/m/Y') ?></strong>
              </span>
              <a href="dashboard.php" class="btn btn-outline-light mobile-touch-btn px-3">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Dashboard Inicial</span>
              </a>
              <button type="button" class="btn btn-success mobile-touch-btn px-3" onclick="gerarExcel()">
                <i class="fas fa-file-excel"></i>
                <span>Gerar Excel</span>
              </button>
            </div>
          </div>

          <!-- Card Filtro -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Filtros de Pesquisa (Data da Ocorrência)
            </div>
            <div class="card-body p-3 p-md-4">
              <form method="post" class="row g-3 align-items-end">
                <?php if ($matsup !== ''): ?>
                  <input type="hidden" name="matsupf" value="<?= htmlspecialchars($matsup, ENT_QUOTES, 'UTF-8') ?>" />
                <?php endif; ?>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="diai">Início <span class="text-danger">*</span></label>
                  <input
                    min="2023-03-17"
                    type="date"
                    class="form-control mobile-touch-input"
                    name="diai"
                    id="diai"
                    value="<?= htmlspecialchars($diaiValida !== '' ? $diaiValida : $diai, ENT_QUOTES, 'UTF-8') ?>"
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
                    value="<?= htmlspecialchars($diafValida !== '' ? $diafValida : $diaf, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="situacao_fixa">Status</label>
                  <input
                    type="text"
                    class="form-control mobile-touch-input bg-light fw-semibold"
                    id="situacao_fixa"
                    value="Aguardando Avaliação do Gestor"
                    readonly
                  />
                  <input type="hidden" name="situacao" value="Aguardando Avaliação do Gestor" />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="urgencia">Tempo Decorrido</label>
                  <select class="form-select mobile-touch-input" name="urgencia" id="urgencia">
                    <option value="">Todos os Níveis</option>
                    <option value="normal" <?= ($urgencia_filtro === 'normal') ? 'selected' : '' ?>>Normal (até 2 dias)</option>
                    <option value="atencao" <?= ($urgencia_filtro === 'atencao') ? 'selected' : '' ?>>Atenção (3 a 5 dias)</option>
                    <option value="urgente" <?= ($urgencia_filtro === 'urgente') ? 'selected' : '' ?>>Expirado (mais de 5 dias)</option>
                  </select>
                </div>

                <div class="col-12 d-flex justify-content-end">
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <?php if ($periodoAtivo): ?>
            <div class="alert alert-info border-0 shadow-sm rounded-3 mb-3 mb-md-4">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                <div>
                  <i class="fas fa-calendar-check me-1"></i>
                  <strong>Dados dos dias:</strong>
                  <?= htmlspecialchars(formatarDataBrUsoIndevido($diaiValida), ENT_QUOTES, 'UTF-8') ?>
                  até
                  <?= htmlspecialchars(formatarDataBrUsoIndevido($diafValida), ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php if ($urgencia_filtro !== '' && isset($labelsUrgencia[$urgencia_filtro])): ?>
                  <div>
                    <strong>Tempo decorrido:</strong> <?= htmlspecialchars($labelsUrgencia[$urgencia_filtro], ENT_QUOTES, 'UTF-8') ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Ocorrências de Uso Indevido
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($linhasProcessos) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-bordered table-hover table-uso-indevido align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Status</th>
                      <th class="text-nowrap">Centro de Custo</th>
                      <th class="text-nowrap">Data da Ocorrência</th>
                      <th class="text-nowrap">Tempo Decorrido</th>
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
                      <th class="text-nowrap text-center">Ação</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (!$periodoAtivo): ?>
                      <tr>
                        <td colspan="17" class="text-center py-4 text-muted">
                          <i class="fas fa-calendar-alt fa-lg mb-2 d-block"></i>
                          Selecione as datas de <strong>Início</strong> e <strong>Fim</strong> para consultar os processos.
                        </td>
                      </tr>
                    <?php elseif (empty($linhasProcessos)): ?>
                      <tr>
                        <td colspan="17" class="text-center py-4 text-muted">
                          <i class="fas fa-info-circle fa-lg mb-2 d-block"></i>
                          Nenhuma ocorrência encontrada para os filtros selecionados.
                        </td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($linhasProcessos as $item): ?>
                        <tr class="<?= htmlspecialchars($item['classe_row'], ENT_QUOTES, 'UTF-8') ?>">
                          <td class="text-nowrap"><?= htmlspecialchars($item['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['status_fixo'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['data_ocorrencia'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= $item['badge_urgencia'] ?></td>
                          <td class="text-nowrap text-end"><?= htmlspecialchars($item['kmtotal'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap text-end fw-semibold"><?= htmlspecialchars($item['custo_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['situacao'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['gestor'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['decisao'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($item['justificativa'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap text-center">
                            <form action="./detalhes-gpsxfolga.php" method="post" class="m-0 d-inline">
                              <input type="hidden" name="matriculatec" value="<?= htmlspecialchars($item['matricula'], ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="nometec" value="<?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="placatec" value="<?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="diaf" value="<?= htmlspecialchars($item['data_ocorrencia'], ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="diai" value="<?= htmlspecialchars($item['data_ocorrencia'], ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="matsupf" value="<?= htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') ?>" />
                              <button type="submit" class="btn btn-sm btn-success mobile-touch-btn px-2">Detalhes</button>
                            </form>
                          </td>
                          <td class="text-nowrap text-center">
                            <a href="./pdfdescontousoindevido.php?id=<?= (int)$item['id'] ?>" target="_blank" class="btn btn-sm btn-outline-danger mobile-touch-btn px-2" title="Visualizar PDF">
                              <i class="fa-solid fa-file-pdf"></i>
                            </a>
                          </td>
                          <td class="text-nowrap text-center">
                            <?php if ((string)$perfil === '4'): ?>
                              <?php if ($item['situacao'] === 'Aguardando Avaliação do Gestor' && $item['bloqueio'] !== 1): ?>
                                <button type="button" class="btn btn-sm btn-primary mobile-touch-btn px-2" id="blockbutton-<?= (int)$item['id'] ?>" onclick="toggleBloqueio(<?= (int)$item['id'] ?>)">
                                  Bloquear Solicitação de Combustível
                                </button>
                              <?php elseif ($item['bloqueio'] === 1): ?>
                                <button type="button" class="btn btn-sm btn-warning text-dark mobile-touch-btn px-2" id="blockbutton-<?= (int)$item['id'] ?>" onclick="toggleBloqueio(<?= (int)$item['id'] ?>)">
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
  <script src="src/js/scripts.js"></script>
  <script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

  <script>
    const todosOsDados = <?= json_encode($dadosParaExportar, JSON_UNESCAPED_UNICODE) ?>;
    const matriculaUsuario = <?= json_encode($matricula, JSON_UNESCAPED_UNICODE) ?>;

    document.addEventListener('DOMContentLoaded', function () {
      const tabela = document.getElementById('datatablesSimple');
      if (tabela && typeof simpleDatatables !== 'undefined' && typeof simpleDatatables.DataTable === 'function') {
        new simpleDatatables.DataTable(tabela, {
          perPage: 10,
          perPageSelect: [10, 25, 50, 100, -1],
          searchable: true,
          sortable: true
        });
      }
    });

    function toggleBloqueio(id) {
      fetch("./control/bloquearsolicitacaocombustivel.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json"
        },
        body: JSON.stringify({
          matricula: matriculaUsuario,
          id: id
        })
      })
        .then(function (response) {
          if (!response.ok) {
            throw new Error("Erro HTTP " + response.status);
          }
          return response.json();
        })
        .then(function (result) {
          if (result && result.status === 200) {
            const botao = document.getElementById("blockbutton-" + id);
            if (botao) {
              if (Number(result.bloqueio) === 1) {
                botao.textContent = "Desbloquear Solicitação de Combustível";
                botao.classList.remove("btn-primary");
                botao.classList.add("btn-warning", "text-dark");
                alert("Solicitação de Combustível bloqueada com sucesso!");
              } else {
                botao.textContent = "Bloquear Solicitação de Combustível";
                botao.classList.remove("btn-warning", "text-dark");
                botao.classList.add("btn-primary");
                alert("Solicitação de Combustível desbloqueada com sucesso!");
              }
            }
          } else if (result && result.status === 204) {
            alert("Nenhuma alteração foi realizada.");
          } else {
            alert("Erro: " + ((result && result.message) ? result.message : "Não foi possível completar a operação."));
          }
        })
        .catch(function (error) {
          console.error("Erro na requisição:", error);
          alert("Ocorreu um erro ao alternar o bloqueio da solicitação de combustível!");
        });
    }

    function gerarExcel() {
        // Usar os dados armazenados do PHP (TODOS os registros)
        if (!todosOsDados || todosOsDados.length === 0) {
            alert('Nenhum dado disponível para exportação!');
            return;
        }

        // Cabeçalhos (sem as 3 últimas colunas: Detalhes Trajeto, Visualizar PDF, Ação)
        const headers = [
            'Matricula',
            'Nome',
            'Status',
            'Centro de Custo',
            'Data da Ocorrência',
            'Tempo Decorrido',
            'Km Percorridos',
            'Motivo Uso Indevido',
            'Placa',
            'Custo',
            'Situação',
            'Gestor',
            'Decisão Gestor',
            'Justificativa Gestor'
        ];

        // Processar TODOS os dados do PHP
        const dadosTratados = todosOsDados.map(row => [
            row.matricula,
            row.nome,
            row.status,
            row.ccusto,
            row.data_ocorrencia,
            row.urgencia,
            row.kmtotal,
            row.tipo_uso_indevido,
            row.placa,
            row.custo,
            row.situacao,
            row.gestor,
            row.decisao_gestor,
            row.justificativa
        ]);

        // Informações sobre filtros aplicados
        const filtroUrgencia = document.querySelector('#Urgencia').value;
        const filtroSituacao = "Aguardando Avaliação do Gestor"; // Status fixo
        
        let infoFiltros = [`Situação: ${filtroSituacao}`];
        if (filtroUrgencia) {
            const textoFiltro = document.querySelector('#Urgencia option:checked').textContent;
            infoFiltros.push(`Tempo Decorrido: ${textoFiltro}`);
        }

        // Monta a planilha com informações de filtros
        let planilha = [];
        planilha.push(['RELATÓRIO DE USO INDEVIDO']);
        planilha.push([]);
        if (infoFiltros.length > 0) {
            planilha.push([`Filtros aplicados: ${infoFiltros.join(' | ')}`]);
        }
        planilha.push([`Relatório gerado em: ${new Date().toLocaleString('pt-BR')}`]);
        planilha.push([`Total de registros: ${dadosTratados.length}`]);
        planilha.push([]); // Linha vazia
        planilha.push(headers);
        planilha.push(...dadosTratados);

        // Gera o arquivo Excel com SheetJS
        const worksheet = XLSX.utils.aoa_to_sheet(planilha);
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Relatório Uso Indevido");
        
        // Gera nome do arquivo com data atual e filtros
        const agora = new Date();
        const dataFormatada = agora.toISOString().slice(0, 10);
        let nomeArquivo = `relatorio_uso_indevido_${dataFormatada}`;
        if (filtroUrgencia) {
            nomeArquivo += `_${filtroUrgencia}`;
        }
        nomeArquivo += '.xlsx';
        
        XLSX.writeFile(workbook, nomeArquivo);
    }
  </script>
</body>

</html>