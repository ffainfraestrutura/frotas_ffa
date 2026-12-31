<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nomeUsuario = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null || (string)$perfil === '') {
  echo "<script>alert('Você deve logar para ter acesso'); window.location='index.php';</script>";
  exit;
}

if (!in_array((string)$perfil, ['3', '4', '5'], true)) {
  echo "<script>alert('Você não tem permissão para acessar esta página'); window.location='index.php';</script>";
  exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nomeUsuario;
$_SESSION['usuario'] = $usuariof;

include "../conecta.php";
include_once "../func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoDeslocamentoOs($valor)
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

function escapeSqlDeslocamentoOs($conn, $valor)
{
  $str = (string)$valor;
  if (function_exists('app_escape_string')) {
    return app_escape_string($conn, $str);
  }
  return addslashes($str);
}

function validarDataDeslocamentoOs($dataStr)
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

$mattecGet = isset($_GET['mattec']) ? trim((string)$_GET['mattec']) : '';
$diaiGet = isset($_GET['diai']) ? trim((string)$_GET['diai']) : '';
$mattecPost = isset($_POST['mattec']) ? trim((string)$_POST['mattec']) : '';
$diaiPost = isset($_POST['diai']) ? trim((string)$_POST['diai']) : '';

$filtrosFixos = ($mattecGet !== '' && $diaiGet !== '');
if ($filtrosFixos) {
  $mattec = $mattecGet;
  $dataSelecionada = validarDataDeslocamentoOs($diaiGet);
} else {
  $mattec = $mattecPost;
  $dataSelecionada = validarDataDeslocamentoOs($diaiPost);
}

$usegunda = '';
if ($dataSelecionada !== '') {
  $dataReferencia = new DateTime($dataSelecionada);
  if ($dataReferencia->format('N') === '1') {
    $usegunda = $dataReferencia->format('Y-m-d');
  } else {
    $dataReferencia->modify('last monday');
    $usegunda = $dataReferencia->format('Y-m-d');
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
$hojeTime = time();
$diaDaSemana = (int)date('w', $hojeTime);
$segundaAtual = ($diaDaSemana === 1) ? $hojeTime : strtotime('last Monday', $hojeTime);
for ($contador = 0; $contador < 4; $contador++) {
  $dataval = date('Y-m-d', $segundaAtual);
  $semanasOpcoes[] = [
    'value' => $dataval,
    'label' => date('d/m/Y', strtotime($dataval)),
  ];
  $segundaAtual = strtotime('-7 days', $segundaAtual);
}

$funcionariosOpcoes = [];
$sqlFuncionarios = "SELECT matricula, nome
                    FROM bdcorp.tbusuario
                    WHERE matricula IS NOT NULL
                      AND matricula != ''
                      AND nome IS NOT NULL
                      AND nome != ''
                      AND nome NOT REGEXP '[0-9]'
                      AND nome NOT REGEXP '^adm'
                      AND LOWER(nome) NOT LIKE '%administrador%'
                      AND LOWER(nome) NOT LIKE '%admin%'
                      AND matricula NOT IN ('000000', '111111', '222222', '333333', '444444', '555555', '666666', '777777', '888888', '999999')
                      AND matricula NOT REGEXP '^(.)\\1{5}$'
                    GROUP BY matricula, nome
                    ORDER BY nome";
$resFuncionarios = app_query($sqlFuncionarios) or die(app_db_error());
while ($rowF = app_fetch_array($resFuncionarios)) {
  if (!is_array($rowF)) {
    continue;
  }
  $matOpt = trim((string)($rowF['matricula'] ?? ($rowF[0] ?? '')));
  $nomeOpt = trim(normalizarTextoDeslocamentoOs($rowF['nome'] ?? ($rowF[1] ?? '')));
  if ($matOpt !== '') {
    $funcionariosOpcoes[] = [
      'matricula' => $matOpt,
      'nome'      => $nomeOpt !== '' ? $nomeOpt : $matOpt,
    ];
  }
}

$nomeFuncFiltro = '';
$ccustoFunc = '';
if ($mattec !== '') {
  $mattecEsc = escapeSqlDeslocamentoOs($conn ?? null, $mattec);
  $sqlFuncInfo = "SELECT u.nome AS nome_u, f.nome AS nome_f, f.ccusto
                    FROM bdcorp.tbusuario u
                    LEFT JOIN bdcorp.tbfuncionario f ON u.matricula = f.matricula
                    WHERE u.matricula = '$mattecEsc'
                    LIMIT 1";
  $resFuncInfo = app_query($sqlFuncInfo);
  if ($resFuncInfo) {
    $rowInfo = app_fetch_array($resFuncInfo);
    if (is_array($rowInfo)) {
      $nomeF = trim(normalizarTextoDeslocamentoOs($rowInfo['nome_f'] ?? ''));
      $nomeU = trim(normalizarTextoDeslocamentoOs($rowInfo['nome_u'] ?? ''));
      $nomeFuncFiltro = $nomeF !== '' ? $nomeF : $nomeU;
      $ccustoFunc = strtoupper(trim(normalizarTextoDeslocamentoOs($rowInfo['ccusto'] ?? '')));
    }
  }
}

$tabelaRota = 'bdfrota.tbosrota';
$colunaIdRota = 'idtbosrota';
if ($ccustoFunc !== '') {
  if (strpos($ccustoFunc, 'CLARO') !== false) {
    $tabelaRota = 'bdfrota.tbosrotalatlong';
    $colunaIdRota = 'idtbosrotalatlong';
  } elseif (strpos($ccustoFunc, 'RESERVA') !== false || strpos($ccustoFunc, 'VIVO') !== false) {
    $tabelaRota = 'bdfrota.tbosrotavivo';
    $colunaIdRota = 'idtbosrotavivo';
  }
}

$diasSemanaDados = [];
$totaisDiarios = [];
$totalSemanal = 0.0;
$mediaDiaria = 0.0;

if ($mattec !== '' && $usegunda !== '') {
  $mattecEsc = escapeSqlDeslocamentoOs($conn ?? null, $mattec);
  $dataInicial = new DateTime($usegunda);
  $dataFinal = new DateTime($usegunda);
  $dataFinal->modify('next sunday');

  while ($dataInicial <= $dataFinal) {
    $dataDia = $dataInicial->format('Y-m-d');
    $dataDiaEsc = escapeSqlDeslocamentoOs($conn ?? null, $dataDia);
    $diaSemanaNumero = (int)$dataInicial->format('N');
    $nomeDiaSemana = $nomesDiasDaSemana[$diaSemanaNumero] ?? '';

    $rotasDia = [];
    $sqlRotas = "SELECT DISTINCT
                    endereco,
                    bairro,
                    cidade,
                    data,
                    eta,
                    numero_de_ordem,
                    ROUND(kmrota, 1) AS kmrota_arred,
                    motivo,
                    foratoa,
                    latitude,
                    longitude,
                    $colunaIdRota AS id_registro
                 FROM $tabelaRota
                 WHERE matricula = '$mattecEsc'
                   AND data = '$dataDiaEsc'
                 ORDER BY data, eta";
    $resRotas = app_query($sqlRotas) or die(app_db_error());
    while ($rowR = app_fetch_array($resRotas)) {
      if (!is_array($rowR)) {
        continue;
      }

      $dataRaw = trim((string)($rowR['data'] ?? ($rowR[3] ?? $dataDia)));
      $partesData = explode(' ', $dataRaw);
      $datat = $partesData[0] !== '' ? $partesData[0] : $dataDia;

      $endereco = trim(normalizarTextoDeslocamentoOs($rowR['endereco'] ?? ($rowR[0] ?? '')));
      $bairro = trim(normalizarTextoDeslocamentoOs($rowR['bairro'] ?? ($rowR[1] ?? '')));
      $cidade = trim(normalizarTextoDeslocamentoOs($rowR['cidade'] ?? ($rowR[2] ?? '')));
      $endcomp = trim(preg_replace('/\s+/', ' ', "$endereco $bairro $cidade"));

      $eta = trim((string)($rowR['eta'] ?? ($rowR[4] ?? '')));
      $osVal = trim(normalizarTextoDeslocamentoOs($rowR['numero_de_ordem'] ?? ($rowR[5] ?? '')));
      if ($osVal === '') {
        $osVal = trim(normalizarTextoDeslocamentoOs($rowR['motivo'] ?? ($rowR[7] ?? '')));
      }

      $kmRaw = $rowR['kmrota_arred'] ?? ($rowR[6] ?? 0);
      $kmrota = is_numeric($kmRaw) ? (float)$kmRaw : 0.0;

      $foratoa = (string)($rowR['foratoa'] ?? ($rowR[8] ?? '0'));
      if ($foratoa === '1') {
        $origem = 'MANUAL';
      } elseif (strtoupper($osVal) === 'CASA') {
        $origem = 'ANIEL';
      } else {
        $origem = 'TOA';
      }

      $latitude = trim((string)($rowR['latitude'] ?? ($rowR[9] ?? '')));
      $longitude = trim((string)($rowR['longitude'] ?? ($rowR[10] ?? '')));
      $idtbos = trim((string)($rowR['id_registro'] ?? ($rowR[11] ?? '')));

      $rotasDia[] = [
        'id'        => $idtbos,
        'datat'     => $datat,
        'endcomp'   => $endcomp,
        'eta'       => $eta,
        'os'        => $osVal,
        'latitude'  => $latitude,
        'longitude' => $longitude,
        'origem'    => $origem,
        'kmrota'    => $kmrota,
      ];
    }

    $kmsrodados = 0.0;
    $sqlKmDia = "SELECT ROUND(kmsrodados, 1) AS km_dia
                     FROM bdfrota.tbkmrodadosdia
                     WHERE matricula = '$mattecEsc'
                       AND dia = '$dataDiaEsc'
                     LIMIT 1";
    $resKmDia = app_query($sqlKmDia) or die(app_db_error());
    $rowKmDia = app_fetch_array($resKmDia);
    if (is_array($rowKmDia)) {
      $valKmDia = $rowKmDia['km_dia'] ?? ($rowKmDia[0] ?? 0);
      $kmsrodados = is_numeric($valKmDia) ? (float)$valKmDia : 0.0;
    }

    $temAlmoco = ($kmsrodados > 0);

    $ajusteManual = null;
    $sqlKmEdit = "SELECT kmsedit, posneg, matop, motivo
                      FROM bdfrota.tbkmdiarioedit
                      WHERE matricula = '$mattecEsc'
                        AND dataedit = '$dataDiaEsc'
                      LIMIT 1";
    $resKmEdit = app_query($sqlKmEdit) or die(app_db_error());
    if (app_num_rows($resKmEdit) >= 1) {
      $rowEdit = app_fetch_array($resKmEdit);
      if (is_array($rowEdit)) {
        $kmsedit = is_numeric($rowEdit['kmsedit'] ?? ($rowEdit[0] ?? 0)) ? (float)($rowEdit['kmsedit'] ?? $rowEdit[0]) : 0.0;
        $posneg = (string)($rowEdit['posneg'] ?? ($rowEdit[1] ?? '0'));
        if ($posneg === '1') {
          $sinal = '-';
          $kmsrodados -= $kmsedit;
        } else {
          $sinal = '+';
          $kmsrodados += $kmsedit;
        }
        $ajusteManual = [
          'matop'   => trim((string)($rowEdit['matop'] ?? ($rowEdit[2] ?? ''))),
          'motivo'  => trim(normalizarTextoDeslocamentoOs($rowEdit['motivo'] ?? ($rowEdit[3] ?? ''))),
          'sinal'   => $sinal,
          'kmsedit' => $kmsedit,
        ];
      }
    }

    $totaisDiarios[] = [
      'dia_semana'    => $nomeDiaSemana,
      'dia_formatado' => $dataInicial->format('d/m'),
      'total'         => $kmsrodados,
    ];

    $diasSemanaDados[] = [
      'dataDia'       => $dataDia,
      'dataDiaBr'     => $dataInicial->format('d/m/Y'),
      'nomeDiaSemana' => $nomeDiaSemana,
      'tabela'        => $tabelaRota,
      'rotas'         => $rotasDia,
      'temAlmoco'     => $temAlmoco,
      'ajusteManual'  => $ajusteManual,
      'totalDia'      => $kmsrodados,
    ];

    $dataInicial->add(new DateInterval('P1D'));
  }

  foreach ($totaisDiarios as $td) {
    $totalSemanal += $td['total'];
  }
  $mediaDiaria = count($totaisDiarios) > 0 ? ($totalSemanal / 6.0) : 0.0;
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Relatório Deslocamento OS | Portal FFA</title>
  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
  <link href="src/css/styles.css" rel="stylesheet" />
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

    .select2-container {
      width: 100% !important;
    }

    .select2-container .select2-selection--single {
      height: 44px !important;
      display: flex;
      align-items: center;
      border: 1px solid #ced4da;
      border-radius: 0.375rem;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 44px !important;
      padding-left: 12px;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 42px !important;
    }

    .table-rotas {
      font-size: 0.84rem;
    }

    .table-rotas th,
    .table-rotas td {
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
  <?php
  include "../menu.php";
  include "../popupgercol.php";
  ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-route me-2"></i>Relatório Deslocamento OS
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Detalhamento semanal de rotas, KM rodados, ajustes e histórico por técnico
              </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <button type="button" class="btn btn-success mobile-touch-btn px-3" id="btnExportarExcel" title="Exportar para Excel">
                <i class="fa-solid fa-file-excel"></i>
                <span>Exportar Excel</span>
              </button>
              <button type="button" class="btn btn-primary mobile-touch-btn px-3" data-bs-toggle="modal" data-bs-target="#modalHistorico">
                <i class="fa-solid fa-history"></i>
                <span>Histórico de Modificações</span>
              </button>
            </div>
          </div>

          <!-- Card Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Filtros de Consulta
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="./rotaspmat.php" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                  <label for="diai" class="form-label">Semana</label>
                  <select class="form-select mobile-touch-input" name="diai" id="diai" <?= $filtrosFixos ? 'disabled' : '' ?>>
                    <option value="">Selecione a semana</option>
                    <?php foreach ($semanasOpcoes as $sem): ?>
                      <?php $selSem = ($dataSelecionada !== '' && $dataSelecionada === $sem['value']) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($sem['value'], ENT_QUOTES, 'UTF-8') ?>" <?= $selSem ?>>
                        <?= htmlspecialchars($sem['label'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-5">
                  <label for="mattec" class="form-label">Funcionário</label>
                  <select class="select2 form-select mobile-touch-input" name="mattec" id="mattec" <?= $filtrosFixos ? 'disabled' : '' ?>>
                    <option value="">Selecione um funcionário</option>
                    <?php foreach ($funcionariosOpcoes as $func): ?>
                      <?php $selFunc = ($mattec !== '' && $mattec === $func['matricula']) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($func['matricula'], ENT_QUOTES, 'UTF-8') ?>" <?= $selFunc ?>>
                        <?= htmlspecialchars($func['nome'] . ' (' . $func['matricula'] . ')', ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-3 d-flex">
                  <?php if ($filtrosFixos): ?>
                    <button type="button" class="btn btn-secondary mobile-touch-btn flex-fill" disabled>
                      <i class="fas fa-lock"></i>
                      <span>Filtros Fixos</span>
                    </button>
                  <?php else: ?>
                    <button type="submit" class="btn btn-success mobile-touch-btn flex-fill">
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
                  Funcionário: <strong><?= htmlspecialchars(($nomeFuncFiltro !== '' ? $nomeFuncFiltro : $mattec) . " ($mattec)", ENT_QUOTES, 'UTF-8') ?></strong> |
                  Semana: <strong><?= htmlspecialchars(date('d/m/Y', strtotime($dataSelecionada)), ENT_QUOTES, 'UTF-8') ?></strong>
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Cards Diários -->
          <?php if ($mattec !== '' && $usegunda !== ''): ?>
            <?php foreach ($diasSemanaDados as $diaBloco): ?>
              <div class="card card-custom mb-3 mb-md-4">
                <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2">
                  <span class="fw-semibold text-dark">
                    <i class="fas fa-calendar-day me-2 text-primary"></i>
                    <?= htmlspecialchars($diaBloco['dataDiaBr'] . ' - ' . $diaBloco['nomeDiaSemana'], ENT_QUOTES, 'UTF-8') ?>
                  </span>
                  <button
                    type="button"
                    class="btn btn-success btn-sm mobile-touch-btn px-3 btn-add-rota"
                    data-tabela="<?= htmlspecialchars($diaBloco['tabela'], ENT_QUOTES, 'UTF-8') ?>"
                    data-mattec="<?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?>"
                    data-dia="<?= htmlspecialchars($diaBloco['dataDia'], ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fas fa-plus"></i>
                    <span>Adicionar Rota</span>
                  </button>
                </div>

                <div class="card-body p-3 p-md-4">
                  <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm table-rotas align-middle mb-0 tabela-exportavel" data-dia="<?= htmlspecialchars($diaBloco['dataDia'], ENT_QUOTES, 'UTF-8') ?>">
                      <thead class="table-light">
                        <tr>
                          <th class="text-nowrap">Matrícula</th>
                          <th class="text-nowrap">Nome</th>
                          <th class="text-nowrap">Endereço</th>
                          <th class="text-nowrap">Dia</th>
                          <th class="text-nowrap">Hora</th>
                          <th class="text-nowrap">OS</th>
                          <th class="text-nowrap">Latitude</th>
                          <th class="text-nowrap">Longitude</th>
                          <th class="text-nowrap">Origem</th>
                          <th class="text-nowrap text-end">KM</th>
                          <th class="text-nowrap text-center">Ações</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($diaBloco['rotas'] as $rota): ?>
                          <tr
                            class="rota-row"
                            data-id="<?= htmlspecialchars($rota['id'], ENT_QUOTES, 'UTF-8') ?>"
                            data-tabela="<?= htmlspecialchars($diaBloco['tabela'], ENT_QUOTES, 'UTF-8') ?>">
                            <td class="text-nowrap"><?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($nomeFuncFiltro, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="campo-editavel" data-field="endereco" data-value="<?= htmlspecialchars($rota['endcomp'], ENT_QUOTES, 'UTF-8') ?>">
                              <?= htmlspecialchars($rota['endcomp'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['datat'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap campo-editavel" data-field="eta" data-value="<?= htmlspecialchars($rota['eta'], ENT_QUOTES, 'UTF-8') ?>">
                              <?= htmlspecialchars($rota['eta'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-nowrap campo-editavel" data-field="os" data-value="<?= htmlspecialchars($rota['os'], ENT_QUOTES, 'UTF-8') ?>">
                              <?= htmlspecialchars($rota['os'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-nowrap campo-editavel" data-field="latitude" data-value="<?= htmlspecialchars($rota['latitude'], ENT_QUOTES, 'UTF-8') ?>">
                              <?= htmlspecialchars($rota['latitude'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-nowrap campo-editavel" data-field="longitude" data-value="<?= htmlspecialchars($rota['longitude'], ENT_QUOTES, 'UTF-8') ?>">
                              <?= htmlspecialchars($rota['longitude'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['origem'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap text-end campo-editavel" data-field="kmrota" data-value="<?= htmlspecialchars((string)$rota['kmrota'], ENT_QUOTES, 'UTF-8') ?>">
                              <?= htmlspecialchars(number_format($rota['kmrota'], 1, '.', ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-nowrap text-center">
                              <button type="button" class="btn btn-sm btn-warning btn-edit-rota" data-id="<?= htmlspecialchars($rota['id'], ENT_QUOTES, 'UTF-8') ?>" title="Editar">
                                <i class="fas fa-edit"></i>
                              </button>
                              <button type="button" class="btn btn-sm btn-success btn-save-rota d-none" data-id="<?= htmlspecialchars($rota['id'], ENT_QUOTES, 'UTF-8') ?>" title="Salvar">
                                <i class="fas fa-save"></i>
                              </button>
                              <button type="button" class="btn btn-sm btn-secondary btn-cancel-edit d-none" data-id="<?= htmlspecialchars($rota['id'], ENT_QUOTES, 'UTF-8') ?>" title="Cancelar">
                                <i class="fas fa-times"></i>
                              </button>
                              <button
                                type="button"
                                class="btn btn-sm btn-danger btn-delete-rota"
                                data-id="<?= htmlspecialchars($rota['id'], ENT_QUOTES, 'UTF-8') ?>"
                                data-tabela="<?= htmlspecialchars($diaBloco['tabela'], ENT_QUOTES, 'UTF-8') ?>"
                                title="Excluir">
                                <i class="fas fa-trash"></i>
                              </button>
                            </td>
                          </tr>
                        <?php endforeach; ?>

                        <?php if ($diaBloco['temAlmoco']): ?>
                          <tr class="table-light">
                            <td class="text-nowrap"><?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($nomeFuncFiltro, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>-</td>
                            <td class="text-nowrap"><?= htmlspecialchars($diaBloco['dataDia'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>-</td>
                            <td>ALMOÇO</td>
                            <td>-</td>
                            <td>-</td>
                            <td>ALMOÇO</td>
                            <td class="text-end">5.0</td>
                            <td class="text-center">-</td>
                          </tr>
                        <?php endif; ?>

                        <?php if ($diaBloco['ajusteManual'] !== null): ?>
                          <tr class="table-warning">
                            <td><strong>Mat. Operador</strong></td>
                            <td colspan="8"><strong>Motivo Ajuste</strong></td>
                            <td class="text-end"><strong>KMs</strong></td>
                            <td class="text-center">-</td>
                          </tr>
                          <tr>
                            <td><?= htmlspecialchars($diaBloco['ajusteManual']['matop'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td colspan="8"><?= htmlspecialchars($diaBloco['ajusteManual']['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end">
                              <?= htmlspecialchars($diaBloco['ajusteManual']['sinal'] . ' ' . number_format($diaBloco['ajusteManual']['kmsedit'], 1, '.', ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-center">-</td>
                          </tr>
                        <?php endif; ?>

                        <tr class="table-secondary">
                          <td colspan="9" class="text-end"><strong>Total do Dia</strong></td>
                          <td class="text-end"><strong><?= htmlspecialchars(number_format($diaBloco['totalDia'], 1, '.', ''), ENT_QUOTES, 'UTF-8') ?></strong></td>
                          <td class="text-center">-</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>

            <!-- Resumo da Semana -->
            <div class="card card-custom mb-4">
              <div class="card-header bg-primary text-white py-3 px-3 px-md-4">
                <h5 class="mb-0 fw-semibold">
                  <i class="fas fa-chart-line me-2"></i>Resumo da Semana
                </h5>
              </div>
              <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                  <table class="table table-bordered table-striped align-middle mb-0" id="tabelaResumoSemana">
                    <thead class="table-dark">
                      <tr>
                        <th class="text-center">Dia</th>
                        <?php foreach ($totaisDiarios as $td): ?>
                          <th class="text-center text-nowrap">
                            <?= htmlspecialchars($td['dia_semana'], ENT_QUOTES, 'UTF-8') ?><br />
                            <small>(<?= htmlspecialchars($td['dia_formatado'], ENT_QUOTES, 'UTF-8') ?>)</small>
                          </th>
                        <?php endforeach; ?>
                        <th class="text-center bg-info text-white text-nowrap">Total Semanal</th>
                        <th class="text-center bg-success text-white text-nowrap">Média Diária*</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td class="text-center"><strong>KM Rodados</strong></td>
                        <?php foreach ($totaisDiarios as $td): ?>
                          <td class="text-center text-nowrap">
                            <strong><?= htmlspecialchars(number_format($td['total'], 1, ',', '.'), ENT_QUOTES, 'UTF-8') ?></strong>
                          </td>
                        <?php endforeach; ?>
                        <td class="text-center bg-info bg-opacity-25 text-nowrap">
                          <strong style="font-size: 1.05em;"><?= htmlspecialchars(number_format($totalSemanal, 1, ',', '.'), ENT_QUOTES, 'UTF-8') ?> km</strong>
                        </td>
                        <td class="text-center bg-success bg-opacity-25 text-nowrap">
                          <strong style="font-size: 1.05em;"><?= htmlspecialchars(number_format($mediaDiaria, 1, ',', '.'), ENT_QUOTES, 'UTF-8') ?> km</strong>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>

                <div class="alert alert-info mt-3 mb-0">
                  <i class="fas fa-info-circle me-2"></i>
                  <small><strong>* Média Diária:</strong> Calculada dividindo o total semanal por 6 (1 dia de descanso).</small>
                </div>
              </div>
            </div>
          <?php else: ?>
            <div class="card card-custom mb-4">
              <div class="card-body p-4 text-center text-muted">
                <i class="fas fa-route fa-2x mb-2 d-block text-primary"></i>
                Selecione a <strong>Semana</strong> e o <strong>Funcionário</strong> acima e clique em <strong>Filtrar</strong> para visualizar os deslocamentos.
              </div>
            </div>
          <?php endif; ?>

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

  <!-- Modal de Histórico de Modificações -->
  <div class="modal fade" id="modalHistorico" tabindex="-1" aria-labelledby="modalHistoricoLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalHistoricoLabel">
            <i class="fa-solid fa-history me-2"></i>Histórico de Modificações de Rotas
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3 mb-3">
            <div class="col-12 col-sm-6 col-md-3">
              <label for="filtroMatricula" class="form-label">Matrícula Autor:</label>
              <input type="text" class="form-control mobile-touch-input" id="filtroMatricula" placeholder="Digite a matrícula" />
            </div>
            <div class="col-12 col-sm-6 col-md-3">
              <label for="filtroTabela" class="form-label">Tabela:</label>
              <select class="form-select mobile-touch-input" id="filtroTabela">
                <option value="">Todas</option>
                <option value="bdfrota.tbosrota">tbosrota</option>
                <option value="bdfrota.tbosrotalatlong">tbosrotalatlong</option>
                <option value="bdfrota.tbosrotavivo">tbosrotavivo</option>
              </select>
            </div>
            <div class="col-12 col-sm-4 col-md-2">
              <label for="filtroAcao" class="form-label">Ação:</label>
              <select class="form-select mobile-touch-input" id="filtroAcao">
                <option value="">Todas</option>
                <option value="INSERT">Inserção</option>
                <option value="UPDATE">Atualização</option>
                <option value="DELETE">Exclusão</option>
              </select>
            </div>
            <div class="col-12 col-sm-4 col-md-2">
              <label for="filtroDataInicio" class="form-label">Data Início:</label>
              <input type="date" class="form-control mobile-touch-input" id="filtroDataInicio" />
            </div>
            <div class="col-12 col-sm-4 col-md-2">
              <label for="filtroDataFim" class="form-label">Data Fim:</label>
              <input type="date" class="form-control mobile-touch-input" id="filtroDataFim" />
            </div>
          </div>

          <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 mb-3">
            <button type="button" class="btn btn-primary mobile-touch-btn px-3" onclick="buscarHistorico()">
              <i class="fa-solid fa-search"></i>
              <span>Buscar</span>
            </button>
            <button type="button" class="btn btn-secondary mobile-touch-btn px-3" onclick="limparFiltros()">
              <i class="fa-solid fa-eraser"></i>
              <span>Limpar</span>
            </button>
          </div>

          <div id="loadingHistorico" class="text-center my-3" style="display: none;">
            <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Carregando...</span>
            </div>
          </div>

          <div class="table-responsive" id="resultadosHistorico" style="max-height: 460px;">
            <table class="table table-striped table-bordered table-hover table-sm align-middle mb-0" id="tabelaHistorico">
              <thead class="table-dark">
                <tr>
                  <th>ID</th>
                  <th>Data/Hora</th>
                  <th>Ação</th>
                  <th>Tabela</th>
                  <th>Registro ID</th>
                  <th>Autor</th>
                  <th>Nome Autor</th>
                  <th>Dados Anteriores</th>
                  <th>Dados Novos</th>
                  <th>Observações</th>
                </tr>
              </thead>
              <tbody id="corpoTabelaHistorico">
                <tr>
                  <td colspan="10" class="text-center text-muted py-3">
                    <i class="fa-solid fa-info-circle me-1"></i> Utilize os filtros acima para buscar o histórico
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary mobile-touch-btn px-4" data-bs-dismiss="modal">Fechar</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal de Adicionar Rota -->
  <div class="modal fade" id="modalAdicionarRota" tabindex="-1" aria-labelledby="modalAdicionarRotaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalAdicionarRotaLabel">
            <i class="fa-solid fa-plus-circle me-2"></i>Adicionar Nova Rota
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <form id="formAdicionarRota">
          <div class="modal-body">
            <input type="hidden" id="addMatricula" name="matricula" />
            <input type="hidden" id="addData" name="data" />
            <input type="hidden" id="addTabela" name="tabela" />

            <div class="mb-3">
              <label for="addEndereco" class="form-label">Endereço Completo: <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control mobile-touch-input"
                id="addEndereco"
                name="endereco"
                placeholder="Rua, Número - Bairro, Cidade-UF"
                required />
              <small class="text-muted">Exemplo: Rua das Flores, 123 - Centro, Belo Horizonte-MG</small>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="addEta" class="form-label">Hora (ETA): <span class="text-danger">*</span></label>
                <input type="time" class="form-control mobile-touch-input" id="addEta" name="eta" required />
              </div>
              <div class="col-12 col-md-6">
                <label for="addOS" class="form-label">Número da OS: <span class="text-danger">*</span></label>
                <input type="text" class="form-control mobile-touch-input" id="addOS" name="os" placeholder="Digite o número da OS" required />
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-4">
                <label for="addLatitude" class="form-label">Latitude:</label>
                <input type="text" class="form-control mobile-touch-input" id="addLatitude" name="latitude" placeholder="-19.9167" />
              </div>
              <div class="col-12 col-md-4">
                <label for="addLongitude" class="form-label">Longitude:</label>
                <input type="text" class="form-control mobile-touch-input" id="addLongitude" name="longitude" placeholder="-43.9345" />
              </div>
              <div class="col-12 col-md-4">
                <label for="addKm" class="form-label">KM:</label>
                <input type="number" class="form-control mobile-touch-input" id="addKm" name="kmrota" placeholder="0" step="0.1" value="0" />
              </div>
            </div>

            <div class="alert alert-info mb-0">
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

  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <script src="src/js/scripts.js"></script>

  <<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js">
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="src/js/scripts.js"></script>

    <script>
      $(document).ready(function() {
        if ($.fn.select2) {
          $('.select2').select2({
            templateResult: function(data, container) {
              if (data.element) {
                $(container).addClass($(data.element).attr('class'));
              }
              return data.text;
            },
            matcher: function(params, data) {
              if ($.trim(params.term) === '') {
                return data;
              }
              if (
                (data.id && data.id.toString().toLowerCase().includes(params.term.toLowerCase())) ||
                (data.text && data.text.toLowerCase().includes(params.term.toLowerCase()))
              ) {
                return data;
              }
              return null;
            }
          });
        }
      });

      (function() {
        // Editar - torna os campos editáveis
        $(document).on('click', '.btn-edit-rota', function() {
          const $row = $(this).closest('tr');
          const originalValues = {};

          $row.find('.campo-editavel').each(function() {
            const $td = $(this);
            const field = $td.data('field');
            const value = $td.data('value');
            originalValues[field] = value;

            const $input = $('<input>', {
              type: 'text',
              class: 'form-control form-control-sm',
              value: value,
              'data-field': field
            });

            if (field === 'eta') {
              $input.attr('type', 'time');
            } else if (field === 'latitude' || field === 'longitude' || field === 'kmrota') {
              $input.attr('type', 'number').attr('step', 'any');
            } else if (field === 'endereco') {
              $input.css('min-width', '250px');
            }

            $td.html($input);
          });

          $row.data('original-values', originalValues);
          $row.find('.btn-edit-rota').addClass('d-none');
          $row.find('.btn-save-rota').removeClass('d-none');
          $row.find('.btn-cancel-edit').removeClass('d-none');
          $row.find('.btn-delete-rota').addClass('d-none');
        });

        // Cancelar edição
        $(document).on('click', '.btn-cancel-edit', function() {
          const $row = $(this).closest('tr');
          const originalValues = $row.data('original-values') || {};

          $row.find('.campo-editavel').each(function() {
            const $td = $(this);
            const field = $td.data('field');
            const originalValue = originalValues[field] !== undefined ? originalValues[field] : '';
            $td.text(originalValue);
          });

          $row.find('.btn-edit-rota').removeClass('d-none');
          $row.find('.btn-save-rota').addClass('d-none');
          $row.find('.btn-cancel-edit').addClass('d-none');
          $row.find('.btn-delete-rota').removeClass('d-none');
        });

        // Salvar edição
        $(document).on('click', '.btn-save-rota', function() {
          const $row = $(this).closest('tr');
          const id = $row.data('id');
          const tabela = $row.data('tabela');
          const dados = {
            id: id,
            tabela: tabela
          };

          $row.find('.campo-editavel input').each(function() {
            const $input = $(this);
            const field = $input.data('field');
            dados[field] = $input.val();
          });

          if (!dados.endereco || !dados.eta || !dados.os) {
            alert('Por favor, preencha todos os campos obrigatórios (Endereço, Hora e OS)');
            return;
          }

          $.post('salvar_rota.php', dados, function(resp) {
            if (resp && resp.success) {
              alert('Rota atualizada com sucesso!');
              location.reload();
            } else {
              alert('Erro: ' + (resp && resp.message ? resp.message : 'erro desconhecido'));
            }
          }, 'json').fail(function(xhr) {
            alert('Falha na requisição: ' + xhr.statusText);
            console.error('Erro:', xhr.responseText);
          });
        });

        // Excluir rota
        $(document).on('click', '.btn-delete-rota', function() {
          if (!confirm('Confirma exclusão desta rota?')) return;
          const id = $(this).data('id');
          const tabela = $(this).data('tabela');

          $.post('excluir_rota.php', {
            id: id,
            tabela: tabela
          }, function(resp) {
            if (resp && resp.success) {
              alert('Rota excluída com sucesso!');
              location.reload();
            } else {
              alert('Erro: ' + (resp && resp.message ? resp.message : 'erro desconhecido'));
            }
          }, 'json').fail(function(xhr) {
            alert('Falha: ' + xhr.statusText);
          });
        });

        // Abrir modal de adicionar rota
        $(document).on('click', '.btn-add-rota', function() {
          const mattec = $(this).data('mattec');
          const dia = $(this).data('dia');
          const tabela = $(this).data('tabela');

          $('#formAdicionarRota')[0].reset();
          $('#addMatricula').val(mattec);
          $('#addData').val(dia);
          $('#addTabela').val(tabela);

          const modalEl = document.getElementById('modalAdicionarRota');
          if (modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
          }
        });

        // Submeter formulário de adicionar rota
        $('#formAdicionarRota').on('submit', function(e) {
          e.preventDefault();
          const formData = $(this).serialize();

          $.post('adicionar_rota.php', formData, function(resp) {
            if (resp && resp.success) {
              alert('Rota adicionada com sucesso!');
              const modalEl = document.getElementById('modalAdicionarRota');
              if (modalEl) {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
              }
              location.reload();
            } else {
              alert('Erro: ' + (resp && resp.message ? resp.message : 'erro desconhecido'));
            }
          }, 'json').fail(function(xhr) {
            console.error('Erro na requisição:', xhr.responseText);
            alert('Falha na requisição: ' + xhr.statusText);
          });
        });
      })();

      function escaparHtmlHistorico(valor) {
        if (valor === null || valor === undefined) return '';
        return String(valor)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;');
      }

      function buscarHistorico() {
        const matricula = document.getElementById('filtroMatricula').value;
        const tabela = document.getElementById('filtroTabela').value;
        const acao = document.getElementById('filtroAcao').value;
        const dataInicio = document.getElementById('filtroDataInicio').value;
        const dataFim = document.getElementById('filtroDataFim').value;

        document.getElementById('loadingHistorico').style.display = 'block';
        document.getElementById('corpoTabelaHistorico').innerHTML = '<tr><td colspan="10" class="text-center">Carregando...</td></tr>';

        $.ajax({
          url: 'buscar_historico_rotas.php',
          type: 'POST',
          dataType: 'json',
          data: {
            matricula: matricula,
            tabela: tabela,
            acao: acao,
            data_inicio: dataInicio,
            data_fim: dataFim
          },
          success: function(dados) {
            document.getElementById('loadingHistorico').style.display = 'none';

            if (dados && dados.erro) {
              console.error('Erro do servidor:', dados.erro);
              if (dados.trace) {
                console.error('Trace:', dados.trace);
              }
              document.getElementById('corpoTabelaHistorico').innerHTML =
                '<tr><td colspan="10" class="text-center text-danger"><i class="fa-solid fa-exclamation-triangle"></i> ' +
                escaparHtmlHistorico(dados.erro) + '<br><small>Verifique o console (F12) para mais detalhes</small></td></tr>';
              return;
            }

            if (!Array.isArray(dados) || dados.length === 0) {
              document.getElementById('corpoTabelaHistorico').innerHTML =
                '<tr><td colspan="10" class="text-center text-muted"><i class="fa-solid fa-inbox"></i> Nenhum registro encontrado</td></tr>';
              return;
            }

            let html = '';
            dados.forEach(function(item) {
              let acaoBadge = '';
              if (item.acao === 'INSERT') {
                acaoBadge = '<span class="badge bg-success">Inserção</span>';
              } else if (item.acao === 'UPDATE') {
                acaoBadge = '<span class="badge bg-warning text-dark">Atualização</span>';
              } else if (item.acao === 'DELETE') {
                acaoBadge = '<span class="badge bg-danger">Exclusão</span>';
              } else {
                acaoBadge = '<span class="badge bg-secondary">' + escaparHtmlHistorico(item.acao || '') + '</span>';
              }

              const tabelaNome = item.tabela ? item.tabela.split('.').pop() : 'N/A';

              html += '<tr>';
              html += '<td>' + escaparHtmlHistorico(item.id || '') + '</td>';
              html += '<td style="white-space: nowrap;">' + escaparHtmlHistorico(item.data_hora_formatada || '') + '</td>';
              html += '<td>' + acaoBadge + '</td>';
              html += '<td><small>' + escaparHtmlHistorico(tabelaNome || 'N/A') + '</small></td>';
              html += '<td>' + escaparHtmlHistorico(item.registro_id || 'N/A') + '</td>';
              html += '<td>' + escaparHtmlHistorico(item.matricula_autor || 'N/A') + '</td>';
              html += '<td>' + escaparHtmlHistorico(item.nome_autor || 'N/A') + '</td>';
              html += '<td><small style="max-width: 200px; display: block; overflow: hidden; text-overflow: ellipsis;">' + escaparHtmlHistorico(item.dados_anteriores || '-') + '</small></td>';
              html += '<td><small style="max-width: 200px; display: block; overflow: hidden; text-overflow: ellipsis;">' + escaparHtmlHistorico(item.dados_novos || '-') + '</small></td>';
              html += '<td><small>' + escaparHtmlHistorico(item.observacoes || '-') + '</small></td>';
              html += '</tr>';
            });

            document.getElementById('corpoTabelaHistorico').innerHTML = html;
          },
          error: function(xhr, status, error) {
            document.getElementById('loadingHistorico').style.display = 'none';
            console.error('===== ERRO NA REQUISIÇÃO AJAX =====');
            console.error('Status HTTP:', xhr.status);
            console.error('Status Text:', status);
            console.error('Error:', error);
            console.error('Response Text:', xhr.responseText);
            console.error('===================================');

            let mensagemErro = 'Erro ao buscar dados.';
            if (xhr.responseText) {
              try {
                const respJson = JSON.parse(xhr.responseText);
                if (respJson.erro) {
                  mensagemErro = escaparHtmlHistorico(respJson.erro);
                }
              } catch (e) {
                mensagemErro += '<br><small>' + escaparHtmlHistorico(xhr.responseText.substring(0, 500)) + '</small>';
              }
            }

            document.getElementById('corpoTabelaHistorico').innerHTML =
              '<tr><td colspan="10" class="text-center text-danger">' +
              '<i class="fa-solid fa-exclamation-triangle"></i> ' + mensagemErro +
              '<br><br><strong>Detalhes técnicos:</strong>' +
              '<br>Status: ' + xhr.status + ' ' + escaparHtmlHistorico(status) +
              '<br>Erro: ' + escaparHtmlHistorico(error) +
              '<br><br><em>Abra o Console (F12) para ver detalhes completos</em>' +
              '</td></tr>';
          }
        });
      }

      function limparFiltros() {
        document.getElementById('filtroMatricula').value = '';
        document.getElementById('filtroTabela').value = '';
        document.getElementById('filtroAcao').value = '';
        document.getElementById('filtroDataInicio').value = '';
        document.getElementById('filtroDataFim').value = '';
        document.getElementById('corpoTabelaHistorico').innerHTML =
          '<tr><td colspan="10" class="text-center text-muted"><i class="fa-solid fa-info-circle"></i> Utilize os filtros acima para buscar o histórico</td></tr>';
      }

      const modalHistoricoEl = document.getElementById('modalHistorico');
      if (modalHistoricoEl) {
        modalHistoricoEl.addEventListener('shown.bs.modal', function() {
          const hoje = new Date();
          const umMesAtras = new Date(hoje.getTime() - (30 * 24 * 60 * 60 * 1000));

          document.getElementById('filtroDataInicio').value = umMesAtras.toISOString().split('T')[0];
          document.getElementById('filtroDataFim').value = hoje.toISOString().split('T')[0];

          buscarHistorico();
        });
      }

      const btnExportarExcel = document.getElementById('btnExportarExcel');
      if (btnExportarExcel) {
        btnExportarExcel.addEventListener('click', function() {
          const periodoEl = document.getElementById('diai');
          const periodoSelecionado = periodoEl ? periodoEl.value : '';

          if (!periodoSelecionado) {
            alert('Por favor, selecione uma semana antes de exportar.\n\nUse o filtro "Semana" para escolher o período desejado.');
            return;
          }

          const dataObj = new Date(periodoSelecionado + 'T00:00:00');
          const dataFormatada = dataObj.toLocaleDateString('pt-BR');

          const confirmar = confirm(
            'Exportar relatório completo para Excel?\n\n' +
            'Período: Semana de ' + dataFormatada + '\n' +
            'Dados: TODOS os técnicos ativos\n\n' +
            'Deseja continuar?'
          );

          if (confirmar) {
            const textoOriginal = btnExportarExcel.innerHTML;
            btnExportarExcel.disabled = true;
            btnExportarExcel.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Gerando Excel...';

            window.location.href = 'exportar_rotas_todos_excel.php?periodo=' + encodeURIComponent(periodoSelecionado);

            setTimeout(function() {
              btnExportarExcel.disabled = false;
              btnExportarExcel.innerHTML = textoOriginal;
            }, 3000);
          }
        });
      }
    </script>
</body>

</html>