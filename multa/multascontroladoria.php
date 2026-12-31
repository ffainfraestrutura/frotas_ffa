<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

function normalizarTextoMultas($valor)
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

function escapeSqlMultas($connRecurso, $valor)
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

function executarQueryMultas($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2 && $connRecurso !== null) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaMultas($resultado, $modo = null)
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

function buscarTodasLinhasMultas($connRecurso, $sql)
{
    $res = executarQueryMultas($connRecurso, $sql);
    $linhas = [];
    if ($res) {
        while ($row = buscarLinhaMultas($res, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($row)) {
                $linhas[] = $row;
            }
        }
    }
    return $linhas;
}

$usuariof = normalizarTextoMultas($_SESSION['usuario'] ?? '');
$perfil = $_SESSION['perfil'] ?? null;
$nome = normalizarTextoMultas($_SESSION['nome'] ?? '');
$tipo = trim((string)($_SESSION['tipo'] ?? ''));
$matricula = trim((string)($_SESSION['matricula'] ?? ''));

if ($perfil === null || $perfil === '') {
    echo "<script language='javascript' type='text/javascript'>window.alert('Você deve logar para ter acesso.');window.location=\"../frotas/index.php\";</script>";
    exit;
}

if ((string)$perfil === '0') {
    echo "<script language='javascript' type='text/javascript'>window.alert('Você não tem permissão.');window.location=\"../frotas/index.php\";</script>";
    exit;
}

$_SESSION['usuario'] = $usuariof;
$_SESSION['perfil'] = $perfil;
$_SESSION['nome'] = $nome;
$_SESSION['tipo'] = $tipo;
$_SESSION['matricula'] = $matricula;

if ((string)$perfil === '5') {
    $depart = 'Administrador';
} elseif ($tipo === '1') {
    $depart = 'Supervisor';
} elseif ((string)$perfil === '4' || $tipo === '4') {
    $depart = 'Frotas';
} elseif ($tipo === '6') {
    $depart = 'DP';
} elseif ($tipo === '7') {
    $depart = 'Financeiro';
} elseif ($tipo === '8') {
    $depart = 'Controladoria';
} else {
    $depart = '';
}

include_once __DIR__ . '/../conecta.php';
if (file_exists(__DIR__ . '/../conecta2.php')) {
    include_once __DIR__ . '/../conecta2.php';
}
if (file_exists(__DIR__ . '/../func/funcoes.php')) {
    include_once __DIR__ . '/../func/funcoes.php';
}
if (file_exists(__DIR__ . '/../func/log.php')) {
    include_once __DIR__ . '/../func/log.php';
}
header("Content-type: text/html; charset=utf-8");

$dbLink = $conexao ?? ($con ?? ($conn ?? null));

$etapaf = trim(normalizarTextoMultas((string)($_POST['etapaf'] ?? $_GET['etapaf'] ?? '')));
$data_inicial = trim((string)($_POST['data_inicial'] ?? $_GET['data_inicial'] ?? ''));
$data_final = trim((string)($_POST['data_final'] ?? $_GET['data_final'] ?? ''));

$etapasRows = buscarTodasLinhasMultas(
    $dbLink,
    "SELECT DISTINCT etapa
     FROM bdfrota.tbaetapamulta
     WHERE idtbaetapamulta NOT IN ('7','3')
     ORDER BY etapa ASC"
);
$listaEtapas = [];
foreach ($etapasRows as $re) {
    $etVal = trim(normalizarTextoMultas($re['etapa'] ?? ($re[0] ?? '')));
    if ($etVal !== '') {
        $listaEtapas[] = $etVal;
    }
}

$registros = [];
$exportacaoExcel = [];
$dataHojeObj = new DateTimeImmutable(date('Y-m-d'));

$idsExcluidos = "'6557','6495','6507','6510','6560','6524','6500','6498','6491','6493','6523','6517','6551','6553','6547','6529','6536','6503','6559','6549','6513','6535','6555','6539','6531','6527','3832','3831','3836','3837','3833','3835','3834','3830','6461','6466','6469','6455','6459','6463','6453','6457','6464','7269','7271','7273','7275','6505'";

if ($etapaf !== '' && $data_inicial !== '' && $data_final !== '') {
    $etapaEsc = escapeSqlMultas($dbLink, $etapaf);
    $dtIniEsc = escapeSqlMultas($dbLink, $data_inicial . ' 00:00:00');
    $dtFimEsc = escapeSqlMultas($dbLink, $data_final . ' 23:59:59');

    $filtroEtapa = ($etapaf === 'TODAS') ? '' : " AND a.etapa = '$etapaEsc'";

    $sql = "SELECT
                a.idtbmulta,
                a.etapa,
                a.datalimitecond,
                a.placa,
                a.autoinfracao,
                a.descricaoinfra,
                a.codigom,
                a.valtotal,
                a.orgao,
                b.idtbmovidatramite,
                b.dtinfra,
                b.dtvenc,
                b.valor,
                b.tramite,
                b.gravidade,
                b.apCondDV,
                b.status,
                DATEDIFF(b.apCondDV, CURDATE()) AS diferenca,
                b.idmulta,
                b.locadora,
                b.dtcons,
                b.nome,
                b.matricula,
                b.parecer,
                b.parecerpor
            FROM bdfrota.tbmulta a
            LEFT JOIN bdfrota.tbmovidatramite b
                ON a.placa = b.placa AND a.autoinfracao = b.autoinfra
            WHERE a.placa <> ''
              AND a.placa <> 'ABC1234'
              AND a.placa <> 'ABC1245'
              AND a.idtbmulta NOT IN ({$idsExcluidos})
              AND b.dtcons BETWEEN '$dtIniEsc' AND '$dtFimEsc'
              {$filtroEtapa}
            ORDER BY a.idtbmulta DESC";

    $rowsMultas = buscarTodasLinhasMultas($dbLink, $sql);
    $cacheLogPlaca = [];

    foreach ($rowsMultas as $row) {
        $placa = trim(normalizarTextoMultas($row['placa'] ?? ''));
        if ($placa === '') {
            continue;
        }

        $idtbmulta = trim((string)($row['idtbmulta'] ?? ''));
        $etapa1 = trim(normalizarTextoMultas($row['etapa'] ?? ''));
        $autoinfracao = trim(normalizarTextoMultas($row['autoinfracao'] ?? ''));
        $gravidade = trim(normalizarTextoMultas($row['gravidade'] ?? ''));
        $apCondDV = trim((string)($row['apCondDV'] ?? ''));
        $datainfra = trim((string)($row['dtinfra'] ?? ''));
        $valtotalNum = (float)str_replace(',', '.', (string)($row['valtotal'] ?? ($row['valor'] ?? 0)));
        $tramite = trim(normalizarTextoMultas($row['tramite'] ?? ''));
        $nomecond = trim(normalizarTextoMultas($row['nome'] ?? ''));
        $matriculacond = trim(normalizarTextoMultas($row['matricula'] ?? ''));

        if ($nomecond === '' && $datainfra !== '') {
            $placaEsc = escapeSqlMultas($dbLink, $placa);
            $dtInfEsc = escapeSqlMultas($dbLink, $datainfra);
            $condRows = buscarTodasLinhasMultas(
                $dbLink,
                "SELECT matricula, nome
                 FROM bdfrota.tbcondutor
                 WHERE placaassoc = '$placaEsc'
                   AND dataassoc <= '$dtInfEsc'
                   AND datadissoc >= '$dtInfEsc'
                   AND datadissoc <> '0000-00-00 00:00:00'
                 LIMIT 1"
            );
            if (!empty($condRows)) {
                $nomecond = trim(normalizarTextoMultas($condRows[0]['nome'] ?? ''));
                $matriculacond = trim(normalizarTextoMultas($condRows[0]['matricula'] ?? ''));
            }
        }

        $titleInfo = '';
        if (!isset($cacheLogPlaca[$placa])) {
            $placaEsc = escapeSqlMultas($dbLink, $placa);
            $logMaxRows = buscarTodasLinhasMultas(
                $dbLink,
                "SELECT MAX(idtblog) AS max_id
                 FROM bdfrota.tblog
                 WHERE placa = '$placaEsc' AND (tipo = 'cadastro' OR tipo = 'edição')"
            );
            $idtblog = trim((string)($logMaxRows[0]['max_id'] ?? ($logMaxRows[0][0] ?? '')));
            $infoLog = '';
            if ($idtblog !== '') {
                $idLogEsc = escapeSqlMultas($dbLink, $idtblog);
                $logDetRows = buscarTodasLinhasMultas(
                    $dbLink,
                    "SELECT acao, mat_autor, data_e_hora
                     FROM bdfrota.tblog
                     WHERE idtblog = '$idLogEsc'
                     LIMIT 1"
                );
                if (!empty($logDetRows)) {
                    $acao = trim(normalizarTextoMultas($logDetRows[0]['acao'] ?? ''));
                    $autorMat = trim(normalizarTextoMultas($logDetRows[0]['mat_autor'] ?? ''));
                    $datamov = trim((string)($logDetRows[0]['data_e_hora'] ?? ''));
                    $autorNome = $autorMat;
                    if ($autorMat === '003535' || $autorMat === '003427') {
                        $autorNome = 'EQUIPE TI';
                    } elseif ($autorMat !== '') {
                        $autEsc = escapeSqlMultas($dbLink, $autorMat);
                        $autRows = buscarTodasLinhasMultas(
                            $dbLink,
                            "SELECT nome FROM bdaniel.tbfuncionario WHERE matricula = '$autEsc' LIMIT 1"
                        );
                        if (!empty($autRows) && trim((string)($autRows[0]['nome'] ?? '')) !== '') {
                            $autorNome = trim(normalizarTextoMultas($autRows[0]['nome']));
                        }
                    }
                    $dtMovObj = $datamov !== '' ? DateTime::createFromFormat('Y-m-d H:i:s', $datamov) : false;
                    $datamovf = $dtMovObj ? $dtMovObj->format('d/m/Y') : $datamov;
                    $infoLog = "Atualizada em: {$datamovf}; Descrição: {$acao}; Realizada por: {$autorNome}.";
                }
            }
            $cacheLogPlaca[$placa] = $infoLog;
        }
        $titleInfo = $cacheLogPlaca[$placa];

        $datainfra2 = '-';
        if ($datainfra !== '' && $datainfra !== '0000-00-00 00:00:00') {
            $dtInfObj = DateTime::createFromFormat('Y-m-d H:i:s', $datainfra) ?: date_create($datainfra);
            if ($dtInfObj) {
                $datainfra2 = $dtInfObj->format('d/m/Y');
            }
        }

        $apCondDV3 = '00/00/0000';
        $apresTexto = 'Prazo indeterminado.';
        $apresClasse = '';

        if ($tramite === 'Finalizado Frota') {
            $apresTexto = 'CONDUTOR INDICADO';
            $apresClasse = 'text-success fw-semibold';
        } elseif ($apCondDV !== '' && $apCondDV !== '0000-00-00' && $apCondDV !== '0000-00-00 00:00:00') {
            $dtApObj = DateTime::createFromFormat('Y-m-d H:i:s', $apCondDV) ?: date_create($apCondDV);
            if ($dtApObj) {
                $fmtCheck = $dtApObj->format('d/m/Y');
                if ($fmtCheck !== '01/01/0001' && $fmtCheck !== '00/00/0000') {
                    $apCondDV3 = $fmtCheck;
                    $dtApImm = DateTimeImmutable::createFromMutable($dtApObj);
                    $intervalo = $dataHojeObj->diff($dtApImm)->format('%a dia(s)');
                    if ($dataHojeObj > $dtApImm) {
                        $apresTexto = 'Prazo vencido.';
                        $apresClasse = 'situacao-vencido';
                    } else {
                        $apresTexto = "Prazo em aberto: {$intervalo}.";
                        $apresClasse = 'situacao-aberto';
                    }
                }
            }
        }

        $valorFmt = 'R$ ' . number_format($valtotalNum, 2, ',', '.');

        $registros[] = [
            'idtbmulta'   => $idtbmulta,
            'placa'       => $placa,
            'title'       => $titleInfo,
            'nomecond'    => $nomecond,
            'gravidade'   => $gravidade,
            'autoinfra'   => $autoinfracao,
            'datainfra'   => $datainfra2,
            'apCondDV'    => $apCondDV3,
            'apres_texto' => $apresTexto,
            'apres_classe'=> $apresClasse,
            'valor_fmt'   => $valorFmt,
            'etapa'       => $etapa1,
        ];

        $exportacaoExcel[] = [
            'Placa'                => $placa,
            'Condutor'             => $nomecond,
            'Gravidade'            => $gravidade,
            'Nº do Auto'           => $autoinfracao,
            'Data Infração'        => $datainfra2,
            'Apresentar condutor em'=> $apCondDV3,
            'Situação'             => $apresTexto,
            'Valor'                => $valorFmt,
            'Trâmite'              => $etapa1,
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
  <meta name="description" content="FFA Infraestrutura - Listar Multas" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>Listar Multas | Portal FFA</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/2.1.3/css/dataTables.dataTables.css" />
  <link href="../src/css/styles.css" rel="stylesheet" />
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
      gap: 0.4rem;
    }

    #tabela1 {
      font-size: 0.82rem;
      width: 100% !important;
    }

    #tabela1 th,
    #tabela1 td {
      vertical-align: middle;
    }

    .situacao-vencido {
      color: #ffffff;
      background-color: #dc3545;
      display: inline-block;
      padding: 0.25rem 0.55rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.78rem;
    }

    .situacao-aberto {
      color: #ffffff;
      background-color: #0d6efd;
      display: inline-block;
      padding: 0.25rem 0.55rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.78rem;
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
  <?php
  include "../menu.php";
  ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-traffic-light me-2"></i>Multas
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                <?= $depart !== '' ? 'Departamento: <strong>' . htmlspecialchars($depart, ENT_QUOTES, 'UTF-8') . '</strong> · ' : '' ?>
                Usuário: <strong><?= htmlspecialchars($nome !== '' ? $nome : $usuariof, ENT_QUOTES, 'UTF-8') ?></strong>
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarMultasExcel()">
                  <i class="fas fa-file-excel"></i>
                  <span>Gerar Excel</span>
                </button>
              <?php endif; ?>
              <a href="dashboard.php" class="btn btn-light mobile-touch-btn px-4">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Voltar</span>
              </a>
            </div>
          </div>

          <!-- Card Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Filtre por Etapa e por Data de Cadastro no Sistema FFA
            </div>
            <div class="card-body p-3 p-md-4">
              <form method="post" action="">
                <div class="row g-3 align-items-end">
                  <div class="col-12 col-md-4">
                    <label class="form-label" for="etapaf">Etapa <span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input" name="etapaf" id="etapaf" required>
                      <option value="" <?= $etapaf === '' ? 'selected' : '' ?>>Selecione...</option>
                      <option value="TODAS" <?= $etapaf === 'TODAS' ? 'selected' : '' ?>>TODAS</option>
                      <?php foreach ($listaEtapas as $etItem): ?>
                        <?php $etSafe = htmlspecialchars($etItem, ENT_QUOTES, 'UTF-8'); ?>
                        <option value="<?= $etSafe ?>" <?= ($etapaf === $etItem) ? 'selected' : '' ?>><?= $etSafe ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="data_inicial">Data inicial <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="date" name="data_inicial" id="data_inicial" value="<?= htmlspecialchars($data_inicial, ENT_QUOTES, 'UTF-8') ?>" required />
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="data_final">Data final <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="date" name="data_final" id="data_final" value="<?= htmlspecialchars($data_final, ENT_QUOTES, 'UTF-8') ?>" required />
                  </div>

                  <div class="col-12">
                    <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                      <i class="fas fa-search"></i>
                      <span>Filtrar</span>
                    </button>
                  </div>
                </div>
              </form>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Ocorrências de Multas
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registros) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabela1" class="table table-striped table-bordered table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Condutor</th>
                      <th class="text-nowrap">Gravidade</th>
                      <th class="text-nowrap">Nº do Auto</th>
                      <th class="text-nowrap">Data Infração</th>
                      <th class="text-nowrap">Apresentar condutor em</th>
                      <th class="text-nowrap">Situação</th>
                      <th class="text-nowrap text-end">Valor</th>
                      <th class="text-nowrap">Trâmite</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($registros as $reg): ?>
                      <tr>
                        <td class="text-nowrap" title="<?= htmlspecialchars($reg['title'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($reg['placa'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars($reg['nomecond'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($reg['gravidade'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($reg['autoinfra'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($reg['datainfra'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($reg['apCondDV'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap">
                          <?php if ($reg['apres_classe'] !== ''): ?>
                            <span class="<?= htmlspecialchars($reg['apres_classe'], ENT_QUOTES, 'UTF-8') ?>">
                              <?= htmlspecialchars($reg['apres_texto'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                          <?php else: ?>
                            <?= htmlspecialchars($reg['apres_texto'], ENT_QUOTES, 'UTF-8') ?>
                          <?php endif; ?>
                        </td>
                        <td class="text-nowrap text-end"><?= htmlspecialchars($reg['valor_fmt'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($reg['etapa'], ENT_QUOTES, 'UTF-8') ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <div class="mt-3 pt-2 border-top small">
                <strong class="d-block mb-1 text-dark">Legenda tabela:</strong>
                <div class="text-primary fw-semibold">Multas no prazo</div>
                <div class="text-danger fw-semibold">Multas vencidas</div>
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

  <!-- Modal data enviado para desconto -->
  <div class="modal fade" id="dataEnvio" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title" id="exampleModalLabel">Detalhes do Envio</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-3 p-md-4">
          <label class="form-label">Auto de Infração</label>
          <input id="incluirAuto" type="text" class="form-control mobile-touch-input mb-3" disabled />

          <label class="form-label">Data de Envio para desconto</label>
          <input id="incluirData" type="datetime-local" class="form-control mobile-touch-input" disabled />
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary mobile-touch-btn px-4" data-bs-dismiss="modal">Fechar</button>
        </div>
      </div>
    </div>
  </div>

  <script type="text/javascript" charset="utf8" src="https://code.jquery.com/jquery-3.7.1.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/2.1.3/js/dataTables.js"></script>
  <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.2/moment.min.js"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

  <script type="text/javascript">
    const DADOS_EXCEL_MULTAS = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function exportarMultasExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      if (!Array.isArray(DADOS_EXCEL_MULTAS) || DADOS_EXCEL_MULTAS.length === 0) {
        alert('Não há dados para exportar.');
        return;
      }

      const worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_MULTAS);
      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Multas');

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const link = document.createElement('a');
      link.href = url;
      link.download = 'relatorio-multas.xlsx';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);

      setTimeout(function () {
        URL.revokeObjectURL(url);
      }, 1000);
    }

    function popupParecer(idtbmovidatramite, parecerpor) {
      const elId = document.getElementById('id');
      const elAutor = document.getElementById('autor');
      if (elId) {
        elId.innerHTML = 'Parecer: ' + idtbmovidatramite;
        $('#id').attr('value', idtbmovidatramite);
      }
      if (elAutor) {
        elAutor.innerHTML = 'Autor: ' + parecerpor;
        $('#autor').attr('value', parecerpor);
      }
    }

    function infoDesconto(autoinfra, placa) {
      const dadosEnviar = JSON.stringify({ autoinfracao: autoinfra, placa: placa });

      $.ajax({
        method: 'POST',
        url: './func/consultarenvio.php',
        data: dadosEnviar,
        dataType: 'json',
        encode: true,
        success: function (resposta) {
          if (resposta) {
            $('#incluirAuto').val(resposta.auto || '');
            $('#incluirData').val(resposta.data_log || '');
          }
        },
        error: function (jqXHR, textStatus, errorThrown) {
          console.error(jqXHR, textStatus, errorThrown);
        }
      });
    }

    $(document).ready(function () {
      if (typeof DataTable !== 'undefined' && typeof DataTable.datetime === 'function') {
        DataTable.datetime('DD/MM/YYYY');
      }

      if ($.fn && $.fn.DataTable) {
        $('#tabela1').DataTable({
          order: [[4, 'desc']],
          language: {
            decimal: '',
            emptyTable: 'Nada para exibir',
            info: 'Mostrando de _START_ até _END_ de _TOTAL_ registros',
            infoEmpty: 'Exibindo página 0 de 0 de 0 registros',
            infoFiltered: '(filtrado do total de _MAX_ registros)',
            infoPostFix: '',
            thousands: ',',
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
          }
        });
      }
    });
  </script>
</body>

</html>