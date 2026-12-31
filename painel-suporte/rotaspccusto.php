<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null || (string)$perfil === '') {
    echo "<script>alert('Você deve logar para ter acesso'); window.location='../index.php';</script>";
    exit;
}

if (!in_array((string)$perfil, ['3', '4', '5'], true)) {
    echo "<script>alert('Você não tem permissão para acessar esta página'); window.location='../index.php';</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

include "../conecta.php";
include_once "../func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoRotasCcusto($valor)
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

function escapeSqlRotasCcusto($conn, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($conn, $str);
    }
    return addslashes($str);
}

$mattecGet = isset($_GET['mattec']) ? trim((string)$_GET['mattec']) : '';
$diaiGet = isset($_GET['diai']) ? trim((string)$_GET['diai']) : '';
$ccustoGet = isset($_GET['ccusto']) ? strtoupper(trim((string)$_GET['ccusto'])) : '';

$diaiPost = isset($_POST['diai']) ? trim((string)$_POST['diai']) : '';
$mattecPost = isset($_POST['mattec']) ? trim((string)$_POST['mattec']) : '';
$ccustoPost = isset($_POST['ccusto']) ? strtoupper(trim((string)$_POST['ccusto'])) : '';

$filtrosFixos = ($mattecGet !== '' && $diaiGet !== '');

if ($filtrosFixos) {
    $mattec = $mattecGet;
    $dataSelecionada = $diaiGet;
    $ccustoSelecionado = $ccustoGet;
} else {
    $mattec = $mattecPost;
    $dataSelecionada = $diaiPost;
    $ccustoSelecionado = $ccustoPost;
}

$usegunda = '';
if ($dataSelecionada !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataSelecionada)) {
    try {
        $data_referencia = new DateTime($dataSelecionada);
        if ($data_referencia->format('N') !== '1') {
            $data_referencia->modify('last monday');
        }
        $usegunda = $data_referencia->format('Y-m-d');
    } catch (Exception $e) {
        $usegunda = '';
    }
}

$nomesDiasDaSemana = [
    1 => 'Segunda-feira',
    2 => 'Terça-feira',
    3 => 'Quarta-feira',
    4 => 'Quinta-feira',
    5 => 'Sexta-feira',
    6 => 'Sábado',
    7 => 'Domingo',
];

$semanasOpcoes = [];
$hoje_time = time();
$dia_da_semana = (int)date('w', $hoje_time);
$segunda_atual = ($dia_da_semana === 1) ? $hoje_time : strtotime('last monday', $hoje_time);

for ($contador = 0; $contador < 4; $contador++) {
    if ($segunda_atual === false) {
        break;
    }
    $dataval = date('Y-m-d', $segunda_atual);
    $dataFormatada = date('d/m/Y', $segunda_atual);
    $semanasOpcoes[] = [
        'valor' => $dataval,
        'rotulo' => $dataFormatada,
    ];
    $segunda_atual = strtotime('-7 days', $segunda_atual);
}

$ccustosOpcoes = [];
$sqlCcusto = "SELECT DISTINCT UPPER(TRIM(ccusto)) as ccusto_limpo
              FROM bdcorp.tbfuncionario
              WHERE ccusto IS NOT NULL
                AND ccusto != ''
                AND ccusto NOT REGEXP '^[0-9]'
                AND status = 'Ativo'
              ORDER BY ccusto_limpo ASC";
$resultadoCcusto = app_query($sqlCcusto) or die(app_db_error());
while ($rowCcusto = app_fetch_array($resultadoCcusto)) {
    if (!is_array($rowCcusto)) {
        continue;
    }
    $ccustoItem = strtoupper(trim(normalizarTextoRotasCcusto($rowCcusto['ccusto_limpo'] ?? ($rowCcusto[0] ?? ''))));
    if ($ccustoItem !== '' && !preg_match('/^[0-9]/', $ccustoItem)) {
        $ccustosOpcoes[] = $ccustoItem;
    }
}

$nomeFuncFiltro = '';
if ($mattec !== '' && $dataSelecionada !== '') {
    $mattecEsc = escapeSqlRotasCcusto($conn ?? null, $mattec);
    $sqlNomeFiltro = "SELECT nome FROM bdcorp.tbusuario WHERE matricula = '$mattecEsc' LIMIT 1";
    $resNomeFiltro = app_query($sqlNomeFiltro);
    if ($resNomeFiltro) {
        $rowNomeFiltro = app_fetch_array($resNomeFiltro);
        if (is_array($rowNomeFiltro)) {
            $nomeFuncFiltro = trim(normalizarTextoRotasCcusto($rowNomeFiltro['nome'] ?? ($rowNomeFiltro[0] ?? '')));
        }
    }
}

$funcionariosParaExibir = [];
if ($mattec !== '') {
    $funcionariosParaExibir[] = $mattec;
} elseif ($ccustoSelecionado !== '' && $dataSelecionada !== '') {
    $ccustoEsc = escapeSqlRotasCcusto($conn ?? null, $ccustoSelecionado);
    $sqlFuncs = "SELECT DISTINCT f.matricula, u.nome
                 FROM bdcorp.tbfuncionario f
                 INNER JOIN bdcorp.tbusuario u ON f.matricula = u.matricula
                 WHERE UPPER(TRIM(f.ccusto)) = UPPER('$ccustoEsc')
                   AND f.status = 'Ativo'
                   AND f.matricula IS NOT NULL
                   AND f.matricula != ''
                   AND u.nome IS NOT NULL
                   AND u.nome != ''
                   AND u.nome NOT REGEXP '[0-9]'
                   AND u.nome NOT REGEXP '^adm'
                   AND LOWER(u.nome) NOT LIKE '%administrador%'
                   AND LOWER(u.nome) NOT LIKE '%admin%'
                   AND f.matricula NOT IN ('000000', '111111', '222222', '333333', '444444', '555555', '666666', '777777', '888888', '999999')
                   AND f.matricula NOT REGEXP '^(.)\\1{5}$'
                   AND f.cargo NOT LIKE 'GEREN%'
                   AND f.cargo NOT LIKE 'SUPERVI%'
                   AND f.cargo NOT LIKE 'COORDE%'
                 ORDER BY u.nome ASC";
    $resultFuncs = app_query($sqlFuncs) or die(app_db_error());
    while ($rowFunc = app_fetch_array($resultFuncs)) {
        if (!is_array($rowFunc)) {
            continue;
        }
        $matItem = trim((string)($rowFunc['matricula'] ?? ($rowFunc[0] ?? '')));
        if ($matItem !== '') {
            $funcionariosParaExibir[] = $matItem;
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
  <meta name="description" content="FFA Infraestrutura - Relatório Deslocamento por Centro de Custo" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Relatório Deslocamento por Centro de Custo | Portal FFA</title>
  <link href="../src/css/styles.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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
      max-width: 1400px;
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

    .select2-container {
      width: 100% !important;
    }

    .select2-container .select2-selection--single {
      min-height: 44px !important;
      height: 44px !important;
      display: flex;
      align-items: center;
      border: 1px solid #ced4da;
      border-radius: 0.375rem;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 42px !important;
      font-size: 0.92rem;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 42px !important;
    }

    .table-relatorio {
      font-size: 0.85rem;
    }

    .table-relatorio th,
    .table-relatorio td {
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
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-route me-2"></i>Relatório Deslocamento por Centro de Custo
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulta semanal de rotas, quilometragem e resumos por funcionário ou centro de custo
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <button type="button" class="btn btn-success mobile-touch-btn px-3" id="btnExportarExcel" title="Exportar para Excel">
                <i class="fa-solid fa-file-excel"></i>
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
              <form action="rotaspccusto.php" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-md-5">
                  <label for="diai" class="form-label">Semana</label>
                  <select class="form-select mobile-touch-input" name="diai" id="diai" <?= $filtrosFixos ? 'disabled' : '' ?>>
                    <option value="">Selecione a semana</option>
                    <?php foreach ($semanasOpcoes as $sem): ?>
                      <?php $isSel = ($dataSelecionada !== '' && $dataSelecionada === $sem['valor']) ? ' selected' : ''; ?>
                      <option value="<?= htmlspecialchars($sem['valor'], ENT_QUOTES, 'UTF-8') ?>"<?= $isSel ?>>
                        <?= htmlspecialchars($sem['rotulo'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-5">
                  <label for="ccusto" class="form-label">Centro de Custo</label>
                  <select class="select2-ccusto form-select mobile-touch-input" name="ccusto" id="ccusto" <?= $filtrosFixos ? 'disabled' : '' ?>>
                    <option value="">Selecione um Centro de Custo</option>
                    <?php foreach ($ccustosOpcoes as $ccItem): ?>
                      <?php $isCcSel = ($ccustoSelecionado !== '' && strtoupper($ccustoSelecionado) === $ccItem) ? ' selected' : ''; ?>
                      <option value="<?= htmlspecialchars($ccItem, ENT_QUOTES, 'UTF-8') ?>"<?= $isCcSel ?>>
                        <?= htmlspecialchars($ccItem, ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-2 d-grid">
                  <?php if ($filtrosFixos): ?>
                    <button type="button" class="btn btn-secondary mobile-touch-btn" disabled>Filtros Fixos</button>
                  <?php else: ?>
                    <button type="submit" class="btn btn-primary mobile-touch-btn">
                      <i class="fas fa-search"></i>
                      <span>Filtrar</span>
                    </button>
                  <?php endif; ?>
                </div>
              </form>

              <?php if ($mattec !== '' && $dataSelecionada !== ''): ?>
                <div class="alert alert-info alert-dismissible fade show mt-3 mb-0" role="alert">
                  <i class="fa-solid fa-filter me-2"></i>
                  <strong>Filtro Aplicado:</strong>
                  Funcionário: <strong><?= htmlspecialchars($nomeFuncFiltro, ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?>)</strong> |
                  Semana: <strong><?= htmlspecialchars(date('d/m/Y', strtotime($dataSelecionada)), ENT_QUOTES, 'UTF-8') ?></strong>
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
              <?php elseif ($ccustoSelecionado !== '' && $dataSelecionada !== ''): ?>
                <div class="alert alert-info alert-dismissible fade show mt-3 mb-0" role="alert">
                  <i class="fa-solid fa-filter me-2"></i>
                  <strong>Filtro Aplicado:</strong>
                  Centro de Custo: <strong><?= htmlspecialchars($ccustoSelecionado, ENT_QUOTES, 'UTF-8') ?></strong> |
                  Semana: <strong><?= htmlspecialchars(date('d/m/Y', strtotime($dataSelecionada)), ENT_QUOTES, 'UTF-8') ?></strong>
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <?php
          $totaisGerais = [];
          $totalGeralSemanal = 0.0;
          $exibirDetalhesUnico = (count($funcionariosParaExibir) === 1);

          if ($usegunda !== '' && !empty($funcionariosParaExibir)) {
              foreach ($funcionariosParaExibir as $matFuncionario) {
                  $mattecAtual = trim((string)$matFuncionario);
                  if ($mattecAtual === '') {
                      continue;
                  }

                  $mattecAtualEsc = escapeSqlRotasCcusto($conn ?? null, $mattecAtual);

                  $dataInicial = new DateTime($usegunda);
                  $dataFinal = clone $dataInicial;
                  $dataFinal->modify('+6 days');

                  $sqlInfoFunc = "SELECT u.nome, f.ccusto
                                  FROM bdcorp.tbusuario u
                                  LEFT JOIN bdcorp.tbfuncionario f ON u.matricula = f.matricula
                                  WHERE u.matricula = '$mattecAtualEsc'
                                  LIMIT 1";
                  $resultInfoFunc = app_query($sqlInfoFunc) or die(app_db_error());
                  $rowInfoFunc = app_fetch_array($resultInfoFunc);

                  $nomeFuncionarioAtual = is_array($rowInfoFunc)
                      ? trim(normalizarTextoRotasCcusto($rowInfoFunc['nome'] ?? ($rowInfoFunc[0] ?? '')))
                      : $mattecAtual;
                  $ccustoFuncionarioAtual = is_array($rowInfoFunc)
                      ? trim(normalizarTextoRotasCcusto($rowInfoFunc['ccusto'] ?? ($rowInfoFunc[1] ?? '')))
                      : '';

                  $totaisDiarios = [];
                  $cursorDia = clone $dataInicial;

                  while ($cursorDia <= $dataFinal) {
                      $dataDia = $cursorDia->format('Y-m-d');
                      $dataDiaEsc = escapeSqlRotasCcusto($conn ?? null, $dataDia);
                      $timestamp = strtotime($dataDia);
                      $diaSemanaNumero = (int)date('N', $timestamp ?: time());
                      $nomeDiaSemana = $nomesDiasDaSemana[$diaSemanaNumero] ?? '';

                      $sqlFuncDia = "SELECT nome, ccusto
                                     FROM bdcorp.tbfuncionario
                                     WHERE matricula = '$mattecAtualEsc'
                                       AND status = 'Ativo'
                                     LIMIT 1";
                      $resFuncDia = app_query($sqlFuncDia) or die(app_db_error());
                      $rowFuncDia = app_fetch_array($resFuncDia);

                      $nomeFuncDia = is_array($rowFuncDia)
                          ? trim(normalizarTextoRotasCcusto($rowFuncDia['nome'] ?? ($rowFuncDia[0] ?? $nomeFuncionarioAtual)))
                          : $nomeFuncionarioAtual;
                      $ccustoFuncDia = is_array($rowFuncDia)
                          ? strtoupper(trim(normalizarTextoRotasCcusto($rowFuncDia['ccusto'] ?? ($rowFuncDia[1] ?? $ccustoFuncionarioAtual))))
                          : strtoupper($ccustoFuncionarioAtual);

                      if (strpos($ccustoFuncDia, 'CLARO') !== false) {
                          $tabela = 'bdfrota.tbosrotalatlong';
                          $idCol = 'idtbosrotalatlong';
                      } else {
                          $tabela = 'bdfrota.tbosrota';
                          $idCol = 'idtbosrota';
                      }

                      $sqlKmDia = "SELECT ROUND(kmsrodados, 1)
                                   FROM bdfrota.tbkmrodadosdia
                                   WHERE matricula = '$mattecAtualEsc'
                                     AND dia = '$dataDiaEsc'
                                   LIMIT 1";
                      $resKmDia = app_query($sqlKmDia) or die(app_db_error());
                      $rowKmDia = app_fetch_array($resKmDia);
                      $kmsrodados = (is_array($rowKmDia) && isset($rowKmDia[0]) && $rowKmDia[0] !== null)
                          ? (float)$rowKmDia[0]
                          : 0.0;

                      $sqlEditKm = "SELECT kmsedit, posneg, matop, motivo
                                    FROM bdfrota.tbkmdiarioedit
                                    WHERE matricula = '$mattecAtualEsc'
                                      AND dataedit = '$dataDiaEsc'
                                    LIMIT 1";
                      $resEditKm = app_query($sqlEditKm) or die(app_db_error());
                      $dadosEdit = null;
                      if ($resEditKm && app_num_rows($resEditKm) >= 1) {
                          $rowEdit = app_fetch_array($resEditKm);
                          if (is_array($rowEdit)) {
                              $kmseditVal = (float)($rowEdit['kmsedit'] ?? ($rowEdit[0] ?? 0));
                              $posnegVal = (int)($rowEdit['posneg'] ?? ($rowEdit[1] ?? 0));
                              $matopVal = trim(normalizarTextoRotasCcusto($rowEdit['matop'] ?? ($rowEdit[2] ?? '')));
                              $motivoVal = trim(normalizarTextoRotasCcusto($rowEdit['motivo'] ?? ($rowEdit[3] ?? '')));

                              if ($posnegVal === 1) {
                                  $sinal = '-';
                                  $kmsrodados -= $kmseditVal;
                              } else {
                                  $sinal = '+';
                                  $kmsrodados += $kmseditVal;
                              }

                              $dadosEdit = [
                                  'kmsedit' => $kmseditVal,
                                  'sinal' => $sinal,
                                  'matop' => $matopVal,
                                  'motivo' => $motivoVal,
                              ];
                          }
                      }

                      if ($exibirDetalhesUnico) {
                          echo "<div class='card card-custom mb-4'>";
                          echo "<div class='card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2'>";
                          echo "<span class='fw-semibold text-dark'><i class='fas fa-calendar-day me-2 text-primary'></i>" . htmlspecialchars($dataDia . ' - ' . $nomeDiaSemana, ENT_QUOTES, 'UTF-8') . "</span>";
                          echo "<button type='button' class='btn btn-sm btn-success mobile-touch-btn px-3 btn-add-rota' data-tabela='" . htmlspecialchars($tabela, ENT_QUOTES, 'UTF-8') . "' data-mattec='" . htmlspecialchars($mattecAtual, ENT_QUOTES, 'UTF-8') . "' data-dia='" . htmlspecialchars($dataDia, ENT_QUOTES, 'UTF-8') . "'><i class='fas fa-plus'></i><span>Adicionar Rota</span></button>";
                          echo "</div>";
                          echo "<div class='card-body p-3 p-md-4'>";
                          echo "<div class='table-responsive'>";
                          echo "<table class='table table-bordered table-hover table-sm table-relatorio align-middle mb-0'>";
                          echo "<thead class='table-light'><tr>";
                          echo "<th class='text-nowrap'>Matrícula</th>";
                          echo "<th class='text-nowrap'>Nome</th>";
                          echo "<th>Endereço</th>";
                          echo "<th class='text-nowrap'>Dia</th>";
                          echo "<th class='text-nowrap'>Hora</th>";
                          echo "<th class='text-nowrap'>OS</th>";
                          echo "<th class='text-nowrap'>Latitude</th>";
                          echo "<th class='text-nowrap'>Longitude</th>";
                          echo "<th class='text-nowrap'>Origem</th>";
                          echo "<th class='text-nowrap text-end'>KM</th>";
                          echo "<th class='text-nowrap text-center'>Ações</th>";
                          echo "</tr></thead><tbody>";

                          $sqlRotas = "SELECT endereco, bairro, cidade, data, eta, numero_de_ordem, ROUND(kmrota, 1), motivo, foratoa, latitude, longitude, $idCol
                                       FROM $tabela
                                       WHERE matricula = '$mattecAtualEsc'
                                         AND data = '$dataDiaEsc'
                                       GROUP BY eta
                                       ORDER BY data ASC, eta ASC";
                          $resRotas = app_query($sqlRotas) or die(app_db_error());

                          while ($rowRota = app_fetch_array($resRotas)) {
                              if (!is_array($rowRota)) {
                                  continue;
                              }
                              $dataRaw = (string)($rowRota['data'] ?? ($rowRota[3] ?? ''));
                              $datac = explode(' ', $dataRaw);
                              $datat = $datac[0] !== '' ? $datac[0] : $dataDia;

                              $endereco = trim(normalizarTextoRotasCcusto($rowRota['endereco'] ?? ($rowRota[0] ?? '')));
                              $bairro = trim(normalizarTextoRotasCcusto($rowRota['bairro'] ?? ($rowRota[1] ?? '')));
                              $cidade = trim(normalizarTextoRotasCcusto($rowRota['cidade'] ?? ($rowRota[2] ?? '')));
                              $eta = trim((string)($rowRota['eta'] ?? ($rowRota[4] ?? '')));
                              $os = trim((string)($rowRota['numero_de_ordem'] ?? ($rowRota[5] ?? '')));
                              if ($os === '') {
                                  $os = trim((string)($rowRota['motivo'] ?? ($rowRota[7] ?? '')));
                              }
                              $kmrotaRaw = $rowRota[6] ?? '';
                              $kmrota = ($kmrotaRaw === '' || $kmrotaRaw === null) ? 0 : (float)$kmrotaRaw;
                              $foratoa = (int)($rowRota['foratoa'] ?? ($rowRota[8] ?? 0));

                              if ($foratoa === 1) {
                                  $origem = 'MANUAL';
                              } elseif (strtoupper($os) === 'CASA') {
                                  $origem = 'ANIEL';
                              } else {
                                  $origem = 'TOA';
                              }

                              $latitude = trim((string)($rowRota['latitude'] ?? ($rowRota[9] ?? '')));
                              $longitude = trim((string)($rowRota['longitude'] ?? ($rowRota[10] ?? '')));
                              $idtbos = (int)($rowRota[$idCol] ?? ($rowRota[11] ?? 0));

                              $endcomp = trim($endereco . ' ' . $bairro . ' ' . $cidade);

                              echo "<tr class='rota-row' data-id='" . $idtbos . "' data-tabela='" . htmlspecialchars($tabela, ENT_QUOTES, 'UTF-8') . "'>";
                              echo "<td class='text-nowrap'>" . htmlspecialchars($mattecAtual, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-nowrap'>" . htmlspecialchars($nomeFuncDia, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='campo-editavel' data-field='endereco' data-value='" . htmlspecialchars($endcomp, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($endcomp, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-nowrap'>" . htmlspecialchars($datat, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-nowrap campo-editavel' data-field='eta' data-value='" . htmlspecialchars($eta, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($eta, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-nowrap campo-editavel' data-field='os' data-value='" . htmlspecialchars($os, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($os, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-nowrap campo-editavel' data-field='latitude' data-value='" . htmlspecialchars($latitude, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($latitude, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-nowrap campo-editavel' data-field='longitude' data-value='" . htmlspecialchars($longitude, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($longitude, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-nowrap'>" . htmlspecialchars($origem, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-nowrap text-end campo-editavel' data-field='kmrota' data-value='" . htmlspecialchars((string)$kmrota, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars(number_format($kmrota, 1, '.', ''), ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-nowrap text-center'>";
                              echo "<button type='button' class='btn btn-sm btn-warning btn-edit-rota me-1' data-id='" . $idtbos . "' title='Editar'><i class='fas fa-edit'></i></button>";
                              echo "<button type='button' class='btn btn-sm btn-success btn-save-rota d-none me-1' data-id='" . $idtbos . "' title='Salvar'><i class='fas fa-save'></i></button>";
                              echo "<button type='button' class='btn btn-sm btn-secondary btn-cancel-edit d-none me-1' data-id='" . $idtbos . "' title='Cancelar'><i class='fas fa-times'></i></button>";
                              echo "<button type='button' class='btn btn-sm btn-danger btn-delete-rota' data-id='" . $idtbos . "' data-tabela='" . htmlspecialchars($tabela, ENT_QUOTES, 'UTF-8') . "' title='Excluir'><i class='fas fa-trash'></i></button>";
                              echo "</td></tr>";
                          }

                          if ($kmsrodados > 0) {
                              echo "<tr>";
                              echo "<td class='text-nowrap'>" . htmlspecialchars($mattecAtual, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-nowrap'>" . htmlspecialchars($nomeFuncDia, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td>-</td>";
                              echo "<td class='text-nowrap'>" . htmlspecialchars($dataDia, ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td>-</td>";
                              echo "<td>ALMOÇO</td>";
                              echo "<td>-</td>";
                              echo "<td>-</td>";
                              echo "<td>ALMOÇO</td>";
                              echo "<td class='text-end'>5.0</td>";
                              echo "<td class='text-center'>-</td>";
                              echo "</tr>";
                          }

                          if (is_array($dadosEdit)) {
                              echo "<tr class='table-secondary'>";
                              echo "<td><strong>Mat. Operador</strong></td>";
                              echo "<td colspan='8'><strong>Motivo</strong></td>";
                              echo "<td class='text-end'><strong>KMs</strong></td>";
                              echo "<td class='text-center'>-</td>";
                              echo "</tr>";
                              echo "<tr>";
                              echo "<td>" . htmlspecialchars($dadosEdit['matop'], ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td colspan='8'>" . htmlspecialchars($dadosEdit['motivo'], ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-end'>" . htmlspecialchars($dadosEdit['sinal'] . ' ' . $dadosEdit['kmsedit'], ENT_QUOTES, 'UTF-8') . "</td>";
                              echo "<td class='text-center'>-</td>";
                              echo "</tr>";
                          }

                          echo "<tr class='table-light'>";
                          echo "<td colspan='9'></td>";
                          echo "<td class='text-end'><strong>Total</strong></td>";
                          echo "<td class='text-center'><strong>" . htmlspecialchars(number_format($kmsrodados, 1, '.', ''), ENT_QUOTES, 'UTF-8') . "</strong></td>";
                          echo "</tr>";

                          echo "</tbody></table></div></div></div>";
                      }

                      $totaisDiarios[] = (float)$kmsrodados;
                      $cursorDia->modify('+1 day');
                  }

                  $totalSemanal = array_sum($totaisDiarios);
                  $mediaDiaria = $totalSemanal / 6;
                  $totalSemanalFormatado = number_format($totalSemanal, 1, ',', '.');
                  $mediaDiariaFormatada = number_format($mediaDiaria, 1, ',', '.');

                  $totalGeralSemanal += $totalSemanal;
                  $totaisGerais[] = [
                      'matricula' => $mattecAtual,
                      'nome' => $nomeFuncionarioAtual,
                      'total' => $totalSemanal,
                      'media' => $mediaDiaria,
                  ];

                  if ($exibirDetalhesUnico) {
                      echo "<div class='card card-custom mb-4'>";
                      echo "<div class='card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark'>";
                      echo "<i class='fas fa-chart-line me-2 text-primary'></i>Resumo da Semana - " . htmlspecialchars($nomeFuncionarioAtual, ENT_QUOTES, 'UTF-8');
                      echo "</div>";
                      echo "<div class='card-body p-3 p-md-4'>";
                      echo "<div class='table-responsive'>";
                      echo "<table class='table table-bordered table-striped table-relatorio align-middle mb-0'>";
                      echo "<thead class='table-light'><tr><th class='text-center text-nowrap'>Dia</th>";

                      $dataResumo = new DateTime($usegunda);
                      for ($i = 0; $i < 7; $i++) {
                          $diaSemanaLabel = $nomesDiasDaSemana[(int)$dataResumo->format('N')] ?? '';
                          $diaFormatadoLabel = $dataResumo->format('d/m');
                          echo "<th class='text-center text-nowrap'>" . htmlspecialchars($diaSemanaLabel, ENT_QUOTES, 'UTF-8') . "<br><small class='text-muted'>(" . htmlspecialchars($diaFormatadoLabel, ENT_QUOTES, 'UTF-8') . ")</small></th>";
                          $dataResumo->modify('+1 day');
                      }

                      echo "<th class='text-center text-nowrap'>Total Semanal</th>";
                      echo "<th class='text-center text-nowrap'>Média Diária*</th>";
                      echo "</tr></thead><tbody><tr>";
                      echo "<td class='text-center text-nowrap'><strong>KM Rodados</strong></td>";

                      foreach ($totaisDiarios as $totalDiaItem) {
                          echo "<td class='text-center text-nowrap'><strong>" . htmlspecialchars(number_format($totalDiaItem, 1, ',', '.'), ENT_QUOTES, 'UTF-8') . "</strong></td>";
                      }

                      echo "<td class='text-center text-nowrap table-info'><strong>" . htmlspecialchars($totalSemanalFormatado . ' km', ENT_QUOTES, 'UTF-8') . "</strong></td>";
                      echo "<td class='text-center text-nowrap table-success'><strong>" . htmlspecialchars($mediaDiariaFormatada . ' km', ENT_QUOTES, 'UTF-8') . "</strong></td>";
                      echo "</tr></tbody></table></div>";
                      echo "<div class='alert alert-info mt-3 mb-0 small'>";
                      echo "<i class='fas fa-info-circle me-1'></i><strong>* Média Diária:</strong> Calculada dividindo o total semanal por 6 (1 dia de descanso).";
                      echo "</div></div></div>";
                  }
              }
          }

          if (count($totaisGerais) > 1) {
              $totalGeralFormatado = number_format($totalGeralSemanal, 1, ',', '.');
              usort($totaisGerais, static function ($a, $b) {
                  return $b['total'] <=> $a['total'];
              });

              echo "<div class='card card-custom mb-4'>";
              echo "<div class='card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2'>";
              echo "<span class='fw-semibold text-dark'><i class='fas fa-chart-bar me-2 text-success'></i>Resumo Geral - " . htmlspecialchars($ccustoSelecionado, ENT_QUOTES, 'UTF-8') . "</span>";
              echo "<span class='badge bg-success text-white px-3 py-2 rounded-pill'>Total Acumulado: " . htmlspecialchars($totalGeralFormatado . ' km', ENT_QUOTES, 'UTF-8') . "</span>";
              echo "</div>";
              echo "<div class='card-body p-3 p-md-4'>";
              echo "<div class='table-responsive'>";
              echo "<table class='table table-bordered table-hover table-relatorio align-middle mb-0'>";
              echo "<thead class='table-light'><tr>";
              echo "<th class='text-center text-nowrap'>#</th>";
              echo "<th class='text-nowrap'>Matrícula</th>";
              echo "<th class='text-nowrap'>Nome do Funcionário</th>";
              echo "<th class='text-center text-nowrap'>Total Semanal (km)</th>";
              echo "<th class='text-center text-nowrap'>Média Diária (km)</th>";
              echo "</tr></thead><tbody>";

              $posicao = 1;
              foreach ($totaisGerais as $funcTotal) {
                  $totalFuncFmt = number_format($funcTotal['total'], 1, ',', '.');
                  $mediaFuncFmt = number_format($funcTotal['media'], 1, ',', '.');

                  echo "<tr>";
                  echo "<td class='text-center text-nowrap'><strong>" . (int)$posicao . "</strong></td>";
                  echo "<td class='text-nowrap'>" . htmlspecialchars($funcTotal['matricula'], ENT_QUOTES, 'UTF-8');
                  echo " <a href='rotaspmat.php?mattec=" . urlencode($funcTotal['matricula']) . "&diai=" . urlencode($dataSelecionada) . "' target='_blank' rel='noopener noreferrer' class='btn btn-sm btn-outline-primary ms-2' title='Conferir deslocamento detalhado do condutor'><i class='fas fa-external-link-alt'></i></a>";
                  echo "</td>";
                  echo "<td class='text-nowrap'>" . htmlspecialchars($funcTotal['nome'], ENT_QUOTES, 'UTF-8') . "</td>";
                  echo "<td class='text-center text-nowrap'><strong>" . htmlspecialchars($totalFuncFmt, ENT_QUOTES, 'UTF-8') . "</strong></td>";
                  echo "<td class='text-center text-nowrap'><strong>" . htmlspecialchars($mediaFuncFmt, ENT_QUOTES, 'UTF-8') . "</strong></td>";
                  echo "</tr>";
                  $posicao++;
              }

              echo "</tbody><tfoot class='table-light'><tr>";
              echo "<td colspan='5' class='text-center'>Total de funcionários: <strong>" . count($totaisGerais) . "</strong></td>";
              echo "</tr></tfoot></table></div></div></div>";
          }
          ?>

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

  <!-- Modal de Adicionar Rota -->
  <div class="modal fade" id="modalAdicionarRota" tabindex="-1" aria-labelledby="modalAdicionarRotaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
      <div class="modal-content border-0 shadow">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title fw-semibold" id="modalAdicionarRotaLabel">
            <i class="fa-solid fa-plus-circle me-2"></i>Adicionar Nova Rota
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <form id="formAdicionarRota">
          <div class="modal-body p-3 p-md-4">
            <input type="hidden" id="addMatricula" name="matricula" />
            <input type="hidden" id="addData" name="data" />
            <input type="hidden" id="addTabela" name="tabela" />

            <div class="row g-3 mb-3">
              <div class="col-12">
                <label for="addEndereco" class="form-label">Endereço Completo <span class="text-danger">*</span></label>
                <input type="text" class="form-control mobile-touch-input" id="addEndereco" name="endereco" placeholder="Rua, Número - Bairro, Cidade-UF" required />
                <div class="form-text">Exemplo: Rua das Flores, 123 - Centro, Belo Horizonte-MG</div>
              </div>

              <div class="col-12 col-md-6">
                <label for="addEta" class="form-label">Hora (ETA) <span class="text-danger">*</span></label>
                <input type="time" class="form-control mobile-touch-input" id="addEta" name="eta" required />
              </div>

              <div class="col-12 col-md-6">
                <label for="addOS" class="form-label">Número da OS <span class="text-danger">*</span></label>
                <input type="text" class="form-control mobile-touch-input" id="addOS" name="os" placeholder="Digite o número da OS" required />
              </div>

              <div class="col-12 col-sm-4">
                <label for="addLatitude" class="form-label">Latitude</label>
                <input type="text" class="form-control mobile-touch-input" id="addLatitude" name="latitude" placeholder="-19.9167" />
              </div>

              <div class="col-12 col-sm-4">
                <label for="addLongitude" class="form-label">Longitude</label>
                <input type="text" class="form-control mobile-touch-input" id="addLongitude" name="longitude" placeholder="-43.9345" />
              </div>

              <div class="col-12 col-sm-4">
                <label for="addKm" class="form-label">KM</label>
                <input type="number" class="form-control mobile-touch-input" id="addKm" name="kmrota" placeholder="0" step="0.1" value="0" />
              </div>
            </div>

            <div class="alert alert-info mb-0 small">
              <i class="fa-solid fa-info-circle me-1"></i>
              <strong>Informação:</strong> A rota será marcada como origem MANUAL e foratoa = 1.
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary mobile-touch-btn px-3" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-success mobile-touch-btn px-4">
              <i class="fa-solid fa-save"></i>
              <span>Salvar Rota</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script src="../src/js/scripts.js"></script>

  <script>
    $(document).ready(function () {
      if ($.fn.select2 && $('.select2-ccusto').length) {
        $('.select2-ccusto').select2({
          placeholder: 'Digite para buscar o Centro de Custo',
          allowClear: true
        });
      }
    });

    (function () {
      $(document).on('click', '.btn-edit-rota', function () {
        const $row = $(this).closest('tr');
        const originalValues = {};

        $row.find('.campo-editavel').each(function () {
          const $td = $(this);
          const field = String($td.data('field') || '');
          const value = String($td.data('value') ?? '');
          originalValues[field] = value;

          let inputType = 'text';
          const $input = $('<input>', {
            type: inputType,
            class: 'form-control form-control-sm',
            value: value,
            'data-field': field
          });

          if (field === 'eta') {
            $input.attr('type', 'time');
          } else if (field === 'latitude' || field === 'longitude' || field === 'kmrota') {
            $input.attr('type', 'number').attr('step', 'any');
          } else if (field === 'endereco') {
            $input.css('min-width', '220px');
          }

          $td.html($input);
        });

        $row.data('original-values', originalValues);
        $row.find('.btn-edit-rota, .btn-delete-rota').addClass('d-none');
        $row.find('.btn-save-rota, .btn-cancel-edit').removeClass('d-none');
      });

      $(document).on('click', '.btn-cancel-edit', function () {
        const $row = $(this).closest('tr');
        const originalValues = $row.data('original-values') || {};

        $row.find('.campo-editavel').each(function () {
          const $td = $(this);
          const field = String($td.data('field') || '');
          const originalValue = Object.prototype.hasOwnProperty.call(originalValues, field)
            ? originalValues[field]
            : '';
          $td.text(originalValue);
        });

        $row.find('.btn-edit-rota, .btn-delete-rota').removeClass('d-none');
        $row.find('.btn-save-rota, .btn-cancel-edit').addClass('d-none');
      });

      $(document).on('click', '.btn-save-rota', function () {
        const $row = $(this).closest('tr');
        const dados = {
          id: $row.data('id'),
          tabela: $row.data('tabela')
        };

        $row.find('.campo-editavel input').each(function () {
          const $input = $(this);
          const field = String($input.data('field') || '');
          dados[field] = $input.val();
        });

        if (!dados.endereco || !dados.eta || !dados.os) {
          alert('Por favor, preencha todos os campos obrigatórios (Endereço, Hora e OS).');
          return;
        }

        $.post('salvar_rotaDEV.php', dados, function (resp) {
          if (resp && resp.success) {
            alert('Rota atualizada com sucesso.');
            location.reload();
          } else {
            alert('Erro: ' + (resp && resp.message ? resp.message : 'Erro desconhecido'));
          }
        }, 'json').fail(function (xhr) {
          alert('Falha na requisição: ' + xhr.statusText);
          console.error('Erro ao salvar rota:', xhr.responseText);
        });
      });

      $(document).on('click', '.btn-delete-rota', function () {
        if (!confirm('Confirma a exclusão desta rota?')) {
          return;
        }

        const id = $(this).data('id');
        const tabela = $(this).data('tabela');

        $.post('excluir_rota.php', { id: id, tabela: tabela }, function (resp) {
          if (resp && resp.success) {
            alert('Rota excluída com sucesso.');
            location.reload();
          } else {
            alert('Erro: ' + (resp && resp.message ? resp.message : 'Erro desconhecido'));
          }
        }, 'json').fail(function (xhr) {
          alert('Falha na exclusão: ' + xhr.statusText);
        });
      });

      $(document).on('click', '.btn-add-rota', function () {
        const mattec = $(this).data('mattec');
        const dia = $(this).data('dia');
        const tabela = $(this).data('tabela');

        const formEl = document.getElementById('formAdicionarRota');
        if (formEl) {
          formEl.reset();
        }

        $('#addMatricula').val(mattec);
        $('#addData').val(dia);
        $('#addTabela').val(tabela);

        const modalEl = document.getElementById('modalAdicionarRota');
        if (modalEl && typeof bootstrap !== 'undefined') {
          const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
          modal.show();
        }
      });

      $('#formAdicionarRota').on('submit', function (e) {
        e.preventDefault();
        const formData = $(this).serialize();

        $.post('adicionar_rota.php', formData, function (resp) {
          if (resp && resp.success) {
            alert('Rota adicionada com sucesso.');
            const modalEl = document.getElementById('modalAdicionarRota');
            if (modalEl && typeof bootstrap !== 'undefined') {
              const modalInst = bootstrap.Modal.getInstance(modalEl);
              if (modalInst) {
                modalInst.hide();
              }
            }
            location.reload();
          } else {
            alert('Erro: ' + (resp && resp.message ? resp.message : 'Erro desconhecido'));
          }
        }, 'json').fail(function (xhr) {
          console.error('Erro ao adicionar rota:', xhr.responseText);
          alert('Falha na requisição: ' + xhr.statusText);
        });
      });
    })();

    const btnExportar = document.getElementById('btnExportarExcel');
    if (btnExportar) {
      btnExportar.addEventListener('click', function () {
        const diaiEl = document.getElementById('diai');
        const periodoSelecionado = diaiEl ? diaiEl.value : '';

        if (!periodoSelecionado) {
          alert('Selecione uma semana antes de exportar para Excel.');
          return;
        }

        const partes = periodoSelecionado.split('-');
        const dataFormatada = partes.length === 3 ? (partes[2] + '/' + partes[1] + '/' + partes[0]) : periodoSelecionado;

        const confirmar = confirm(
          'Exportar relatório completo para Excel?\n\n' +
          'Período: Semana de ' + dataFormatada + '\n' +
          'Dados: Todos os técnicos ativos\n\n' +
          'Deseja continuar?'
        );

        if (!confirmar) {
          return;
        }

        const textoOriginal = btnExportar.innerHTML;
        btnExportar.disabled = true;
        btnExportar.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Gerando Excel...</span>';

        window.location.href = 'exportar_rotas_todos_excel.php?periodo=' + encodeURIComponent(periodoSelecionado);

        setTimeout(function () {
          btnExportar.disabled = false;
          btnExportar.innerHTML = textoOriginal;
        }, 3000);
      });
    }
  </script>
</body>

</html>