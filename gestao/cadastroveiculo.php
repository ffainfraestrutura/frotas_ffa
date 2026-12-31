<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nome1 = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula1 = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
} elseif (
    $matricula1 == '160030' || $matricula1 == '500422' ||
    $matricula1 == '501285' || $matricula1 == '410039' || $matricula1 == '501640' ||
    $matricula1 == '500459' || $matricula1 == '411425' || $matricula1 == '003931'
) {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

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

// Aplicações na frota
$aplicacoes = [];
$sql = "SELECT idtbaplicacaoveic, aplicacao FROM bdfrota.tbaplicacaoveic ORDER BY aplicacao";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $aplicacoes[] = [
        'id' => (string)($row['idtbaplicacaoveic'] ?? ''),
        'nome' => normalizarTexto($row['aplicacao'] ?? ''),
    ];
}

// Marcas
$marcas = [];
$sql = "SELECT idtbmarcaveic, marca FROM bdfrota.tbmarcaveic WHERE idtbmarcaveic NOT IN (16,35,18,34,39,1059,30,32,1057,29,22,27,25,28,20,24,17,33,31) AND idtbmarcaveic NOT BETWEEN 40 AND 1055 AND marca <> '' ORDER BY marca";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $marcas[] = [
        'id' => (string)($row['idtbmarcaveic'] ?? ''),
        'nome' => normalizarTexto($row['marca'] ?? ''),
    ];
}

// Modelos
$modelos = [];
$sql = "SELECT DISTINCT marca, modelo, idtbmodeloveic FROM bdfrota.tbmodeloveic WHERE idtbmodeloveic NOT IN (135,1476,1442,1441,6,1440,1475,158,1449) AND idtbmodeloveic NOT BETWEEN 159 AND 206 AND idtbmodeloveic NOT BETWEEN 209 AND 1438 ORDER BY modelo";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $modelos[] = [
        'id' => (string)($row['idtbmodeloveic'] ?? ''),
        'marca' => trim((string)($row['marca'] ?? '')),
        'nome' => normalizarTexto($row['modelo'] ?? ''),
    ];
}

// Status veículo
$statusVeiculos = [];
$sql = "SELECT idtbastatusvel, status, statusgeral FROM bdfrota.tbastatusvel WHERE idtbastatusvel NOT IN ('18','7','13','19','39') ORDER BY status";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $sg = (string)($row['statusgeral'] ?? '');
    if ($sg === '0') {
        $sgClass = 'inativo';
    } elseif ($sg === '1') {
        $sgClass = 'ativo';
    } else {
        $sgClass = 'semreg';
    }
    $statusVeiculos[] = [
        'id' => (string)($row['idtbastatusvel'] ?? ''),
        'nome' => normalizarTexto($row['status'] ?? ''),
        'classe' => $sgClass,
    ];
}

// Tipos de veículo
$tiposVeiculo = [];
$sql = "SELECT idtbatipovel, tipo FROM bdfrota.tbatipovel ORDER BY tipo";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $tiposVeiculo[] = [
        'id' => (string)($row['idtbatipovel'] ?? ''),
        'nome' => normalizarTexto($row['tipo'] ?? ''),
    ];
}

// Situações
$situacoes = [];
$sql = "SELECT DISTINCT situacao FROM bdfrota.tbveiculo WHERE situacao IS NOT NULL AND situacao <> '' ORDER BY situacao";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $situacoes[] = normalizarTexto($row['situacao'] ?? '');
}

// GPS Empresa
$gpsEmpresas = [];
$sql = "SELECT fantasia FROM bdfrota.tbfornecedor WHERE tipo = 5 AND fantasia IS NOT NULL AND fantasia <> '' ORDER BY fantasia";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $gpsEmpresas[] = normalizarTexto($row['fantasia'] ?? '');
}

// Blindagens
$blindagens = [];
$sql = "SELECT DISTINCT blindagem FROM bdfrota.tbveiculo WHERE blindagem IS NOT NULL AND blindagem <> '' ORDER BY blindagem";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $blindagens[] = normalizarTexto($row['blindagem'] ?? '');
}

// Locadoras
$locadoras = [];
$sql = "SELECT idtbfornecedor, fantasia FROM bdfrota.tbfornecedor WHERE tipo = '4' AND status = '1' ORDER BY fantasia";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $locadoras[] = [
        'id' => (string)($row['idtbfornecedor'] ?? ''),
        'nome' => normalizarTexto($row['fantasia'] ?? ''),
    ];
}

// Filiais (CNPJ Base FFA)
$filiais = [];
$sql = "SELECT cnpj, descricao FROM bdcorp.tbfilial WHERE cnpj IS NOT NULL AND cnpj <> '' ORDER BY descricao";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $filiais[] = [
        'cnpj' => trim((string)($row['cnpj'] ?? '')),
        'nome' => normalizarTexto($row['descricao'] ?? ''),
    ];
}

// Bases Gestão
$basesGestao = [];
$sql = "SELECT DISTINCT basegestao FROM bdfrota.tbveiculo WHERE basegestao IS NOT NULL AND basegestao <> '' ORDER BY basegestao";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $basesGestao[] = normalizarTexto($row['basegestao'] ?? '');
}

// Centros de Custo
$centrosCusto = [];
$sql = "SELECT DISTINCT ccusto FROM bdcorp.tbfuncionario WHERE ccusto IS NOT NULL AND ccusto <> '' ORDER BY ccusto";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;
    $centrosCusto[] = normalizarTexto($row['ccusto'] ?? '');
}

$ufs = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Cadastro de Veículo" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Cadastro de Veículo | Portal FFA</title>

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

      .header-user-badge {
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
  <?php include "./menu-teste.php"; ?>

  <div id="layoutSidenav_content">

    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-car-side me-2"></i>Cadastro de Veículo
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Cadastrando como: <strong><?= htmlspecialchars(normalizarTexto($nome1), ENT_QUOTES, 'UTF-8') ?></strong>
                (Matrícula: <strong><?= htmlspecialchars((string)$matricula1, ENT_QUOTES, 'UTF-8') ?></strong>)
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-user-badge">
                <i class="fas fa-id-card text-primary me-1"></i>
                Autor: <strong><?= htmlspecialchars((string)$matricula1, ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <form method="post" action="./control/cadastrarveiculo.php" enctype="multipart/form-data">
            <input type="hidden" name="matr_autor" value="<?= htmlspecialchars((string)$matricula1, ENT_QUOTES, 'UTF-8') ?>">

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
                      <option value="1">Ativo</option>
                      <option value="0">Inativo</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="placa">Placa <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="placa" id="placa" placeholder="Nº da Placa" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="uf">UF de Origem do Veículo <span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input" name="uf" id="uf" required>
                      <?php foreach ($ufs as $ufItem): ?>
                        <option value="<?= $ufItem ?>"><?= $ufItem ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="aplicacaofrota">Aplicação na frota <span class="text-danger">*</span></label>
                    <select name="aplicacaofrota" id="aplicacaofrota" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <?php foreach ($aplicacoes as $ap): ?>
                        <option value="<?= htmlspecialchars($ap['id'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($ap['nome'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="zerokm">O veículo é 0km? <span class="text-danger">*</span></label>
                    <select name="zerokm" id="zerokm" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <option value="0">Não</option>
                      <option value="1">Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="categoria">Categoria <span class="text-danger">*</span></label>
                    <select name="categoria" id="categoria" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <option value="motocicleta">Motocicleta</option>
                      <option value="automovel">Automóvel</option>
                      <option value="microonibus">Microônibus</option>
                      <option value="onibus">Ônibus</option>
                      <option value="reboque">Reboque</option>
                      <option value="caminhonete">Caminhonete</option>
                      <option value="caminhao">Caminhão</option>
                      <option value="camioneta">Camioneta</option>
                      <option value="utilitario">Utilitário</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="tipoveic">Classificação</label>
                    <select name="tipoveic" id="tipoveic" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <option value="De passageiros">De passageiros</option>
                      <option value="De carga">De carga</option>
                      <option value="De carga caminhonete">De carga caminhonete</option>
                      <option value="Misto">Misto</option>
                      <option value="De competição">De competição</option>
                      <option value="De tração">De tração</option>
                      <option value="Especial">Especial</option>
                      <option value="De coleção">De coleção</option>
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
                          <option value="<?= htmlspecialchars($m['id'], ENT_QUOTES, 'UTF-8') ?>">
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
                          <option data-marca="<?= htmlspecialchars($mod['marca'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($mod['id'], ENT_QUOTES, 'UTF-8') ?>">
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
                    <input class="form-control mobile-touch-input" type="text" name="versao" id="versao" placeholder="Versão do veículo">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="cor">Cor <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="cor" id="cor" placeholder="Cor do veículo" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-2 col-lg-1">
                    <label class="form-label" for="anofabric">Ano Fab. <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="anofabric" id="anofabric" placeholder="1990" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-2 col-lg-1">
                    <label class="form-label" for="anomodelo">Ano Mod.</label>
                    <input class="form-control mobile-touch-input" type="text" name="anomodelo" id="anomodelo" placeholder="1990">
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
                    <label class="form-label" for="statusvel">Status do veículo <span class="text-danger">*</span></label>
                    <select name="statusvel" id="statusvel" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <?php foreach ($statusVeiculos as $sv): ?>
                        <option class="<?= htmlspecialchars($sv['classe'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($sv['id'], ENT_QUOTES, 'UTF-8') ?>">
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
                        <option value="<?= htmlspecialchars($tv['id'], ENT_QUOTES, 'UTF-8') ?>">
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
                        <option value="<?= htmlspecialchars($sit, ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($sit, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="hodometroinicial">Hodômetro Inicial (Km)</label>
                    <input class="form-control mobile-touch-input" type="text" name="hodometroinicial" id="hodometroinicial" onkeypress="return onlynumber();" placeholder="Hodômetro em Total de Km">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="datamovimentacao">Data Ult. Movimentação</label>
                    <input type="date" class="form-control mobile-touch-input" name="datamovimentacao" id="datamovimentacao">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="horamovimentacao">Hora Ult. Mov.</label>
                    <input type="time" class="form-control mobile-touch-input" name="horamovimentacao" id="horamovimentacao">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="matcond">Matrícula do condutor</label>
                    <input class="form-control mobile-touch-input" type="text" name="matcond" id="matcond" onkeypress="return onlynumber();" placeholder="Matrícula do condutor">
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-2">
                    <label class="form-label" for="dtentrega">Data Entrega</label>
                    <input type="date" class="form-control mobile-touch-input" name="dtentrega" id="dtentrega">
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="dtdevolucao">Data Devolução</label>
                    <input type="date" class="form-control mobile-touch-input" name="dtdevolucao" id="dtdevolucao">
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
                    <input class="form-control mobile-touch-input" type="text" name="velmax" id="velmax" onkeypress="return onlynumber();" placeholder="Velocidade máxima">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="combustivel">Combustível <span class="text-danger">*</span></label>
                    <select name="combustivel" id="combustivel" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <option value="ALCOOL">Álcool</option>
                      <option value="GASOLINA">Gasolina</option>
                      <option value="FLEX">Flex</option>
                      <option value="DIESEL">Diesel</option>
                      <option value="NAO SE APLICA">Não se aplica</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="tanque">Capac. tanque (L)</label>
                    <input class="form-control mobile-touch-input" type="text" name="tanque" id="tanque" placeholder="Capacidade em Litros" onkeypress="return onlynumber();">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="motorizacao">Motorização</label>
                    <select name="motorizacao" id="motorizacao" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <option value="1.0">1.0</option>
                      <option value="1.4">1.4</option>
                      <option value="1.6">1.6</option>
                      <option value="1.8">1.8</option>
                      <option value="2.0">2.0</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="calibragem">Calibragem (PSI)</label>
                    <input class="form-control mobile-touch-input" type="text" name="calibragem" id="calibragem" onkeypress="return onlynumber();" placeholder="Calibragem (em PSI)">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="aro">Aro</label>
                    <input class="form-control mobile-touch-input" type="text" name="aro" id="aro" onkeypress="return onlynumber();" placeholder="Aro">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="renavam">RENAVAM</label>
                    <input class="form-control mobile-touch-input" type="text" name="renavam" id="renavam" placeholder="RENAVAM">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="chassi">Número do Chassi</label>
                    <input class="form-control mobile-touch-input" type="text" name="chassi" id="chassi" maxlength="17" placeholder="Nº do Chassi">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="nummotor">Número do Motor</label>
                    <input class="form-control mobile-touch-input" type="text" name="nummotor" id="nummotor" placeholder="Nº do motor">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-1">
                    <label class="form-label" for="nportas">Portas</label>
                    <input class="form-control mobile-touch-input" type="text" name="nportas" id="nportas" onkeypress="return onlynumber();" placeholder="Nº">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="npassageiros">Nº Passageiros</label>
                    <input class="form-control mobile-touch-input" type="text" name="npassageiros" id="npassageiros" onkeypress="return onlynumber();" placeholder="Passageiros">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-1">
                    <label class="form-label" for="qtdpneus">Pneus</label>
                    <input class="form-control mobile-touch-input" type="text" name="qtdpneus" id="qtdpneus" onkeypress="return onlynumber();" placeholder="Qtd">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="qtdestepes">Quant. de estepes</label>
                    <input class="form-control mobile-touch-input" type="text" name="qtdestepes" id="qtdestepes" onkeypress="return onlynumber();" placeholder="Quantidade de estepes">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="qtdeixos">Quantidade de eixos</label>
                    <input class="form-control mobile-touch-input" type="text" name="qtdeixos" id="qtdeixos" onkeypress="return onlynumber();" placeholder="Quantidade de eixos">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="gnv">O veículo é GNV? <span class="text-danger">*</span></label>
                    <select name="gnv" id="gnv" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <option value="0">Não</option>
                      <option value="1">Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="gps">O veículo possui GPS? <span class="text-danger">*</span></label>
                    <select name="gps" id="gps" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <option value="0">Não</option>
                      <option value="1">Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="tagpedagio">Possui Tag Pedágio?</label>
                    <select name="tagpedagio" id="tagpedagio" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <option value="0">Não</option>
                      <option value="1">Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="gpsemp">GPS Empresa <span class="text-danger">*</span></label>
                    <select name="gpsemp" id="gpsemp" class="form-select mobile-touch-input" required>
                      <option value="">Selecione...</option>
                      <?php foreach ($gpsEmpresas as $gpsItem): ?>
                        <option value="<?= htmlspecialchars($gpsItem, ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($gpsItem, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                      <option value="nao possui">Não possui</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="doccrlv">Doc. CRLV</label>
                    <input class="form-control mobile-touch-input" type="text" name="doccrlv" id="doccrlv" placeholder="Doc. CRLV">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="airbag">Possui Airbag?</label>
                    <select name="airbag" id="airbag" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <option value="0">Não</option>
                      <option value="1">Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="rack">Possui rack?</label>
                    <select name="rack" id="rack" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <option value="0">Não</option>
                      <option value="1">Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="blindagem">Tipo de Blindagem</label>
                    <select name="blindagem" id="blindagem" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <?php foreach ($blindagens as $blItem): ?>
                        <option value="<?= htmlspecialchars($blItem, ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($blItem, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              </div>
            </div>

            <!-- SEÇÃO 5: Posse, Locação, Base e Documentos -->
            <div class="card card-custom mb-4">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-file-contract text-primary me-2"></i>Posse, Locação, Base e Documentos
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#secPosseDocs" id="btnSec5" onclick="girarBotao('btnSec5')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="secPosseDocs">
                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="oficina">Oficina</label>
                    <input class="form-control mobile-touch-input" type="text" name="oficina" id="oficina" placeholder="Oficina">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="ncontloc">Nº Contrato Locação</label>
                    <input class="form-control mobile-touch-input" type="text" name="ncontloc" id="ncontloc" placeholder="Número Contrato Locação">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="dtdisponivelloc">Data Disp. Locadora</label>
                    <input type="date" class="form-control mobile-touch-input" name="dtdisponivelloc" id="dtdisponivelloc">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="dtdevolucaoloc">Data Dev. Locadora</label>
                    <input type="date" class="form-control mobile-touch-input" name="dtdevolucaoloc" id="dtdevolucaoloc">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valaquisicao">Valor Aquisição</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valaquisicao" id="valaquisicao" placeholder="R$ 0,00">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="hodometro">Hodômetro (em Total de Km)</label>
                    <input class="form-control mobile-touch-input" type="text" name="hodometro" id="hodometro" onkeypress="return onlynumber();" placeholder="Hodômetro em Total de Km">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="tipoposse">Tipo de posse <span class="text-danger">*</span></label>
                    <select name="tipoposse" id="tipoposse" class="form-select mobile-touch-input" required onchange="verifica(this.value)">
                      <option value="">Selecione uma opção</option>
                      <option value="AGREGADO">Agregado</option>
                      <option value="LOCADO">Locado</option>
                      <option value="PRÓPRIO">Próprio</option>
                      <option value="TERCEIRO">Terceiro</option>
                      <option value="PARTICULAR">Particular</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="locador">Locadora (se o veículo for locado)</label>
                    <select name="locador" id="locador" class="form-select mobile-touch-input" disabled>
                      <option value="">Selecione...</option>
                      <?php foreach ($locadoras as $loc): ?>
                        <option value="<?= htmlspecialchars($loc['id'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($loc['nome'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3" id="baseffa2">
                    <label class="form-label" for="baseffa">CNPJ Base FFA (veículo próprio)</label>
                    <select name="baseffa" id="baseffa" class="form-select mobile-touch-input" disabled>
                      <option value="">Selecione...</option>
                      <?php foreach ($filiais as $fil): ?>
                        <option value="<?= htmlspecialchars($fil['cnpj'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($fil['cnpj'] . ($fil['nome'] !== '' ? ' - ' . $fil['nome'] : ''), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-4">
                    <label class="form-label" for="basegestao">Base Gestão</label>
                    <select class="form-select mobile-touch-input" name="basegestao" id="basegestao">
                      <option value="">Selecione...</option>
                      <?php foreach ($basesGestao as $bg): ?>
                        <option value="<?= htmlspecialchars($bg, ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($bg, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-4">
                    <label class="form-label" for="centrocusto">Centro de Custo</label>
                    <select name="centrocusto" id="centrocusto" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <?php foreach ($centrosCusto as $cc): ?>
                        <option value="<?= htmlspecialchars($cc, ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($cc, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-4">
                    <label class="form-label" for="unidade">Unidade de Posse do Veículo</label>
                    <select name="unidade" id="unidade" class="form-select mobile-touch-input">
                      <option value="">Selecione...</option>
                      <?php foreach ($ufs as $unidadeOpt): ?>
                        <option value="<?= $unidadeOpt ?>"><?= $unidadeOpt ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-md-4">
                    <label class="form-label" for="crlv">CRLV (.pdf)</label>
                    <input class="form-control mobile-touch-input" type="file" name="crlv" id="crlv" accept=".pdf">
                  </div>

                  <div class="col-12 col-md-4">
                    <label class="form-label" for="crv">CRV (.pdf)</label>
                    <input class="form-control mobile-touch-input" type="file" name="crv" id="crv" accept=".pdf">
                  </div>

                  <div class="col-12 col-md-4">
                    <label class="form-label" for="ipva">Certidão de Pagamento do IPVA (.pdf)</label>
                    <input class="form-control mobile-touch-input" type="file" name="ipva" id="ipva" accept=".pdf">
                  </div>

                  <div class="col-12">
                    <label class="form-label" for="obsveiculo">Observações</label>
                    <textarea class="form-control" name="obsveiculo" id="obsveiculo" rows="4" placeholder="Observações do veículo..."></textarea>
                  </div>
                </div>
              </div>
            </div>

            <!-- Barra de ações -->
            <div class="action-bar-sticky d-flex flex-column flex-sm-row justify-content-end gap-2">
              <a class="btn btn-outline-danger mobile-touch-btn px-4" href="./listagemveiculos.php">
                <i class="fas fa-times"></i> Cancelar cadastro
              </a>
              <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                <i class="fas fa-check"></i> Confirmar cadastro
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

    function verifica(value) {
      var input = document.getElementById("locador");
      var input2 = document.getElementById("baseffa");

      if (input) {
        input.disabled = (value !== 'LOCADO');
        if (value !== 'LOCADO') input.value = '';
      }

      if (input2) {
        input2.disabled = (value !== 'PRÓPRIO');
        if (value !== 'PRÓPRIO') input2.value = '';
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

      $('#status').on('change', function () {
        var st = $(this).val();
        if (st === '0') {
          $('.inativo').show();
          $('.ativo, .semreg').hide();
        } else if (st === '1') {
          $('.ativo').show();
          $('.inativo, .semreg').hide();
        } else {
          $('.ativo, .inativo, .semreg').show();
        }
      });
    });
  </script>

</body>
</html>