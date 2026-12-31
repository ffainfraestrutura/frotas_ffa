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

$matriculasPermitidas = ['601000', 'adm'];
$perfisPermitidos = ['3', '4'];

if (!in_array((string)$perfil, $perfisPermitidos, true) && !in_array($matricula, $matriculasPermitidas, true)) {
  echo "<script>alert('Você não tem permissão para acessar esta página - Acesso restrito ao perfil administrativo'); window.location='../index.php';</script>";
  exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

include "../conecta.php";
include_once "../func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoRotasMat($valor)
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

function escapeSqlRotasMat($conn, $valor)
{
  $str = (string)$valor;
  if (function_exists('app_escape_string')) {
    return app_escape_string($conn, $str);
  }
  return addslashes($str);
}

$mattecGet = isset($_GET['mattec']) ? trim((string)$_GET['mattec']) : '';
$diaiGet = isset($_GET['diai']) ? trim((string)$_GET['diai']) : '';

$diaiPost = isset($_POST['diai']) ? trim((string)$_POST['diai']) : '';
$mattecPost = isset($_POST['mattec']) ? trim((string)$_POST['mattec']) : '';

$filtrosFixos = ($mattecGet !== '' && $diaiGet !== '');

if ($filtrosFixos) {
  $mattec = $mattecGet;
  $dataSelecionada = $diaiGet;
} else {
  $mattec = $mattecPost;
  $dataSelecionada = $diaiPost;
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

$funcionariosOpcoes = [];
$sqlFuncOpcoes = "SELECT matricula, nome
                  FROM bdcorp.tbusuario
                  WHERE matricula IS NOT NULL
                    AND matricula != ''
                    AND nome IS NOT NULL
                    AND nome != ''
                    AND nome NOT REGEXP '[0-9]'
                    AND nome NOT REGEXP '^adm'
                    AND LOWER(nome) NOT LIKE '%administrador%'
                    AND LOWER(nome) NOT LIKE '%admin%'
                    AND matricula NOT IN (
                        '000000', '111111', '222222', '333333', '444444',
                        '555555', '666666', '777777', '888888', '999999'
                    )
                    AND matricula NOT REGEXP '^(.)\\1{5}$'
                  GROUP BY matricula, nome
                  ORDER BY nome ASC;";
$resFuncOpcoes = app_query($sqlFuncOpcoes) or die(app_db_error());
while ($rowFunc = app_fetch_array($resFuncOpcoes)) {
  if (!is_array($rowFunc)) {
    continue;
  }
  $matItem = trim((string)($rowFunc['matricula'] ?? ($rowFunc[0] ?? '')));
  $nomeItem = trim(normalizarTextoRotasMat($rowFunc['nome'] ?? ($rowFunc[1] ?? '')));
  if ($matItem !== '') {
    $funcionariosOpcoes[] = [
      'matricula' => $matItem,
      'nome' => $nomeItem,
    ];
  }
}

$nomeFuncFiltro = '';
if ($mattec !== '' && $dataSelecionada !== '') {
  $mattecEsc = escapeSqlRotasMat($conn ?? null, $mattec);
  $sqlNomeFiltro = "SELECT nome FROM bdcorp.tbusuario WHERE matricula = '$mattecEsc' LIMIT 1";
  $resNomeFiltro = app_query($sqlNomeFiltro);
  if ($resNomeFiltro) {
    $rowNomeFiltro = app_fetch_array($resNomeFiltro);
    if (is_array($rowNomeFiltro)) {
      $nomeFuncFiltro = trim(normalizarTextoRotasMat($rowNomeFiltro['nome'] ?? ($rowNomeFiltro[0] ?? '')));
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
  <meta name="description" content="FFA Infraestrutura - Relatório Deslocamento OS" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Relatório Deslocamento OS | Portal FFA</title>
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
    .row>[class*="col-"] {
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
                <i class="fas fa-route me-2"></i>Relatório Deslocamento OS
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Detalhamento semanal de rotas, quilometragem, edições e histórico de alterações por funcionário
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <button type="button" class="btn btn-success mobile-touch-btn px-3" id="btnExportarExcel" title="Exportar para Excel">
                <i class="fa-solid fa-file-excel"></i>
                <span>Exportar Excel</span>
              </button>
              <button type="button" class="btn btn-outline-light mobile-touch-btn px-3" data-bs-toggle="modal" data-bs-target="#modalHistorico">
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
              <form action="rotaspmat.php" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                  <label for="diai" class="form-label">Semana</label>
                  <select class="form-select mobile-touch-input" name="diai" id="diai" <?= $filtrosFixos ? 'disabled' : '' ?>>
                    <option value="">Selecione a semana</option>
                    <?php foreach ($semanasOpcoes as $sem): ?>
                      <?php $isSel = ($dataSelecionada !== '' && $dataSelecionada === $sem['valor']) ? ' selected' : ''; ?>
                      <option value="<?= htmlspecialchars($sem['valor'], ENT_QUOTES, 'UTF-8') ?>" <?= $isSel ?>>
                        <?= htmlspecialchars($sem['rotulo'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-5">
                  <label for="mattec" class="form-label">Funcionário</label>
                  <select class="select2 form-select mobile-touch-input" name="mattec" id="mattec" <?= $filtrosFixos ? 'disabled' : '' ?>>
                    <option value="">Selecione um funcionário</option>
                    <?php foreach ($funcionariosOpcoes as $funcOpt): ?>
                      <?php $isFuncSel = ($mattec !== '' && $mattec === $funcOpt['matricula']) ? ' selected' : ''; ?>
                      <option value="<?= htmlspecialchars($funcOpt['matricula'], ENT_QUOTES, 'UTF-8') ?>" <?= $isFuncSel ?>>
                        <?= htmlspecialchars($funcOpt['nome'] . ' (' . $funcOpt['matricula'] . ')', ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-3 d-grid">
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
                  Funcionário: <strong><?= htmlspecialchars($nomeFuncFiltro !== '' ? $nomeFuncFiltro : $mattec, ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?>)</strong> |
                  Semana: <strong><?= htmlspecialchars(date('d/m/Y', strtotime($dataSelecionada)), ENT_QUOTES, 'UTF-8') ?></strong>
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <?php
          if ($mattec !== '' && $usegunda !== '') {
            $mattecEsc = escapeSqlRotasMat($conn ?? null, $mattec);
            $dataInicial = new DateTime($usegunda);
            $dataFinal = clone $dataInicial;
            $dataFinal->modify('+6 days');

            $totaisDiarios = [];
            $cursorDia = clone $dataInicial;

            while ($cursorDia <= $dataFinal) {
              $dataDia = $cursorDia->format('Y-m-d');
              $dataDiaEsc = escapeSqlRotasMat($conn ?? null, $dataDia);
              $timestamp = strtotime($dataDia);
              $diaSemanaNumero = (int)date('N', $timestamp ?: time());
              $nomeDiaSemana = $nomesDiasDaSemana[$diaSemanaNumero] ?? '';

              $sqlFunc = "SELECT nome, ccusto
                              FROM bdcorp.tbfuncionario
                              WHERE matricula = '$mattecEsc'
                              LIMIT 1";
              $resFunc = app_query($sqlFunc) or die(app_db_error());
              $rowFunc = app_fetch_array($resFunc);

              $nomeFuncDia = is_array($rowFunc)
                ? trim(normalizarTextoRotasMat($rowFunc['nome'] ?? ($rowFunc[0] ?? $nomeFuncFiltro)))
                : $nomeFuncFiltro;
              $ccustoFuncDia = is_array($rowFunc)
                ? strtoupper(trim(normalizarTextoRotasMat($rowFunc['ccusto'] ?? ($rowFunc[1] ?? ''))))
                : '';

              if (strpos($ccustoFuncDia, 'CLARO') !== false) {
                $tabela = 'bdfrota.tbosrotalatlong';
                $idCol = 'idtbosrotalatlong';
              } else {
                $tabela = 'bdfrota.tbosrota';
                $idCol = 'idtbosrota';
              }

              $sqlKmDia = "SELECT ROUND(kmsrodados, 1)
                               FROM bdfrota.tbkmrodadosdia
                               WHERE matricula = '$mattecEsc'
                                 AND dia = '$dataDiaEsc'
                               LIMIT 1";
              $resKmDia = app_query($sqlKmDia) or die(app_db_error());
              $rowKmDia = app_fetch_array($resKmDia);
              $kmsrodados = (is_array($rowKmDia) && isset($rowKmDia[0]) && $rowKmDia[0] !== null)
                ? (float)$rowKmDia[0]
                : 0.0;

              $sqlEditKm = "SELECT kmsedit, posneg, matop, motivo
                                FROM bdfrota.tbkmdiarioedit
                                WHERE matricula = '$mattecEsc'
                                  AND dataedit = '$dataDiaEsc'
                                LIMIT 1";
              $resEditKm = app_query($sqlEditKm) or die(app_db_error());
              $dadosEdit = null;
              if ($resEditKm && app_num_rows($resEditKm) >= 1) {
                $rowEdit = app_fetch_array($resEditKm);
                if (is_array($rowEdit)) {
                  $kmseditVal = (float)($rowEdit['kmsedit'] ?? ($rowEdit[0] ?? 0));
                  $posnegVal = (int)($rowEdit['posneg'] ?? ($rowEdit[1] ?? 0));
                  $matopVal = trim(normalizarTextoRotasMat($rowEdit['matop'] ?? ($rowEdit[2] ?? '')));
                  $motivoVal = trim(normalizarTextoRotasMat($rowEdit['motivo'] ?? ($rowEdit[3] ?? '')));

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

              echo "<div class='card card-custom mb-4'>";
              echo "<div class='card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2'>";
              echo "<span class='fw-semibold text-dark'><i class='fas fa-calendar-day me-2 text-primary'></i>" . htmlspecialchars($dataDia . ' - ' . $nomeDiaSemana, ENT_QUOTES, 'UTF-8') . "</span>";
              echo "<button type='button' class='btn btn-sm btn-success mobile-touch-btn px-3 btn-add-rota' data-tabela='" . htmlspecialchars($tabela, ENT_QUOTES, 'UTF-8') . "' data-mattec='" . htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') . "' data-dia='" . htmlspecialchars($dataDia, ENT_QUOTES, 'UTF-8') . "'><i class='fas fa-plus'></i><span>Adicionar Rota</span></button>";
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

              $sqlRotas = "SELECT endereco, bairro, cidade, data, eta, numero_de_ordem,
                                ROUND(kmrota, 1) AS kmrota, motivo, foratoa,
                                latitude, longitude, $idCol
                          FROM $tabela
                          WHERE matricula = '$mattecEsc'
                            AND data = '$dataDiaEsc'
                          GROUP BY eta, endereco, bairro, cidade, data, numero_de_ordem,
                                  ROUND(kmrota, 1), motivo, foratoa, latitude, longitude, $idCol
                          ORDER BY data ASC, eta ASC;";
              $resRotas = app_query($sqlRotas) or die(app_db_error());

              while ($rowRota = app_fetch_array($resRotas)) {
                if (!is_array($rowRota)) {
                  continue;
                }
                $dataRaw = (string)($rowRota['data'] ?? ($rowRota[3] ?? ''));
                $datac = explode(' ', $dataRaw);
                $datat = $datac[0] !== '' ? $datac[0] : $dataDia;

                $endereco = trim(normalizarTextoRotasMat($rowRota['endereco'] ?? ($rowRota[0] ?? '')));
                $bairro = trim(normalizarTextoRotasMat($rowRota['bairro'] ?? ($rowRota[1] ?? '')));
                $cidade = trim(normalizarTextoRotasMat($rowRota['cidade'] ?? ($rowRota[2] ?? '')));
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
                echo "<td class='text-nowrap'>" . htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') . "</td>";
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
                echo "<td class='text-nowrap'>" . htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') . "</td>";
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

              $totaisDiarios[] = (float)$kmsrodados;
              $cursorDia->modify('+1 day');
            }

            $totalSemanal = array_sum($totaisDiarios);
            $mediaDiaria = count($totaisDiarios) > 0 ? ($totalSemanal / 6) : 0.0;
            $totalSemanalFormatado = number_format($totalSemanal, 1, ',', '.');
            $mediaDiariaFormatada = number_format($mediaDiaria, 1, ',', '.');

            echo "<div class='card card-custom mb-4'>";
            echo "<div class='card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark'>";
            echo "<i class='fas fa-chart-line me-2 text-primary'></i>Resumo da Semana";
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

  <!-- Modal de Histórico de Modificações -->
  <div class="modal fade" id="modalHistorico" tabindex="-1" aria-labelledby="modalHistoricoLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-fullscreen-lg-down">
      <div class="modal-content border-0 shadow">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title fw-semibold" id="modalHistoricoLabel">
            <i class="fa-solid fa-history me-2"></i>Histórico de Modificações de Rotas
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body p-3 p-md-4">
          <div class="row g-3 mb-3">
            <div class="col-12 col-sm-6 col-md-3">
              <label for="filtroMatricula" class="form-label">Matrícula Autor</label>
              <input type="text" class="form-control mobile-touch-input" id="filtroMatricula" placeholder="Digite a matrícula" />
            </div>
            <div class="col-12 col-sm-6 col-md-3">
              <label for="filtroTabela" class="form-label">Tabela</label>
              <select class="form-select mobile-touch-input" id="filtroTabela">
                <option value="">Todas</option>
                <option value="bdfrota.tbosrota">tbosrota</option>
                <option value="bdfrota.tbosrotalatlong">tbosrotalatlong</option>
              </select>
            </div>
            <div class="col-12 col-sm-4 col-md-2">
              <label for="filtroAcao" class="form-label">Ação</label>
              <select class="form-select mobile-touch-input" id="filtroAcao">
                <option value="">Todas</option>
                <option value="INSERT">Inserção</option>
                <option value="UPDATE">Atualização</option>
                <option value="DELETE">Exclusão</option>
              </select>
            </div>
            <div class="col-12 col-sm-4 col-md-2">
              <label for="filtroDataInicio" class="form-label">Data Início</label>
              <input type="date" class="form-control mobile-touch-input" id="filtroDataInicio" />
            </div>
            <div class="col-12 col-sm-4 col-md-2">
              <label for="filtroDataFim" class="form-label">Data Fim</label>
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

          <div id="loadingHistorico" class="text-center py-3" style="display: none;">
            <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Carregando...</span>
            </div>
          </div>

          <div class="table-responsive" id="resultadosHistorico" style="max-height: 480px;">
            <table class="table table-striped table-bordered table-hover table-sm table-relatorio align-middle mb-0" id="tabelaHistorico">
              <thead class="table-light">
                <tr>
                  <th class="text-nowrap">ID</th>
                  <th class="text-nowrap">Data/Hora</th>
                  <th class="text-nowrap">Ação</th>
                  <th class="text-nowrap">Tabela</th>
                  <th class="text-nowrap">Registro ID</th>
                  <th class="text-nowrap">Autor</th>
                  <th class="text-nowrap">Nome Autor</th>
                  <th>Dados Anteriores</th>
                  <th>Dados Novos</th>
                  <th>Observações</th>
                </tr>
              </thead>
              <tbody id="corpoTabelaHistorico">
                <tr>
                  <td colspan="10" class="text-center text-muted py-4">
                    <i class="fa-solid fa-info-circle me-1"></i> Utilize os filtros acima para buscar o histórico
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary mobile-touch-btn px-3" data-bs-dismiss="modal">Fechar</button>
        </div>
      </div>
    </div>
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
    $(document).ready(function() {
      if ($.fn.select2 && $('.select2').length) {
        $('.select2').select2({
          placeholder: 'Digite nome ou matrícula',
          allowClear: true,
          matcher: function(params, data) {
            if ($.trim(params.term) === '') {
              return data;
            }
            const termo = params.term.toLowerCase();
            const idMatch = data.id && data.id.toString().toLowerCase().includes(termo);
            const textMatch = data.text && data.text.toLowerCase().includes(termo);
            return (idMatch || textMatch) ? data : null;
          }
        });
      }
    });

    (function() {
      $(document).on('click', '.btn-edit-rota', function() {
        const $row = $(this).closest('tr');
        const originalValues = {};

        $row.find('.campo-editavel').each(function() {
          const $td = $(this);
          const field = String($td.data('field') || '');
          const value = String($td.data('value') ?? '');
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
            $input.css('min-width', '220px');
          }

          $td.html($input);
        });

        $row.data('original-values', originalValues);
        $row.find('.btn-edit-rota, .btn-delete-rota').addClass('d-none');
        $row.find('.btn-save-rota, .btn-cancel-edit').removeClass('d-none');
      });

      $(document).on('click', '.btn-cancel-edit', function() {
        const $row = $(this).closest('tr');
        const originalValues = $row.data('original-values') || {};

        $row.find('.campo-editavel').each(function() {
          const $td = $(this);
          const field = String($td.data('field') || '');
          const originalValue = Object.prototype.hasOwnProperty.call(originalValues, field) ?
            originalValues[field] :
            '';
          $td.text(originalValue);
        });

        $row.find('.btn-edit-rota, .btn-delete-rota').removeClass('d-none');
        $row.find('.btn-save-rota, .btn-cancel-edit').addClass('d-none');
      });

      $(document).on('click', '.btn-save-rota', function() {
        const $row = $(this).closest('tr');
        const dados = {
          id: $row.data('id'),
          tabela: $row.data('tabela')
        };

        $row.find('.campo-editavel input').each(function() {
          const $input = $(this);
          const field = String($input.data('field') || '');
          dados[field] = $input.val();
        });

        if (!dados.endereco || !dados.eta || !dados.os) {
          alert('Por favor, preencha todos os campos obrigatórios (Endereço, Hora e OS).');
          return;
        }

        $.post('salvar_rotaDEV.php', dados, function(resp) {
          if (resp && resp.success) {
            alert('Rota atualizada com sucesso.');
            location.reload();
          } else {
            alert('Erro: ' + (resp && resp.message ? resp.message : 'Erro desconhecido'));
          }
        }, 'json').fail(function(xhr) {
          alert('Falha na requisição: ' + xhr.statusText);
          console.error('Erro ao salvar rota:', xhr.responseText);
        });
      });

      $(document).on('click', '.btn-delete-rota', function() {
        if (!confirm('Confirma a exclusão desta rota?')) {
          return;
        }

        const id = $(this).data('id');
        const tabela = $(this).data('tabela');

        $.post('excluir_rota.php', {
          id: id,
          tabela: tabela
        }, function(resp) {
          if (resp && resp.success) {
            alert('Rota excluída com sucesso.');
            location.reload();
          } else {
            alert('Erro: ' + (resp && resp.message ? resp.message : 'Erro desconhecido'));
          }
        }, 'json').fail(function(xhr) {
          alert('Falha na exclusão: ' + xhr.statusText);
        });
      });

      $(document).on('click', '.btn-add-rota', function() {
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

      $('#formAdicionarRota').on('submit', function(e) {
        e.preventDefault();
        const formData = $(this).serialize();

        $.post('adicionar_rota.php', formData, function(resp) {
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
        }, 'json').fail(function(xhr) {
          console.error('Erro ao adicionar rota:', xhr.responseText);
          alert('Falha na requisição: ' + xhr.statusText);
        });
      });
    })();

    function buscarHistorico() {
      const matricula = document.getElementById('filtroMatricula')?.value || '';
      const tabela = document.getElementById('filtroTabela')?.value || '';
      const acao = document.getElementById('filtroAcao')?.value || '';
      const dataInicio = document.getElementById('filtroDataInicio')?.value || '';
      const dataFim = document.getElementById('filtroDataFim')?.value || '';

      const loadingEl = document.getElementById('loadingHistorico');
      const corpoEl = document.getElementById('corpoTabelaHistorico');

      if (loadingEl) {
        loadingEl.style.display = 'block';
      }
      if (corpoEl) {
        corpoEl.innerHTML = '<tr><td colspan="10" class="text-center py-3">Carregando...</td></tr>';
      }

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
          if (loadingEl) {
            loadingEl.style.display = 'none';
          }

          if (dados && dados.erro) {
            console.error('Erro do servidor:', dados.erro);
            if (corpoEl) {
              corpoEl.innerHTML = '<tr><td colspan="10" class="text-center text-danger py-3"><i class="fa-solid fa-exclamation-triangle me-1"></i>' + dados.erro + '</td></tr>';
            }
            return;
          }

          if (!Array.isArray(dados) || dados.length === 0) {
            if (corpoEl) {
              corpoEl.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-3"><i class="fa-solid fa-inbox me-1"></i>Nenhum registro encontrado</td></tr>';
            }
            return;
          }

          let html = '';
          dados.forEach(function(item) {
            let acaoBadge = '<span class="badge bg-secondary">' + (item.acao || '') + '</span>';
            if (item.acao === 'INSERT') {
              acaoBadge = '<span class="badge bg-success">Inserção</span>';
            } else if (item.acao === 'UPDATE') {
              acaoBadge = '<span class="badge bg-warning text-dark">Atualização</span>';
            } else if (item.acao === 'DELETE') {
              acaoBadge = '<span class="badge bg-danger">Exclusão</span>';
            }

            const tabelaNome = item.tabela ? String(item.tabela).split('.').pop() : 'N/A';

            html += '<tr>';
            html += '<td class="text-nowrap">' + (item.id || '') + '</td>';
            html += '<td class="text-nowrap">' + (item.data_hora_formatada || '') + '</td>';
            html += '<td class="text-nowrap">' + acaoBadge + '</td>';
            html += '<td class="text-nowrap"><small>' + tabelaNome + '</small></td>';
            html += '<td class="text-nowrap">' + (item.registro_id || 'N/A') + '</td>';
            html += '<td class="text-nowrap">' + (item.matricula_autor || 'N/A') + '</td>';
            html += '<td class="text-nowrap">' + (item.nome_autor || 'N/A') + '</td>';
            html += '<td><small style="max-width: 220px; display: block; overflow: hidden; text-overflow: ellipsis;">' + (item.dados_anteriores || '-') + '</small></td>';
            html += '<td><small style="max-width: 220px; display: block; overflow: hidden; text-overflow: ellipsis;">' + (item.dados_novos || '-') + '</small></td>';
            html += '<td><small>' + (item.observacoes || '-') + '</small></td>';
            html += '</tr>';
          });

          if (corpoEl) {
            corpoEl.innerHTML = html;
          }
        },
        error: function(xhr, status, error) {
          if (loadingEl) {
            loadingEl.style.display = 'none';
          }
          console.error('Erro na requisição do histórico:', xhr.status, status, error, xhr.responseText);

          let mensagemErro = 'Erro ao buscar dados.';
          if (xhr.responseText) {
            try {
              const respJson = JSON.parse(xhr.responseText);
              if (respJson && respJson.erro) {
                mensagemErro = respJson.erro;
              }
            } catch (e) {
              // mantém mensagem padrão
            }
          }

          if (corpoEl) {
            corpoEl.innerHTML = '<tr><td colspan="10" class="text-center text-danger py-3"><i class="fa-solid fa-exclamation-triangle me-1"></i>' + mensagemErro + '</td></tr>';
          }
        }
      });
    }

    function limparFiltros() {
      const ids = ['filtroMatricula', 'filtroTabela', 'filtroAcao', 'filtroDataInicio', 'filtroDataFim'];
      ids.forEach(function(id) {
        const el = document.getElementById(id);
        if (el) {
          el.value = '';
        }
      });

      const corpoEl = document.getElementById('corpoTabelaHistorico');
      if (corpoEl) {
        corpoEl.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-4"><i class="fa-solid fa-info-circle me-1"></i>Utilize os filtros acima para buscar o histórico</td></tr>';
      }
    }

    const modalHistoricoEl = document.getElementById('modalHistorico');
    if (modalHistoricoEl) {
      modalHistoricoEl.addEventListener('shown.bs.modal', function() {
        const hoje = new Date();
        const umMesAtras = new Date(hoje.getTime() - (30 * 24 * 60 * 60 * 1000));

        const iniEl = document.getElementById('filtroDataInicio');
        const fimEl = document.getElementById('filtroDataFim');

        if (iniEl) {
          iniEl.value = umMesAtras.toISOString().split('T')[0];
        }
        if (fimEl) {
          fimEl.value = hoje.toISOString().split('T')[0];
        }

        buscarHistorico();
      });
    }

    const btnExportar = document.getElementById('btnExportarExcel');
    if (btnExportar) {
      btnExportar.addEventListener('click', function() {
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

        setTimeout(function() {
          btnExportar.disabled = false;
          btnExportar.innerHTML = textoOriginal;
        }, 3000);
      });
    }
  </script>
</body>

</html>