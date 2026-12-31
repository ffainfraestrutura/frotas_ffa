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

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} elseif ($perfil <> '4' && $perfil <> '5') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

include "../conecta2.php";
include_once "../func/log.php";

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

$placaInput = strtoupper(trim((string)($_POST['placa'] ?? '')));
$autoinfra = trim((string)($_POST['autoinfra'] ?? ''));

// Valores padrão
$idtbveiculo = '';
$placa = $placaInput;
$marcaId = '';
$modeloId = '';
$versao = '';
$categoria = '';
$anofabr = '';
$anomodelo = '';
$tipo = '';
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
$statusRaw = '';
$status = '';
$hodometro = '';
$tipoposse = '';
$idlocador = '';
$hodometroinicial = '';
$obsveiculo = '';
$basegestaof = '';
$ccusto = '';
$statusvelId = '';
$statusvel = '';
$datamovimentacao = '';
$horamovimentacao = '';
$matcond = '';
$oficina = '';
$dtentrega = '';
$dtdevolucao = '';
$tipovel = '';
$situacao = '';
$airbag = '';
$gpsemp = '';
$rack = '';
$ncontloc = '';
$dtdisponivelloc = '';
$dtdevolucaoloc = '';
$valaquisicaoRaw = '';
$totkmmensal = '';
$blindagem = '';
$bo = '';

if ($placaInput !== '') {
    $sql = "SELECT * FROM bdfrota.tbveiculo WHERE placa = '" . addslashes($placaInput) . "' LIMIT 1";
    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
    $row = app_fetch_array($resultado, PDO::FETCH_ASSOC);

    if (is_array($row)) {
        $idtbveiculo = (string)($row['idtbveiculo'] ?? '');
        $placa = normalizarTexto($row['placa'] ?? $placaInput);
        $marcaId = trim((string)($row['marca'] ?? ''));
        $modeloId = trim((string)($row['versao'] ?? ''));
        $versao = normalizarTexto($row['versao'] ?? '');
        $categoria = normalizarTexto($row['categoria'] ?? '');
        $anofabr = normalizarTexto($row['anofabr'] ?? '');
        $anomodelo = normalizarTexto($row['anomodelo'] ?? '');
        $tipo = normalizarTexto($row['tipo'] ?? '');
        $aplicacao = normalizarTexto($row['aplicacao'] ?? '');
        $zerokm = normalizarTexto($row['zerokm'] ?? '');
        $renavam = normalizarTexto($row['renavam'] ?? '');
        $chassi = normalizarTexto($row['chassi'] ?? '');
        $nummotor = normalizarTexto($row['nummotor'] ?? '');
        $uf = normalizarTexto($row['uf'] ?? '');
        $combustivel = normalizarTexto($row['combustivel'] ?? '');
        $tanque = normalizarTexto($row['tanque'] ?? '');
        $motorizacao = normalizarTexto($row['motorizacao'] ?? '');
        $cor = normalizarTexto($row['cor'] ?? '');
        $nportas = normalizarTexto($row['nportas'] ?? '');
        $npassageiros = normalizarTexto($row['npassageiros'] ?? '');
        $qtdeixos = normalizarTexto($row['qtdeixos'] ?? '');
        $qtdpneus = normalizarTexto($row['qtdpneus'] ?? '');
        $qtdestepe = normalizarTexto($row['qtdestepe'] ?? '');
        $aro = normalizarTexto($row['aro'] ?? '');
        $calibragem = normalizarTexto($row['calibragem'] ?? '');
        $velocmax = normalizarTexto($row['velocmax'] ?? '');
        $gnv = normalizarTexto($row['gnv'] ?? '');
        $gps = normalizarTexto($row['gps'] ?? '');
        $tagpedagio = normalizarTexto($row['tagpedagio'] ?? '');
        $statusRaw = trim((string)($row['status'] ?? ''));
        $hodometro = normalizarTexto($row['hodometro'] ?? '');
        $tipoposse = normalizarTexto($row['tipoposse'] ?? '');
        $idlocador = trim((string)($row['idlocador'] ?? ''));
        $hodometroinicial = normalizarTexto($row['hodometroinicial'] ?? '');
        $obsveiculo = normalizarTexto($row['obsveiculo'] ?? '');
        $basegestaof = normalizarTexto($row['basegestao'] ?? '');
        $ccusto = normalizarTexto($row['ccusto'] ?? '');
        $statusvelId = trim((string)($row['statusvel'] ?? ''));

        $datamovCol = trim((string)($row['datamovimentacao'] ?? ''));
        if ($datamovCol !== '' && $datamovCol !== '0000-00-00' && strpos($datamovCol, '0000-00-00') !== 0) {
            $datamovimentacao = substr($datamovCol, 0, 10);
            $horamovimentacao = strlen($datamovCol) >= 16 ? substr($datamovCol, 11, 8) : '';
        }

        $matcond = trim((string)($row['matcond'] ?? ''));
        $oficina = normalizarTexto($row['oficina'] ?? '');

        $dtentregaa = trim((string)($row['dtentrega'] ?? ''));
        $dtentrega = ($dtentregaa !== '' && strpos($dtentregaa, '0000-00-00') !== 0) ? substr($dtentregaa, 0, 10) : '';

        $dtdevolucaoa = trim((string)($row['dtdevolucao'] ?? ''));
        $dtdevolucao = ($dtdevolucaoa !== '' && strpos($dtdevolucaoa, '0000-00-00') !== 0) ? substr($dtdevolucaoa, 0, 10) : '';

        $tipovel = normalizarTexto($row['tipovel'] ?? '');
        $situacao = normalizarTexto($row['situacao'] ?? '');
        $airbag = normalizarTexto($row['airbag'] ?? '');
        $gpsemp = normalizarTexto($row['gpsemp'] ?? '');
        $rack = normalizarTexto($row['rack'] ?? '');
        $ncontloc = normalizarTexto($row['ncontloc'] ?? '');

        $dtdisponivelloca = trim((string)($row['dtdisponivelloc'] ?? ''));
        $dtdisponivelloc = ($dtdisponivelloca !== '' && strpos($dtdisponivelloca, '0000-00-00') !== 0) ? substr($dtdisponivelloca, 0, 10) : '';

        $dtdevolucaoloca = trim((string)($row['dtdevolucaoloc'] ?? ''));
        $dtdevolucaoloc = ($dtdevolucaoloca !== '' && strpos($dtdevolucaoloca, '0000-00-00') !== 0) ? substr($dtdevolucaoloca, 0, 10) : '';

        $valaquisicaoRaw = trim((string)($row['valaquisicao'] ?? ''));
        $totkmmensal = normalizarTexto($row['totkmmensal'] ?? '');
        $blindagem = normalizarTexto($row['blindagem'] ?? '');
        $bo = normalizarTexto($row['bo'] ?? '');
    }
}

if ($valaquisicaoRaw === '') {
    $valaquisicao = 'R$ 0,00';
} else {
    $valTmp = str_replace('.', ',', $valaquisicaoRaw);
    $valTmp = str_replace(' ', '.', $valTmp);
    $valaquisicao = 'R$ ' . $valTmp;
}

if ($statusRaw === '0') {
    $status = 'Inativo';
} elseif ($statusRaw === '1') {
    $status = 'Ativo';
} else {
    $status = $statusRaw;
}

$marca = '';
if ($marcaId !== '') {
    $sql1 = "SELECT marca FROM bdfrota.tbmarcaveic WHERE idtbmarcaveic = '" . addslashes($marcaId) . "' LIMIT 1";
    $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
    $row1 = app_fetch_array($resultado1, PDO::FETCH_ASSOC);
    if (is_array($row1)) {
        $marca = normalizarTexto($row1['marca'] ?? '');
    }
}

$modelo = '';
if ($modeloId !== '') {
    $sql2 = "SELECT modelo FROM bdfrota.tbmodeloveic WHERE idtbmodeloveic = '" . addslashes($modeloId) . "' LIMIT 1";
    $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
    $row2 = app_fetch_array($resultado2, PDO::FETCH_ASSOC);
    if (is_array($row2)) {
        $modelo = normalizarTexto($row2['modelo'] ?? '');
    }
}

if ($statusvelId !== '') {
    $sql3 = "SELECT status FROM bdfrota.tbastatusvel WHERE idtbastatusvel = '" . addslashes($statusvelId) . "' LIMIT 1";
    $resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));
    $row3 = app_fetch_array($resultado3, PDO::FETCH_ASSOC);
    if (is_array($row3)) {
        $statusvel = normalizarTexto($row3['status'] ?? '');
    }
}

$acao = '';
$autorCod = '';
$datamovDataInput = '';
if ($placa !== '') {
    $sql4 = "SELECT MAX(idtblog) AS idtblog FROM bdfrota.tblog WHERE placa = '" . addslashes($placa) . "' AND (tipo = 'cadastro' OR tipo = 'edição' OR tipo = 'checklist')";
    $resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));
    $row4 = app_fetch_array($resultado4, PDO::FETCH_ASSOC);
    $idtblog = is_array($row4) ? trim((string)($row4['idtblog'] ?? '')) : '';

    if ($idtblog !== '') {
        $sql5 = "SELECT acao, mat_autor, data_e_hora FROM bdfrota.tblog WHERE idtblog = '" . addslashes($idtblog) . "' LIMIT 1";
        $resultado5 = app_query($conexao, $sql5) or die(app_db_error($conexao));
        $row5 = app_fetch_array($resultado5, PDO::FETCH_ASSOC);
        if (is_array($row5)) {
            $acao = normalizarTexto($row5['acao'] ?? '');
            $autorCod = trim((string)($row5['mat_autor'] ?? ''));
            $datamov = trim((string)($row5['data_e_hora'] ?? ''));
            if ($datamov !== '' && strpos($datamov, '0000-00-00') !== 0) {
                $datamov1 = explode(' ', $datamov);
                $datamovDataInput = $datamov1[0] ?? '';
            }
        }
    }
}

$autor = '';
if ($autorCod === '003535' || $autorCod === '003427') {
    $autor = 'EQUIPE TI';
} elseif ($autorCod !== '') {
    $sql8Aut = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '" . addslashes($autorCod) . "' LIMIT 1";
    $resultado8Aut = app_query($conexao, $sql8Aut) or die(app_db_error($conexao));
    $row8Aut = app_fetch_array($resultado8Aut, PDO::FETCH_ASSOC);
    $autor = is_array($row8Aut) ? normalizarTexto($row8Aut['nome'] ?? $autorCod) : $autorCod;
}

$nomecond = '';
if ($matcond !== '') {
    $sql6 = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '" . addslashes($matcond) . "' LIMIT 1";
    $resultado6 = app_query($conexao, $sql6) or die(app_db_error($conexao));
    $row6 = app_fetch_array($resultado6, PDO::FETCH_ASSOC);
    if (is_array($row6)) {
        $nomecond = normalizarTexto($row6['nome'] ?? '');
    }
}

$locadora = '';
if ($idlocador !== '') {
    $sql7 = "SELECT fantasia FROM bdfrota.tbfornecedor WHERE idtbfornecedor = '" . addslashes($idlocador) . "' LIMIT 1";
    $resultado7 = app_query($conexao, $sql7) or die(app_db_error($conexao));
    $row7 = app_fetch_array($resultado7, PDO::FETCH_ASSOC);
    if (is_array($row7)) {
        $locadora = normalizarTexto($row7['fantasia'] ?? '');
    }
}

$crlv = '';
$crv = '';
$cert_ipva = '';
$numrow8 = 0;
if ($placa !== '') {
    $sql8Doc = "SELECT * FROM bdfrota.tbveicdocs WHERE placa = '" . addslashes($placa) . "' LIMIT 1";
    $resultado8Doc = app_query($conexao, $sql8Doc) or die(app_db_error($conexao));
    $row8Doc = app_fetch_array($resultado8Doc, PDO::FETCH_ASSOC);
    if (is_array($row8Doc)) {
        $numrow8 = 1;
        $crlv = trim((string)($row8Doc['crlv'] ?? ''));
        $crv = trim((string)($row8Doc['crv'] ?? ''));
        $cert_ipva = trim((string)($row8Doc['cert_ipva'] ?? ''));
    }
}

// Buscando última foto de hodômetro do condutor em ../docs/
$todoshod = [];
$hrefHod = '';
$dirPath = __DIR__ . '/../docs/';
if ($matcond !== '' && is_dir($dirPath)) {
    $diretorio = @dir($dirPath);
    if ($diretorio !== false) {
        $memorando = 'memorando';
        while (($arquivo = $diretorio->read()) !== false) {
            if ($arquivo === '.' || $arquivo === '..') {
                continue;
            }
            if (strpos($arquivo, $matcond) !== false && strpos($arquivo, $memorando) === false) {
                $todoshod[] = $arquivo;
            }
        }
        $diretorio->close();
    }
}
if (!empty($todoshod)) {
    $hrefHod = '../docs/' . rawurlencode((string)$todoshod[0]);
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Dados do Veículo" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Dados do Veículo | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- jQuery e DataTables -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" />
  <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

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

    .form-label {
      font-weight: 600;
      font-size: 0.85rem;
      color: #1e293b;
      margin-bottom: 0.35rem;
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 0.95rem;
      background-color: #f8fafc !important;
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

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-placa-badge {
        width: 100%;
        text-align: center;
        display: block;
      }

      .history-actions-row .btn {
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
                <i class="fas fa-car-side me-2"></i>Dados do Veículo
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Detalhes cadastrais, condutor atual, movimentação, documentos e históricos da placa.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-placa-badge">
                <i class="fas fa-id-card text-primary me-1"></i>
                Placa: <strong><?= htmlspecialchars($placa !== '' ? $placa : '—', ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <?php if ($placaInput === '' || $idtbveiculo === ''): ?>
            <div class="alert alert-warning" role="alert">
              <i class="fas fa-exclamation-triangle me-1"></i>
              Nenhum veículo encontrado para a placa informada<?= $placaInput !== '' ? ' (<strong>' . htmlspecialchars($placaInput, ENT_QUOTES, 'UTF-8') . '</strong>)' : '' ?>.
            </div>
          <?php endif; ?>

          <!-- Card 1: Identificação e Condutor -->
          <div class="card card-custom mb-3">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <span class="fw-bold text-dark">
                <i class="fas fa-car text-primary me-2"></i>Identificação e Condutor
              </span>
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="row g-3">
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                  <label class="form-label" for="status">Status</label>
                  <input class="form-control mobile-touch-input" type="text" name="status" id="status" value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                  <label class="form-label" for="placa">Placa</label>
                  <input class="form-control mobile-touch-input" type="text" name="placa" id="placa" value="<?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                  <label class="form-label" for="uf">UF Placa</label>
                  <input class="form-control mobile-touch-input" type="text" name="uf" id="uf" value="<?= htmlspecialchars($uf, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-lg-4">
                  <label class="form-label" for="cor">Cor</label>
                  <input class="form-control mobile-touch-input" type="text" name="cor" id="cor" placeholder="Cor do Veículo" value="<?= htmlspecialchars($cor, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-lg-4">
                  <label class="form-label" for="marca">Marca</label>
                  <input class="form-control mobile-touch-input" type="text" name="marca" id="marca" value="<?= htmlspecialchars($marca, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-lg-4">
                  <label class="form-label" for="modelo">Modelo</label>
                  <input class="form-control mobile-touch-input" type="text" name="modelo" id="modelo" value="<?= htmlspecialchars($modelo, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-lg-4">
                  <label class="form-label" for="versao">Versão</label>
                  <input class="form-control mobile-touch-input" type="text" name="versao" id="versao" value="<?= htmlspecialchars($versao, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4 col-lg-4">
                  <label class="form-label" for="statusvel">Status do veículo</label>
                  <input class="form-control mobile-touch-input" type="text" name="statusvel" id="statusvel" value="<?= htmlspecialchars($statusvel, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-8 col-lg-8">
                  <label class="form-label" for="nomecond">Nome condutor</label>
                  <input class="form-control mobile-touch-input" type="text" name="nomecond" id="nomecond" value="<?= htmlspecialchars($nomecond, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                  <label class="form-label" for="anofabric">Ano de fabricação</label>
                  <input class="form-control mobile-touch-input" type="text" name="anofabric" id="anofabric" value="<?= htmlspecialchars($anofabr, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                  <label class="form-label" for="anomodelo">Ano do modelo</label>
                  <input class="form-control mobile-touch-input" type="text" name="anomodelo" id="anomodelo" value="<?= htmlspecialchars($anomodelo, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
              </div>
            </div>
          </div>

          <!-- Card 2: Hodômetro e Movimentação -->
          <div class="card card-custom mb-3">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <span class="fw-bold text-dark">
                <i class="fas fa-tachometer-alt text-primary me-2"></i>Hodômetro e Última Movimentação
              </span>
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="hodometroinicial">Hodômetro Inicial (em Km)</label>
                  <input class="form-control mobile-touch-input" type="text" name="hodometroinicial" id="hodometroinicial" value="<?= htmlspecialchars($hodometroinicial, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="hodometro">Hodômetro (em Km)</label>
                  <input class="form-control mobile-touch-input" type="text" name="hodometro" id="hodometro" placeholder="Hodômetro em Total de Km" value="<?= htmlspecialchars($hodometro, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <?php if ($hrefHod !== ''): ?>
                  <div class="col-12 col-md-4">
                    <div class="text-muted mb-1" style="font-size: 11px;">
                      <span class="text-danger">*</span> Última foto de hodômetro enviada para solicitação de combustível.
                    </div>
                    <a href="<?= htmlspecialchars($hrefHod, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-secondary mobile-touch-btn w-100">
                      <i class="fas fa-image"></i> Ver Último Hodômetro <span class="text-danger">*</span>
                    </a>
                  </div>
                <?php endif; ?>

                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="datamovimentacao">Data Ult. Movimentação</label>
                  <input type="date" class="form-control mobile-touch-input" name="datamovimentacao" id="datamovimentacao" value="<?= htmlspecialchars($datamovDataInput, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="acao">Ação</label>
                  <input type="text" class="form-control mobile-touch-input" name="acao" id="acao" value="<?= htmlspecialchars($acao, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-md-4">
                  <label class="form-label" for="autorm">Autor</label>
                  <input class="form-control mobile-touch-input" type="text" name="autorm" id="autorm" value="<?= htmlspecialchars($autor, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
              </div>
            </div>
          </div>

          <!-- Card 3: Documentos do Veículo -->
          <?php if ($numrow8 > 0 && ($crlv !== '' || $crv !== '' || $cert_ipva !== '')): ?>
            <div class="card card-custom mb-3">
              <div class="card-header bg-white border-bottom py-3 px-4">
                <span class="fw-bold text-dark">
                  <i class="fas fa-file-download text-primary me-2"></i>Documentos do Veículo
                </span>
              </div>
              <div class="card-body p-3 p-md-4">
                <div class="row g-3">
                  <?php if ($crlv !== ''): ?>
                    <div class="col-12 col-sm-6 col-md-4">
                      <label class="form-label d-block">Doc. CRLV</label>
                      <a class="btn btn-secondary mobile-touch-btn w-100" href="<?= htmlspecialchars($crlv, ENT_QUOTES, 'UTF-8') ?>" download>
                        <i class="fas fa-download"></i> Download CRLV
                      </a>
                    </div>
                  <?php endif; ?>

                  <?php if ($crv !== ''): ?>
                    <div class="col-12 col-sm-6 col-md-4">
                      <label class="form-label d-block">Doc. CRV</label>
                      <a class="btn btn-secondary mobile-touch-btn w-100" href="<?= htmlspecialchars($crv, ENT_QUOTES, 'UTF-8') ?>" download>
                        <i class="fas fa-download"></i> Download CRV
                      </a>
                    </div>
                  <?php endif; ?>

                  <?php if ($cert_ipva !== ''): ?>
                    <div class="col-12 col-sm-6 col-md-4">
                      <label class="form-label d-block">Doc. IPVA</label>
                      <a class="btn btn-secondary mobile-touch-btn w-100" href="<?= htmlspecialchars($cert_ipva, ENT_QUOTES, 'UTF-8') ?>" download>
                        <i class="fas fa-download"></i> Download IPVA
                      </a>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <!-- Card 4: Chassi, Posse e Gestão -->
          <div class="card card-custom mb-3">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <span class="fw-bold text-dark">
                <i class="fas fa-clipboard-check text-primary me-2"></i>Chassi, Posse e Gestão
              </span>
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="row g-3">
                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="renavam">RENAVAM</label>
                  <input class="form-control mobile-touch-input" type="text" name="renavam" id="renavam" value="<?= htmlspecialchars($renavam, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="chassi">Número do Chassi</label>
                  <input class="form-control mobile-touch-input" type="text" name="chassi" id="chassi" value="<?= htmlspecialchars($chassi, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="nummotor">Número do Motor</label>
                  <input class="form-control mobile-touch-input" type="text" name="nummotor" id="nummotor" value="<?= htmlspecialchars($nummotor, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-md-8">
                  <label class="form-label" for="oficina">Oficina</label>
                  <input class="form-control mobile-touch-input" type="text" name="oficina" id="oficina" placeholder="Oficina" value="<?= htmlspecialchars($oficina, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-md-4">
                  <label class="form-label" for="ncontloc">Nº Contrato Locação</label>
                  <input class="form-control mobile-touch-input" type="text" name="ncontloc" id="ncontloc" placeholder="Número Contrato Locação" value="<?= htmlspecialchars($ncontloc, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="propriedade">Tipo de posse do veículo</label>
                  <input class="form-control mobile-touch-input" type="text" name="propriedade" id="propriedade" value="<?= htmlspecialchars($tipoposse, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-8">
                  <label class="form-label" for="locador">Locador (se o veículo for locado)</label>
                  <input class="form-control mobile-touch-input" type="text" name="locador" id="locador" value="<?= htmlspecialchars($locadora, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6">
                  <label class="form-label" for="basegestao">Base Gestão</label>
                  <input class="form-control mobile-touch-input" type="text" name="basegestao" id="basegestao" placeholder="Base Gestão" value="<?= htmlspecialchars($basegestaof, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6">
                  <label class="form-label" for="centrocusto">Centro de Custo</label>
                  <input class="form-control mobile-touch-input" type="text" name="centrocusto" id="centrocusto" value="<?= htmlspecialchars($ccusto, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
              </div>
            </div>
          </div>

          <!-- Card 5: Históricos do Veículo -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <span class="fw-bold text-dark">
                <i class="fas fa-history text-primary me-2"></i>Históricos da Placa
              </span>
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="row g-3 history-actions-row">
                <div class="col-12 col-md-4">
                  <form action="./historicoplacachecklist.php" method="post" target="_blank" class="m-0">
                    <input type="hidden" name="placa" value="<?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-success mobile-touch-btn w-100">
                      <i class="fas fa-clipboard-check"></i> Histórico de Vistorias
                    </button>
                  </form>
                </div>

                <div class="col-12 col-md-4">
                  <form action="./historicoplaca.php" method="post" target="_blank" class="m-0">
                    <input type="hidden" name="placa" value="<?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-secondary mobile-touch-btn w-100">
                      <i class="fas fa-users"></i> Histórico de Condutores
                    </button>
                  </form>
                </div>

                <div class="col-12 col-md-4">
                  <form action="./historicoplacamanutencao.php" method="post" target="_blank" class="m-0">
                    <input type="hidden" name="placa" value="<?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-primary mobile-touch-btn w-100">
                      <i class="fas fa-tools"></i> Histórico de Manutenções
                    </button>
                  </form>
                </div>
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

  <?php
  if (isset($conexao)) {
      app_db_close($conexao);
  }
  ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

  <script>
    $(document).ready(function () {
      var optsTabela = {
        language: {
          lengthMenu: "Mostrar _MENU_ registros por página",
          zeroRecords: "Nenhum registro encontrado - desculpe",
          info: "Mostrando página _PAGE_ de _PAGES_",
          infoEmpty: "Nenhum registro acessível",
          infoFiltered: "(Filtrado de _MAX_ registros totais)",
          paginate: {
            first: "Primeiro",
            last: "Último",
            next: "Seguinte",
            previous: "Anterior"
          }
        }
      };

      if (typeof $.fn.DataTable === 'function') {
        if ($('#tabela1').length) {
          $('#tabela1').DataTable(optsTabela);
        }
        if ($('#tabela2').length) {
          $('#tabela2').DataTable(optsTabela);
        }
      }
    });
  </script>

</body>
</html>