<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

function normalizarTextoAprovarCotaEsc($valor)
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

function escapeSqlAprovarCotaEsc($connRecurso, $valor)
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

function executarQueryAprovarCotaEsc($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2 && $connRecurso !== null) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaAprovarCotaEsc($resultado, $modo = null)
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

function buscarTodasLinhasAprovarCotaEsc($connRecurso, $sql)
{
    $res = executarQueryAprovarCotaEsc($connRecurso, $sql);
    $linhas = [];
    if ($res) {
        while ($row = buscarLinhaAprovarCotaEsc($res, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($row)) {
                $linhas[] = $row;
            }
        }
    }
    return $linhas;
}

if (empty($_SESSION['matricula']) || !isset($_SESSION['perfil'])) {
    header('Location: ../index.php');
    exit;
}

if ((string)$_SESSION['perfil'] !== '3') {
    http_response_code(403);
    exit('Você não tem permissão para acessar esta tela.');
}

$nome = normalizarTextoAprovarCotaEsc($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoAprovarCotaEsc($_SESSION['usuario'] ?? '');
$matricula = trim((string)$_SESSION['matricula']);
$perfil = $_SESSION['perfil'];
$filial = normalizarTextoAprovarCotaEsc($_SESSION['filial'] ?? '');

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;

$data = date('Y-m-d');
$hoje = $data;

require_once __DIR__ . '/../conecta.php';
require_once __DIR__ . '/../func/log.php';
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? ($conexao ?? null));

$diaSemanaNum = (int)date('N');
if ($diaSemanaNum === 7) {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d');
} elseif ($diaSemanaNum === 1) {
    $segunda = date('Y-m-d');
    $domingo = date('Y-m-d', strtotime('next sunday'));
} else {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d', strtotime('next sunday'));
}

$useg = $segunda;
$matEsc = escapeSqlAprovarCotaEsc($dbLink, $matricula);

$gerenteRows = buscarTodasLinhasAprovarCotaEsc(
    $dbLink,
    "SELECT valor, orcrecebido FROM bdcorp.tbgerente WHERE matricula = '$matEsc' LIMIT 1"
);
$saldoRaw = $gerenteRows[0]['valor'] ?? ($gerenteRows[0][0] ?? 0);
$orccompRaw = $gerenteRows[0]['orcrecebido'] ?? ($gerenteRows[0][1] ?? 0);
$saldoFmt = number_format((float)str_replace(',', '.', (string)$saldoRaw), 2, ',', '.');
$orccompFmt = number_format((float)str_replace(',', '.', (string)$orccompRaw), 2, ',', '.');

$segEsc = escapeSqlAprovarCotaEsc($dbLink, $segunda);
$domEsc = escapeSqlAprovarCotaEsc($dbLink, $domingo);
$hojeEsc = escapeSqlAprovarCotaEsc($dbLink, $hoje);
$usegEsc = escapeSqlAprovarCotaEsc($dbLink, $useg);
$dataEsc = escapeSqlAprovarCotaEsc($dbLink, $data);

$sql_otimizado = "
    SELECT
        u.matricula AS matriculatec,
        f.nome AS nometec,
        f.codempresa,
        ROUND(s.saldo, 2) AS saldo,
        s.idtbsaldo,
        ROUND(s.orcsemanal, 2) AS orcsemanal,
        ROUND(s.kmproj, 0) AS kmproj,
        ROUND(s.kmosatual, 0) AS kmosatual,
        s.slddscnt AS valdesc,
        ROUND(s.kmorcsem, 0) AS kmorcsem,
        ROUND(s.valoraplicado, 2) AS valoraplicado,
        ROUND(s.sldprjtd, 2) AS sldprjtd,
        COALESCE(s.valorcomb, 0) AS valorcomb,
        v.placa,
        v.unidade,
        v.combustivel,
        atv.tipo AS tipovel_desc,
        tv2.km_litro_previsto AS km_litro_vc,
        p.justificativa,
        ROUND(p.valor, 2) AS valor,
        p.idtbpedidostec AS id,
        p.data AS dataehora,
        p.justsup,
        ROUND(p.valsup, 2) AS novoorccomp_raw,
        COALESCE(
            (SELECT SUM(ce.valorinserido)
             FROM bdfrota.tbcotaextraac ce
             WHERE ce.matricula = u.matricula
               AND ce.data >= '$segEsc 00:00:00'
               AND ce.data <= '$domEsc 23:59:59'),
        0) AS totalextra
    FROM bdcorp.tbusuario u
    INNER JOIN bdcorp.tbfuncionario f ON u.matricula = f.matricula
    INNER JOIN bdcorp.tbsupervisor sup ON u.idtbsupervisor = sup.idtbsupervisor
    INNER JOIN bdcorp.tbcoord coord ON sup.idtbcoordenador = coord.idtbcoordenador
    INNER JOIN bdcorp.tbgerente ger ON coord.idtbgerente = ger.idtbgerente
    LEFT JOIN (
        SELECT s1.*
        FROM bdfrota.tbsaldo s1
        INNER JOIN (
            SELECT matricula, MAX(idtbsaldo) AS max_id
            FROM bdfrota.tbsaldo
            GROUP BY matricula
        ) s2 ON s1.matricula = s2.matricula AND s1.idtbsaldo = s2.max_id
    ) s ON u.matricula = s.matricula
    LEFT JOIN bdfrota.tbveiculo v ON u.matricula = v.matcond
    LEFT JOIN bdfrota.tbatipovel atv ON v.tipovel = atv.idtbatipovel
    LEFT JOIN bdfrota.tbtipoveiculo tv2 ON UPPER(atv.tipo) = UPPER(tv2.descricao)
        AND UPPER(CASE WHEN v.combustivel = 'ALCOOL' THEN 'ETANOL' ELSE v.combustivel END) = UPPER(tv2.tipo_combustivel)
    LEFT JOIN bdfrota.tbpedidostec p ON u.matricula = p.matricula
        AND p.flag = 0
        AND p.data >= '$hojeEsc 00:00:00'
        AND p.data <= '$hojeEsc 23:59:59'
        AND p.escalonado IN ('1','2')
    WHERE ger.matricula = '$matEsc'
      AND v.placa IS NOT NULL
      AND v.placa <> ''
      AND p.idtbpedidostec IS NOT NULL
    ORDER BY u.matricula, p.data DESC
";

$rowsPedidos = buscarTodasLinhasAprovarCotaEsc($dbLink, $sql_otimizado);
$placasExcecao = ['SQY0I35', 'SQV8G36', 'SQY0I37', 'RKF8H29', 'SQW8G79', 'SQW8G73'];
$registros = [];
$exportacaoExcel = [];

foreach ($rowsPedidos as $row) {
    $matriculatec = trim(normalizarTextoAprovarCotaEsc($row['matriculatec'] ?? ''));
    $nometec = trim(normalizarTextoAprovarCotaEsc($row['nometec'] ?? ''));
    $idtbsaldo = trim((string)($row['idtbsaldo'] ?? ''));
    $orcsemanalNum = (float)str_replace(',', '.', (string)($row['orcsemanal'] ?? 0));
    $orcsemanalFmt = number_format($orcsemanalNum, 2, ',', '.');
    $kmosatual = (float)($row['kmosatual'] ?? 0);
    $totalextra = (float)($row['totalextra'] ?? 0);
    $totalextraFmt = number_format($totalextra, 2, ',', '.');
    $valdesc = trim((string)($row['valdesc'] ?? '0'));
    $sldprjtdNum = (float)str_replace(',', '.', (string)($row['sldprjtd'] ?? 0));

    $placa = trim(normalizarTextoAprovarCotaEsc($row['placa'] ?? ''));
    $unidade = trim(normalizarTextoAprovarCotaEsc($row['unidade'] ?? ''));
    $tipovel = trim(normalizarTextoAprovarCotaEsc($row['tipovel_desc'] ?? ''));
    $km_litro_vc = (float)($row['km_litro_vc'] ?? 0);
    $valorcomb_num = (float)($row['valorcomb'] ?? 0);

    $justificativa = trim(normalizarTextoAprovarCotaEsc($row['justificativa'] ?? ''));
    $novoorccompRaw = $row['novoorccomp_raw'] ?? '';
    if ($novoorccompRaw === '' || $novoorccompRaw === null) {
        $novoorccompRaw = $row['valor'] ?? '0';
    }
    $novoorccompFmt = number_format((float)str_replace(',', '.', (string)$novoorccompRaw), 2, ',', '.');
    $id = trim((string)($row['id'] ?? ''));
    $dataehora = trim((string)($row['dataehora'] ?? ''));
    $justsup = trim(normalizarTextoAprovarCotaEsc($row['justsup'] ?? ''));

    $orcsem80 = round(($sldprjtdNum * 0.80), 2);
    $total_combustivel_disponivel = $orcsem80 + $totalextra;

    $qtd_litros = 0.0;
    if ($valorcomb_num > 0 && $total_combustivel_disponivel > 0) {
        $qtd_litros = $total_combustivel_disponivel / $valorcomb_num;
    }

    if (strtoupper(trim($tipovel)) === 'LEVE') {
        $km_litro_vc = (strtoupper(trim($unidade)) === 'SP') ? 8.0 : 10.0;
    }

    $km_projetado_atual = 0.0;
    if ($km_litro_vc > 0 && $qtd_litros > 0) {
        $km_projetado_atual = $qtd_litros * $km_litro_vc;
    }

    $km_projetado_atual_fmt = number_format($km_projetado_atual, 2, ',', '.');

    $saldoct = null; // Ausência de resposta não equivale a saldo zero.
    $cartaoComunicou = false;
    if (function_exists('curl_init') && $placa !== '') {
        $curl = curl_init();
        if (false && strtoupper($unidade) !== 'RJ' && strtoupper($unidade) !== 'ES') { // Temporário: sempre TicketLog.
            curl_setopt_array($curl, [
                CURLOPT_URL            => 'https://kissapi.valecard.com.br/core/services/frotaCliente/buscarBasedeCartoes',
                CURLOPT_RETURNTRANSFER => 1,
                CURLOPT_POST           => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Basic NTI0MDczQHdlYlNlcnZpY2U6MDY5NDc=',
                ],
                CURLOPT_HEADER         => 0,
                CURLOPT_POSTFIELDS     => json_encode([
                    'contratoCliente' => '524073',
                    'numeroCartao'    => null,
                    'placa'           => $placa,
                    'statusCartao'    => 'A',
                ]),
            ]);
            $rawRes = curl_exec($curl);
            curl_close($curl);
            $result = is_string($rawRes) ? json_decode($rawRes) : null;
            if (is_array($result)) {
                foreach ($result as $itens) {
                    if (isset($itens->statusCartao, $itens->saldo) && $itens->statusCartao === 'A' && is_numeric($itens->saldo) && is_finite((float)$itens->saldo)) {
                        $saldoct = (float)$itens->saldo;
                        $cartaoComunicou = true;
                        break;
                    }
                }
            }
        } else {
            curl_setopt_array($curl, [
                CURLOPT_URL            => 'https://srv1.ticketlog.com.br/ticketlog-servicos/ebs/relatorioExtratoSimplificado/search',
                CURLOPT_RETURNTRANSFER => 1,
                CURLOPT_POST           => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Basic W09wZXJhZG9yV2ViXWFwcDE4MzA2MjQyNDc6RFhYSm5WejA=',
                ],
                CURLOPT_HEADER         => 0,
                CURLOPT_POSTFIELDS     => json_encode([
                    'codigoCliente'  => 183062,
                    'codigoProduto'  => 4,
                    'placaVeiculo'   => $placa,
                    'situacaoCartao' => 'T',
                    'ordem'          => 'C',
                ]),
            ]);
            $rawRes = curl_exec($curl);
            curl_close($curl);
            $result = is_string($rawRes) ? json_decode($rawRes) : null;
            if (is_object($result) && isset($result->itens) && is_array($result->itens)) {
                foreach ($result->itens as $itens) {
                    if (isset($itens->situacao, $itens->saldo) && $itens->situacao === 'A' && is_numeric($itens->saldo) && is_finite((float)$itens->saldo)) {
                        $saldoct = (float)$itens->saldo;
                        $cartaoComunicou = true;
                        break;
                    }
                }
            }
        }
    }

    $saldocartaoFmt = $cartaoComunicou ? number_format($saldoct, 2, ',', '.') : 'Sem comunicação';
    $status = ($saldoct >= 40) ? 'Proibido' : 'Devido';
    if (in_array(strtoupper($placa), $placasExcecao, true)) {
        $status = 'Devido';
    }

    $matTecEsc = escapeSqlAprovarCotaEsc($dbLink, $matriculatec);

    $remPosRows = buscarTodasLinhasAprovarCotaEsc(
        $dbLink,
        "SELECT SUM(valor) AS total
         FROM bdfrota.tbremanejamento
         WHERE matricula = '$matTecEsc'
           AND data_e_hora BETWEEN '$usegEsc 00:00:00' AND '$dataEsc 23:59:59'
           AND tipo = 1"
    );
    $remanejpositivo = (float)($remPosRows[0]['total'] ?? ($remPosRows[0][0] ?? 0));

    $remNegRows = buscarTodasLinhasAprovarCotaEsc(
        $dbLink,
        "SELECT SUM(valor) AS total
         FROM bdfrota.tbremanejamento
         WHERE matricula = '$matTecEsc'
           AND data_e_hora BETWEEN '$usegEsc 00:00:00' AND '$dataEsc 23:59:59'
           AND tipo = 0"
    );
    $remanejnegativo = (float)($remNegRows[0]['total'] ?? ($remNegRows[0][0] ?? 0));
    $saldoremanejFmt = number_format($remanejpositivo - $remanejnegativo, 2, ',', '.');

    $frotaRows = buscarTodasLinhasAprovarCotaEsc(
        $dbLink,
        "SELECT SUM(valor) AS total
         FROM bdfrota.tbremanejamento
         WHERE matricula = '$matTecEsc'
           AND data_e_hora BETWEEN '$usegEsc 00:00:00' AND '$dataEsc 23:59:59'
           AND tipo = 1
           AND perfil_autor = 4"
    );
    $ffrotaNum = (float)($frotaRows[0]['total'] ?? ($frotaRows[0][0] ?? 0));
    $ffrotaFmt = number_format($ffrotaNum, 2, ',', '.');

    $kmAbaixoMeta = (($km_projetado_atual * 0.75) > $kmosatual);

    $registros[] = [
        'id'            => $id,
        'matriculatec'  => $matriculatec,
        'nometec'       => $nometec,
        'placa'         => $placa,
        'status'        => $status,
        'km_proj_fmt'   => $km_projetado_atual_fmt,
        'km_proj_raw'   => (string)$km_projetado_atual,
        'kmosatual'     => (string)$kmosatual,
        'km_abaixo'     => $kmAbaixoMeta,
        'orcsem_fmt'    => $orcsemanalFmt,
        'orcsem_raw'    => (string)$orcsemanalNum,
        'sld_remanej'   => $saldoremanejFmt,
        'ffrota'        => $ffrotaFmt,
        'saldoct_num'   => $saldoct,
        'sem_comunicacao' => !$cartaoComunicou,
        'saldoct_fmt'   => $saldocartaoFmt,
        'totextra_fmt'  => $totalextraFmt,
        'totextra_raw'  => (string)$totalextra,
        'dataehora'     => $dataehora,
        'justificativa' => $justificativa,
        'justsup'       => $justsup,
        'valor_comunicacao' => (float)str_replace(',', '.', (string)$novoorccompRaw),
        'novoorccomp'   => $novoorccompFmt,
        'idtbsaldo'     => $idtbsaldo,
        'valdesc'       => $valdesc,
    ];

    $exportacaoExcel[] = [
        'Matrícula'             => $matriculatec,
        'Nome'                  => $nometec,
        'Placa'                 => $placa,
        'Status'                => $status,
        'KM Proj. Atual'        => $km_projetado_atual_fmt,
        'KM Trab.'              => (string)$kmosatual,
        'Orc. Inicial / Sem.'   => 'R$ ' . $orcsemanalFmt,
        'Sld. Remanej.'         => 'R$ ' . $saldoremanejFmt,
        'Fd. Frota'             => 'R$ ' . $ffrotaFmt,
        'Sld. Cartão'           => $cartaoComunicou ? 'R$ ' . $saldocartaoFmt : 'Sem comunicação',
        'Tot. Extra'            => 'R$ ' . $totalextraFmt,
        'Data'                  => $dataehora,
        'Justificativa Técnico' => $justificativa,
        'Justificativa Sup.'    => $justsup,
        'Solicitação'           => $novoorccompFmt,
    ];
}
$casosSemComunicacao = [];
foreach ($registros as $linha) {
  if ($linha['sem_comunicacao']) $casosSemComunicacao[] = ['origem' => 2, 'tipo_pedido' => 'tecnico', 'id_pedido' => $linha['id'], 'matricula' => $linha['matriculatec'], 'placa' => $linha['placa'], 'valor' => $linha['valor_comunicacao']];
}
// Grava no próprio fluxo, inclusive quando config/queries.php ainda não contém o helper.
$falhaRegistroComunicacao = false;
try {
  foreach (array_chunk($casosSemComunicacao, 500) as $loteComunicacao) {
    $paramsComunicacao = [];
    foreach ($loteComunicacao as $casoComunicacao) {
      $idComunicacao = filter_var($casoComunicacao['id_pedido'], FILTER_VALIDATE_INT);
      if (!$idComunicacao || $idComunicacao < 1 || trim($casoComunicacao['matricula']) === '') {
        throw new UnexpectedValueException('Identificação do pedido sem comunicação incompleta.');
      }
      array_push($paramsComunicacao, $casoComunicacao['tipo_pedido'], $idComunicacao, $casoComunicacao['matricula'], strtoupper(trim($casoComunicacao['placa'])), $casoComunicacao['valor'], $casoComunicacao['origem']);
    }
    $sqlComunicacao = 'INSERT INTO bdfrota.tbpedidos_sem_comunicacao (tipo_pedido, id_pedido, matricula, placa, valor, origem, tratado, data_identificacao, data_conclusao) VALUES '
      . implode(',', array_fill(0, count($loteComunicacao), '(?,?,?,?,?,?,0,CURRENT_TIMESTAMP,NULL)'));
    $stmtComunicacao = $dbLink->prepare($sqlComunicacao);
    $stmtComunicacao->execute($paramsComunicacao);
  }
} catch (Throwable $erroComunicacao) {
  $falhaRegistroComunicacao = true;
  error_log('Falha ao registrar pedido sem comunicação: ' . $erroComunicacao->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Aprovação de Cota Escalonada" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Aprovar Cota Escalonada | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css" />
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
      max-width: 1520px;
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

    .table-cota-escalonada {
      font-size: 0.8rem;
    }

    .table-cota-escalonada th,
    .table-cota-escalonada td {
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
              <?php if ($falhaRegistroComunicacao): ?>
                <div class="alert alert-warning" role="alert">Não foi possível registrar os pedidos sem comunicação. Verifique a tabela de ocorrências.</div>
              <?php endif; ?>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-check-double me-2"></i>Aprovação de Cota Escalonada
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Saldo Atual: <strong>R$ <?= htmlspecialchars($saldoFmt, ENT_QUOTES, 'UTF-8') ?></strong>
                · Orçamento Recebido: <strong>R$ <?= htmlspecialchars($orccompFmt, ENT_QUOTES, 'UTF-8') ?></strong>
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarCotaEscalonadaExcel()">
                  <i class="fas fa-file-excel"></i>
                  <span>Exportar Excel</span>
                </button>
              <?php endif; ?>
              <a href="../dashboard.php" class="btn btn-light mobile-touch-btn px-4">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Voltar</span>
              </a>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Solicitações Escalonadas Pendentes
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registros) ?> solicitação(ões)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-striped table-bordered table-hover table-cota-escalonada align-middle mb-0 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-center">Sel.</th>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Status</th>
                      <th class="text-nowrap text-end">KM Proj. Atual</th>
                      <th class="text-nowrap text-end">KM Trab.</th>
                      <th class="text-nowrap text-end">Orc. Semanal</th>
                      <th class="text-nowrap text-end">Sld. Remanej.</th>
                      <th class="text-nowrap text-end">Fd. Frota</th>
                      <th class="text-nowrap text-end">Sld. Cartão</th>
                      <th class="text-nowrap text-end">Tot. Extra</th>
                      <th class="text-nowrap">Data</th>
                      <th class="text-nowrap">Justificativa Técnico</th>
                      <th class="text-nowrap">Justificativa Supervisor</th>
                      <th class="text-nowrap text-end">Solicitação</th>
                      <th class="text-nowrap">Ações</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($registros as $item): ?>
                      <?php
                      $idSafe = htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8');
                      $matTecSafe = htmlspecialchars($item['matriculatec'], ENT_QUOTES, 'UTF-8');
                      $nomeTecSafe = htmlspecialchars($item['nometec'], ENT_QUOTES, 'UTF-8');
                      $placaSafe = htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8');
                      $statusSafe = htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8');
                      $kmProjFmtSafe = htmlspecialchars($item['km_proj_fmt'], ENT_QUOTES, 'UTF-8');
                      $kmProjRawSafe = htmlspecialchars($item['km_proj_raw'], ENT_QUOTES, 'UTF-8');
                      $kmOsSafe = htmlspecialchars($item['kmosatual'], ENT_QUOTES, 'UTF-8');
                      $orcSemFmtSafe = htmlspecialchars($item['orcsem_fmt'], ENT_QUOTES, 'UTF-8');
                      $orcSemRawSafe = htmlspecialchars($item['orcsem_raw'], ENT_QUOTES, 'UTF-8');
                      $sldRemSafe = htmlspecialchars($item['sld_remanej'], ENT_QUOTES, 'UTF-8');
                      $ffrotaSafe = htmlspecialchars($item['ffrota'], ENT_QUOTES, 'UTF-8');
                      $sldCtFmtSafe = htmlspecialchars($item['saldoct_fmt'], ENT_QUOTES, 'UTF-8');
                      $totExtraFmtSafe = htmlspecialchars($item['totextra_fmt'], ENT_QUOTES, 'UTF-8');
                      $totExtraRawSafe = htmlspecialchars($item['totextra_raw'], ENT_QUOTES, 'UTF-8');
                      $dataHoraSafe = htmlspecialchars($item['dataehora'], ENT_QUOTES, 'UTF-8');
                      $justTecSafe = htmlspecialchars($item['justificativa'], ENT_QUOTES, 'UTF-8');
                      $justSupSafe = htmlspecialchars($item['justsup'], ENT_QUOTES, 'UTF-8');
                      $novoOrcSafe = htmlspecialchars($item['novoorccomp'], ENT_QUOTES, 'UTF-8');
                      $idtbsaldoSafe = htmlspecialchars($item['idtbsaldo'], ENT_QUOTES, 'UTF-8');
                      $valDescSafe = htmlspecialchars($item['valdesc'], ENT_QUOTES, 'UTF-8');

                      $statusClass = '';
                      if ($item['status'] === 'Devido') {
                          $statusClass = 'text-success fw-semibold';
                      } elseif ($item['status'] === 'Indevido') {
                          $statusClass = 'text-warning fw-semibold';
                      } elseif ($item['status'] === 'Proibido') {
                          $statusClass = 'text-danger fw-semibold';
                      }

                      $kmClass = $item['km_abaixo'] ? 'bg-danger text-white' : 'bg-success text-white';
                      $saldoCtClass = ($item['saldoct_num'] >= 40) ? 'bg-danger text-white' : 'bg-success text-white';
                      ?>
                      <tr>
                        <td class="text-center">
                          <input type="radio" name="idtbpedido" value="<?= $idSafe ?>" aria-label="Selecionar pedido <?= $idSafe ?>" />
                        </td>
                        <td class="text-nowrap"><?= $matTecSafe ?></td>
                        <td class="text-nowrap"><?= $nomeTecSafe ?></td>
                        <td class="text-nowrap"><?= $placaSafe ?></td>
                        <td class="text-nowrap <?= $statusClass ?>"><?= $statusSafe ?></td>
                        <td class="text-nowrap text-end"><?= $kmProjFmtSafe ?></td>
                        <td class="text-nowrap text-end <?= $kmClass ?>"><?= $kmOsSafe ?></td>
                        <td class="text-nowrap text-end">R$ <?= $orcSemFmtSafe ?></td>
                        <td class="text-nowrap text-end">R$ <?= $sldRemSafe ?></td>
                        <td class="text-nowrap text-end">R$ <?= $ffrotaSafe ?></td>
                        <td class="text-nowrap text-end <?= $saldoCtClass ?>"><?= ($item['sem_comunicacao'] ?? true) ? 'Sem comunicação' : 'R$ ' . $sldCtFmtSafe ?></td>
                        <td class="text-nowrap text-end">R$ <?= $totExtraFmtSafe ?></td>
                        <td class="text-nowrap"><?= $dataHoraSafe ?></td>
                        <td style="font-size: 0.75rem;"><?= $justTecSafe ?></td>
                        <td style="font-size: 0.75rem;"><?= $justSupSafe ?></td>
                        <td class="text-nowrap text-end"><?= $novoOrcSafe ?></td>
                        <td class="text-nowrap">
                          <div class="d-flex align-items-center gap-2">
                            <form action="control/aprovarcotaescalonada.php" method="post" class="d-flex align-items-center gap-1 m-0">
                              <input
                                class="form-control form-control-sm"
                                type="text"
                                name="valor"
                                placeholder="Novo valor"
                                style="min-width: 95px; width: 105px; min-height: 44px;"
                                onkeyup="formatarMoeda(this)"
                              />
                              <button
                                type="button"
                                onclick="return submitApproval(this);"
                                class="btn btn-outline-success mobile-touch-btn px-2"
                                title="Aprovar pedido (com ou sem alteração de valor)"
                              >
                                <span class="material-symbols-outlined">done</span>
                              </button>
                              <input type="hidden" name="orcpedido" value="<?= $novoOrcSafe ?>" />
                              <input type="hidden" name="matriculatec" value="<?= $matTecSafe ?>" />
                              <?php if ($item['status'] !== 'Proibido'): ?>
                                <input type="hidden" name="justsup" value="<?= $justSupSafe ?>" />
                              <?php endif; ?>
                              <input type="hidden" name="decisao" value="2" />
                              <input type="hidden" name="id" value="<?= $idSafe ?>" />
                              <input type="hidden" name="idtbsaldo" value="<?= $idtbsaldoSafe ?>" />
                              <input type="hidden" name="valor_ant" value="<?= number_format((float)($item['saldoct_num'] ?? 0), 2, ',', '.') ?>" />
                              <input type="hidden" name="valor_desc" value="<?= $valDescSafe ?>" />
                              <input type="hidden" name="orcsem" value="<?= $orcSemRawSafe ?>" />
                              <input type="hidden" name="kmproj" value="<?= $kmProjRawSafe ?>" />
                              <input type="hidden" name="kmos" value="<?= $kmOsSafe ?>" />
                              <input type="hidden" name="kmsem" value="" />
                              <input type="hidden" name="totextra" value="<?= $totExtraRawSafe ?>" />
                              <input type="hidden" name="tipocota" value="extra" />
                              <input type="hidden" name="dataplantao" value="" />
                            </form>

                            <form action="control/aprovarcotaescalonada.php" method="post" class="m-0">
                              <button
                                type="button"
                                onclick="return submitApproval(this);"
                                class="btn btn-outline-danger mobile-touch-btn px-2"
                                title="Negar pedido de cota"
                              >
                                <span class="material-symbols-outlined">close</span>
                              </button>
                              <input type="hidden" name="matriculatec" value="<?= $matTecSafe ?>" />
                              <input type="hidden" name="decisao" value="1" />
                              <input type="hidden" name="id" value="<?= $idSafe ?>" />
                              <input type="hidden" name="idtbsaldo" value="<?= $idtbsaldoSafe ?>" />
                              <input type="hidden" name="tipocota" value="extra" />
                            </form>
                          </div>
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

  <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>
  <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

  <script>
    const DADOS_EXCEL_COTA_ESCALONADA = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function submitApproval(button) {
      if (!button || button.disabled || !button.form) {
        return false;
      }

      button.disabled = true;
      button.innerHTML = 'Processando...';
      button.style.opacity = '0.6';
      button.style.cursor = 'not-allowed';

      setTimeout(function () {
        button.form.submit();
      }, 100);

      return false;
    }

    function formatarMoeda(i) {
      if (!i) return;
      let v = i.value.replace(/\D/g, '');
      v = (Number(v) / 100).toFixed(2) + '';
      v = v.replace('.', ',');
      v = v.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
      i.value = v;
    }

    function exportarCotaEscalonadaExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      if (!Array.isArray(DADOS_EXCEL_COTA_ESCALONADA) || DADOS_EXCEL_COTA_ESCALONADA.length === 0) {
        alert('Não há dados para exportar.');
        return;
      }

      const worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_COTA_ESCALONADA);
      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Cota Escalonada');

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const link = document.createElement('a');
      link.href = url;
      link.download = 'aprovar-cota-escalonada.xlsx';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);

      setTimeout(function () {
        URL.revokeObjectURL(url);
      }, 1000);
    }

    $(document).ready(function () {
      if ($.fn && $.fn.DataTable) {
        $('#datatablesSimple').DataTable({
          scrollX: true
        });
      }
    });
  </script>
</body>

</html>