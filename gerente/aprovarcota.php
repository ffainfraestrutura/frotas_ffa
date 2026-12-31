<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

function normalizarTextoAprovarCotaCoord($valor)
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

function escapeSqlAprovarCotaCoord($connRecurso, $valor)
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

function executarQueryAprovarCotaCoord($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2 && $connRecurso !== null) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaAprovarCotaCoord($resultado, $modo = null)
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

function buscarTodasLinhasAprovarCotaCoord($connRecurso, $sql)
{
    $res = executarQueryAprovarCotaCoord($connRecurso, $sql);
    $linhas = [];
    if ($res) {
        while ($row = buscarLinhaAprovarCotaCoord($res, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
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

$nomeUsuario = normalizarTextoAprovarCotaCoord($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoAprovarCotaCoord($_SESSION['usuario'] ?? '');
$matricula = trim((string)$_SESSION['matricula']);
$perfil = $_SESSION['perfil'];
$filial = normalizarTextoAprovarCotaCoord($_SESSION['filial'] ?? '');

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nomeUsuario;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;

require_once __DIR__ . '/../conecta.php';
require_once __DIR__ . '/../func/log.php';
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? ($conexao ?? null));
$data = date('Y-m-d');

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
$matEsc = escapeSqlAprovarCotaCoord($dbLink, $matricula);
$usegEsc = escapeSqlAprovarCotaCoord($dbLink, $useg);
$dataEsc = escapeSqlAprovarCotaCoord($dbLink, $data);

$gerenteRows = buscarTodasLinhasAprovarCotaCoord(
    $dbLink,
    "SELECT idtbgerente, valor, orcrecebido FROM bdcorp.tbgerente WHERE matricula = '$matEsc' LIMIT 1"
);
$idGerente = trim((string)($gerenteRows[0]['idtbgerente'] ?? ($gerenteRows[0][0] ?? '')));
$saldoRaw = $gerenteRows[0]['valor'] ?? ($gerenteRows[0][1] ?? 0);
$orccompGerenteRaw = $gerenteRows[0]['orcrecebido'] ?? ($gerenteRows[0][2] ?? 0);
$saldoFmt = number_format((float)str_replace(',', '.', (string)$saldoRaw), 2, ',', '.');
$orccompGerenteFmt = number_format((float)str_replace(',', '.', (string)$orccompGerenteRaw), 2, ',', '.');

$registros = [];
$exportacaoExcel = [];

if ($idGerente !== '') {
    $idGerenteEsc = escapeSqlAprovarCotaCoord($dbLink, $idGerente);
    $coordsRows = buscarTodasLinhasAprovarCotaCoord(
        $dbLink,
        "SELECT a.matricula, a.valor, b.nome, b.codempresa
         FROM bdcorp.tbcoord a
         JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
         WHERE a.idtbgerente = '$idGerenteEsc'
         ORDER BY b.nome ASC"
    );

    foreach ($coordsRows as $rowCoord) {
        $matriculasup = trim(normalizarTextoAprovarCotaCoord($rowCoord['matricula'] ?? ($rowCoord[0] ?? '')));
        $nomeCoord = trim(normalizarTextoAprovarCotaCoord($rowCoord['nome'] ?? ($rowCoord[2] ?? '')));
        $codempresa = trim((string)($rowCoord['codempresa'] ?? ($rowCoord[3] ?? '')));

        if ($matriculasup === '') {
            continue;
        }

        $matSupEsc = escapeSqlAprovarCotaCoord($dbLink, $matriculasup);

        $extraRows = buscarTodasLinhasAprovarCotaCoord(
            $dbLink,
            "SELECT totcotaextra FROM bdcorp.tbcoord WHERE matricula = '$matSupEsc' LIMIT 1"
        );
        $orccompRaw = $extraRows[0]['totcotaextra'] ?? ($extraRows[0][0] ?? 0);
        if ($orccompRaw === null || trim((string)$orccompRaw) === '') {
            $orccompRaw = 0;
        }
        $orccompFmt = number_format((float)str_replace(',', '.', (string)$orccompRaw), 2, ',', '.');

        $pedidosRows = buscarTodasLinhasAprovarCotaCoord(
            $dbLink,
            "SELECT justificativa, ROUND(valor, 2) AS valor, idtbpedidoscoordcota, data
             FROM bdfrota.tbpedidoscoordcota
             WHERE matricula = '$matSupEsc' AND flag = 0
             ORDER BY data DESC"
        );

        if (empty($pedidosRows)) {
            continue;
        }

        $placaRows = buscarTodasLinhasAprovarCotaCoord(
            $dbLink,
            "SELECT placa FROM bdfrota.tbveiculo WHERE matcond = '$matSupEsc' LIMIT 1"
        );
        $placa = trim(normalizarTextoAprovarCotaCoord($placaRows[0]['placa'] ?? ($placaRows[0][0] ?? '')));

        $frotaRows = buscarTodasLinhasAprovarCotaCoord(
            $dbLink,
            "SELECT SUM(valor) AS total
             FROM bdfrota.tbremanejamento
             WHERE matricula = '$matSupEsc'
               AND data_e_hora BETWEEN '$usegEsc 00:00:00' AND '$dataEsc 23:59:59'
               AND tipo = 1
               AND perfil_autor = 3"
        );
        $ffrotaNum = (float)($frotaRows[0]['total'] ?? ($frotaRows[0][0] ?? 0));
        $ffrotaFmt = number_format($ffrotaNum, 2, ',', '.');

        $saldoRows = buscarTodasLinhasAprovarCotaCoord(
            $dbLink,
            "SELECT idtbsaldo FROM bdfrota.tbsaldo WHERE matricula = '$matSupEsc' ORDER BY idtbsaldo DESC LIMIT 1"
        );
        $idtbsaldo = trim((string)($saldoRows[0]['idtbsaldo'] ?? ($saldoRows[0][0] ?? '')));

        $saldocartaoFmt = 'Não encontrado';
        if (function_exists('curl_init') && $placa !== '') {
            $curl = curl_init();
            if ($codempresa === '2') {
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
                        if (isset($itens->statusCartao) && $itens->statusCartao === 'A') {
                            $saldocartaoFmt = number_format((float)($itens->saldo ?? 0), 2, ',', '.');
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
                        if (isset($itens->situacao) && $itens->situacao === 'A') {
                            $saldocartaoFmt = number_format((float)($itens->saldo ?? 0), 2, ',', '.');
                            break;
                        }
                    }
                }
            }
        }

        foreach ($pedidosRows as $row2) {
            $justificativa = trim(normalizarTextoAprovarCotaCoord($row2['justificativa'] ?? ($row2[0] ?? '')));
            $novoorcNum = (float)str_replace(',', '.', (string)($row2['valor'] ?? ($row2[1] ?? 0)));
            $novoorccompFmt = number_format($novoorcNum, 2, ',', '.');
            $idPedido = trim((string)($row2['idtbpedidoscoordcota'] ?? ($row2[2] ?? '')));
            $dataehora = trim((string)($row2['data'] ?? ($row2[3] ?? '')));

            $registros[] = [
                'id'            => $idPedido,
                'matriculasup'  => $matriculasup,
                'nome'          => $nomeCoord,
                'placa'         => $placa,
                'saldocartao'   => $saldocartaoFmt,
                'ffrota'        => $ffrotaFmt,
                'orccomp'       => $orccompFmt,
                'dataehora'     => $dataehora,
                'justificativa' => $justificativa,
                'novoorccomp'   => $novoorccompFmt,
                'idtbsaldo'     => $idtbsaldo,
            ];

            $exportacaoExcel[] = [
                'Matrícula'     => $matriculasup,
                'Nome'          => $nomeCoord,
                'Placa'         => $placa,
                'Sld. Cartão'   => 'R$ ' . $saldocartaoFmt,
                'Fd. Frota'     => 'R$ ' . $ffrotaFmt,
                'Tot. Extra'    => 'R$ ' . $orccompFmt,
                'Data e Hora'   => $dataehora,
                'Justificativa' => $justificativa,
                'Solicitação'   => 'R$ ' . $novoorccompFmt,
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
  <meta name="description" content="FFA Infraestrutura - Aprovação de Cota" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Aprovação de Cota | Portal FFA</title>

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

    .table-aprovacao-cota {
      font-size: 0.82rem;
    }

    .table-aprovacao-cota th,
    .table-aprovacao-cota td {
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

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-user-check me-2"></i>Aprovação de Cota
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Saldo Atual: <strong>R$ <?= htmlspecialchars($saldoFmt, ENT_QUOTES, 'UTF-8') ?></strong>
                · Orçamento Recebido: <strong>R$ <?= htmlspecialchars($orccompGerenteFmt, ENT_QUOTES, 'UTF-8') ?></strong>
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarAprovacaoCotaExcel()">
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
                <i class="fas fa-table me-2 text-primary"></i>Solicitações de Coordenadores
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registros) ?> solicitação(ões)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-striped table-bordered table-hover table-aprovacao-cota align-middle mb-0 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap text-end">Sld. Cartão</th>
                      <th class="text-nowrap text-end">Fd. Frota</th>
                      <th class="text-nowrap text-end">Tot. Extra</th>
                      <th class="text-nowrap">Data e Hora</th>
                      <th class="text-nowrap">Justificativa</th>
                      <th class="text-nowrap text-end">Solicitação</th>
                      <th class="text-nowrap">Novo Valor</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($registros as $item): ?>
                      <?php
                      $idSafe = htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8');
                      $matSupSafe = htmlspecialchars($item['matriculasup'], ENT_QUOTES, 'UTF-8');
                      $nomeSafe = htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8');
                      $placaSafe = htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8');
                      $sldCtSafe = htmlspecialchars($item['saldocartao'], ENT_QUOTES, 'UTF-8');
                      $ffrotaSafe = htmlspecialchars($item['ffrota'], ENT_QUOTES, 'UTF-8');
                      $orcCompSafe = htmlspecialchars($item['orccomp'], ENT_QUOTES, 'UTF-8');
                      $dataHoraSafe = htmlspecialchars($item['dataehora'], ENT_QUOTES, 'UTF-8');
                      $justSafe = htmlspecialchars($item['justificativa'], ENT_QUOTES, 'UTF-8');
                      $novoOrcSafe = htmlspecialchars($item['novoorccomp'], ENT_QUOTES, 'UTF-8');
                      $idtbsaldoSafe = htmlspecialchars($item['idtbsaldo'], ENT_QUOTES, 'UTF-8');
                      ?>
                      <tr>
                        <td class="text-nowrap"><?= $matSupSafe ?></td>
                        <td class="text-nowrap"><?= $nomeSafe ?></td>
                        <td class="text-nowrap"><?= $placaSafe ?></td>
                        <td class="text-nowrap text-end">R$ <?= $sldCtSafe ?></td>
                        <td class="text-nowrap text-end">R$ <?= $ffrotaSafe ?></td>
                        <td class="text-nowrap text-end">R$ <?= $orcCompSafe ?></td>
                        <td class="text-nowrap"><?= $dataHoraSafe ?></td>
                        <td style="font-size: 0.75rem;"><?= $justSafe ?></td>
                        <td class="text-nowrap text-end">R$ <?= $novoOrcSafe ?></td>
                        <td style="min-width: 260px;">
                          <div class="d-flex align-items-center gap-2">
                            <form action="control/aprovarcota.php" method="post" class="flex-grow-1 m-0">
                              <div class="input-group">
                                <input
                                  type="text"
                                  class="form-control"
                                  style="min-width: 140px; min-height: 44px;"
                                  placeholder="Vazio aprova R$ <?= $novoOrcSafe ?> ou insira novo valor"
                                  aria-label="Valor a aprovar"
                                  name="valor"
                                  onkeyup="formatarMoeda(this);"
                                />
                                <button
                                  class="btn btn-outline-success mobile-touch-btn px-2"
                                  type="submit"
                                  title="Aprovar pedido (com ou sem alteração de valor)"
                                  data-bs-toggle="tooltip"
                                  data-bs-placement="top"
                                >
                                  <span class="material-symbols-outlined">done</span>
                                </button>
                              </div>
                              <input type="hidden" name="orcpedido" value="<?= $novoOrcSafe ?>" />
                              <input type="hidden" name="matriculasup" value="<?= $matSupSafe ?>" />
                              <input type="hidden" name="decisao" value="2" />
                              <input type="hidden" name="id" value="<?= $idSafe ?>" />
                              <input type="hidden" name="idtbsaldo" value="<?= $idtbsaldoSafe ?>" />
                              <input type="hidden" name="valor_ant" value="<?= $sldCtSafe ?>" />
                              <input type="hidden" name="tipocota" value="extra" />
                              <input type="hidden" name="dataplantao" value="extra" />
                            </form>

                            <form action="control/aprovarcota.php" method="post" class="m-0">
                              <button
                                class="btn btn-outline-danger mobile-touch-btn px-2"
                                type="submit"
                                title="Negar pedido de cota"
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                              >
                                <span class="material-symbols-outlined" style="font-size: 20px;">close</span>
                              </button>
                              <input type="hidden" name="matriculasup" value="<?= $matSupSafe ?>" />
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
    const DADOS_EXCEL_APROVAR_COTA = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function formatarMoeda(i) {
      if (!i) return;
      let v = i.value.replace(/\D/g, '');
      v = (Number(v) / 100).toFixed(2) + '';
      v = v.replace('.', ',');
      v = v.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
      i.value = v;
    }

    function exportarAprovacaoCotaExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      if (!Array.isArray(DADOS_EXCEL_APROVAR_COTA) || DADOS_EXCEL_APROVAR_COTA.length === 0) {
        alert('Não há dados para exportar.');
        return;
      }

      const worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_APROVAR_COTA);
      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Aprovação de Cota');

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const link = document.createElement('a');
      link.href = url;
      link.download = 'aprovacao-cota-coordenadores.xlsx';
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

      if (window.bootstrap && typeof window.bootstrap.Tooltip === 'function') {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
          return new window.bootstrap.Tooltip(tooltipTriggerEl);
        });
      }
    });
  </script>
</body>

</html>