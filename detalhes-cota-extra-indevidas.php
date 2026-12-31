<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

function normalizarTextoCotaIndevida($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = function_exists('app_latin1_to_utf8')
        ? app_latin1_to_utf8((string)$valor)
        : (string)$valor;

    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
    }

    return $texto;
}

function escapeSqlCotaIndevida($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryCotaIndevida($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaCotaIndevida($resultado, $modo = null)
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

function formatarDataHoraCotaIndevida($valorData)
{
    $limpa = trim((string)$valorData);
    if ($limpa === '' || strpos($limpa, '0000-00-00') === 0) {
        return ['texto' => '-', 'sort' => '00000000000000'];
    }

    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $limpa);
    if (!$dt) {
        try {
            $dt = new DateTime($limpa);
        } catch (Throwable $e) {
            return ['texto' => $limpa, 'sort' => '00000000000000'];
        }
    }

    return [
        'texto' => $dt->format('d/m/Y H:i:s'),
        'sort'  => $dt->format('YmdHis'),
    ];
}

function formatarMoedaBrCotaIndevida($valor)
{
    $num = is_numeric($valor) ? (float)$valor : (float)str_replace(',', '.', (string)$valor);
    return 'R$ ' . number_format($num, 2, ',', '.');
}

$nome = normalizarTextoCotaIndevida($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoCotaIndevida($_SESSION['usuario'] ?? '');
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null) {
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

$diaiRaw = isset($_POST['diai']) ? trim((string)$_POST['diai']) : '';
$diai = '';
$diaf = '';

if ($diaiRaw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $diaiRaw)) {
    $dtVal = DateTime::createFromFormat('Y-m-d', $diaiRaw);
    if ($dtVal && $dtVal->format('Y-m-d') === $diaiRaw) {
        $diai = $diaiRaw;
        $datetime = clone $dtVal;
        $datetime->setISODate((int)$datetime->format('Y'), (int)$datetime->format('W'), 7);
        $diaf = $datetime->format('Y-m-d');
    }
}

$matsup = isset($_POST['matsupf']) ? trim((string)$_POST['matsupf']) : '';

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? null);

$ultimaAtualizacaoTexto = 'Sem registros válidos na base.';
$periodoRecenteTexto = '';
$diaiUltimaAlteracao = '';

$sqlUltimoRegistro = "SELECT dataaceite, data
                        FROM bdfrota.tbcotaextraac
                        WHERE cota_validade = '1'
                        ORDER BY id DESC
                        LIMIT 1";
$resultadoUltimoRegistro = executarQueryCotaIndevida($dbLink, $sqlUltimoRegistro);

if ($resultadoUltimoRegistro) {
    $rowUltimoRegistro = buscarLinhaCotaIndevida($resultadoUltimoRegistro, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null);
    if (is_array($rowUltimoRegistro)) {
        $dataBaseUltimoRegistro = '';
        if (!empty($rowUltimoRegistro['dataaceite'])) {
            $dataBaseUltimoRegistro = (string)$rowUltimoRegistro['dataaceite'];
        } elseif (!empty($rowUltimoRegistro['data'])) {
            $dataBaseUltimoRegistro = (string)$rowUltimoRegistro['data'];
        }

        if ($dataBaseUltimoRegistro !== '') {
            try {
                $dataUltimoRegistro = new DateTime($dataBaseUltimoRegistro);
                $ultimaAtualizacaoTexto = $dataUltimoRegistro->format('d/m/Y');

                $inicioSemanaRecente = clone $dataUltimoRegistro;
                $inicioSemanaRecente->modify('monday this week');
                $diaiUltimaAlteracao = $inicioSemanaRecente->format('Y-m-d');

                $fimSemanaRecente = clone $inicioSemanaRecente;
                $fimSemanaRecente->modify('+6 days');

                $periodoRecenteTexto = $inicioSemanaRecente->format('d/m/Y') . ' a ' . $fimSemanaRecente->format('d/m/Y');
            } catch (Throwable $e) {
                $ultimaAtualizacaoTexto = 'Registro encontrado, mas data inválida para exibição.';
            }
        }
    }
}

$registros = [];
$exportacaoExcel = [];

if ($diai !== '' && $diaf !== '') {
    $diaiInicioEsc = escapeSqlCotaIndevida($dbLink, $diai . ' 00:00:00');
    $diafFimEsc = escapeSqlCotaIndevida($dbLink, $diaf . ' 23:59:59');

    $sql = "SELECT matricula,
                   ROUND(orcsemanal, 2) AS orcsemanal,
                   ROUND(kmproj, 0) AS kmproj,
                   ROUND(kmos, 0) AS kmos,
                   gps,
                   sldcartao,
                   totalextra,
                   data,
                   justificativa,
                   valor,
                   valorinserido,
                   dataaceite,
                   matsup,
                   justsup,
                   qtdgasta,
                   qtdretirada,
                   ROUND(kmprojatual, 0) AS kmprojatual,
                   ROUND(orcsematual, 2) AS orcsematual,
                   id
            FROM bdfrota.tbcotaextraac
            WHERE dataaceite >= '$diaiInicioEsc'
              AND dataaceite <= '$diafFimEsc'
              AND cota_validade = '1'
            ORDER BY data ASC";

    $resultado = executarQueryCotaIndevida($dbLink, $sql);

    $veiculosPorMat = [];
    $resVeic = executarQueryCotaIndevida($dbLink, "SELECT matcond, placa FROM bdfrota.tbveiculo WHERE matcond <> ''");
    if ($resVeic) {
        while ($rv = buscarLinhaCotaIndevida($resVeic, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($rv) && !empty($rv['matcond'])) {
                $veiculosPorMat[(string)$rv['matcond']] = trim(normalizarTextoCotaIndevida($rv['placa'] ?? ''));
            }
        }
    }

    $funcsPorMat = [];
    $resFunc = executarQueryCotaIndevida($dbLink, "SELECT matricula, nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula <> ''");
    if ($resFunc) {
        while ($rf = buscarLinhaCotaIndevida($resFunc, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($rf) && !empty($rf['matricula'])) {
                $funcsPorMat[(string)$rf['matricula']] = [
                    'nome'   => trim(normalizarTextoCotaIndevida($rf['nome'] ?? '')),
                    'ccusto' => trim(normalizarTextoCotaIndevida($rf['ccusto'] ?? '')),
                ];
            }
        }
    }

    $supsPorMat = [];
    $resSup = executarQueryCotaIndevida($dbLink, "SELECT matricula, nome FROM bdcorp.tbusuario WHERE matricula <> ''");
    if ($resSup) {
        while ($rs = buscarLinhaCotaIndevida($resSup, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($rs) && !empty($rs['matricula'])) {
                $supsPorMat[(string)$rs['matricula']] = trim(normalizarTextoCotaIndevida($rs['nome'] ?? ''));
            }
        }
    }

    $remPosPorMat = [];
    $resRemPos = executarQueryCotaIndevida(
        $dbLink,
        "SELECT matricula, SUM(valor) AS total
         FROM bdfrota.tbremanejamento
         WHERE data_e_hora BETWEEN '$diaiInicioEsc' AND '$diafFimEsc'
           AND tipo = 1
         GROUP BY matricula"
    );
    if ($resRemPos) {
        while ($rp = buscarLinhaCotaIndevida($resRemPos, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($rp) && !empty($rp['matricula'])) {
                $remPosPorMat[(string)$rp['matricula']] = (float)($rp['total'] ?? 0);
            }
        }
    }

    $remNegPorMat = [];
    $resRemNeg = executarQueryCotaIndevida(
        $dbLink,
        "SELECT matricula, SUM(valor) AS total
         FROM bdfrota.tbremanejamento
         WHERE data_e_hora BETWEEN '$diaiInicioEsc' AND '$diafFimEsc'
           AND tipo = 0
         GROUP BY matricula"
    );
    if ($resRemNeg) {
        while ($rn = buscarLinhaCotaIndevida($resRemNeg, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($rn) && !empty($rn['matricula'])) {
                $remNegPorMat[(string)$rn['matricula']] = (float)($rn['total'] ?? 0);
            }
        }
    }

    $fundoFrotaPorMat = [];
    $resFundo = executarQueryCotaIndevida(
        $dbLink,
        "SELECT matricula, SUM(valor) AS total
         FROM bdfrota.tbremanejamento
         WHERE data_e_hora BETWEEN '$diaiInicioEsc' AND '$diafFimEsc'
           AND tipo = 1
           AND perfil_autor = 4
         GROUP BY matricula"
    );
    if ($resFundo) {
        while ($rfd = buscarLinhaCotaIndevida($resFundo, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($rfd) && !empty($rfd['matricula'])) {
                $fundoFrotaPorMat[(string)$rfd['matricula']] = (float)($rfd['total'] ?? 0);
            }
        }
    }

    if ($resultado) {
        while ($row = buscarLinhaCotaIndevida($resultado, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (!is_array($row)) {
                continue;
            }

            $mattec = trim(normalizarTextoCotaIndevida($row['matricula'] ?? ''));
            $orcsemanal = $row['orcsemanal'] ?? 0;
            $kmproj = $row['kmproj'] ?? 0;
            $kmos = $row['kmos'] ?? 0;
            $sldcartao = $row['sldcartao'] ?? 0;
            $dataPedidoRaw = (string)($row['data'] ?? '');
            $justificativa = trim(normalizarTextoCotaIndevida($row['justificativa'] ?? ''));
            $valorPedido = $row['valor'] ?? 0;
            $valorInserido = $row['valorinserido'] ?? 0;
            $dataAceiteRaw = (string)($row['dataaceite'] ?? '');
            $matsupRow = trim((string)($row['matsup'] ?? ''));
            $justsup = trim(normalizarTextoCotaIndevida($row['justsup'] ?? ''));
            $kmprojatual = $row['kmprojatual'] ?? 0;
            $orcsematual = $row['orcsematual'] ?? 0;
            $idRow = (int)($row['id'] ?? 0);

            $dataPedidoInfo = formatarDataHoraCotaIndevida($dataPedidoRaw);
            $dataAceiteInfo = formatarDataHoraCotaIndevida($dataAceiteRaw);

            $placa = $veiculosPorMat[$mattec] ?? '';
            $nometec = $funcsPorMat[$mattec]['nome'] ?? '';
            $ccusto = $funcsPorMat[$mattec]['ccusto'] ?? '';
            $nomesup = $supsPorMat[$matsupRow] ?? '';

            $remPos = $remPosPorMat[$mattec] ?? 0.0;
            $remNeg = $remNegPorMat[$mattec] ?? 0.0;
            $saldoremanej = $remPos - $remNeg;
            $ffrota = $fundoFrotaPorMat[$mattec] ?? 0.0;

            $kmProjFmt = ((int)$kmproj) . ' km';
            $kmProjAtualFmt = ((int)$kmprojatual) . ' km';
            $kmOsFmt = ((int)$kmos) . ' km';
            $orcSemFmt = formatarMoedaBrCotaIndevida($orcsemanal);
            $orcSemAtualFmt = formatarMoedaBrCotaIndevida($orcsematual);
            $saldoRemanejFmt = formatarMoedaBrCotaIndevida($saldoremanej);
            $fundoFrotaFmt = formatarMoedaBrCotaIndevida($ffrota);
            $sldCartaoFmt = formatarMoedaBrCotaIndevida($sldcartao);
            $valorPedidoFmt = formatarMoedaBrCotaIndevida($valorPedido);
            $valorInseridoFmt = formatarMoedaBrCotaIndevida($valorInserido);

            $registros[] = [
                'id'               => $idRow,
                'matricula'        => $mattec,
                'nome'             => $nometec,
                'ccusto'           => $ccusto,
                'placa'            => $placa,
                'supervisor'       => $nomesup,
                'kmproj_inicial'   => $kmProjFmt,
                'kmproj_atual'     => $kmProjAtualFmt,
                'km_os'            => $kmOsFmt,
                'orc_inicial'      => $orcSemFmt,
                'orc_atual'        => $orcSemAtualFmt,
                'sld_remanejamento'=> $saldoRemanejFmt,
                'fundo_frota'      => $fundoFrotaFmt,
                'sld_cartao'       => $sldCartaoFmt,
                'data_pedido'      => $dataPedidoInfo['texto'],
                'data_pedido_sort' => $dataPedidoInfo['sort'],
                'justificativa'    => $justificativa,
                'valor_pedido'     => $valorPedidoFmt,
                'valor_inserido'   => $valorInseridoFmt,
                'just_supervisor'  => $justsup,
                'data_aceite'      => $dataAceiteInfo['texto'],
                'data_aceite_sort' => $dataAceiteInfo['sort'],
            ];

            $exportacaoExcel[] = [
                'Matricula'             => $mattec,
                'Nome'                  => $nometec,
                'Centro de Custo'       => $ccusto,
                'Placa'                 => $placa,
                'Supervisor'            => $nomesup,
                'Km Proj. Inicial'      => $kmProjFmt,
                'Km Proj. Atual'        => $kmProjAtualFmt,
                'KM OS'                 => $kmOsFmt,
                'Orc. Inicial'          => $orcSemFmt,
                'Orc. Atual'            => $orcSemAtualFmt,
                'Sld. Remanejamento'    => $saldoRemanejFmt,
                'Fundo Frota'           => $fundoFrotaFmt,
                'Sld. Cartão'           => $sldCartaoFmt,
                'Data Pedido'           => $dataPedidoInfo['texto'],
                'Justificativa Técnico' => $justificativa,
                'Valor Pedido'          => $valorPedidoFmt,
                'Valor Inserido'        => $valorInseridoFmt,
                'Just. Supervisor'      => $justsup,
                'Data Aceito'           => $dataAceiteInfo['texto'],
            ];
        }
    }
}

$hoje = time();
$diaSemanaHoje = (int)date('w', $hoje);
$segundaAtual = ($diaSemanaHoje === 1) ? $hoje : strtotime('last Monday', $hoje);
$opcoesSemanas = [];
for ($i = 0; $i < 4; $i++) {
    $dataval = date('Y-m-d', $segundaAtual);
    $opcoesSemanas[] = [
        'valor' => $dataval,
        'texto' => date('d/m/Y', strtotime($dataval)),
    ];
    $segundaAtual = strtotime('-7 days', $segundaAtual);
}

$valoresSemanas = array_column($opcoesSemanas, 'valor');
$incluirOpcaoRecente = ($diaiUltimaAlteracao !== '' && !in_array($diaiUltimaAlteracao, $valoresSemanas, true));
$textoOpcaoRecente = $periodoRecenteTexto !== ''
    ? $periodoRecenteTexto
    : ($diaiUltimaAlteracao !== '' ? date('d/m/Y', strtotime($diaiUltimaAlteracao)) : '');
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Relatório Cotas Extra Indevidas" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>Relatório Cotas Extra Indevidas | Portal FFA</title>

  <link href="src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.datatables.net/2.0.3/css/dataTables.dataTables.css" />
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.1/css/buttons.dataTables.css" />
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
      font-size: 0.88rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
    }

    .acoes-detalhe-grid {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 0.5rem;
    }

    .table-cotas-indevidas {
      font-size: 0.82rem;
    }

    .table-cotas-indevidas th,
    .table-cotas-indevidas td {
      vertical-align: middle;
    }

    input[type="radio"].radio-selecao {
      width: 18px;
      height: 18px;
      cursor: pointer;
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

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
  <?php include "menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-file-invoice-dollar me-2"></i>Relatório Cotas Extra Indevidas
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Análise semanal de cotas extras aceitas e conferência de rotas, escalas e saldos
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarCotasIndevidasExcel()">
                <i class="fas fa-file-excel"></i>
                <span>Exportar Excel</span>
              </button>
              <a href="./dashboard.php" class="btn btn-light mobile-touch-btn px-4">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Voltar para Dashboard</span>
              </a>
            </div>
          </div>

          <!-- Aviso de Último Registro -->
          <div class="alert alert-info py-2 px-3 mb-3 mb-md-4 d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-2" role="alert">
            <i class="fas fa-info-circle mt-1 mt-sm-0"></i>
            <div>
              <strong>Último registro de Cota Extra Indevida:</strong>
              <?= htmlspecialchars($ultimaAtualizacaoTexto, ENT_QUOTES, 'UTF-8') ?>
              <?php if ($periodoRecenteTexto !== ''): ?>
                <span class="mx-1">|</span>
                <strong>Período:</strong> <?= htmlspecialchars($periodoRecenteTexto, ENT_QUOTES, 'UTF-8') ?>
              <?php endif; ?>
            </div>
          </div>

          <!-- Card Filtro por Semana -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Selecione a Data
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="./detalhes-cota-extra-indevidas.php" method="post" class="row g-3 align-items-end">
                <?php if ($matsup !== ''): ?>
                  <input type="hidden" name="matsupf" value="<?= htmlspecialchars($matsup, ENT_QUOTES, 'UTF-8') ?>" />
                <?php endif; ?>

                <div class="col-12 col-md-6">
                  <label class="form-label" for="diai">
                    Semana (Segunda-feira) <span class="text-danger">*</span>
                  </label>
                  <select class="form-select mobile-touch-input" name="diai" id="diai" required>
                    <option value="">Selecione a data</option>
                    <?php foreach ($opcoesSemanas as $semana): ?>
                      <?php $valEsc = htmlspecialchars($semana['valor'], ENT_QUOTES, 'UTF-8'); ?>
                      <option value="<?= $valEsc ?>" <?= ($diai === $semana['valor']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($semana['texto'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                    <?php if ($incluirOpcaoRecente): ?>
                      <?php $recEsc = htmlspecialchars($diaiUltimaAlteracao, ENT_QUOTES, 'UTF-8'); ?>
                      <option value="<?= $recEsc ?>" <?= ($diai === $diaiUltimaAlteracao) ? 'selected' : '' ?>>
                        Período mais recente: <?= htmlspecialchars($textoOpcaoRecente, ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endif; ?>
                  </select>
                </div>

                <div class="col-12 col-md-3">
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Card Ações de Detalhamento -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-tools me-2 text-primary"></i>Conferência do Registro Selecionado
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="acoes-detalhe-grid" role="group" aria-label="Grupo de Botões">
                <button type="button" class="btn btn-primary mobile-touch-btn px-3" onclick="abrirDetalhePedido('../detalhes-kmoscotaind.php', false)">
                  <i class="fas fa-route"></i>
                  <span>Rota OS</span>
                </button>
                <button type="button" class="btn btn-secondary mobile-touch-btn px-3" onclick="abrirDetalhePedido('./gerarelgpsrodado.php', true)">
                  <i class="fas fa-location-dot"></i>
                  <span>Rota GPS</span>
                </button>
                <button type="button" class="btn btn-success mobile-touch-btn px-3" onclick="abrirDetalhePedido('../detalhes-endcasa.php', false)">
                  <i class="fas fa-house-user"></i>
                  <span>Endereço Aniel</span>
                </button>
                <button type="button" class="btn btn-danger mobile-touch-btn px-3" onclick="abrirDetalhePedido('../detalhes-foraescalacotaind.php', false)">
                  <i class="fas fa-calendar-xmark"></i>
                  <span>Fora Escala</span>
                </button>
                <button type="button" class="btn btn-warning mobile-touch-btn px-3 text-dark" onclick="abrirDetalhePedido('../detalhes-forahorariocotaind.php', false)">
                  <i class="fas fa-clock"></i>
                  <span>Fora Horário</span>
                </button>
                <button type="button" class="btn btn-info mobile-touch-btn px-3 text-dark" onclick="abrirDetalhePedido('../detalhes-extratokmproj.php', false)">
                  <i class="fas fa-list-ol"></i>
                  <span>Extrato KM Proj</span>
                </button>
                <button type="button" class="btn btn-light border mobile-touch-btn px-3" onclick="abrirDetalhePedido('../detalhes-enderecoforatoa.php', false)">
                  <i class="fas fa-map-pin"></i>
                  <span>Outras Atividades</span>
                </button>
              </div>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Registros de Cota Extra Indevida
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registros) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-striped table-bordered table-hover table-cotas-indevidas align-middle mb-0 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-center text-nowrap">Sel.</th>
                      <th class="text-nowrap">Matricula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Centro de Custo</th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Supervisor</th>
                      <th class="text-nowrap">Km Proj. Inicial</th>
                      <th class="text-nowrap">Km Proj. Atual</th>
                      <th class="text-nowrap">KM OS</th>
                      <th class="text-nowrap">Orc. Inicial</th>
                      <th class="text-nowrap">Orc. Atual</th>
                      <th class="text-nowrap">Sld. Remanejamento</th>
                      <th class="text-nowrap">Fundo Frota</th>
                      <th class="text-nowrap">Sld. Cartão</th>
                      <th class="text-nowrap">Data Pedido</th>
                      <th class="text-nowrap">Justificativa Técnico</th>
                      <th class="text-nowrap">Valor Pedido</th>
                      <th class="text-nowrap">Valor Inserido</th>
                      <th class="text-nowrap">Just. Supervisor</th>
                      <th class="text-nowrap">Data Aceito</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($registros as $item): ?>
                      <?php $idSafe = htmlspecialchars((string)$item['id'], ENT_QUOTES, 'UTF-8'); ?>
                      <tr>
                        <td class="text-center">
                          <input
                            type="radio"
                            class="radio-selecao"
                            name="idtbpedido"
                            id="pedido_<?= $idSafe ?>"
                            value="<?= $idSafe ?>"
                          />
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['supervisor'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['kmproj_inicial'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['kmproj_atual'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['km_os'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['orc_inicial'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['orc_atual'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['sld_remanejamento'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['fundo_frota'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['sld_cartao'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap" data-order="<?= htmlspecialchars($item['data_pedido_sort'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($item['data_pedido'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td><?= htmlspecialchars($item['justificativa'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['valor_pedido'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['valor_inserido'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($item['just_supervisor'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap" data-order="<?= htmlspecialchars($item['data_aceite_sort'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($item['data_aceite'], ENT_QUOTES, 'UTF-8') ?>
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

  <script src="https://code.jquery.com/jquery-3.7.1.js" crossorigin="anonymous"></script>
  <script src="https://cdn.datatables.net/2.0.3/js/dataTables.js" crossorigin="anonymous"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/dataTables.buttons.js" crossorigin="anonymous"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.dataTables.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js" crossorigin="anonymous"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.html5.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.print.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>

  <script type="text/javascript">
    const DADOS_EXCEL_COTAS_INDEVIDAS = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const DATA_INICIO_FILTRO = <?= json_encode($diai, JSON_UNESCAPED_UNICODE) ?>;
    const DATA_FIM_FILTRO = <?= json_encode($diaf, JSON_UNESCAPED_UNICODE) ?>;

    $(document).ready(function () {
      new DataTable('#datatablesSimple', {
        order: [[14, 'asc']],
        language: {
          decimal: '',
          emptyTable: 'Nada para exibir',
          info: 'Mostrando de _START_ até _END_ de _TOTAL_ registros',
          infoEmpty: 'Exibindo página 0 de 0 de 0 registros',
          infoFiltered: '(filtrado do total de _MAX_ registros)',
          infoPostFix: '',
          thousands: '.',
          lengthMenu: 'Exibir _MENU_ registros',
          loadingRecords: 'Carregando...',
          processing: 'Processando...',
          search: 'Buscar:',
          zeroRecords: 'Nenhum resultado encontrado',
          paginate: {
            first: 'Primeira',
            last: 'Última',
            next: 'Próxima',
            previous: 'Anterior'
          }
        },
        lengthMenu: [
          [10, 25, 50, 100, -1],
          [10, 25, 50, 100, 'Todos']
        ],
        pageLength: 25
      });
    });

    function obterPedidoSelecionado() {
      const marcado = document.querySelector('input[name="idtbpedido"]:checked');
      return marcado ? marcado.value : '';
    }

    function abrirDetalhePedido(url, exibirAvisoAguarde) {
      const idSelecionado = obterPedidoSelecionado();
      if (!idSelecionado) {
        alert('Selecione um item antes de continuar');
        return;
      }

      const form = document.createElement('form');
      form.setAttribute('method', 'post');
      form.setAttribute('action', url);
      form.setAttribute('target', '_blank');

      const input = document.createElement('input');
      input.setAttribute('type', 'hidden');
      input.setAttribute('name', 'idtbpedido');
      input.setAttribute('value', idSelecionado);

      form.appendChild(input);
      document.body.appendChild(form);
      form.submit();
      document.body.removeChild(form);

      if (exibirAvisoAguarde) {
        alert('Relatório está sendo gerado, por favor, aguarde');
      }
    }

    function exportarCotasIndevidasExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      let worksheet;
      if (Array.isArray(DADOS_EXCEL_COTAS_INDEVIDAS) && DADOS_EXCEL_COTAS_INDEVIDAS.length > 0) {
        worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_COTAS_INDEVIDAS);
      } else {
        const tabela = document.getElementById('datatablesSimple');
        worksheet = XLSX.utils.table_to_sheet(tabela);
      }

      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Cotas Indevidas');

      const sufixoData = (DATA_INICIO_FILTRO && DATA_FIM_FILTRO)
        ? ('_' + DATA_INICIO_FILTRO + '_' + DATA_FIM_FILTRO)
        : '';
      const nomeArquivo = 'cotas-extra-indevidas' + sufixoData + '.xlsx';

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const link = document.createElement('a');
      link.href = url;
      link.download = nomeArquivo;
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