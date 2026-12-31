<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nomeUsuario = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null || (string)$perfil === '') {
  echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
  exit;
}

if ((string)$perfil === '0') {
  echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
  exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nomeUsuario;
$_SESSION['usuario'] = $usuariof;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoCotasAprovadas($valor)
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

function escapeSqlCotasAprovadas($conn, $valor)
{
  $str = (string)$valor;
  if (function_exists('app_escape_string')) {
    return app_escape_string($conn, $str);
  }
  return addslashes($str);
}

function validarDataCotasAprovadas($dataStr)
{
  $limpa = trim((string)$dataStr);
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $limpa)) {
    return '';
  }
  $dt = DateTime::createFromFormat('Y-m-d', $limpa);
  if (!$dt || $dt->format('Y-m-d') !== $limpa) {
    return '';
  }
  return $dt->format('Y-m-d');
}

function formatarDataHoraBrCotas($dtStr)
{
  $limpa = trim((string)$dtStr);
  if ($limpa === '') {
    return '-';
  }
  try {
    $dt = new DateTime($limpa);
    return $dt->format('d/m/Y H:i:s');
  } catch (Throwable $e) {
    return $limpa;
  }
}

$diaf = isset($_POST['diaf']) ? trim((string)$_POST['diaf']) : '';
$diai = isset($_POST['diai']) ? trim((string)$_POST['diai']) : '';
$matsup = isset($_POST['matsupf']) ? trim((string)$_POST['matsupf']) : 'ss';
$coordenador_id = isset($_POST['coordenador']) ? trim((string)$_POST['coordenador']) : '';
$gerente_id = isset($_POST['gerente']) ? trim((string)$_POST['gerente']) : '';

$dataIniValida = validarDataCotasAprovadas($diai);
$dataFimValida = validarDataCotasAprovadas($diaf);
$filtroAtivo = ($dataIniValida !== '' && $dataFimValida !== '');

$coordenador_nome = '';
$coordenador_matricula = '';
if ($coordenador_id !== '') {
  $coordIdEsc = escapeSqlCotasAprovadas($conn ?? null, $coordenador_id);
  $sql_coord = "SELECT b.nome, a.matricula
                  FROM bdcorp.tbcoord a
                  INNER JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
                  WHERE a.idtbcoordenador = '$coordIdEsc'
                    AND UPPER(TRIM(b.status)) = 'ATIVO'
                  LIMIT 1";
  $resultado_coord = app_query($sql_coord);
  if ($resultado_coord && ($row_coord = app_fetch_array($resultado_coord))) {
    $coordenador_nome = trim(normalizarTextoCotasAprovadas($row_coord['nome'] ?? ($row_coord[0] ?? '')));
    $coordenador_matricula = trim((string)($row_coord['matricula'] ?? ($row_coord[1] ?? '')));
  }
}

$supervisor_nome = '';
if ($matsup !== '' && $matsup !== 'ss') {
  $supMatEsc = escapeSqlCotasAprovadas($conn ?? null, $matsup);
  $sql_sup = "SELECT nome
                FROM bdcorp.tbfuncionario
                WHERE matricula = '$supMatEsc'
                  AND UPPER(TRIM(status)) = 'ATIVO'
                LIMIT 1";
  $resultado_sup = app_query($sql_sup);
  if ($resultado_sup && ($row_sup = app_fetch_array($resultado_sup))) {
    $supervisor_nome = trim(normalizarTextoCotasAprovadas($row_sup['nome'] ?? ($row_sup[0] ?? '')));
  }
}

$gerente_nome = '';
$gerente_matricula = '';
if ($gerente_id !== '') {
  $gerIdEsc = escapeSqlCotasAprovadas($conn ?? null, $gerente_id);
  $sql_ger = "SELECT b.nome, a.matricula
                FROM bdcorp.tbgerente a
                INNER JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
                WHERE a.idtbgerente = '$gerIdEsc'
                  AND UPPER(TRIM(b.status)) = 'ATIVO'
                LIMIT 1";
  $resultado_ger = app_query($sql_ger);
  if ($resultado_ger && ($row_ger = app_fetch_array($resultado_ger))) {
    $gerente_nome = trim(normalizarTextoCotasAprovadas($row_ger['nome'] ?? ($row_ger[0] ?? '')));
    $gerente_matricula = trim((string)($row_ger['matricula'] ?? ($row_ger[1] ?? '')));
  }
}

$gerentesOpcoes = [];
$sql_gerente = "SELECT DISTINCT a.idtbgerente, a.matricula, b.nome
                FROM bdcorp.tbgerente a
                JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
                ORDER BY b.nome";
$resultado_gerente = app_query($sql_gerente) or die(app_db_error());
while ($row_gerente = app_fetch_array($resultado_gerente)) {
  if (!is_array($row_gerente)) {
    continue;
  }
  $idger = trim((string)($row_gerente['idtbgerente'] ?? ($row_gerente[0] ?? '')));
  $matger = trim((string)($row_gerente['matricula'] ?? ($row_gerente[1] ?? '')));
  $nomeger = trim(normalizarTextoCotasAprovadas($row_gerente['nome'] ?? ($row_gerente[2] ?? '')));
  if ($idger !== '') {
    $gerentesOpcoes[] = [
      'id'        => $idger,
      'matricula' => $matger,
      'nome'      => $nomeger !== '' ? $nomeger : $matger,
    ];
  }
}

$coordenadoresOpcoes = [];
$sql_coord_list = "SELECT DISTINCT a.idtbcoordenador, a.matricula, b.nome
                   FROM bdcorp.tbcoord a
                   JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
                   ORDER BY b.nome";
$resultado_coord_list = app_query($sql_coord_list) or die(app_db_error());
while ($row_c = app_fetch_array($resultado_coord_list)) {
  if (!is_array($row_c)) {
    continue;
  }
  $idcrd = trim((string)($row_c['idtbcoordenador'] ?? ($row_c[0] ?? '')));
  $matcrd = trim((string)($row_c['matricula'] ?? ($row_c[1] ?? '')));
  $nomecrd = trim(normalizarTextoCotasAprovadas($row_c['nome'] ?? ($row_c[2] ?? '')));
  if ($idcrd !== '') {
    $coordenadoresOpcoes[] = [
      'id'        => $idcrd,
      'matricula' => $matcrd,
      'nome'      => $nomecrd !== '' ? $nomecrd : $matcrd,
    ];
  }
}

$supervisoresOpcoes = [];
$sql2 = "SELECT DISTINCT a.matricula, c.idtbcoordenador, b.nome
         FROM bdcorp.tbsupervisor a
         JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
         JOIN bdcorp.tbcoord c ON a.idtbcoordenador = c.idtbcoordenador
         ORDER BY b.nome";
$resultado2 = app_query($sql2) or die(app_db_error());
while ($row2 = app_fetch_array($resultado2)) {
  if (!is_array($row2)) {
    continue;
  }
  $matsupItem = trim((string)($row2['matricula'] ?? ($row2[0] ?? '')));
  $nomesupItem = trim(normalizarTextoCotasAprovadas($row2['nome'] ?? ($row2[2] ?? '')));
  if ($matsupItem !== '') {
    $supervisoresOpcoes[] = [
      'matricula' => $matsupItem,
      'nome'      => $nomesupItem !== '' ? $nomesupItem : $matsupItem,
    ];
  }
}

$registrosCotas = [];
if ($filtroAtivo) {
  $diaiEsc = escapeSqlCotasAprovadas($conn ?? null, $dataIniValida);
  $diafEsc = escapeSqlCotasAprovadas($conn ?? null, $dataFimValida);

  $whereFiltro = "WHERE dataaceite > '$diaiEsc 00:00:00' AND dataaceite < '$diafEsc 23:39:59'";
  if ($coordenador_matricula !== '') {
    $coordMatEsc = escapeSqlCotasAprovadas($conn ?? null, $coordenador_matricula);
    $whereFiltro .= " AND matsup = '$coordMatEsc'";
  } elseif ($gerente_matricula !== '') {
    $gerMatEsc = escapeSqlCotasAprovadas($conn ?? null, $gerente_matricula);
    $whereFiltro .= " AND matsup = '$gerMatEsc'";
  } elseif ($matsup !== '' && $matsup !== 'ss') {
    $supFiltroEsc = escapeSqlCotasAprovadas($conn ?? null, $matsup);
    $whereFiltro .= " AND matsup = '$supFiltroEsc'";
  }

  $sql = "SELECT
              matricula,
              orcsemanal,
              ROUND(kmproj, 0) AS kmproj_r,
              ROUND(kmos, 0) AS kmos_r,
              gps,
              sldcartao,
              totalextra,
              data,
              justificativa,
              valor,
              valorinserido,
              dataaceite,
              tipo_cota,
              matsup
            FROM bdfrota.tbcotaextraac
            $whereFiltro
            ORDER BY data";

  $resultado = app_query($sql) or die(app_db_error());
  while ($row = app_fetch_array($resultado)) {
    if (!is_array($row)) {
      continue;
    }

    $mattec = trim((string)($row['matricula'] ?? ($row[0] ?? '')));
    $orcsemanal = trim((string)($row['orcsemanal'] ?? ($row[1] ?? '0')));
    $kmos = trim((string)($row['kmos_r'] ?? ($row[3] ?? '0')));
    $gps = trim((string)($row['gps'] ?? ($row[4] ?? '0')));
    $sldcartao = trim((string)($row['sldcartao'] ?? ($row[5] ?? '0')));
    $dataRaw = trim((string)($row['data'] ?? ($row[7] ?? '')));
    $justificativa = trim(normalizarTextoCotasAprovadas($row['justificativa'] ?? ($row[8] ?? '')));
    $valor = trim((string)($row['valor'] ?? ($row[9] ?? '0')));
    $valorinserido = trim((string)($row['valorinserido'] ?? ($row[10] ?? '0')));
    $dataaceiteRaw = trim((string)($row['dataaceite'] ?? ($row[11] ?? '')));
    $tipoCotaRaw = (string)($row['tipo_cota'] ?? ($row[12] ?? ''));
    $matsup_aprovador = trim((string)($row['matsup'] ?? ($row[13] ?? '')));

    $tipo_cota_desc = ($tipoCotaRaw === '1') ? 'Emergencial' : 'Extra';
    $datav = formatarDataHoraBrCotas($dataRaw);
    $dataaceitev = formatarDataHoraBrCotas($dataaceiteRaw);

    $dataLimpaSql = '';
    if ($dataRaw !== '') {
      try {
        $dtReg = new DateTime($dataRaw);
        $dataLimpaSql = $dtReg->format('Y-m-d');
      } catch (Throwable $e) {
        $dataLimpaSql = $dataFimValida;
      }
    } else {
      $dataLimpaSql = $dataFimValida;
    }
    $dataRegEsc = escapeSqlCotasAprovadas($conn ?? null, $dataLimpaSql);
    $mattecEsc = escapeSqlCotasAprovadas($conn ?? null, $mattec);

    $placa = '-';
    if ($mattec !== '') {
      $sql2 = "SELECT placa FROM bdfrota.tbveiculo WHERE matcond = '$mattecEsc' LIMIT 1";
      $resultado2 = app_query($sql2) or die(app_db_error());
      $row2 = app_fetch_array($resultado2);
      if (is_array($row2)) {
        $pVal = trim(normalizarTextoCotasAprovadas($row2['placa'] ?? ($row2[0] ?? '')));
        if ($pVal !== '') {
          $placa = $pVal;
        }
      }
    }

    $kmproj = trim((string)($row['kmproj_r'] ?? ($row[2] ?? '0')));
    if ($mattec !== '') {
      $sql_kmproj = "SELECT kmorcsem, matricula
                           FROM bdfrota.tbsaldo
                           WHERE matricula = '$mattecEsc'
                           ORDER BY idtbsaldo DESC
                           LIMIT 1";
      $resultado_kmproj = app_query($sql_kmproj) or die(app_db_error());
      $row_kmproj = app_fetch_array($resultado_kmproj);
      if (is_array($row_kmproj)) {
        $kmSaldo = trim((string)($row_kmproj['kmorcsem'] ?? ($row_kmproj[0] ?? '')));
        if ($kmSaldo !== '') {
          $kmproj = $kmSaldo;
        }
      }
    }

    $nometec = '';
    $ccusto = '';
    if ($mattec !== '') {
      $sql3 = "SELECT nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$mattecEsc' LIMIT 1";
      $resultado3 = app_query($sql3) or die(app_db_error());
      $row3 = app_fetch_array($resultado3);
      if (is_array($row3)) {
        $nometec = trim(normalizarTextoCotasAprovadas($row3['nome'] ?? ($row3[0] ?? '')));
        $ccusto = trim(normalizarTextoCotasAprovadas($row3['ccusto'] ?? ($row3[1] ?? '')));
      }
    }

    $nome_aprovador = '';
    if ($matsup_aprovador !== '') {
      $aprovEsc = escapeSqlCotasAprovadas($conn ?? null, $matsup_aprovador);
      $sql_aprovador = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '$aprovEsc' LIMIT 1";
      $resultado_aprovador = app_query($sql_aprovador) or die(app_db_error());
      $row_aprovador = app_fetch_array($resultado_aprovador);
      if (is_array($row_aprovador)) {
        $nome_aprovador = trim(normalizarTextoCotasAprovadas($row_aprovador['nome'] ?? ($row_aprovador[0] ?? '')));
      }
    }

    $remanejpositivo = 0.0;
    $remanejnegativo = 0.0;
    if ($mattec !== '') {
      $sql4 = "SELECT SUM(valor) AS total_pos
                     FROM bdfrota.tbremanejamento
                     WHERE matricula = '$mattecEsc'
                       AND data_e_hora BETWEEN '$diaiEsc 00:00:00' AND '$dataRegEsc 23:59:59'
                       AND tipo = 1";
      $resultado4 = app_query($sql4) or die(app_db_error());
      $row4 = app_fetch_array($resultado4);
      if (is_array($row4)) {
        $vPos = $row4['total_pos'] ?? ($row4[0] ?? 0);
        $remanejpositivo = is_numeric($vPos) ? (float)$vPos : 0.0;
      }

      $sql5 = "SELECT SUM(valor) AS total_neg
                     FROM bdfrota.tbremanejamento
                     WHERE matricula = '$mattecEsc'
                       AND data_e_hora BETWEEN '$diaiEsc 00:00:00' AND '$dataRegEsc 23:59:59'
                       AND tipo = 0";
      $resultado5 = app_query($sql5) or die(app_db_error());
      $row5 = app_fetch_array($resultado5);
      if (is_array($row5)) {
        $vNeg = $row5['total_neg'] ?? ($row5[0] ?? 0);
        $remanejnegativo = is_numeric($vNeg) ? (float)$vNeg : 0.0;
      }
    }

    $sldremanej = $remanejpositivo - $remanejnegativo;
    $aprovadoPorTexto = $nome_aprovador !== '' ? ($matsup_aprovador . ' - ' . $nome_aprovador) : $matsup_aprovador;

    $registrosCotas[] = [
      'mattec'        => $mattec,
      'nometec'       => $nometec,
      'ccusto'        => $ccusto,
      'placa'         => $placa,
      'orcsemanal'    => $orcsemanal,
      'kmproj'        => $kmproj,
      'kmos'          => $kmos,
      'gps'           => $gps,
      'sldcartao'     => $sldcartao,
      'sldremanej'    => (string)$sldremanej,
      'datav'         => $datav,
      'justificativa' => $justificativa,
      'valor'         => $valor,
      'valorinserido' => $valorinserido,
      'dataaceitev'   => $dataaceitev,
      'tipo_cota'     => $tipo_cota_desc,
      'aprovado_por'  => $aprovadoPorTexto,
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
  <meta name="description" content="FFA Infraestrutura - Relatório Cotas Extra Aprovadas" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Relatório Cotas Extra Aprovadas | Portal FFA</title>

  <link href="src/css/styles.css" rel="stylesheet" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <script src="https://cdn.datatables.net/2.0.3/js/dataTables.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/dataTables.buttons.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.dataTables.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.html5.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.print.min.js"></script>

  <link rel="stylesheet" href="https://cdn.datatables.net/2.0.3/css/dataTables.dataTables.css" />
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.1/css/buttons.dataTables.css" />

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

    .select2-container--default .select2-selection--single {
      height: 44px;
      border: 1px solid #ced4da;
      border-radius: 0.375rem;
      display: flex;
      align-items: center;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 42px;
      padding-left: 12px;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 42px;
    }

    .table-cotas {
      font-size: 0.78rem;
    }

    .table-cotas th,
    .table-cotas td {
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
                <i class="fas fa-check-double me-2"></i>Relatório Cotas Extra Aprovadas
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulta de cotas extras e emergenciais aprovadas por período e liderança
              </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <a href="./dashboard.php" class="btn btn-outline-light mobile-touch-btn px-3">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Voltar para Dashboard</span>
              </a>
            </div>
          </div>

          <!-- Card Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Filtros de Consulta
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="alert alert-info mb-3" role="alert">
                <i class="fas fa-info-circle me-1"></i>
                Selecione o período e as aprovações realizadas por um gerente, por um coordenador, por um supervisor ou deixe em todos.
              </div>

              <form action="./detalhes-cota-extra-aprovadas.php" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-lg-4">
                  <label for="selectgerente" class="form-label">Gerente</label>
                  <select class="select2 form-select mobile-touch-input" name="gerente" id="selectgerente">
                    <option value="">Todos os gerentes</option>
                    <?php foreach ($gerentesOpcoes as $gerOpt): ?>
                      <?php $selGer = ($gerente_id !== '' && $gerente_id === $gerOpt['id']) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($gerOpt['id'], ENT_QUOTES, 'UTF-8') ?>" <?= $selGer ?>>
                        <?= htmlspecialchars($gerOpt['nome'] . ' (' . $gerOpt['matricula'] . ')', ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-4">
                  <label for="selectcoordenador" class="form-label">Coordenador</label>
                  <select class="select2 form-select mobile-touch-input" name="coordenador" id="selectcoordenador">
                    <option value="">Todos os coordenadores</option>
                    <?php foreach ($coordenadoresOpcoes as $coordOpt): ?>
                      <?php $selCoord = ($coordenador_id !== '' && $coordenador_id === $coordOpt['id']) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($coordOpt['id'], ENT_QUOTES, 'UTF-8') ?>" <?= $selCoord ?>>
                        <?= htmlspecialchars($coordOpt['nome'] . ' (' . $coordOpt['matricula'] . ')', ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-4">
                  <label for="selectsupervisor" class="form-label">Supervisor</label>
                  <select class="select2 form-select mobile-touch-input" name="matsupf" id="selectsupervisor">
                    <option value="ss" <?= ($matsup === 'ss' || $matsup === '') ? 'selected' : '' ?>>Todos os supervisores</option>
                    <?php foreach ($supervisoresOpcoes as $supOpt): ?>
                      <?php $selSup = ($matsup !== '' && $matsup !== 'ss' && $matsup === $supOpt['matricula']) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($supOpt['matricula'], ENT_QUOTES, 'UTF-8') ?>" <?= $selSup ?>>
                        <?= htmlspecialchars($supOpt['nome'] . ' (' . $supOpt['matricula'] . ')', ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-4">
                  <label for="diai" class="form-label">Início</label>
                  <input
                    min="2023-03-17"
                    type="date"
                    class="form-control mobile-touch-input"
                    id="diai"
                    name="diai"
                    value="<?= htmlspecialchars($dataIniValida !== '' ? $dataIniValida : $diai, ENT_QUOTES, 'UTF-8') ?>" />
                </div>

                <div class="col-12 col-sm-6 col-lg-4">
                  <label for="diaf" class="form-label">Fim</label>
                  <input
                    min="2023-03-17"
                    type="date"
                    class="form-control mobile-touch-input"
                    id="diaf"
                    name="diaf"
                    value="<?= htmlspecialchars($dataFimValida !== '' ? $dataFimValida : $diaf, ENT_QUOTES, 'UTF-8') ?>" />
                </div>

                <div class="col-12 col-sm-6 col-lg-4 d-flex">
                  <button type="submit" class="btn btn-success mobile-touch-btn flex-fill">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                  </button>
                </div>
              </form>

              <?php if ($filtroAtivo): ?>
                <div class="alert alert-info mt-3 mb-0" role="alert">
                  <h6 class="mb-2 fw-bold"><i class="fas fa-filter me-1"></i> Filtros Aplicados:</h6>
                  <div class="row g-2 small">
                    <div class="col-12 col-md-6">
                      <strong>Período:</strong>
                      <?= htmlspecialchars(date('d/m/Y', strtotime($dataIniValida)) . ' até ' . date('d/m/Y', strtotime($dataFimValida)), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <?php if ($gerente_nome !== ''): ?>
                      <div class="col-12 col-md-6">
                        <strong>Gerente:</strong> <?= htmlspecialchars($gerente_nome, ENT_QUOTES, 'UTF-8') ?>
                      </div>
                    <?php endif; ?>
                    <?php if ($coordenador_nome !== ''): ?>
                      <div class="col-12 col-md-6">
                        <strong>Coordenador:</strong> <?= htmlspecialchars($coordenador_nome, ENT_QUOTES, 'UTF-8') ?>
                      </div>
                    <?php endif; ?>
                    <?php if ($supervisor_nome !== '' && $matsup !== 'ss'): ?>
                      <div class="col-12 col-md-6">
                        <strong>Supervisor:</strong> <?= htmlspecialchars($supervisor_nome, ENT_QUOTES, 'UTF-8') ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Cotas Extra Aprovadas
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registrosCotas) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-bordered table-hover table-cotas align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">C. Custo</th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Orç. Semanal</th>
                      <th class="text-nowrap">KM Proj.</th>
                      <th class="text-nowrap">KM OS</th>
                      <th class="text-nowrap">KM GPS</th>
                      <th class="text-nowrap">Sld. Cartão</th>
                      <th class="text-nowrap">Remanejado</th>
                      <th class="text-nowrap">Data e Hora</th>
                      <th class="text-nowrap">Justificativa</th>
                      <th class="text-nowrap">Valor Pedido</th>
                      <th class="text-nowrap">Valor Inserido</th>
                      <th class="text-nowrap">Data Aceito</th>
                      <th class="text-nowrap">Tipo Cota</th>
                      <th class="text-nowrap">Aprovado Por</th>
                      <th class="text-nowrap text-center">Detalhes</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (!$filtroAtivo): ?>
                      <tr>
                        <td colspan="18" class="text-center py-4 text-muted">
                          <i class="fas fa-calendar-alt fa-lg mb-2 d-block"></i>
                          Selecione as datas de <strong>Início</strong> e <strong>Fim</strong> e clique em <strong>Filtrar</strong>.
                        </td>
                      </tr>
                    <?php elseif (empty($registrosCotas)): ?>
                      <tr>
                        <td colspan="18" class="text-center py-4 text-muted">
                          <i class="fas fa-info-circle fa-lg mb-2 d-block"></i>
                          Nenhuma cota aprovada encontrada para o período e filtros selecionados.
                        </td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($registrosCotas as $reg): ?>
                        <tr>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['mattec'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['nometec'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap">R$ <?= htmlspecialchars($reg['orcsemanal'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['kmproj'], ENT_QUOTES, 'UTF-8') ?> km</td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['kmos'], ENT_QUOTES, 'UTF-8') ?> km</td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['gps'], ENT_QUOTES, 'UTF-8') ?> km</td>
                          <td class="text-nowrap">R$ <?= htmlspecialchars($reg['sldcartao'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap">R$ <?= htmlspecialchars($reg['sldremanej'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['datav'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($reg['justificativa'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap">R$ <?= htmlspecialchars($reg['valor'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap">R$ <?= htmlspecialchars($reg['valorinserido'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['dataaceitev'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['tipo_cota'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($reg['aprovado_por'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap text-center">
                            <form action="./detalhes-deslocamento.php" method="post" class="d-inline">
                              <input type="hidden" name="diai2" value="<?= htmlspecialchars($dataIniValida, ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="diaf2" value="<?= htmlspecialchars($dataFimValida, ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="mattec" value="<?= htmlspecialchars($reg['mattec'], ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="matsup" value="<?= htmlspecialchars($matsup, ENT_QUOTES, 'UTF-8') ?>" />
                              <button type="submit" class="btn btn-success btn-sm">Detalhes</button>
                            </form>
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

      if (typeof DataTable !== 'undefined' && <?= $filtroAtivo && !empty($registrosCotas) ? 'true' : 'false' ?>) {
        new DataTable('#datatablesSimple', {
          scrollX: true,
          order: [
            [10, 'desc']
          ],
          layout: {
            topStart: {
              buttons: ['excel']
            }
          }
        });
      }
    });
  </script>
</body>

</html>