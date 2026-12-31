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
$matricula1 = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

$matriculasRestritas = [
    '160030', '501285',
    '410039', '411425', '003931'
];

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
} elseif (in_array((string)$matricula1, $matriculasRestritas, true)) {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

$link = $_SERVER['REQUEST_URI'] ?? '';
if (strpos($link, '=') !== false) {
    $idtbveiculo = trim((string)($_GET['idtbveiculo'] ?? ''));
} else {
    $idtbveiculo = trim((string)($_POST['idtbveiculo'] ?? ''));
}

$placa = '';
if ($idtbveiculo === '') {
    $placaveic = trim((string)($_POST['placa'] ?? ''));
    if (strpos($placaveic, '-') !== false) {
        $placa = str_replace('-', '', $placaveic);
    } else {
        $placa = str_replace(' ', '', $placaveic);
    }
    $placa = strtoupper($placa);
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

$hodometro = '';
$matcond = '';
$modelo = '';
$oficina = '';
$statusvel = '';
$idlocador = '';
$statusesp = '';

if ($idtbveiculo !== '') {
    $sql = "SELECT placa, hodometro, matcond, modelo, oficina, statusvel, idlocador, status FROM bdfrota.tbveiculo WHERE idtbveiculo = '" . addslashes($idtbveiculo) . "' LIMIT 1";
} elseif ($placa !== '') {
    $sql = "SELECT placa, hodometro, matcond, modelo, oficina, statusvel, idlocador, status FROM bdfrota.tbveiculo WHERE REPLACE(REPLACE(UPPER(placa), '-', ''), ' ', '') = '" . addslashes($placa) . "' LIMIT 1";
} else {
    $sql = '';
}

if ($sql !== '') {
    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
    $row = app_fetch_array($resultado, PDO::FETCH_ASSOC);
    if (is_array($row)) {
        $placa = normalizarTexto($row['placa'] ?? $placa);
        $hodometro = trim((string)($row['hodometro'] ?? ''));
        $matcond = trim((string)($row['matcond'] ?? ''));
        $modelo = trim((string)($row['modelo'] ?? ''));
        $oficina = normalizarTexto($row['oficina'] ?? '');
        $statusvel = normalizarTexto($row['statusvel'] ?? '');
        $idlocador = trim((string)($row['idlocador'] ?? ''));
        $statusesp = normalizarTexto($row['status'] ?? '');
    }
}

$nomecond = '';
$ccusto = '';
if ($matcond !== '') {
    $sql1 = "SELECT nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula = '" . addslashes($matcond) . "' LIMIT 1";
    $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
    $row1 = app_fetch_array($resultado1, PDO::FETCH_ASSOC);
    if (is_array($row1)) {
        $nomecond = normalizarTexto($row1['nome'] ?? '');
        $ccusto = normalizarTexto($row1['ccusto'] ?? '');
    }
}

$modelof = '';
if ($modelo !== '') {
    $sql2 = "SELECT modelo FROM bdfrota.tbmodeloveic WHERE idtbmodeloveic = '" . addslashes($modelo) . "' LIMIT 1";
    $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
    $row2 = app_fetch_array($resultado2, PDO::FETCH_ASSOC);
    if (is_array($row2)) {
        $modelof = normalizarTexto($row2['modelo'] ?? '');
    }
}

$fornecedor = '';
if ($idlocador !== '') {
    $sql3 = "SELECT fantasia FROM bdfrota.tbfornecedor WHERE idtbfornecedor = '" . addslashes($idlocador) . "' LIMIT 1";
    $resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));
    $row3 = app_fetch_array($resultado3, PDO::FETCH_ASSOC);
    if (is_array($row3)) {
        $fornecedor = normalizarTexto($row3['fantasia'] ?? '');
    }
}

$centrosCusto = [];
$sqlCc = "SELECT DISTINCT ccusto FROM bdcorp.tbfuncionario WHERE ccusto IS NOT NULL AND ccusto <> '' ORDER BY ccusto";
$resCc = app_query($conexao, $sqlCc) or die(app_db_error($conexao));
while ($rCc = app_fetch_array($resCc, PDO::FETCH_ASSOC)) {
    if (!is_array($rCc)) continue;
    $ccVal = normalizarTexto($rCc['ccusto'] ?? '');
    if ($ccVal !== '') {
        $centrosCusto[] = $ccVal;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Cadastro de Manutenção Preventiva" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Cadastro de Manutenção Preventiva | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- jQuery, Masks e MaskMoney na ordem correta -->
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
                <i class="fas fa-tools me-2"></i>Cadastro de Manutenção
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Registre manutenções preventivas, corretivas, ordens de serviço ou sinistros e seus valores.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-placa-badge">
                <i class="fas fa-car text-primary me-1"></i>
                Placa: <strong><?= htmlspecialchars($placa !== '' ? $placa : '—', ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <form method="post" action="./control/cadastrarmanpreventiva.php" enctype="multipart/form-data">
            <input type="hidden" name="matr_autor" id="matr_autor" value="<?= htmlspecialchars((string)$matricula1, ENT_QUOTES, 'UTF-8') ?>">

            <div class="small text-danger fw-semibold mb-3">
              * Campos obrigatórios.
            </div>

            <!-- SEÇÃO 1: Dados Principais da Manutenção -->
            <div class="card card-custom mb-3">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-wrench text-primary me-2"></i>Dados Principais da Manutenção
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#secPrincipal" id="btnSec1" onclick="girarBotao('btnSec1')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="secPrincipal">
                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="placa">Placa <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="placa" id="placa" placeholder="Nº da Placa" value="<?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="manutencao">Plano manutenção <span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input" name="manutencao" id="manutencao" required>
                      <option value="MP">Preventiva</option>
                      <option value="MC">Corretiva</option>
                      <option value="OS">Ordem de Serviço</option>
                      <option value="SS">Sinistro</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="hodometro">Hodômetro <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="hodometro" id="hodometro" placeholder="Nº do Hodômetro (em Km)" value="<?= htmlspecialchars($hodometro, ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="data">Data Manutenção <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="date" min="1000-01-01" max="9999-12-31" name="data" id="data" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="atualizadoem">Atualizado em</label>
                    <input class="form-control mobile-touch-input" type="date" min="1000-01-01" max="9999-12-31" name="atualizadoem" id="atualizadoem">
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-4">
                    <label class="form-label" for="solicitante">Solicitante</label>
                    <input class="form-control mobile-touch-input" type="text" name="solicitante" id="solicitante" placeholder="Solicitante">
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-4">
                    <label class="form-label" for="ccusto">Centro de custo <span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input" name="ccusto" id="ccusto" required>
                      <option value="">Selecione o centro de custo</option>
                      <?php foreach ($centrosCusto as $ccItem): ?>
                        <option value="<?= htmlspecialchars($ccItem, ENT_QUOTES, 'UTF-8') ?>" <?= ($ccusto === $ccItem) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($ccItem, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-4">
                    <label class="form-label" for="status">Status da manutenção <span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input" name="status" id="status" required>
                      <option value="">Selecione...</option>
                      <option value="ABERTO">ABERTO</option>
                      <option value="CONCLUIDO">CONCLUIDO</option>
                      <option value="CANCELADO">CANCELADO</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="etapa">Etapa da manutenção</label>
                    <input class="form-control mobile-touch-input" type="text" name="etapa" id="etapa" placeholder="Etapa da manutenção">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataocorrencia">Data de ocorrência</label>
                    <input class="form-control mobile-touch-input" type="date" min="1000-01-01" max="9999-12-31" name="dataocorrencia" id="dataocorrencia">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="modelo">Modelo</label>
                    <input class="form-control mobile-touch-input" type="text" name="modelo" id="modelo" placeholder="Modelo" value="<?= htmlspecialchars($modelof, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="fornman">Fornecedor da manutenção</label>
                    <input class="form-control mobile-touch-input" type="text" name="fornman" id="fornman" placeholder="Fornecedor da manutenção" value="<?= htmlspecialchars($fornecedor, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-6">
                    <label class="form-label" for="oficina">Oficina</label>
                    <input class="form-control mobile-touch-input" type="text" name="oficina" id="oficina" placeholder="Oficina" value="<?= htmlspecialchars($oficina, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12">
                    <label class="form-label" for="descricao">Descrição</label>
                    <textarea class="form-control" name="descricao" id="descricao" placeholder="Descrição" rows="4"></textarea>
                  </div>
                </div>
              </div>
            </div>

            <!-- SEÇÃO 2: Agendamento, Prazos e Anexo -->
            <div class="card card-custom mb-3">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-calendar-check text-primary me-2"></i>Agendamento, Prazos e Anexo
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#secAgendamento" id="btnSec2" onclick="girarBotao('btnSec2')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="secAgendamento">
                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataagendamento">Data de agendamento</label>
                    <input class="form-control mobile-touch-input" type="date" min="1000-01-01" max="9999-12-31" name="dataagendamento" id="dataagendamento">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="horaagendamento">Hora do agendamento</label>
                    <input class="form-control mobile-touch-input" type="time" name="horaagendamento" id="horaagendamento">
                  </div>

                  <div class="col-12 col-md-4 col-lg-6">
                    <label class="form-label" for="arquivo">Anexar arquivo</label>
                    <input class="form-control mobile-touch-input" type="file" name="arquivo" id="arquivo">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="prevsaida">Previsão de saída</label>
                    <input class="form-control mobile-touch-input" type="date" min="1000-01-01" max="9999-12-31" name="prevsaida" id="prevsaida">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataentrada">Data de entrada</label>
                    <input class="form-control mobile-touch-input" type="date" min="1000-01-01" max="9999-12-31" name="dataentrada" id="dataentrada">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataretirada">Data de retirada</label>
                    <input class="form-control mobile-touch-input" type="date" min="1000-01-01" max="9999-12-31" name="dataretirada" id="dataretirada">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataconclusao">Data de conclusão</label>
                    <input class="form-control mobile-touch-input" type="date" min="1000-01-01" max="9999-12-31" name="dataconclusao" id="dataconclusao">
                  </div>
                </div>
              </div>
            </div>

            <!-- SEÇÃO 3: Valores, Pagamento e Encerramento -->
            <div class="card card-custom mb-4">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-dollar-sign text-primary me-2"></i>Valores, Pagamento e Encerramento
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#secFinanceiro" id="btnSec3" onclick="girarBotao('btnSec3')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="secFinanceiro">
                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="tipopagamento">Tipo de pagamento</label>
                    <input class="form-control mobile-touch-input" type="text" name="tipopagamento" id="tipopagamento" placeholder="Tipo de pagamento">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="reembolsoaprov">Reembolso aprovado</label>
                    <select name="reembolsoaprov" id="reembolsoaprov" class="form-select mobile-touch-input">
                      <option value="0">Não</option>
                      <option value="1">Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valorreembolso">Valor reembolso</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valorreembolso" id="valorreembolso" placeholder="R$ 0,00">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valoroficina">Valor oficina</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valoroficina" id="valoroficina" placeholder="R$ 0,00">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valordesconto">Valor do desconto</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valordesconto" id="valordesconto" placeholder="R$ 0,00">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valormaoobra">Valor mão de obra</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valormaoobra" id="valormaoobra" placeholder="R$ 0,00">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valormaterial">Valor material</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valormaterial" id="valormaterial" placeholder="R$ 0,00">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valortransp">Valor transporte</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valortransp" id="valortransp" placeholder="R$ 0,00">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="outrosvalor">Outros valores</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="outrosvalor" id="outrosvalor" placeholder="R$ 0,00">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="descontarcond">Descontado do condutor</label>
                    <select name="descontarcond" id="descontarcond" class="form-select mobile-touch-input">
                      <option value="0">Não</option>
                      <option value="1">Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="datavencimento">Data de vencimento</label>
                    <input class="form-control mobile-touch-input" type="date" min="1000-01-01" max="9999-12-31" name="datavencimento" id="datavencimento">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="datapagamento">Data de pagamento</label>
                    <input class="form-control mobile-touch-input" type="date" min="1000-01-01" max="9999-12-31" name="datapagamento" id="datapagamento">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="formapagam">Forma de pagamento</label>
                    <input class="form-control mobile-touch-input" type="text" name="formapagam" id="formapagam" placeholder="Forma de pagamento">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="condicaopag">Condição de pagamento</label>
                    <input class="form-control mobile-touch-input" type="text" name="condicaopag" id="condicaopag" placeholder="Condição de pagamento">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="numparc">Número de parcelas</label>
                    <input class="form-control mobile-touch-input" type="text" name="numparc" id="numparc" placeholder="Nº de parcelas">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valorparcela">Valor de parcela</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valorparcela" id="valorparcela" placeholder="R$ 0,00">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataprimparc">Data da primeira parcela</label>
                    <input class="form-control mobile-touch-input" type="date" min="1000-01-01" max="9999-12-31" name="dataprimparc" id="dataprimparc">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="protocolo">Protocolo</label>
                    <input class="form-control mobile-touch-input" type="text" name="protocolo" id="protocolo" placeholder="Protocolo">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="placaanterior">Placa anterior</label>
                    <input class="form-control mobile-touch-input" type="text" name="placaanterior" id="placaanterior" placeholder="Placa Anterior">
                  </div>

                  <div class="col-12">
                    <label class="form-label" for="observacao">Observação</label>
                    <textarea class="form-control" name="observacao" id="observacao" placeholder="Observação" rows="4"></textarea>
                  </div>
                </div>
              </div>
            </div>

            <!-- Barra de ações -->
            <div class="action-bar-sticky d-flex flex-column flex-sm-row justify-content-end gap-2">
              <a class="btn btn-outline-danger mobile-touch-btn px-4" href="./listagemmanutencaoaberta.php">
                <i class="fas fa-times"></i> Cancelar cadastro
              </a>
              <button class="btn btn-success mobile-touch-btn px-4" type="submit">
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

    $(document).ready(function () {
      if ($.fn.mask) {
        $('#hodometro').mask('000000000');

        function aplicarMascaraPlaca(selector) {
          $(selector).mask('AAA0U00', {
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

        aplicarMascaraPlaca('#placa');
        aplicarMascaraPlaca('#placaanterior');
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

      $('#solicitante, #etapa, #modelo, #fornman, #oficina, #descricao, #tipopagamento, #formapagam, #condicaopag, #protocolo').on('input', function () {
        $(this).val($(this).val().toUpperCase());
      });
    });
  </script>

</body>
</html>
<!--  -->