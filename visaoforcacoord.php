<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$filial = $_SESSION['filial'] ?? '';

if ($perfil === null || $matricula === '') {
    echo "<script type='text/javascript'>alert('Você deve logar para ter acesso');window.location='index.php';</script>";
    exit;
}

if ((string)$perfil !== '2') {
    echo "<script type='text/javascript'>alert('Você não tem permissão');window.location='index.php';</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoVisaoForca($valor)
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

function escapeSqlVisaoForca($conn, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($conn, $str);
    }
    return addslashes($str);
}

function consultarSaldoCartaoTecnico($codemptec, $placa)
{
    $placaLimpa = strtoupper(trim((string)$placa));
    if ($placaLimpa === '' || $placaLimpa === 'SEM PLACA') {
        return '0,00';
    }

    $curl = curl_init();
    if (!$curl) {
        return '0,00';
    }

    if (false && (string)$codemptec === '2') { // Temporário: sempre TicketLog.
        $body = json_encode([
            'contratoCliente' => '524073',
            'numeroCartao'    => null,
            'placa'           => $placaLimpa,
        ]);

        curl_setopt_array($curl, [
            CURLOPT_URL            => 'https://kissapi.valecard.com.br/core/services/frotaCliente/buscarBasedeCartoes',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Basic NTI0MDczQHdlYlNlcnZpY2U6MDY5NDc=',
            ],
            CURLOPT_POSTFIELDS     => $body,
        ]);

        $rawResponse = curl_exec($curl);
        curl_close($curl);

        if ($rawResponse === false || $rawResponse === '') {
            return '0,00';
        }

        $result = json_decode($rawResponse);
        if (!is_array($result) && !is_object($result)) {
            return '0,00';
        }

        $saldoEncontrado = '0,00';
        foreach ($result as $itens) {
            if (!is_object($itens)) {
                continue;
            }
            $statusCartao = (string)($itens->statusCartao ?? '');
            if ($statusCartao === 'A') {
                $saldoRaw = (string)($itens->saldo ?? '0');
                $saldoNum = is_numeric($saldoRaw) ? (float)$saldoRaw : (float)str_replace(',', '.', $saldoRaw);
                $saldoEncontrado = number_format($saldoNum, 2, ',', '.');
                break;
            }
        }

        return $saldoEncontrado;
    }

    $body = json_encode([
        'codigoCliente'                     => 183062,
        'codigoProduto'                     => 4,
        'numeroCartao'                      => null,
        'especieCartao'                     => null,
        'numeroMatricula'                   => null,
        'nomeCompleto'                      => null,
        'placaVeiculo'                      => $placaLimpa,
        'numeroFrota'                       => null,
        'codigoTipoFrota'                   => null,
        'codigoFamiliaVeiculo'              => null,
        'codigoVeiculoModelo'               => null,
        'codigoCidade'                      => null,
        'codigoClienteTCVeiculoResponsavel' => null,
        'nomeResponsavel'                   => null,
        'codigoGrupo'                       => 4,
        'codigoTipoCombustivel'             => null,
        'informacoesAdicionais'             => [
            [
                'labelIA'     => null,
                'codigoIA'    => null,
                'descricaoIA' => null,
            ],
        ],
        'situacaoCartao'                    => 'T',
        'ordem'                             => 'C',
        'quebra'                            => null,
        'tipoMotorista'                     => null,
        'ativacao'                          => null,
        'tipoCartao'                        => null,
        'controlaHodometro'                 => null,
        'controlaHorimetro'                 => null,
        'situacaoVeiculo'                   => null,
        'trackOnLine'                       => null,
    ]);

    curl_setopt_array($curl, [
        CURLOPT_URL            => 'https://srv1.ticketlog.com.br/ticketlog-servicos/ebs/relatorioExtratoSimplificado/search',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_ENCODING       => '',
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Accept-Charset: utf-8',
            'Authorization: Basic W09wZXJhZG9yV2ViXWFwcDE4MzA2MjQyNDc6RFhYSm5WejA=',
        ],
        CURLOPT_POSTFIELDS     => $body,
    ]);

    $rawResponse = curl_exec($curl);
    curl_close($curl);

    if ($rawResponse === false || $rawResponse === '') {
        return '0,00';
    }

    $result = json_decode($rawResponse);
    if (!is_object($result) || !isset($result->itens) || !is_array($result->itens)) {
        return '0,00';
    }

    $saldoEncontrado = '0,00';
    foreach ($result->itens as $itens) {
        if (!is_object($itens)) {
            continue;
        }
        $situacao = (string)($itens->situacao ?? '');
        if ($situacao === 'A') {
            $saldoRaw = (string)($itens->saldo ?? '0');
            $saldoNum = is_numeric($saldoRaw) ? (float)$saldoRaw : (float)str_replace(',', '.', $saldoRaw);
            $saldoEncontrado = number_format($saldoNum, 2, ',', '.');
            break;
        }
    }

    return $saldoEncontrado;
}

$matriculaEsc = escapeSqlVisaoForca($conn ?? null, $matricula);

$sqlEmp = "SELECT codempresa FROM bdcorp.tbfuncionario WHERE matricula = '$matriculaEsc' LIMIT 1";
$resEmp = app_query($sqlEmp) or die(app_db_error());
$rowEmp = app_fetch_array($resEmp);
$codempresa = is_array($rowEmp) ? ($rowEmp['codempresa'] ?? ($rowEmp[0] ?? '')) : '';

// Saldo e dados do coordenador logado
$sqlCoord = "SELECT c.idtbcoordenador, c.matricula, c.idtbgerente, c.valor, f.nome
             FROM bdcorp.tbcoord c
             JOIN bdcorp.tbfuncionario f ON c.matricula = f.matricula
             WHERE c.matricula = '$matriculaEsc'
             LIMIT 1";
$resCoord = app_query($sqlCoord) or die(app_db_error());
$rowCoord = app_fetch_array($resCoord);

$idtbcoordenador = is_array($rowCoord) ? trim((string)($rowCoord['idtbcoordenador'] ?? ($rowCoord[0] ?? ''))) : '';
$matricula_coordenador = is_array($rowCoord) ? trim((string)($rowCoord['matricula'] ?? ($rowCoord[1] ?? $matricula))) : $matricula;
$idtbgerente = is_array($rowCoord) ? trim((string)($rowCoord['idtbgerente'] ?? ($rowCoord[2] ?? ''))) : '';
$saldo_coordenador = is_array($rowCoord) ? (float)($rowCoord['valor'] ?? ($rowCoord[3] ?? 0)) : 0.0;
$nome_coordenador = is_array($rowCoord)
    ? trim(normalizarTextoVisaoForca($rowCoord['nome'] ?? ($rowCoord[4] ?? $nome)))
    : trim(normalizarTextoVisaoForca($nome));

$idCoordEsc = escapeSqlVisaoForca($conn ?? null, $idtbcoordenador);

// Lista de supervisores ativos vinculados ao coordenador
$supervisores = [];
if ($idtbcoordenador !== '') {
    $sql_sup = "SELECT DISTINCT s.idtbsupervisor, s.matricula, f.nome, s.saldo
                FROM bdcorp.tbsupervisor s
                JOIN bdcorp.tbfuncionario f ON s.matricula = f.matricula
                WHERE s.idtbcoordenador = '$idCoordEsc'
                  AND UPPER(TRIM(f.status)) = 'ATIVO'
                ORDER BY f.nome ASC";
    $resultado_sup = app_query($sql_sup) or die(app_db_error());
    while ($row_sup = app_fetch_array($resultado_sup)) {
        if (!is_array($row_sup)) {
            continue;
        }
        $supervisores[] = [
            'idtbsupervisor' => trim((string)($row_sup['idtbsupervisor'] ?? ($row_sup[0] ?? ''))),
            'matricula'      => trim((string)($row_sup['matricula'] ?? ($row_sup[1] ?? ''))),
            'nome'           => trim(normalizarTextoVisaoForca($row_sup['nome'] ?? ($row_sup[2] ?? ''))),
            'saldo'          => (float)($row_sup['saldo'] ?? ($row_sup[3] ?? 0)),
        ];
    }
}

$supervisor_selecionado = isset($_GET['supervisor']) ? trim((string)$_GET['supervisor']) : '';
$supervisorInfo = null;
$tecnicosSupervisor = [];

if ($supervisor_selecionado !== '' && $idtbcoordenador !== '') {
    $supSelEsc = escapeSqlVisaoForca($conn ?? null, $supervisor_selecionado);
    $sql_sup_info = "SELECT s.matricula, f.nome, s.saldo, v.placa
                     FROM bdcorp.tbsupervisor s
                     JOIN bdcorp.tbfuncionario f ON s.matricula = f.matricula
                     LEFT JOIN bdfrota.tbveiculo v ON f.matricula = v.matcond
                     WHERE s.idtbsupervisor = '$supSelEsc'
                       AND s.idtbcoordenador = '$idCoordEsc'
                       AND UPPER(TRIM(f.status)) = 'ATIVO'
                     LIMIT 1";
    $resultado_sup_info = app_query($sql_sup_info) or die(app_db_error());
    $row_sup_info = app_fetch_array($resultado_sup_info);

    if (is_array($row_sup_info)) {
        $placaSupRaw = trim(normalizarTextoVisaoForca($row_sup_info['placa'] ?? ($row_sup_info[3] ?? '')));
        $supervisorInfo = [
            'matricula' => trim((string)($row_sup_info['matricula'] ?? ($row_sup_info[0] ?? ''))),
            'nome'      => trim(normalizarTextoVisaoForca($row_sup_info['nome'] ?? ($row_sup_info[1] ?? ''))),
            'saldo'     => (float)($row_sup_info['saldo'] ?? ($row_sup_info[2] ?? 0)),
            'placa'     => $placaSupRaw !== '' ? $placaSupRaw : 'Sem placa',
        ];

        $sqlTecnicos = "SELECT DISTINCT
                            a.matricula,
                            b.nome,
                            b.codempresa,
                            a.perfil
                        FROM bdcorp.tbusuario a
                        JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
                        LEFT JOIN bdfrota.tbcondutor c ON a.matricula = c.matricula
                        WHERE a.idtbsupervisor = '$supSelEsc'
                          AND a.perfil = 0
                          AND UPPER(TRIM(b.status)) = 'ATIVO'
                        ORDER BY b.nome ASC";
        $resTecnicos = app_query($sqlTecnicos) or die(app_db_error());

        while ($rowTec = app_fetch_array($resTecnicos)) {
            if (!is_array($rowTec)) {
                continue;
            }
            $matriculatec = trim((string)($rowTec['matricula'] ?? ($rowTec[0] ?? '')));
            $nometec = trim(normalizarTextoVisaoForca($rowTec['nome'] ?? ($rowTec[1] ?? '')));
            $codemptec = trim((string)($rowTec['codempresa'] ?? ($rowTec[2] ?? '')));
            $perfiltec = (int)($rowTec['perfil'] ?? ($rowTec[3] ?? 0));

            if ($perfiltec === 0) {
                $cargotec = 'Técnico';
            } elseif ($perfiltec === 1) {
                $cargotec = 'Supervisor';
            } else {
                $cargotec = 'Outro';
            }

            $matTecEsc = escapeSqlVisaoForca($conn ?? null, $matriculatec);

            $sqlSaldoTec = "SELECT totalextra, idtbsaldo
                            FROM bdfrota.tbsaldo
                            WHERE matricula = '$matTecEsc'
                            ORDER BY data DESC
                            LIMIT 1";
            $resSaldoTec = app_query($sqlSaldoTec) or die(app_db_error());
            $rowSaldoTec = app_fetch_array($resSaldoTec);
            $totalextraNum = is_array($rowSaldoTec) ? (float)($rowSaldoTec['totalextra'] ?? ($rowSaldoTec[0] ?? 0)) : 0.0;
            $totalextraFmt = 'R$ ' . number_format($totalextraNum, 2, ',', '.');

            $sqlVeicTec = "SELECT placa FROM bdfrota.tbveiculo WHERE matcond = '$matTecEsc' LIMIT 1";
            $resVeicTec = app_query($sqlVeicTec) or die(app_db_error());
            $rowVeicTec = app_fetch_array($resVeicTec);

            if (is_array($rowVeicTec) && trim((string)($rowVeicTec['placa'] ?? ($rowVeicTec[0] ?? ''))) !== '') {
                $placaTec = strtoupper(trim(normalizarTextoVisaoForca($rowVeicTec['placa'] ?? ($rowVeicTec[0] ?? ''))));
                $saldocartaoFmt = consultarSaldoCartaoTecnico($codemptec, $placaTec);
            } else {
                $placaTec = 'Sem placa';
                $saldocartaoFmt = '0,00';
            }

            $tecnicosSupervisor[] = [
                'matricula'   => $matriculatec,
                'nome'        => $nometec,
                'cargo'       => $cargotec,
                'placa'       => $placaTec,
                'saldocartao' => $saldocartaoFmt,
                'totalextra'  => $totalextraFmt,
            ];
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
  <meta name="description" content="FFA Infraestrutura - Visão Força" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Visão Força | Portal FFA</title>
  <link href="src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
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
    .row > [class*="col-"] {
      min-width: 0;
      box-sizing: border-box;
    }

    .page-wrapper {
      width: 100%;
      max-width: 1320px;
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
      font-size: 0.92rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
    }

    .table-portal {
      font-size: 0.88rem;
      width: 100% !important;
    }

    .table-portal th,
    .table-portal td {
      vertical-align: middle;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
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
                <i class="fas fa-sitemap me-2"></i>Visão Força
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Acompanhamento de supervisores, técnicos vinculados e saldos de combustível
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill fs-6 shadow-sm">
                <i class="fas fa-wallet text-success me-1"></i>
                Saldo Coordenador: <strong>R$ <?= number_format($saldo_coordenador, 2, ',', '.') ?></strong>
              </span>
            </div>
          </div>

          <!-- Card Informações do Coordenador -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-user-tie me-2 text-primary"></i>Informações do Coordenador
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table class="table table-bordered table-portal mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome do Coordenador</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td class="text-nowrap"><?= htmlspecialchars($matricula_coordenador, ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-nowrap"><?= htmlspecialchars($nome_coordenador, ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Card Seletor de Supervisor -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Selecionar Supervisor
            </div>
            <div class="card-body p-3 p-md-4">
              <form method="GET" action="">
                <div class="row g-3 align-items-end">
                  <div class="col-12 col-md-8">
                    <label for="supervisorSelect" class="form-label">Supervisor:</label>
                    <select class="form-select mobile-touch-input" id="supervisorSelect" name="supervisor">
                      <option value="">Selecione um supervisor...</option>
                      <?php foreach ($supervisores as $supItem): ?>
                        <?php
                        $idSupSafe = htmlspecialchars($supItem['idtbsupervisor'], ENT_QUOTES, 'UTF-8');
                        $matSupSafe = htmlspecialchars($supItem['matricula'], ENT_QUOTES, 'UTF-8');
                        $nomeSupSafe = htmlspecialchars($supItem['nome'], ENT_QUOTES, 'UTF-8');
                        $saldoSupAttr = htmlspecialchars((string)$supItem['saldo'], ENT_QUOTES, 'UTF-8');
                        $selectedAttr = ($supervisor_selecionado === $supItem['idtbsupervisor']) ? 'selected' : '';
                        ?>
                        <option value="<?= $idSupSafe ?>" data-matricula="<?= $matSupSafe ?>" data-saldo="<?= $saldoSupAttr ?>" <?= $selectedAttr ?>>
                          <?= $nomeSupSafe ?> (Mat: <?= $matSupSafe ?>)
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-12 col-md-4">
                    <button type="submit" class="btn btn-primary mobile-touch-btn w-100 shadow-sm">
                      <i class="fas fa-search"></i>
                      <span>Visualizar Técnicos</span>
                    </button>
                  </div>
                </div>
              </form>
            </div>
          </div>

          <?php if ($supervisorInfo !== null): ?>
            <!-- Card Informações do Supervisor Selecionado -->
            <div class="card card-custom mb-4">
              <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
                <i class="fas fa-user-check me-2 text-success"></i>Informações do Supervisor Selecionado
              </div>
              <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                  <table class="table table-bordered table-portal mb-0">
                    <thead class="table-light">
                      <tr>
                        <th class="text-nowrap">Matrícula</th>
                        <th class="text-nowrap">Nome do Supervisor</th>
                        <th class="text-nowrap">Placa</th>
                        <th class="text-nowrap">Saldo</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($supervisorInfo['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($supervisorInfo['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($supervisorInfo['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap">R$ <?= number_format($supervisorInfo['saldo'], 2, ',', '.') ?></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <!-- Card Técnicos Vinculados -->
            <div class="card card-custom mb-4">
              <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
                <i class="fas fa-users me-2 text-warning"></i>Técnicos Vinculados ao Supervisor: <?= htmlspecialchars($supervisorInfo['nome'], ENT_QUOTES, 'UTF-8') ?>
              </div>
              <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                  <table id="tabelaTecnicosForca" class="table table-striped table-bordered table-portal align-middle mb-0">
                    <thead class="table-light">
                      <tr>
                        <th class="text-nowrap">Matrícula</th>
                        <th class="text-nowrap">Nome do Técnico</th>
                        <th class="text-nowrap">Cargo</th>
                        <th class="text-nowrap">Placa</th>
                        <th class="text-nowrap">Saldo Cartão</th>
                        <th class="text-nowrap">Total Orçamento</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($tecnicosSupervisor as $tec): ?>
                        <tr>
                          <td class="text-nowrap"><?= htmlspecialchars($tec['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($tec['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($tec['cargo'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($tec['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap">R$ <?= htmlspecialchars($tec['saldocartao'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($tec['totalextra'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          <?php elseif ($supervisor_selecionado !== ''): ?>
            <div class="alert alert-warning d-flex align-items-center gap-2 mb-4" role="alert">
              <i class="fas fa-exclamation-triangle"></i>
              <span>Supervisor não encontrado ou não vinculado à sua coordenação.</span>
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

  <script>
    $(document).ready(function () {
      if ($.fn.DataTable && $('#tabelaTecnicosForca').length) {
        $('#tabelaTecnicosForca').DataTable({
          scrollX: true,
          order: [[1, 'asc']],
          language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.1/i18n/pt-BR.json',
            emptyTable: 'Sem técnicos vinculados para este supervisor'
          }
        });
      }
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
</body>

</html>