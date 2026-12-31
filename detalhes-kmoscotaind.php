<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

function normalizarTextoKmOs($valor)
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

function escapeSqlKmOs($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryKmOs($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaKmOs($resultado, $modo = null)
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

function buscarTodasLinhasKmOs($connRecurso, $sql)
{
    $res = executarQueryKmOs($connRecurso, $sql);
    $linhas = [];
    if ($res) {
        while ($row = buscarLinhaKmOs($res, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($row)) {
                $linhas[] = $row;
            }
        }
    }
    return $linhas;
}

$nomeSessao = normalizarTextoKmOs($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoKmOs($_SESSION['usuario'] ?? '');
$matriculaSessao = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? null);

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matriculaSessao;
$_SESSION['nome'] = $nomeSessao;
$_SESSION['usuario'] = $usuariof;

$diaiPost = isset($_POST['diai']) ? trim((string)$_POST['diai']) : '';
$mattec = '';
$usegunda = '';

if ($diaiPost !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $diaiPost)) {
    $mattec = trim(normalizarTextoKmOs($_POST['mattec'] ?? ''));
    $usegunda = $diaiPost;
} else {
    $idtbpedidostec = trim((string)($_POST['idtbpedido'] ?? ''));
    if ($idtbpedidostec !== '') {
        $idEsc = escapeSqlKmOs($dbLink, $idtbpedidostec);
        $linhasPedido = buscarTodasLinhasKmOs(
            $dbLink,
            "SELECT matricula, dataaceite FROM bdfrota.tbcotaextraac WHERE id = '$idEsc' LIMIT 1"
        );
        if (!empty($linhasPedido)) {
            $mattec = trim(normalizarTextoKmOs($linhasPedido[0]['matricula'] ?? ''));
            $dataac = trim((string)($linhasPedido[0]['dataaceite'] ?? ''));
            if ($dataac !== '') {
                try {
                    $dataReferencia = new DateTime($dataac);
                    if ((int)$dataReferencia->format('N') === 1) {
                        $usegunda = $dataReferencia->format('Y-m-d');
                    } else {
                        $dataReferencia->modify('last monday');
                        $usegunda = $dataReferencia->format('Y-m-d');
                    }
                } catch (Throwable $e) {
                    $usegunda = '';
                }
            }
        }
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

$hoje = time();
$diaSemanaAtual = (int)date('w', $hoje);
$segundaAtual = ($diaSemanaAtual === 1) ? $hoje : strtotime('last Monday', $hoje);
$opcoesSemanas = [];
for ($i = 0; $i < 4; $i++) {
    $dataval = date('Y-m-d', $segundaAtual);
    $opcoesSemanas[] = [
        'valor' => $dataval,
        'texto' => date('d/m/Y', strtotime($dataval)),
    ];
    $segundaAtual = strtotime('-7 days', $segundaAtual);
}

$pdomingo = '';
$diasSemanaDados = [];
$exportacaoExcel = [];

$nomeTec = '';
$ccustoTec = '';
$tabelaOs = 'bdfrota.tbosrota';

if ($mattec !== '') {
    $matEsc = escapeSqlKmOs($dbLink, $mattec);
    $funcRows = buscarTodasLinhasKmOs(
        $dbLink,
        "SELECT nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$matEsc' LIMIT 1"
    );
    if (!empty($funcRows)) {
        $nomeTec = trim(normalizarTextoKmOs($funcRows[0]['nome'] ?? ''));
        $ccustoTec = trim(normalizarTextoKmOs($funcRows[0]['ccusto'] ?? ''));
    }

    if (strpos($ccustoTec, 'CLARO') !== false) {
        $tabelaOs = 'bdfrota.tbosrotalatlong';
    } else {
        $tabelaOs = 'bdfrota.tbosrota';
    }
}

if ($usegunda !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $usegunda)) {
    try {
        $dataInicial = new DateTime($usegunda);
        $dataDomingoObj = clone $dataInicial;
        $dataDomingoObj->modify('next sunday');
        $pdomingo = $dataDomingoObj->format('Y-m-d');
        $dataFinal = clone $dataDomingoObj;

        $matEsc = escapeSqlKmOs($dbLink, $mattec);

        while ($dataInicial <= $dataFinal) {
            $dataDia = $dataInicial->format('Y-m-d');
            $diaEsc = escapeSqlKmOs($dbLink, $dataDia);
            $diaSemanaNumero = (int)$dataInicial->format('N');
            $nomeDiaSemana = $nomesDiasDaSemana[$diaSemanaNumero] ?? '';

            $rotasDia = [];
            if ($mattec !== '') {
                $sqlRotas = "SELECT endereco, bairro, cidade, data, eta, numero_de_ordem,
                                    ROUND(kmrota, 1) AS kmrota, motivo, foratoa
                             FROM $tabelaOs
                             WHERE matricula = '$matEsc' AND data = '$diaEsc'
                             ORDER BY data ASC, eta ASC";
                $rowsRotas = buscarTodasLinhasKmOs($dbLink, $sqlRotas);

                foreach ($rowsRotas as $rowRota) {
                    $dataRaw = trim((string)($rowRota['data'] ?? ''));
                    $partesData = explode(' ', $dataRaw);
                    $datat = $partesData[0] !== '' ? $partesData[0] : $dataDia;

                    $endereco = trim(normalizarTextoKmOs($rowRota['endereco'] ?? ''));
                    $bairro = trim(normalizarTextoKmOs($rowRota['bairro'] ?? ''));
                    $cidade = trim(normalizarTextoKmOs($rowRota['cidade'] ?? ''));
                    $eta = trim(normalizarTextoKmOs($rowRota['eta'] ?? ''));
                    $os = trim(normalizarTextoKmOs($rowRota['numero_de_ordem'] ?? ''));
                    if ($os === '') {
                        $os = trim(normalizarTextoKmOs($rowRota['motivo'] ?? ''));
                    }
                    $kmrota = ($rowRota['kmrota'] ?? '') !== '' ? (string)$rowRota['kmrota'] : '0';
                    $foratoa = (string)($rowRota['foratoa'] ?? '0');

                    if ($foratoa === '1') {
                        $origem = 'MANUAL';
                    } elseif (strtoupper($os) === 'CASA') {
                        $origem = 'ANIEL';
                    } else {
                        $origem = 'TOA';
                    }

                    $endcomp = trim($endereco . ' ' . $bairro . ' ' . $cidade);

                    $rotasDia[] = [
                        'matricula' => $mattec,
                        'nome'      => $nomeTec,
                        'endereco'  => $endcomp,
                        'dia'       => $datat,
                        'hora'      => $eta,
                        'os'        => $os,
                        'origem'    => $origem,
                        'km'        => $kmrota,
                    ];

                    $exportacaoExcel[] = [
                        'Dia Semana' => $nomeDiaSemana,
                        'Matricula'  => $mattec,
                        'Nome'       => $nomeTec,
                        'Endereço'   => $endcomp,
                        'Dia'        => $datat,
                        'Hora'       => $eta,
                        'OS'         => $os,
                        'Origem'     => $origem,
                        'KM'         => $kmrota,
                    ];
                }
            }

            $kmsrodados = '';
            if ($mattec !== '') {
                $rowsKm = buscarTodasLinhasKmOs(
                    $dbLink,
                    "SELECT ROUND(kmsrodados, 1) AS kmsrodados FROM bdfrota.tbkmrodadosdia WHERE matricula = '$matEsc' AND dia = '$diaEsc' LIMIT 1"
                );
                if (!empty($rowsKm)) {
                    $kmsrodados = (string)($rowsKm[0]['kmsrodados'] ?? '');
                }
            }

            $temAlmoco = (is_numeric($kmsrodados) && (float)$kmsrodados > 0);
            if ($temAlmoco) {
                $exportacaoExcel[] = [
                    'Dia Semana' => $nomeDiaSemana,
                    'Matricula'  => $mattec,
                    'Nome'       => $nomeTec,
                    'Endereço'   => '-',
                    'Dia'        => $dataDia,
                    'Hora'       => '-',
                    'OS'         => 'ALMOÇO',
                    'Origem'     => 'ALMOÇO',
                    'KM'         => '5.0',
                ];
            }

            $edicaoKm = null;
            if ($mattec !== '') {
                $rowsEdit = buscarTodasLinhasKmOs(
                    $dbLink,
                    "SELECT kmsedit, posneg, matop, motivo FROM bdfrota.tbkmdiarioedit WHERE matricula = '$matEsc' AND dataedit = '$diaEsc' LIMIT 1"
                );
                if (!empty($rowsEdit)) {
                    $posneg = (string)($rowsEdit[0]['posneg'] ?? '0');
                    $sinal = ($posneg === '1') ? '-' : '+';
                    $kmsedit = trim((string)($rowsEdit[0]['kmsedit'] ?? ''));
                    $matup = trim(normalizarTextoKmOs($rowsEdit[0]['matop'] ?? ''));
                    $motivoEdit = trim(normalizarTextoKmOs($rowsEdit[0]['motivo'] ?? ''));
                    $edicaoKm = [
                        'matop'  => $matup,
                        'motivo' => $motivoEdit,
                        'km_fmt' => $sinal . ' ' . $kmsedit,
                    ];
                }
            }

            $rotaCalculada = null;
            if ($mattec !== '') {
                $rowsCalc = buscarTodasLinhasKmOs(
                    $dbLink,
                    "SELECT kms, valor FROM bdfrota.tbcotarota WHERE DATE(data) = '$diaEsc' AND matricula = '$matEsc' LIMIT 1"
                );
                if (!empty($rowsCalc)) {
                    $rotaCalculada = [
                        'kms'   => trim((string)($rowsCalc[0]['kms'] ?? '')),
                        'valor' => trim((string)($rowsCalc[0]['valor'] ?? '')),
                    ];
                }
            }

            $diasSemanaDados[] = [
                'data_dia'       => $dataDia,
                'nome_dia'       => $nomeDiaSemana,
                'rotas'          => $rotasDia,
                'tem_almoco'     => $temAlmoco,
                'kms_rodados'    => $kmsrodados,
                'edicao_km'      => $edicaoKm,
                'rota_calculada' => $rotaCalculada,
            ];

            $dataInicial->add(new DateInterval('P1D'));
        }
    } catch (Throwable $e) {
        $diasSemanaDados = [];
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
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>Relatório Deslocamento OS | Portal FFA</title>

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
      max-width: 1360px;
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

    .table-desloc-os {
      font-size: 0.83rem;
    }

    .table-desloc-os th,
    .table-desloc-os td {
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
  <?php include "menu.php"; ?>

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
                <?php if ($mattec !== ''): ?>
                  Técnico: <?= htmlspecialchars($nomeTec !== '' ? $nomeTec : $mattec, ENT_QUOTES, 'UTF-8') ?> · Matrícula <?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?>
                  <?php if ($usegunda !== '' && $pdomingo !== ''): ?>
                    · Semana <?= htmlspecialchars(date('d/m/Y', strtotime($usegunda)), ENT_QUOTES, 'UTF-8') ?> a <?= htmlspecialchars(date('d/m/Y', strtotime($pdomingo)), ENT_QUOTES, 'UTF-8') ?>
                  <?php endif; ?>
                <?php else: ?>
                  Detalhamento diário de deslocamentos por Ordem de Serviço
                <?php endif; ?>
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if ($usegunda !== '' && $pdomingo !== '' && $mattec !== ''): ?>
                <form action="./control/gerarexceldetkmsoscotaind.php" method="post" class="m-0">
                  <input type="hidden" name="diai" value="<?= htmlspecialchars($usegunda, ENT_QUOTES, 'UTF-8') ?>" />
                  <input type="hidden" name="diaf" value="<?= htmlspecialchars($pdomingo, ENT_QUOTES, 'UTF-8') ?>" />
                  <input type="hidden" name="mattec" value="<?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?>" />
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4 w-100">
                    <i class="fas fa-file-excel"></i>
                    <span>GERAR EXCEL</span>
                  </button>
                </form>
              <?php endif; ?>
              <a href="./detalhes-cota-extra-indevidas.php" class="btn btn-light mobile-touch-btn px-4">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Voltar</span>
              </a>
            </div>
          </div>

          <!-- Card Filtro por Semana -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-calendar-week me-2 text-primary"></i>Selecione a Data
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="./detalhes-kmoscotaind.php" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-sm-8 col-md-5">
                  <label class="form-label" for="diai">
                    Semana <span class="text-danger">*</span>
                  </label>
                  <select class="form-select mobile-touch-input" name="diai" id="diai" required>
                    <option value="">Selecione a data</option>
                    <?php foreach ($opcoesSemanas as $semana): ?>
                      <?php $valEsc = htmlspecialchars($semana['valor'], ENT_QUOTES, 'UTF-8'); ?>
                      <option value="<?= $valEsc ?>" <?= ($usegunda === $semana['valor']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($semana['texto'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <input type="hidden" name="mattec" value="<?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?>" />
                </div>

                <div class="col-12 col-sm-4 col-md-3">
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-filter"></i>
                    <span>Filtrar</span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Cards por Dia da Semana -->
          <?php if (empty($diasSemanaDados)): ?>
            <div class="card card-custom mb-4">
              <div class="card-body p-3 p-md-4 text-center text-muted">
                Selecione um pedido ou uma semana para visualizar o deslocamento diário por OS.
              </div>
            </div>
          <?php else: ?>
            <?php foreach ($diasSemanaDados as $diaInfo): ?>
              <div class="card card-custom mb-3 mb-md-4">
                <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
                  <i class="fas fa-calendar-day me-2 text-primary"></i>
                  <?= htmlspecialchars($diaInfo['data_dia'] . ' - ' . $diaInfo['nome_dia'], ENT_QUOTES, 'UTF-8') ?>
                </div>

                <div class="card-body p-3 p-md-4">
                  <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover table-desloc-os align-middle mb-0 w-100">
                      <thead class="table-light">
                        <tr>
                          <th class="text-nowrap">Matricula</th>
                          <th class="text-nowrap">Nome</th>
                          <th class="text-nowrap">Endereço</th>
                          <th class="text-nowrap">Dia</th>
                          <th class="text-nowrap">Hora</th>
                          <th class="text-nowrap">OS</th>
                          <th class="text-nowrap">Origem</th>
                          <th class="text-nowrap">KM</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($diaInfo['rotas'] as $rota): ?>
                          <tr>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($rota['endereco'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['dia'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['hora'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['os'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['origem'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['km'], ENT_QUOTES, 'UTF-8') ?></td>
                          </tr>
                        <?php endforeach; ?>

                        <?php if ($diaInfo['tem_almoco']): ?>
                          <tr>
                            <td class="text-nowrap"><?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($nomeTec, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>-</td>
                            <td class="text-nowrap"><?= htmlspecialchars($diaInfo['data_dia'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>-</td>
                            <td class="text-nowrap">ALMOÇO</td>
                            <td class="text-nowrap">ALMOÇO</td>
                            <td class="text-nowrap">5.0</td>
                          </tr>
                        <?php endif; ?>

                        <?php if (is_array($diaInfo['edicao_km'])): ?>
                          <tr class="table-light">
                            <td colspan="1"><b>Mat. Operador</b></td>
                            <td colspan="6"><b>Motivo</b></td>
                            <td colspan="1"><b>KMs</b></td>
                          </tr>
                          <tr>
                            <td colspan="1"><?= htmlspecialchars($diaInfo['edicao_km']['matop'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td colspan="6"><?= htmlspecialchars($diaInfo['edicao_km']['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td colspan="1" class="text-nowrap"><?= htmlspecialchars($diaInfo['edicao_km']['km_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                          </tr>
                        <?php endif; ?>

                        <tr>
                          <td colspan="6"></td>
                          <td colspan="1"><b>Total</b></td>
                          <td colspan="1" class="text-nowrap"><b><?= htmlspecialchars($diaInfo['kms_rodados'], ENT_QUOTES, 'UTF-8') ?></b></td>
                        </tr>

                        <?php if (is_array($diaInfo['rota_calculada'])): ?>
                          <tr class="table-light">
                            <td colspan="6"><b>Rota Calculada</b></td>
                            <td colspan="1"><b>Valor</b></td>
                            <td colspan="1"><b>KMs</b></td>
                          </tr>
                          <tr>
                            <td colspan="6"></td>
                            <td colspan="1" class="text-nowrap"><?= htmlspecialchars($diaInfo['rota_calculada']['valor'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td colspan="1" class="text-nowrap"><?= htmlspecialchars($diaInfo['rota_calculada']['kms'], ENT_QUOTES, 'UTF-8') ?></td>
                          </tr>
                        <?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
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

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
</body>

</html>