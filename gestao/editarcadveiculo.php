<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

$matriculasRestritas = [
    '160030','500422', '501285',
    '410039', '501640', '500459', '411425', '003931'
];

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
} elseif (in_array((string)$matricula, $matriculasRestritas, true)) {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

$link = $_SERVER['REQUEST_URI'] ?? '';
if (strpos($link, '=') !== false) {
    $idtbveiculo = trim((string)($_GET['idtbveiculo'] ?? ''));
} else {
    $idtbveiculo = trim((string)($_POST['idtbveiculo'] ?? ''));
}

include "../conecta2.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTexto($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = ((string)$valor);

    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
    }

    $dicionario = [
        'Ã¡' => 'á', 'Ã¢' => 'â', 'Ã£' => 'ã', 'Ã¤' => 'ä', 'Ãª' => 'ê', 'Ã©' => 'é', 'Ã¨' => 'è',
        'Ã­' => 'í', 'Ã¬' => 'ì', 'Ã³' => 'ó', 'Ã´' => 'ô', 'Ãµ' => 'õ', 'Ã¶' => 'ö',
        'Ãº' => 'ú', 'Ã¼' => 'ü', 'Ã§' => 'ç', 'Ã' => 'Á', 'Ã‚' => 'Â', 'Ãƒ' => 'Ã',
        'Ã„' => 'Ä', 'Ã‰' => 'É', 'ÃŠ' => 'Ê', 'Ã' => 'Í', 'Ã“' => 'Ó', 'Ã”' => 'Ô',
        'Ã•' => 'Õ', 'Ãš' => 'Ú', 'Ãœ' => 'Ü', 'Ã‡' => 'Ç', 'Ã±' => 'ñ', 'Ã‘' => 'Ñ',
        'ÃƒÂ‡' => 'Ç', 'ÃƒÂƒ' => 'Ã', 'ÃƒÂ“' => 'Ó', 'ÃƒÂ‰' => 'É',
        'Âº' => 'º', 'Âª' => 'ª', 'Â°' => '°', 'Â' => ''
    ];

    return strtr($texto, $dicionario);
}

function extrairDataInput($valor)
{
    $str = trim((string)($valor ?? ''));
    if ($str === '' || $str === '0000-00-00' || strpos($str, '0000-00-00') === 0) {
        return '';
    }
    return substr($str, 0, 10);
}

function extrairHoraInput($valor)
{
    $str = trim((string)($valor ?? ''));
    if (strlen($str) < 16) {
        return '';
    }
    $hora = substr($str, 11, 8);
    return ($hora === '00:00:00') ? '' : substr($hora, 0, 5);
}

// Valores padrão
$placa = '';
$marca = '';
$modelo = '';
$versao = '';
$categoria = '';
$anofabr = '';
$anomodelo = '';
$tipoVeicClass = '';
$aplicacao = '';
$zerokm = '';
$renavam = '';
$chassi = '';
$nummotor = '';
$uf = '';
$combustivel = '';
$tanque = '';
$motorizacao = '';
$cor = '';
$nportas = '';
$npassageiros = '';
$qtdeixos = '';
$qtdpneus = '';
$qtdestepe = '';
$aro = '';
$calibragem = '';
$velocmax = '';
$gnv = '';
$gps = '';
$tagpedagio = '';
$status = '';
$hodometro = '';
$tipoposse = '';
$idlocador = '';
$hodometroinicial = '';
$obsveiculo = '';
$basegestao = '';
$ccusto = '';
$unidade = '';
$statusvel = '';
$datamovimentacao = '';
$horamovimentacao = '';
$matcond = '';
$oficina = '';
$dtentrega = '';
$dtdevolucao = '';
$tipovel = '';
$situacao = '';
$doccrlv = '';
$airbag = '';
$gpsemp = '';
$rack = '';
$ncontloc = '';
$dtdisponivelloc = '';
$dtdevolucaoloc = '';
$valaquisicaoRaw = '';
$blindagem = '';
$bo = '';
$basegestaof = '';
$dttermo1 = '';
$dtdisp1 = '';

if ($idtbveiculo !== '') {
    $sql = "SELECT * FROM bdfrota.tbveiculo WHERE idtbveiculo = '" . addslashes($idtbveiculo) . "' LIMIT 1";
    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
    $row = app_fetch_array($resultado, PDO::FETCH_ASSOC);

    if (is_array($row)) {
        $idtbveiculo = (string)($row['idtbveiculo'] ?? $idtbveiculo);
        $placa = normalizarTexto($row['placa'] ?? '');
        $marca = trim((string)($row['marca'] ?? ''));
        $modelo = trim((string)($row['modelo'] ?? ''));
        $versao = normalizarTexto($row['versao'] ?? '');
        $categoria = trim((string)($row['categoria'] ?? ''));
        $anofabr = trim((string)($row['anofabr'] ?? ''));
        $anomodelo = trim((string)($row['anomodelo'] ?? ''));
        $tipoVeicClass = trim((string)($row['tipo'] ?? ''));
        $aplicacao = trim((string)($row['aplicacao'] ?? ''));
        $zerokm = trim((string)($row['zerokm'] ?? ''));
        $renavam = trim((string)($row['renavam'] ?? ''));
        $chassi = normalizarTexto($row['chassi'] ?? '');
        $nummotor = normalizarTexto($row['nummotor'] ?? '');
        $uf = trim((string)($row['uf'] ?? ''));
        $combustivel = trim((string)($row['combustivel'] ?? ''));
        $tanque = trim((string)($row['tanque'] ?? ''));
        $motorizacao = trim((string)($row['motorizacao'] ?? ''));
        $cor = normalizarTexto($row['cor'] ?? '');
        $nportas = trim((string)($row['nportas'] ?? ''));
        $npassageiros = trim((string)($row['npassageiros'] ?? ''));
        $qtdeixos = trim((string)($row['qtdeixos'] ?? ''));
        $qtdpneus = trim((string)($row['qtdpneus'] ?? ''));
        $qtdestepe = trim((string)($row['qtdestepe'] ?? ''));
        $aro = trim((string)($row['aro'] ?? ''));
        $calibragem = trim((string)($row['calibragem'] ?? ''));
        $velocmax = trim((string)($row['velocmax'] ?? ''));
        $gnv = trim((string)($row['gnv'] ?? ''));
        $gps = trim((string)($row['gps'] ?? ''));
        $tagpedagio = trim((string)($row['tagpedagio'] ?? ''));
        $status = trim((string)($row['status'] ?? ''));
        $hodometro = trim((string)($row['hodometro'] ?? ''));
        $tipoposse = trim((string)($row['tipoposse'] ?? ''));
        $idlocador = trim((string)($row['idlocador'] ?? ''));
        $hodometroinicial = trim((string)($row['hodometroinicial'] ?? ''));
        $obsveiculo = normalizarTexto($row['obsveiculo'] ?? '');
        $basegestao = trim((string)($row['basegestao'] ?? ''));
        $basegestaof = $basegestao;
        $ccusto = normalizarTexto($row['ccusto'] ?? '');
        $unidade = strtoupper(trim((string)($row['unidade'] ?? '')));
        $statusvel = trim((string)($row['statusvel'] ?? ''));

        $datamov = (string)($row['datamovimentacao'] ?? '');
        $datamovimentacao = extrairDataInput($datamov);
        $horamovimentacao = extrairHoraInput($datamov);

        $matcond = trim((string)($row['matcond'] ?? ''));
        $oficina = normalizarTexto($row['oficina'] ?? '');
        $dtentrega = extrairDataInput($row['dtentrega'] ?? '');
        $dtdevolucao = extrairDataInput($row['dtdevolucao'] ?? '');
        $tipovel = trim((string)($row['tipovel'] ?? ''));
        $situacao = trim((string)($row['situacao'] ?? ''));
        $doccrlv = normalizarTexto($row['doccrlv'] ?? '');
        $airbag = trim((string)($row['airbag'] ?? ''));
        $gpsemp = normalizarTexto($row['gpsemp'] ?? '');
        $rack = trim((string)($row['rack'] ?? ''));
        $ncontloc = normalizarTexto($row['ncontloc'] ?? '');
        $dtdisponivelloc = extrairDataInput($row['dtdisponivelloc'] ?? '');
        $dtdevolucaoloc = extrairDataInput($row['dtdevolucaoloc'] ?? '');
        $valaquisicaoRaw = trim((string)($row['valaquisicao'] ?? ''));
        $blindagem = normalizarTexto($row['blindagem'] ?? '');
        $bo = trim((string)($row['bo'] ?? ''));
        $dttermo1 = extrairDataInput($row['dttermodisp'] ?? '');
        $dtdisp1 = extrairDataInput($row['dtdesmobilizacao'] ?? '');
    }
}

if ($valaquisicaoRaw === '') {
    $valaquisicao = 'R$ 0,00';
} elseif (strpos($valaquisicaoRaw, '.') !== false) {
    $valaquisicao = 'R$ ' . str_replace('.', ',', $valaquisicaoRaw);
} else {
    $valaquisicao = 'R$ ' . $valaquisicaoRaw . ',00';
}

$disableLocador = ($tipoposse !== 'LOCADO') ? 'disabled' : '';
$disableBaseFfa = ($tipoposse !== 'PRÓPRIO') ? 'disabled' : '';

// Carregar listas para selects
$aplicacoes = [];
$sqlAp = "SELECT idtbaplicacaoveic, aplicacao FROM bdfrota.tbaplicacaoveic ORDER BY aplicacao";
$resAp = app_query($conexao, $sqlAp) or die(app_db_error($conexao));
while ($rAp = app_fetch_array($resAp, PDO::FETCH_ASSOC)) {
    if (!is_array($rAp)) continue;
    $aplicacoes[] = [
        'id' => (string)($rAp['idtbaplicacaoveic'] ?? ''),
        'nome' => normalizarTexto($rAp['aplicacao'] ?? ''),
    ];
}

$marcas = [];
$sqlM = "SELECT idtbmarcaveic, marca FROM bdfrota.tbmarcaveic WHERE idtbmarcaveic NOT IN (16,35,18,34,39,1059,30,32,1057,29,22,27,25,28,20,24,17,33,31) AND idtbmarcaveic NOT BETWEEN 40 AND 1055 AND marca <> '' ORDER BY marca";
$resM = app_query($conexao, $sqlM) or die(app_db_error($conexao));
while ($rM = app_fetch_array($resM, PDO::FETCH_ASSOC)) {
    if (!is_array($rM)) continue;
    $marcas[] = [
        'id' => (string)($rM['idtbmarcaveic'] ?? ''),
        'nome' => normalizarTexto($rM['marca'] ?? ''),
    ];
}

$modelos = [];
$sqlMod = "SELECT marca, modelo, idtbmodeloveic FROM bdfrota.tbmodeloveic WHERE idtbmodeloveic NOT IN (135,1476,1442,1441,1440,1475,158,1449) AND idtbmodeloveic NOT BETWEEN 159 AND 206 AND idtbmodeloveic NOT BETWEEN 209 AND 1438 ORDER BY modelo";
$resMod = app_query($conexao, $sqlMod) or die(app_db_error($conexao));
while ($rMod = app_fetch_array($resMod, PDO::FETCH_ASSOC)) {
    if (!is_array($rMod)) continue;
    $modelos[] = [
        'id' => (string)($rMod['idtbmodeloveic'] ?? ''),
        'marca' => trim((string)($rMod['marca'] ?? '')),
        'nome' => normalizarTexto($rMod['modelo'] ?? ''),
    ];
}

$statusVeiculos = [];
$sqlSv = "SELECT idtbastatusvel, status, statusgeral FROM bdfrota.tbastatusvel WHERE idtbastatusvel NOT IN ('18','7','13','19','39') ORDER BY status";
$resSv = app_query($conexao, $sqlSv) or die(app_db_error($conexao));
while ($rSv = app_fetch_array($resSv, PDO::FETCH_ASSOC)) {
    if (!is_array($rSv)) continue;
    $sg = (string)($rSv['statusgeral'] ?? '');
    if ($sg === '0') {
        $sgClass = 'inativo';
    } elseif ($sg === '1') {
        $sgClass = 'ativo';
    } else {
        $sgClass = 'semreg';
    }
    $statusVeiculos[] = [
        'id' => (string)($rSv['idtbastatusvel'] ?? ''),
        'nome' => normalizarTexto($rSv['status'] ?? ''),
        'classe' => $sgClass,
    ];
}

$tiposVeiculo = [];
$sqlTv = "SELECT idtbatipovel, tipo FROM bdfrota.tbatipovel ORDER BY tipo";
$resTv = app_query($conexao, $sqlTv) or die(app_db_error($conexao));
while ($rTv = app_fetch_array($resTv, PDO::FETCH_ASSOC)) {
    if (!is_array($rTv)) continue;
    $tiposVeiculo[] = [
        'id' => (string)($rTv['idtbatipovel'] ?? ''),
        'nome' => normalizarTexto($rTv['tipo'] ?? ''),
    ];
}

$situacoes = [];
$sqlSit = "SELECT DISTINCT situacao FROM bdfrota.tbveiculo WHERE situacao IS NOT NULL AND situacao <> '' ORDER BY situacao";
$resSit = app_query($conexao, $sqlSit) or die(app_db_error($conexao));
while ($rSit = app_fetch_array($resSit, PDO::FETCH_ASSOC)) {
    if (!is_array($rSit)) continue;
    $situacoes[] = normalizarTexto($rSit['situacao'] ?? '');
}

$gpsEmpresas = [];
$sqlGps = "SELECT fantasia FROM bdfrota.tbfornecedor WHERE tipo = 5 AND fantasia IS NOT NULL AND fantasia <> '' ORDER BY fantasia";
$resGps = app_query($conexao, $sqlGps) or die(app_db_error($conexao));
while ($rGps = app_fetch_array($resGps, PDO::FETCH_ASSOC)) {
    if (!is_array($rGps)) continue;
    $gpsEmpresas[] = normalizarTexto($rGps['fantasia'] ?? '');
}

$blindagens = [];
$sqlBl = "SELECT DISTINCT blindagem FROM bdfrota.tbveiculo WHERE blindagem IS NOT NULL AND blindagem <> '' ORDER BY blindagem";
$resBl = app_query($conexao, $sqlBl) or die(app_db_error($conexao));
while ($rBl = app_fetch_array($resBl, PDO::FETCH_ASSOC)) {
    if (!is_array($rBl)) continue;
    $blindagens[] = normalizarTexto($rBl['blindagem'] ?? '');
}

$locadoras = [];
$sqlLoc = "SELECT idtbfornecedor, fantasia FROM bdfrota.tbfornecedor WHERE tipo = '4' AND status = '1' ORDER BY fantasia";
$resLoc = app_query($conexao, $sqlLoc) or die(app_db_error($conexao));
while ($rLoc = app_fetch_array($resLoc, PDO::FETCH_ASSOC)) {
    if (!is_array($rLoc)) continue;
    $locadoras[] = [
        'id' => (string)($rLoc['idtbfornecedor'] ?? ''),
        'nome' => normalizarTexto($rLoc['fantasia'] ?? ''),
    ];
}

$filiais = [];
$sqlFil = "SELECT cnpj, descricao FROM bdcorp.tbfilial WHERE cnpj IS NOT NULL AND cnpj <> '' ORDER BY descricao";
$resFil = app_query($conexao, $sqlFil) or die(app_db_error($conexao));
while ($rFil = app_fetch_array($resFil, PDO::FETCH_ASSOC)) {
    if (!is_array($rFil)) continue;
    $filiais[] = [
        'cnpj' => trim((string)($rFil['cnpj'] ?? '')),
        'nome' => normalizarTexto($rFil['descricao'] ?? ''),
    ];
}

$basesGestao = [];
$sqlBg = "SELECT DISTINCT basegestao FROM bdfrota.tbveiculo WHERE basegestao IS NOT NULL AND basegestao <> '' ORDER BY basegestao";
$resBg = app_query($conexao, $sqlBg) or die(app_db_error($conexao));
while ($rBg = app_fetch_array($resBg, PDO::FETCH_ASSOC)) {
    if (!is_array($rBg)) continue;
    $basesGestao[] = normalizarTexto($rBg['basegestao'] ?? '');
}

// Bases de SC disponíveis mesmo antes do primeiro veículo associado.
foreach (['ITAJAI', 'BLUMENAU'] as $baseSc) {
    if (!in_array($baseSc, array_map(static fn($base) => strtoupper(trim($base)), $basesGestao), true)) {
        $basesGestao[] = $baseSc;
    }
}
sort($basesGestao, SORT_NATURAL | SORT_FLAG_CASE);

$centrosCusto = [];
$sqlCc = "SELECT descricao AS ccusto FROM bdcorp.tbccusto WHERE descricao IS NOT NULL AND descricao <> '' ORDER BY descricao";
$resCc = app_query($conexao, $sqlCc) or die(app_db_error($conexao));
while ($rCc = app_fetch_array($resCc, PDO::FETCH_ASSOC)) {
    if (!is_array($rCc)) continue;
    $centrosCusto[] = normalizarTexto($rCc['ccusto'] ?? '');
}

$ufs = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Editar Cadastro de Veículo" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Editar Cadastro de Veículo | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- jQuery, Masks e MaskMoney -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
  <script type="text/javascript" src="https://cdn.jsdelivr.net/gh/plentz/jquery-maskmoney@master/dist/jquery.maskMoney.min.js"></script>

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

    .btn-collapse {
      background: none;
      border: none;
      color: #475569;
      cursor: pointer;
      padding: 0.25rem 0.5rem;
      transition: transform 0.25s ease;
    }

    .btn-collapse.rotated {
      transform: rotate(180deg);
    }

    .form-label {
      font-weight: 600;
      font-size: 0.85rem;
      color: #1e293b;
      margin-bottom: 0.35rem;
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 0.95rem;
    }

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.92rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
    }

    .btn-add-inline {
      min-width: 44px;
      min-height: 44px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 8px;
    }

    .action-bar-sticky {
      position: sticky;
      bottom: 12px;
      z-index: 1040;
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(8px);
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 0.85rem 1rem;
      box-shadow: 0 6px 20px rgba(15, 23, 42, 0.12);
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-placa-badge {
        width: 100%;
        text-align: center;
        display: block;
      }

      .action-bar-sticky .btn {
        width: 100%;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

  <!-- nav -->
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">

    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-edit me-2"></i>Editar Cadastro de Veículo
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Atualize os dados cadastrais, especificações, movimentação e posse do veículo.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-placa-badge">
                <i class="fas fa-car text-primary me-1"></i>
                Placa: <strong><?= htmlspecialchars($placa !== '' ? $placa : '—', ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <form method="post" action="./control/editarcadveiculo.php" enctype="multipart/form-data">
            <input type="hidden" name="idtbveiculo" id="idtbveiculo" value="<?= htmlspecialchars($idtbveiculo, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="matr_autor" id="matr_autor" value="<?= htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8') ?>">

            <div class="small text-danger fw-semibold mb-3">
              * Campos obrigatórios.
            </div>

            <!-- SEÇÃO 1: Identificação e Classificação -->
            <div class="card card-custom mb-3">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-car text-primary me-2"></i>Identificação e Classificação
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#secIdentificacao" id="btnSec1" onclick="girarBotao('btnSec1')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="secIdentificacao">
                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="status">Status <span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input" name="status" id="status" required>
                      <option value="">Selecione...</option>
                      <option value="1" <?= ($status === '1') ? 'selected' : '' ?>>Ativo</option>
                      <option value="0" <?= ($status === '0') ? 'selected' : '' ?>>Inativo</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="placa">Placa <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="placa" id="placa" placeholder="Nº da Placa" required value="<?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="uf">UF de origem do veículo<span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input" name="uf" id="uf" required>
                      <?php foreach ($ufs as $ufItem): ?>
                        <option value="<?= $ufItem ?>" <?= ($uf === $ufItem) ? 'selected' : '' ?>><?= $ufItem ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="aplicacaofrota">Aplicação na frota <span class="text-danger">*</span></label>
                    <select name="aplicacaofrota" id="aplicacaofrota" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <?php foreach ($aplicacoes as $ap): ?>
                        <option value="<?= htmlspecialchars($ap['id'], ENT_QUOTES, 'UTF-8') ?>" <?= ($aplicacao === $ap['id']) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($ap['nome'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="zerokm">O veículo é 0km? <span class="text-danger">*</span></label>
                    <select name="zerokm" id="zerokm" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <option value="0" <?= ($zerokm === '0') ? 'selected' : '' ?>>Não</option>
                      <option value="1" <?= ($zerokm === '1') ? 'selected' : '' ?>>Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="categoria">Categoria <span class="text-danger">*</span></label>
                    <select name="categoria" id="categoria" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <option value="motocicleta" <?= ($categoria === 'motocicleta') ? 'selected' : '' ?>>Motocicleta</option>
                      <option value="automovel" <?= ($categoria === 'automovel') ? 'selected' : '' ?>>Automóvel</option>
                      <option value="microonibus" <?= ($categoria === 'microonibus') ? 'selected' : '' ?>>Microônibus</option>
                      <option value="onibus" <?= ($categoria === 'onibus') ? 'selected' : '' ?>>Ônibus</option>
                      <option value="reboque" <?= ($categoria === 'reboque') ? 'selected' : '' ?>>Reboque</option>
                      <option value="caminhonete" <?= ($categoria === 'caminhonete') ? 'selected' : '' ?>>Caminhonete</option>
                      <option value="caminhao" <?= ($categoria === 'caminhao') ? 'selected' : '' ?>>Caminhão</option>
                      <option value="camioneta" <?= ($categoria === 'camioneta') ? 'selected' : '' ?>>Camioneta</option>
                      <option value="utilitario" <?= ($categoria === 'utilitario') ? 'selected' : '' ?>>Utilitário</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="tipoveic">Classificação</label>
                    <select name="tipoveic" id="tipoveic" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <option value="De passageiros" <?= ($tipoVeicClass === 'De passageiros') ? 'selected' : '' ?>>De passageiros</option>
                      <option value="De carga" <?= ($tipoVeicClass === 'De carga') ? 'selected' : '' ?>>De carga</option>
                      <option value="De carga caminhonete" <?= ($tipoVeicClass === 'De carga caminhonete') ? 'selected' : '' ?>>De carga caminhonete</option>
                      <option value="Misto" <?= ($tipoVeicClass === 'Misto') ? 'selected' : '' ?>>Misto</option>
                      <option value="De competição" <?= ($tipoVeicClass === 'De competição') ? 'selected' : '' ?>>De competição</option>
                      <option value="De tração" <?= ($tipoVeicClass === 'De tração') ? 'selected' : '' ?>>De tração</option>
                      <option value="Especial" <?= ($tipoVeicClass === 'Especial') ? 'selected' : '' ?>>Especial</option>
                      <option value="De coleção" <?= ($tipoVeicClass === 'De coleção') ? 'selected' : '' ?>>De coleção</option>
                    </select>
                  </div>
                </div>
              </div>
            </div>

            <!-- SEÇÃO 2: Marca, Modelo e Ano -->
            <div class="card card-custom mb-3">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-industry text-primary me-2"></i>Marca, Modelo e Ano
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#secModelo" id="btnSec2" onclick="girarBotao('btnSec2')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="secModelo">
                <div class="row g-3">
                  <div class="col-12 col-md-6 col-lg-3">
                    <label class="form-label" for="marca">Marca <span class="text-danger">*</span></label>
                    <div class="d-flex gap-2">
                      <select name="marca" id="marca" class="form-select mobile-touch-input" required>
                        <option value="">Selecione...</option>
                        <?php foreach ($marcas as $m): ?>
                          <option value="<?= htmlspecialchars($m['id'], ENT_QUOTES, 'UTF-8') ?>" <?= ($marca === $m['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['nome'], ENT_QUOTES, 'UTF-8') ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <a class="btn btn-outline-primary btn-add-inline" title="Adicionar nova marca" href="./cadastromarcaveic.php" target="_blank">
                        <i class="fas fa-plus"></i>
                      </a>
                    </div>
                  </div>

                  <div class="col-12 col-md-6 col-lg-3">
                    <label class="form-label" for="modelo">Modelo <span class="text-danger">*</span></label>
                    <div class="d-flex gap-2">
                      <select name="modelo" id="modelo" class="form-select mobile-touch-input" required>
                        <option value="">Selecione...</option>
                        <?php foreach ($modelos as $mod): ?>
                          <option data-marca="<?= htmlspecialchars($mod['marca'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($mod['id'], ENT_QUOTES, 'UTF-8') ?>" <?= ($modelo === $mod['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($mod['nome'], ENT_QUOTES, 'UTF-8') ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <a class="btn btn-outline-primary btn-add-inline" title="Adicionar novo modelo" href="./cadastromodeloveic.php" target="_blank">
                        <i class="fas fa-plus"></i>
                      </a>
                    </div>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="versao">Versão</label>
                    <input class="form-control mobile-touch-input" type="text" name="versao" id="versao" placeholder="Versão do Veículo" value="<?= htmlspecialchars($versao, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="cor">Cor <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="cor" id="cor" placeholder="Cor do Veículo" value="<?= htmlspecialchars($cor, ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-2 col-lg-1">
                    <label class="form-label" for="anofabric">Ano Fab. <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="anofabric" id="anofabric" placeholder="1990" value="<?= htmlspecialchars($anofabr, ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-2 col-lg-1">
                    <label class="form-label" for="anomodelo">Ano Mod.</label>
                    <input class="form-control mobile-touch-input" type="text" name="anomodelo" id="anomodelo" placeholder="1990" value="<?= htmlspecialchars($anomodelo, ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                </div>
              </div>
            </div>

            <!-- SEÇÃO 3: Situação Operacional e Movimentação -->
            <div class="card card-custom mb-3">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-route text-primary me-2"></i>Situação Operacional e Movimentação
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#secOperacao" id="btnSec3" onclick="girarBotao('btnSec3')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="secOperacao">
                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="statusvel">Status do Veículo <span class="text-danger">*</span></label>
                    <select name="statusvel" id="statusvel" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <?php foreach ($statusVeiculos as $sv): ?>
                        <option class="<?= htmlspecialchars($sv['classe'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($sv['id'], ENT_QUOTES, 'UTF-8') ?>" <?= ($statusvel === $sv['id']) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($sv['nome'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="tipovel">Tipo <span class="text-danger">*</span></label>
                    <select name="tipovel" id="tipovel" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <?php foreach ($tiposVeiculo as $tv): ?>
                        <option value="<?= htmlspecialchars($tv['id'], ENT_QUOTES, 'UTF-8') ?>" <?= ($tipovel === $tv['id']) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($tv['nome'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="situacao">Situação <span class="text-danger">*</span></label>
                    <select name="situacao" id="situacao" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <?php foreach ($situacoes as $sit): ?>
                        <option value="<?= htmlspecialchars($sit, ENT_QUOTES, 'UTF-8') ?>" <?= ($situacao === $sit) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($sit, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="hodometroinicial">Hodômetro Inicial (Km)</label>
                    <input class="form-control mobile-touch-input" type="text" name="hodometroinicial" id="hodometroinicial" onkeypress="return onlynumber();" placeholder="Hodômetro em Total de Km" value="<?= htmlspecialchars($hodometroinicial, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <?php if ($bo !== ''): ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                      <label class="form-label d-block">Documento</label>
                      <a href="./<?= htmlspecialchars($bo, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline-secondary mobile-touch-btn w-100">
                        <i class="fas fa-file-alt"></i> Ver Documento
                      </a>
                    </div>
                  <?php else: ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                      <label for="formFileSm1" class="form-label">Documento</label>
                      <input class="form-control mobile-touch-input" id="formFileSm1" type="file" name="doc01">
                    </div>
                  <?php endif; ?>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="datamovimentacao">Data Ult. Movimentação</label>
                    <input type="date" class="form-control mobile-touch-input" name="datamovimentacao" id="datamovimentacao" value="<?= htmlspecialchars($datamovimentacao, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="horamovimentacao">Hora Ult. Mov.</label>
                    <input type="time" class="form-control mobile-touch-input" name="horamovimentacao" id="horamovimentacao" value="<?= htmlspecialchars($horamovimentacao, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="matcond">Matrícula do condutor</label>
                    <input class="form-control mobile-touch-input" type="text" name="matcond" id="matcond" onkeypress="return onlynumber();" placeholder="Matrícula do condutor" value="<?= htmlspecialchars($matcond, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="dtentrega">Data Entrega</label>
                    <input type="date" class="form-control mobile-touch-input" name="dtentrega" id="dtentrega" value="<?= htmlspecialchars($dtentrega, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="dtdevolucao">Data Devolução</label>
                    <input type="date" class="form-control mobile-touch-input" name="dtdevolucao" id="dtdevolucao" value="<?= htmlspecialchars($dtdevolucao, ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                </div>
              </div>
            </div>

            <!-- SEÇÃO 4: Especificações Técnicas, Chassi e Equipamentos -->
            <div class="card card-custom mb-3">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-cogs text-primary me-2"></i>Especificações Técnicas, Chassi e Equipamentos
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#secTecnica" id="btnSec4" onclick="girarBotao('btnSec4')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="secTecnica">
                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="velmax">Vel. máxima (km/h)</label>
                    <input class="form-control mobile-touch-input" type="text" name="velmax" id="velmax" onkeypress="return onlynumber();" placeholder="Velocidade máxima" value="<?= htmlspecialchars($velocmax, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="combustivel">Tipo de combustível <span class="text-danger">*</span></label>
                    <select name="combustivel" id="combustivel" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <option value="ALCOOL" <?= ($combustivel === 'ALCOOL') ? 'selected' : '' ?>>Álcool</option>
                      <option value="GASOLINA" <?= ($combustivel === 'GASOLINA') ? 'selected' : '' ?>>Gasolina</option>
                      <option value="FLEX" <?= ($combustivel === 'FLEX') ? 'selected' : '' ?>>Flex</option>
                      <option value="DIESEL" <?= ($combustivel === 'DIESEL') ? 'selected' : '' ?>>Diesel</option>
                      <option value="NAO SE APLICA" <?= ($combustivel === 'NAO SE APLICA') ? 'selected' : '' ?>>Não se aplica</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="tanque">Capac. tanque (L)</label>
                    <input class="form-control mobile-touch-input" type="text" name="tanque" id="tanque" placeholder="Capacidade em Litros" onkeypress="return onlynumber();" value="<?= htmlspecialchars($tanque, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="motorizacao">Motorização</label>
                    <select name="motorizacao" id="motorizacao" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <option value="1.0" <?= ($motorizacao === '1.0') ? 'selected' : '' ?>>1.0</option>
                      <option value="1.4" <?= ($motorizacao === '1.4') ? 'selected' : '' ?>>1.4</option>
                      <option value="1.6" <?= ($motorizacao === '1.6') ? 'selected' : '' ?>>1.6</option>
                      <option value="1.8" <?= ($motorizacao === '1.8') ? 'selected' : '' ?>>1.8</option>
                      <option value="2.0" <?= ($motorizacao === '2.0') ? 'selected' : '' ?>>2.0</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="calibragem">Calibragem (PSI)</label>
                    <input class="form-control mobile-touch-input" type="text" name="calibragem" id="calibragem" onkeypress="return onlynumber();" placeholder="Calibragem (em PSI)" value="<?= htmlspecialchars($calibragem, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="aro">Aro</label>
                    <input class="form-control mobile-touch-input" type="text" name="aro" id="aro" onkeypress="return onlynumber();" placeholder="Aro" value="<?= htmlspecialchars($aro, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="renavam">RENAVAM</label>
                    <input class="form-control mobile-touch-input" type="text" name="renavam" id="renavam" placeholder="RENAVAM" value="<?= htmlspecialchars($renavam, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="chassi">Número do Chassi</label>
                    <input class="form-control mobile-touch-input" type="text" name="chassi" id="chassi" maxlength="17" value="<?= htmlspecialchars($chassi, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nº do Chassi">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="nummotor">Número do Motor</label>
                    <input class="form-control mobile-touch-input" type="text" name="nummotor" id="nummotor" placeholder="Nº do motor" value="<?= htmlspecialchars($nummotor, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-1">
                    <label class="form-label" for="nportas">Portas</label>
                    <input class="form-control mobile-touch-input" type="text" name="nportas" id="nportas" onkeypress="return onlynumber();" placeholder="Nº" value="<?= htmlspecialchars($nportas, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="npassageiros">Nº Passageiros</label>
                    <input class="form-control mobile-touch-input" type="text" name="npassageiros" id="npassageiros" onkeypress="return onlynumber();" placeholder="Passageiros" value="<?= htmlspecialchars($npassageiros, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-1">
                    <label class="form-label" for="qtdpneus">Pneus</label>
                    <input class="form-control mobile-touch-input" type="text" name="qtdpneus" id="qtdpneus" onkeypress="return onlynumber();" placeholder="Qtd" value="<?= htmlspecialchars($qtdpneus, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="qtdestepes">Quant. de estepes</label>
                    <input class="form-control mobile-touch-input" type="text" name="qtdestepes" id="qtdestepes" onkeypress="return onlynumber();" placeholder="Quantidade de estepes" value="<?= htmlspecialchars($qtdestepe, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="qtdeixos">Quantidade de eixos</label>
                    <input class="form-control mobile-touch-input" type="text" name="qtdeixos" id="qtdeixos" onkeypress="return onlynumber();" placeholder="Quantidade de eixos" value="<?= htmlspecialchars($qtdeixos, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="gnv">O veículo é GNV? <span class="text-danger">*</span></label>
                    <select name="gnv" id="gnv" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <option value="0" <?= ($gnv === '0') ? 'selected' : '' ?>>Não</option>
                      <option value="1" <?= ($gnv === '1') ? 'selected' : '' ?>>Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="gps">O veículo possui GPS? <span class="text-danger">*</span></label>
                    <select name="gps" id="gps" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <option value="0" <?= ($gps === '0') ? 'selected' : '' ?>>Não</option>
                      <option value="1" <?= ($gps === '1') ? 'selected' : '' ?>>Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="tagpedagio">Possui Tag Pedágio?</label>
                    <select name="tagpedagio" id="tagpedagio" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <option value="0" <?= ($tagpedagio === '0') ? 'selected' : '' ?>>Não</option>
                      <option value="1" <?= ($tagpedagio === '1') ? 'selected' : '' ?>>Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="gpsemp">GPS Empresa <span class="text-danger">*</span></label>
                    <select name="gpsemp" id="gpsemp" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <?php foreach ($gpsEmpresas as $gpsItem): ?>
                        <option value="<?= htmlspecialchars($gpsItem, ENT_QUOTES, 'UTF-8') ?>" <?= ($gpsemp === $gpsItem) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($gpsItem, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                      <option value="nao possui" <?= ($gpsemp === 'nao possui') ? 'selected' : '' ?>>Não possui</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="doccrlv">Doc. CRLV</label>
                    <input class="form-control mobile-touch-input" type="text" name="doccrlv" id="doccrlv" placeholder="Doc. CRLV" value="<?= htmlspecialchars($doccrlv, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="airbag">Possui Airbag?</label>
                    <select name="airbag" id="airbag" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <option value="0" <?= ($airbag === '0') ? 'selected' : '' ?>>Não</option>
                      <option value="1" <?= ($airbag === '1') ? 'selected' : '' ?>>Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="rack">Possui rack?</label>
                    <select name="rack" id="rack" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <option value="0" <?= ($rack === '0') ? 'selected' : '' ?>>Não</option>
                      <option value="1" <?= ($rack === '1') ? 'selected' : '' ?>>Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="blindagem">Tipo de Blindagem</label>
                    <select name="blindagem" id="blindagem" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <?php foreach ($blindagens as $blItem): ?>
                        <option value="<?= htmlspecialchars($blItem, ENT_QUOTES, 'UTF-8') ?>" <?= ($blindagem === $blItem) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($blItem, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              </div>
            </div>

            <!-- SEÇÃO 5: Posse, Locação, Base e Datas -->
            <div class="card card-custom mb-4">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-file-contract text-primary me-2"></i>Posse, Locação, Base e Datas
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#secPosseDocs" id="btnSec5" onclick="girarBotao('btnSec5')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="secPosseDocs">
                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="oficina">Oficina</label>
                    <input class="form-control mobile-touch-input" type="text" name="oficina" id="oficina" placeholder="Oficina" value="<?= htmlspecialchars($oficina, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="ncontloc">Nº Contrato Locação</label>
                    <input class="form-control mobile-touch-input" type="text" name="ncontloc" id="ncontloc" placeholder="Número Contrato Locação" value="<?= htmlspecialchars($ncontloc, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="dtdisponivelloc">Data Disp. Locadora</label>
                    <input type="date" class="form-control mobile-touch-input" name="dtdisponivelloc" id="dtdisponivelloc" value="<?= htmlspecialchars($dtdisponivelloc, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="dtdevolucaoloc">Data Dev. Locadora</label>
                    <input type="date" class="form-control mobile-touch-input" name="dtdevolucaoloc" id="dtdevolucaoloc" value="<?= htmlspecialchars($dtdevolucaoloc, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valaquisicao">Valor Aquisição</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valaquisicao" id="valaquisicao" placeholder="R$ 0,00" value="<?= htmlspecialchars($valaquisicao, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="hodometro">Hodômetro (em Total de Km)</label>
                    <input class="form-control mobile-touch-input" type="text" name="hodometro" id="hodometro" onkeypress="return onlynumber();" placeholder="Hodômetro em Total de Km" value="<?= htmlspecialchars($hodometro, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="tipoposse">Tipo de posse do veículo <span class="text-danger">*</span></label>
                    <select name="tipoposse" id="tipoposse" class="form-select mobile-touch-input" required>
                      <option value="">Selecione uma opção</option>
                      <option value="AGREGADO" <?= ($tipoposse === 'AGREGADO') ? 'selected' : '' ?>>Agregado</option>
                      <option value="LOCADO" <?= ($tipoposse === 'LOCADO') ? 'selected' : '' ?>>Locado</option>
                      <option value="PRÓPRIO" <?= ($tipoposse === 'PRÓPRIO') ? 'selected' : '' ?>>Próprio</option>
                      <option value="TERCEIRO" <?= ($tipoposse === 'TERCEIRO') ? 'selected' : '' ?>>Terceiro</option>
                      <option value="PARTICULAR" <?= ($tipoposse === 'PARTICULAR') ? 'selected' : '' ?>>Particular</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="locador">Locador (se o veículo for locado)</label>
                    <select name="locador" id="locador" class="form-select mobile-touch-input" <?= $disableLocador ?>>
                      <option value="">Selecione...</option>
                      <?php foreach ($locadoras as $loc): ?>
                        <option value="<?= htmlspecialchars($loc['id'], ENT_QUOTES, 'UTF-8') ?>" <?= ($idlocador === $loc['id']) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($loc['nome'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3" id="baseffa2">
                    <label class="form-label" for="baseffa">CNPJ Base FFA (veículo próprio)</label>
                    <select name="baseffa" id="baseffa" class="form-select mobile-touch-input" <?= $disableBaseFfa ?>>
                      <option value="">Selecione...</option>
                      <?php foreach ($filiais as $fil): ?>
                        <option value="<?= htmlspecialchars($fil['cnpj'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($fil['cnpj'] . ($fil['nome'] !== '' ? ' - ' . $fil['nome'] : ''), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-4">
                    <label class="form-label" for="basegestao">Base gestão</label>
                    <select name="basegestao" id="basegestao" class="form-select mobile-touch-input">
                      <option value="">Selecione a opção</option>
                      <?php foreach ($basesGestao as $bg): ?>
                        <option value="<?= htmlspecialchars($bg, ENT_QUOTES, 'UTF-8') ?>" <?= ($basegestaof === $bg) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($bg, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-4">
                    <label class="form-label" for="centrocusto">Centro de Custo</label>
                    <select name="centrocusto" id="centrocusto" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <?php foreach ($centrosCusto as $ccItem): ?>
                        <option value="<?= htmlspecialchars($ccItem, ENT_QUOTES, 'UTF-8') ?>" <?= ($ccusto === $ccItem) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($ccItem, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-4">
                    <label class="form-label" for="unidade">Unidade de Posse do veículo</label>
                    <select name="unidade" id="unidade" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <?php foreach ($ufs as $unidadeItem): ?>
                        <option value="<?= $unidadeItem ?>" <?= ($unidade === $unidadeItem) ? 'selected' : '' ?>><?= $unidadeItem ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="dttermo">Data termo de disponibilização</label>
                    <input class="form-control mobile-touch-input" type="date" name="dttermo" id="dttermo" value="<?= htmlspecialchars($dttermo1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="dtdisp">Data de desmobilização</label>
                    <input class="form-control mobile-touch-input" type="date" name="dtdisp" id="dtdisp" value="<?= htmlspecialchars($dtdisp1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12">
                    <label class="form-label" for="obsveiculo">Observações</label>
                    <textarea class="form-control" name="obsveiculo" id="obsveiculo" rows="4" placeholder="Observações"><?= htmlspecialchars($obsveiculo, ENT_QUOTES, 'UTF-8') ?></textarea>
                  </div>
                </div>
              </div>
            </div>

            <!-- Barra de ações -->
            <div class="action-bar-sticky d-flex flex-column flex-sm-row justify-content-end gap-2">
              <a class="btn btn-outline-danger mobile-touch-btn px-4" href="./listagemveiculos.php">
                <i class="fas fa-times"></i> Cancelar edição
              </a>
              <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                <i class="fas fa-check"></i> Confirmar edição
              </button>
            </div>
          </form>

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
  <script src="../src/js/scripts.js"></script>

  <script>
    function girarBotao(idBotao) {
      var btn = document.getElementById(idBotao);
      if (btn) {
        btn.classList.toggle('rotated');
      }
    }

    function onlynumber(evt) {
      var theEvent = evt || window.event;
      var key = theEvent.keyCode || theEvent.which;
      key = String.fromCharCode(key);
      var regex = /^[0-9.]+$/;
      if (!regex.test(key)) {
        theEvent.returnValue = false;
        if (theEvent.preventDefault) theEvent.preventDefault();
      }
    }

    $(document).ready(function () {
      if ($.fn.mask) {
        $('#anofabric').mask('0000');
        $('#anomodelo').mask('0000');
        $('#renavam').mask('00000000000');

        $('#placa').mask('AAA0U00', {
          translation: {
            'A': { pattern: /[A-Za-z]/ },
            'U': { pattern: /[A-Za-z0-9]/ }
          },
          onKeyPress: function (value, e, field, options) {
            e.currentTarget.value = value.toUpperCase();
            let val = value.replace(/[^\w]/g, '');
            let isNumeric = !isNaN(parseFloat(val[4])) && isFinite(val[4]);
            let mask = 'AAA 0U00';
            if (val.length > 4 && isNumeric) {
              mask = 'AAA-0000';
            }
            $(field).mask(mask, options);
          }
        });
      }

      if ($.fn.maskMoney) {
        $('.valor').maskMoney({
          prefix: 'R$ ',
          allowNegative: true,
          thousands: '.',
          decimal: ',',
          affixesStay: true
        });
      }

      $('#chassi, #nummotor, #cor, #versao, #oficina, #doccrlv, #ncontloc').on('input', function () {
        $(this).val($(this).val().toUpperCase());
      });

      $('#marca').on('change', function () {
        var marcaSelecionada = $(this).val();
        var $modeloSelect = $('#modelo');
        var temFiltro = false;

        $modeloSelect.find('option').each(function () {
          var $opt = $(this);
          var valOpt = $opt.val();
          if (valOpt === '') {
            $opt.prop('disabled', false).show();
            return;
          }
          var marcaOpt = String($opt.data('marca') || '');
          if (!marcaSelecionada || marcaOpt === String(marcaSelecionada)) {
            $opt.prop('disabled', false).show();
            if (marcaSelecionada && marcaOpt === String(marcaSelecionada)) {
              temFiltro = true;
            }
          } else {
            $opt.prop('disabled', true).hide();
          }
        });

        if (marcaSelecionada && !temFiltro) {
          $modeloSelect.find('option').each(function () {
            var $opt = $(this);
            if ($opt.val() !== '') {
              $opt.prop('disabled', false).show();
            }
          });
        }
        $modeloSelect.val('');
      });

      $('#tipoposse').on('change', function () {
        var valPosse = $(this).val();
        if (valPosse === 'LOCADO') {
          $('#locador').prop('disabled', false);
        } else {
          $('#locador').prop('disabled', true).val('');
        }

        if (valPosse === 'PRÓPRIO') {
          $('#baseffa').prop('disabled', false);
        } else {
          $('#baseffa').prop('disabled', true).val('');
        }
      });

      function aplicarFiltroStatusVel() {
        var st = $('#status').val();
        if (st === '0') {
          $('.inativo').show();
          $('.ativo, .semreg').hide();
        } else if (st === '1') {
          $('.ativo').show();
          $('.inativo, .semreg').hide();
        } else {
          $('.ativo, .inativo, .semreg').show();
        }
      }

      aplicarFiltroStatusVel();
      $('#status').on('change', aplicarFiltroStatusVel);
    });
  </script>

</body>
</html>