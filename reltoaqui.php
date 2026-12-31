<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nomeUsuario = $_SESSION['nome'] ?? '';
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
$_SESSION['nome'] = $nomeUsuario;
$_SESSION['usuario'] = $usuariof;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoToAqui($valor)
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

function escapeSqlToAqui($conn, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($conn, $str);
    }
    return addslashes($str);
}

function validarDataToAqui($dataStr)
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

$dataInicialfi = isset($_POST['datai']) ? trim((string)$_POST['datai']) : '';
$dataFinalfi = isset($_POST['dataf']) ? trim((string)$_POST['dataf']) : '';
$ccustofi = isset($_POST['ccusto']) ? trim((string)$_POST['ccusto']) : 'td';
$filialfi = isset($_POST['filial']) ? trim((string)$_POST['filial']) : 'td';
$empresafi = isset($_POST['empresa']) ? trim((string)$_POST['empresa']) : 'td';
$coordenadorfi = isset($_POST['coordenador']) ? trim((string)$_POST['coordenador']) : 'td';
$matsupfi = isset($_POST['matsupf']) ? trim((string)$_POST['matsupf']) : 'td';
$mattecfi = isset($_POST['mattecf']) ? trim((string)$_POST['mattecf']) : 'td';

$dataIniValida = validarDataToAqui($dataInicialfi);
$dataFimValida = validarDataToAqui($dataFinalfi);
$filtroAtivo = ($dataIniValida !== '' && $dataFimValida !== '');

$ccustosOpcoes = [];
$sqlCcusto = "SELECT DISTINCT COALESCE(ccusto, 'Sem centro de custo') AS ccusto
              FROM bdcorp.tbfuncionario
              WHERE ccusto LIKE '%IHS%' OR ccusto LIKE '%CLARO%' OR ccusto IS NULL
              ORDER BY ccusto";
$resCcusto = app_query($sqlCcusto) or die(app_db_error());
while ($row = app_fetch_array($resCcusto)) {
    if (!is_array($row)) {
        continue;
    }
    $valCc = trim(normalizarTextoToAqui($row['ccusto'] ?? ($row[0] ?? '')));
    if ($valCc !== '') {
        $ccustosOpcoes[] = $valCc;
    }
}

$filiaisOpcoes = [];
$sqlFilial = "SELECT idtbempresa, idtbfilial, descricao FROM bdcorp.tbfilial ORDER BY descricao";
$resFilial = app_query($sqlFilial) or die(app_db_error());
while ($row = app_fetch_array($resFilial)) {
    if (!is_array($row)) {
        continue;
    }
    $codEmp = trim((string)($row['idtbempresa'] ?? ($row[0] ?? '')));
    $codFil = trim((string)($row['idtbfilial'] ?? ($row[1] ?? '')));
    $nomeFil = trim(normalizarTextoToAqui($row['descricao'] ?? ($row[2] ?? '')));
    if ($nomeFil !== '' && strtoupper($nomeFil) !== 'FFA SP') {
        $filiaisOpcoes[] = [
            'value' => $codEmp . '-' . $codFil,
            'label' => $nomeFil,
        ];
    }
}

$empresasOpcoes = [];
$sqlEmpresa = "SELECT DISTINCT descricao, idtbempresa FROM bdcorp.tbempresa";
$resEmpresa = app_query($sqlEmpresa) or die(app_db_error());
while ($row = app_fetch_array($resEmpresa)) {
    if (!is_array($row)) {
        continue;
    }
    $nomeEmp = trim(normalizarTextoToAqui($row['descricao'] ?? ($row[0] ?? '')));
    $idEmp = trim((string)($row['idtbempresa'] ?? ($row[1] ?? '')));
    if ($nomeEmp !== '') {
        $empresasOpcoes[] = [
            'value' => $idEmp,
            'label' => $nomeEmp,
        ];
    }
}

$coordenadoresOpcoes = [];
$coordIndexMap = [];
$idxCoord = 0;
$sqlCoord = "SELECT DISTINCT a.idtbcoordenador, b.nome
             FROM bdcorp.tbcoord a
             JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
             ORDER BY b.nome";
$resCoord = app_query($sqlCoord) or die(app_db_error());
while ($row = app_fetch_array($resCoord)) {
    if (!is_array($row)) {
        continue;
    }
    $idCoord = trim((string)($row['idtbcoordenador'] ?? ($row[0] ?? '')));
    $nomeCoord = trim(normalizarTextoToAqui($row['nome'] ?? ($row[1] ?? '')));
    if ($idCoord === '') {
        continue;
    }
    $coordIndexMap[$idCoord] = $idxCoord;
    $coordenadoresOpcoes[] = [
        'id'      => $idCoord,
        'nome'    => $nomeCoord !== '' ? $nomeCoord : $idCoord,
        'dom_id'  => 'coord-' . $idxCoord,
    ];
    $idxCoord++;
}

$supervisoresOpcoes = [];
$supIndexMap = [];
$idxSup = 0;
$sqlSup = "SELECT DISTINCT a.matricula, c.idtbcoordenador, b.nome, a.idtbsupervisor
           FROM bdcorp.tbsupervisor a
           JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
           JOIN bdcorp.tbcoord c ON a.idtbcoordenador = c.idtbcoordenador
           ORDER BY b.nome";
$resSup = app_query($sqlSup) or die(app_db_error());
while ($row2 = app_fetch_array($resSup)) {
    if (!is_array($row2)) {
        continue;
    }
    $matSup = trim((string)($row2['matricula'] ?? ($row2[0] ?? '')));
    $idCoord = trim((string)($row2['idtbcoordenador'] ?? ($row2[1] ?? '')));
    $nomeSup = trim(normalizarTextoToAqui($row2['nome'] ?? ($row2[2] ?? '')));
    $idTbSup = trim((string)($row2['idtbsupervisor'] ?? ($row2[3] ?? '')));
    if ($idTbSup === '') {
        continue;
    }
    $supIndexMap[$matSup] = $idxSup;
    $cIdx = $coordIndexMap[$idCoord] ?? 0;
    $supervisoresOpcoes[] = [
        'value'  => $idTbSup,
        'nome'   => $nomeSup !== '' ? $nomeSup : $matSup,
        'dom_id' => 'coord-' . $cIdx . '-sup-' . $idxSup,
    ];
    $idxSup++;
}

$tecnicosOpcoes = [];
$idxTec = 0;
$sqlTec = "SELECT DISTINCT a.matricula, b.nome, c.matricula AS mat_sup, d.idtbcoordenador
           FROM bdcorp.tbusuario a
           JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
           JOIN bdcorp.tbsupervisor c ON a.idtbsupervisor = c.idtbsupervisor
           JOIN bdcorp.tbcoord d ON c.idtbcoordenador = d.idtbcoordenador
           ORDER BY b.nome";
$resTec = app_query($sqlTec) or die(app_db_error());
while ($row3 = app_fetch_array($resTec)) {
    if (!is_array($row3)) {
        continue;
    }
    $matTecOpt = trim((string)($row3['matricula'] ?? ($row3[0] ?? '')));
    $nomeTecOpt = trim(normalizarTextoToAqui($row3['nome'] ?? ($row3[1] ?? '')));
    $matSupRef = trim((string)($row3['mat_sup'] ?? ($row3[2] ?? '')));
    $idCoordRef = trim((string)($row3['idtbcoordenador'] ?? ($row3[3] ?? '')));
    if ($matTecOpt === '') {
        continue;
    }
    $cIdx = $coordIndexMap[$idCoordRef] ?? 0;
    $sIdx = $supIndexMap[$matSupRef] ?? 0;
    $tecnicosOpcoes[] = [
        'value'  => $matTecOpt,
        'nome'   => $nomeTecOpt !== '' ? $nomeTecOpt : $matTecOpt,
        'dom_id' => 'coord-' . $cIdx . '-sup-' . $sIdx . '-tec-' . $idxTec,
    ];
    $idxTec++;
}

$linhasToAqui = [];

if ($filtroAtivo) {
    $ccustosql = '';
    $filialsql = '';
    $empresasql = '';
    $coordenadorsql = '';
    $supervisorsql = '';
    $tecnicosql = '';

    $dataIniEsc = escapeSqlToAqui($conn ?? null, $dataIniValida);
    $dataFimEsc = escapeSqlToAqui($conn ?? null, $dataFimValida);

    if ($ccustofi !== '' && $ccustofi !== 'td') {
        $ccustoEsc = escapeSqlToAqui($conn ?? null, $ccustofi);
        $ccustosql = " AND b.ccusto = '$ccustoEsc'";
    }

    if ($filialfi !== '' && $filialfi !== 'td') {
        $filialsp = explode('-', $filialfi);
        if (count($filialsp) >= 2 && is_numeric($filialsp[0]) && is_numeric($filialsp[1])) {
            $codEmpFiltro = (int)$filialsp[0];
            $codFilFiltro = (int)$filialsp[1];
            $filialsql = " AND b.idtbempresa = $codEmpFiltro AND b.idtbfilial = $codFilFiltro";
        }
    }

    if ($empresafi !== '' && $empresafi !== 'td') {
        $empresaEsc = escapeSqlToAqui($conn ?? null, $empresafi);
        $empresasql = " AND b.ccusto LIKE '%$empresaEsc%'";
    }

    if ($coordenadorfi !== '' && $coordenadorfi !== 'td') {
        $coordEsc = escapeSqlToAqui($conn ?? null, $coordenadorfi);
        $coordenadorsql = " AND a.idtbsupervisor IN (SELECT idtbsupervisor FROM bdcorp.tbsupervisor WHERE idtbcoordenador = '$coordEsc')";
    }

    if ($matsupfi !== '' && $matsupfi !== 'td') {
        $supEsc = escapeSqlToAqui($conn ?? null, $matsupfi);
        $supervisorsql = " AND a.idtbsupervisor = '$supEsc'";
    }

    if ($mattecfi !== '' && $mattecfi !== 'td') {
        $tecEsc = escapeSqlToAqui($conn ?? null, $mattecfi);
        $tecnicosql = " AND a.matricula = '$tecEsc'";
        $supervisorsql = '';
    }

    $sqlToAqui = "SELECT
                    a.matricula,
                    b.nome,
                    b.idtbempresa,
                    b.ccusto,
                    c.motivo,
                    c.obs,
                    TIME(c.hora) AS hora,
                    DATE(c.data) AS data,
                    c.endereco,
                    c.aceite,
                    c.dthoraaceite,
                    a.idtbsupervisor
                  FROM bdcorp.tbusuario a
                  JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
                  JOIN bdfrota.tbtoaqui c ON a.matricula = c.matricula
                  WHERE c.matricula <> ''
                    AND c.data >= '$dataIniEsc'
                    AND c.data <= '$dataFimEsc'
                    AND a.idtbsupervisor <> '0'
                    AND a.idtbsupervisor IS NOT NULL
                    $ccustosql
                    $filialsql
                    $empresasql
                    $coordenadorsql
                    $supervisorsql
                    $tecnicosql
                  ORDER BY c.hora";

    $resultado = app_query($sqlToAqui) or die(app_db_error());
    while ($row = app_fetch_array($resultado)) {
        if (!is_array($row)) {
            continue;
        }

        $matriculatec = trim((string)($row['matricula'] ?? ($row[0] ?? '')));
        $nometec = trim(normalizarTextoToAqui($row['nome'] ?? ($row[1] ?? '')));
        $ccustoRow = trim(normalizarTextoToAqui($row['ccusto'] ?? ($row[3] ?? '')));
        $motivoRow = trim(normalizarTextoToAqui($row['motivo'] ?? ($row[4] ?? '')));
        $obsRow = trim(normalizarTextoToAqui($row['obs'] ?? ($row[5] ?? '')));
        $horaRow = trim((string)($row['hora'] ?? ($row[6] ?? '')));
        $dataRow = trim((string)($row['data'] ?? ($row[7] ?? '')));
        $enderecoRow = trim(normalizarTextoToAqui($row['endereco'] ?? ($row[8] ?? '')));
        $aceiteVal = (string)($row['aceite'] ?? ($row[9] ?? ''));

        if ($aceiteVal === '1') {
            $aceitedesc = 'Aceito';
        } elseif ($aceiteVal === '2') {
            $aceitedesc = 'Não Aceito';
        } else {
            $aceitedesc = 'Não tratado';
        }

        $dthaceite = trim((string)($row['dthoraaceite'] ?? ($row[10] ?? '')));
        $idtbsupervisorf = trim((string)($row['idtbsupervisor'] ?? ($row[11] ?? '')));

        $nomesuptec = '';
        if ($idtbsupervisorf !== '') {
            $idSupEsc = escapeSqlToAqui($conn ?? null, $idtbsupervisorf);
            $sqlSupNome = "SELECT b.nome
                           FROM bdcorp.tbsupervisor a
                           JOIN bdcorp.tbfuncionario b ON b.matricula = a.matricula
                           WHERE a.idtbsupervisor = '$idSupEsc'
                           LIMIT 1";
            $resSupNome = app_query($sqlSupNome) or die(app_db_error());
            $rowSupNome = app_fetch_array($resSupNome);
            if (is_array($rowSupNome)) {
                $nomesuptec = trim(normalizarTextoToAqui($rowSupNome['nome'] ?? ($rowSupNome[0] ?? '')));
            }
        }

        $linhasToAqui[] = [
            'matricula'  => $matriculatec,
            'nome'       => $nometec,
            'supervisor' => $nomesuptec,
            'ccusto'     => $ccustoRow,
            'motivo'     => $motivoRow,
            'obs'        => $obsRow,
            'data_hora'  => trim($dataRow . ($horaRow !== '' ? ' ' . $horaRow : '')),
            'endereco'   => $enderecoRow,
            'aceite'     => $aceitedesc,
            'dthaceite'  => $dthaceite,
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
  <meta name="description" content="FFA Infraestrutura - Relatório Tô Aqui" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Relatório Tô Aqui! | Portal FFA</title>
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

    .table-toaqui {
      font-size: 0.84rem;
    }

    .table-toaqui th,
    .table-toaqui td {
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
                <i class="fas fa-location-dot me-2"></i>Relatório Tô Aqui!
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulta de registros, endereços e status de aceite por período e hierarquia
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
              <form action="./reltoaqui.php" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-3">
                  <label for="exampleInputDate1" class="form-label">Data Inicial <span class="text-danger">*</span></label>
                  <input
                    type="date"
                    class="form-control mobile-touch-input"
                    id="exampleInputDate1"
                    name="datai"
                    value="<?= htmlspecialchars($dataIniValida !== '' ? $dataIniValida : $dataInicialfi, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label for="exampleInputDate2" class="form-label">Data Final <span class="text-danger">*</span></label>
                  <input
                    type="date"
                    class="form-control mobile-touch-input"
                    id="exampleInputDate2"
                    name="dataf"
                    value="<?= htmlspecialchars($dataFimValida !== '' ? $dataFimValida : $dataFinalfi, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label for="ccusto" class="form-label">Centro de Custo</label>
                  <select class="form-select mobile-touch-input" name="ccusto" id="ccusto">
                    <option value="td" <?= ($ccustofi === 'td' || $ccustofi === '') ? 'selected' : '' ?>>Todos</option>
                    <?php foreach ($ccustosOpcoes as $ccOpt): ?>
                      <?php $selCc = ($ccOpt === $ccustofi) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($ccOpt, ENT_QUOTES, 'UTF-8') ?>" <?= $selCc ?>>
                        <?= htmlspecialchars($ccOpt, ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label for="filial" class="form-label">Filial</label>
                  <select class="form-select mobile-touch-input" name="filial" id="filial">
                    <option value="td" <?= ($filialfi === 'td' || $filialfi === '') ? 'selected' : '' ?>>Todos</option>
                    <?php foreach ($filiaisOpcoes as $filOpt): ?>
                      <?php $selFil = ($filOpt['value'] === $filialfi) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($filOpt['value'], ENT_QUOTES, 'UTF-8') ?>" <?= $selFil ?>>
                        <?= htmlspecialchars($filOpt['label'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label for="empresa" class="form-label">Empresa</label>
                  <select class="form-select mobile-touch-input" name="empresa" id="empresa">
                    <option value="td" <?= ($empresafi === 'td' || $empresafi === '') ? 'selected' : '' ?>>Todos</option>
                    <?php foreach ($empresasOpcoes as $empOpt): ?>
                      <?php $selEmp = ($empOpt['value'] === $empresafi) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($empOpt['value'], ENT_QUOTES, 'UTF-8') ?>" <?= $selEmp ?>>
                        <?= htmlspecialchars($empOpt['label'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label for="selectcoordenador" class="form-label">Coordenador</label>
                  <select class="form-select mobile-touch-input" name="coordenador" id="selectcoordenador">
                    <option value="td" id="coord-all" <?= ($coordenadorfi === 'td' || $coordenadorfi === '') ? 'selected' : '' ?>>Todos</option>
                    <?php foreach ($coordenadoresOpcoes as $coordOpt): ?>
                      <?php $selCoord = ($coordOpt['id'] === $coordenadorfi) ? 'selected' : ''; ?>
                      <option id="<?= htmlspecialchars($coordOpt['dom_id'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($coordOpt['id'], ENT_QUOTES, 'UTF-8') ?>" <?= $selCoord ?>>
                        <?= htmlspecialchars($coordOpt['nome'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label for="selectsupervisor" class="form-label">Supervisor</label>
                  <select class="form-select mobile-touch-input" name="matsupf" id="selectsupervisor">
                    <option value="td" id="sup-all" <?= ($matsupfi === 'td' || $matsupfi === '') ? 'selected' : '' ?>>Todos</option>
                    <?php foreach ($supervisoresOpcoes as $supOpt): ?>
                      <?php $selSup = ($supOpt['value'] === $matsupfi) ? 'selected' : ''; ?>
                      <option id="<?= htmlspecialchars($supOpt['dom_id'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($supOpt['value'], ENT_QUOTES, 'UTF-8') ?>" <?= $selSup ?>>
                        <?= htmlspecialchars($supOpt['nome'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label for="selecttecnico" class="form-label">Técnico</label>
                  <select class="form-select mobile-touch-input" name="mattecf" id="selecttecnico">
                    <option value="td" id="tec-all" <?= ($mattecfi === 'td' || $mattecfi === '') ? 'selected' : '' ?>>Todos</option>
                    <?php foreach ($tecnicosOpcoes as $tecOpt): ?>
                      <?php $selTec = ($tecOpt['value'] === $mattecfi) ? 'selected' : ''; ?>
                      <option id="<?= htmlspecialchars($tecOpt['dom_id'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($tecOpt['value'], ENT_QUOTES, 'UTF-8') ?>" <?= $selTec ?>>
                        <?= htmlspecialchars($tecOpt['nome'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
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

          <!-- Card Tabela e Exportação -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Registros Tô Aqui!
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($linhasToAqui) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-bordered table-hover table-toaqui align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Supervisor</th>
                      <th class="text-nowrap">Centro de Custo</th>
                      <th class="text-nowrap">Motivo</th>
                      <th class="text-nowrap">OBS</th>
                      <th class="text-nowrap">Data</th>
                      <th class="text-nowrap">Endereço</th>
                      <th class="text-nowrap">Aceite</th>
                      <th class="text-nowrap">Hora Aceite</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (!$filtroAtivo): ?>
                      <tr>
                        <td colspan="10" class="text-center py-4 text-muted">
                          <i class="fas fa-calendar-alt fa-lg mb-2 d-block"></i>
                          Selecione a <strong>Data Inicial</strong> e a <strong>Data Final</strong> e clique em <strong>Filtrar</strong>.
                        </td>
                      </tr>
                    <?php elseif (empty($linhasToAqui)): ?>
                      <tr>
                        <td colspan="10" class="text-center py-4 text-muted">
                          <i class="fas fa-info-circle fa-lg mb-2 d-block"></i>
                          Nenhum registro encontrado para o período e filtros selecionados.
                        </td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($linhasToAqui as $item): ?>
                        <?php
                        if ($item['aceite'] === 'Aceito') {
                            $badgeAceite = "<span class='badge bg-success'>Aceito</span>";
                        } elseif ($item['aceite'] === 'Não Aceito') {
                            $badgeAceite = "<span class='badge bg-danger'>Não Aceito</span>";
                        } else {
                            $badgeAceite = "<span class='badge bg-secondary'>Não tratado</span>";
                        }
                        ?>
                        <tr>
                          <td class="text-nowrap"><?= htmlspecialchars($item['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['supervisor'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($item['obs'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['data_hora'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($item['endereco'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= $badgeAceite ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['dthaceite'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>

              <form action="./control/gerarexceltoaqui.php" method="post" class="mt-4">
                <input type="hidden" name="datai" value="<?= htmlspecialchars($dataInicialfi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="dataf" value="<?= htmlspecialchars($dataFinalfi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="ccusto" value="<?= htmlspecialchars($ccustofi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="filial" value="<?= htmlspecialchars($filialfi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="empresa" value="<?= htmlspecialchars($empresafi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="coordenador" value="<?= htmlspecialchars($coordenadorfi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="matsupf" value="<?= htmlspecialchars($matsupfi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="mattecf" value="<?= htmlspecialchars($mattecfi, ENT_QUOTES, 'UTF-8') ?>" />
                <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                  <i class="fas fa-file-excel"></i>
                  <span>GERAR EXCEL</span>
                </button>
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
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const tabelaEl = document.getElementById('datatablesSimple');
      if (tabelaEl && typeof simpleDatatables !== 'undefined' && typeof simpleDatatables.DataTable === 'function') {
        new simpleDatatables.DataTable(tabelaEl);
      }

      const selectCoord = document.getElementById('selectcoordenador');
      const selectSup = document.getElementById('selectsupervisor');
      const selectTec = document.getElementById('selecttecnico');

      function filtrarCascata() {
        if (!selectCoord || !selectSup || !selectTec) return;

        const optCoord = selectCoord.options[selectCoord.selectedIndex];
        const optSup = selectSup.options[selectSup.selectedIndex];

        const coordDomId = optCoord ? optCoord.id : '';
        const supDomId = optSup ? optSup.id : '';

        const filtroCoordPrefix = (coordDomId && coordDomId !== 'coord-all') ? coordDomId : '';
        const filtroSupPrefix = (supDomId && supDomId !== 'sup-all') ? supDomId : '';

        for (let i = 0; i < selectSup.options.length; i++) {
          const op = selectSup.options[i];
          if (op.id === 'sup-all') {
            op.disabled = false;
            op.hidden = false;
            continue;
          }
          const matchCoord = !filtroCoordPrefix || op.id.startsWith(filtroCoordPrefix + '-');
          op.disabled = !matchCoord;
          op.hidden = !matchCoord;
        }

        const prefixoTec = filtroSupPrefix || filtroCoordPrefix;
        for (let j = 0; j < selectTec.options.length; j++) {
          const opTec = selectTec.options[j];
          if (opTec.id === 'tec-all') {
            opTec.disabled = false;
            opTec.hidden = false;
            continue;
          }
          const matchTec = !prefixoTec || opTec.id.startsWith(prefixoTec + '-');
          opTec.disabled = !matchTec;
          opTec.hidden = !matchTec;
        }
      }

      if (selectCoord) {
        selectCoord.addEventListener('change', filtrarCascata);
      }
      if (selectSup) {
        selectSup.addEventListener('change', filtrarCascata);
      }
    });
  </script>
</body>

</html>