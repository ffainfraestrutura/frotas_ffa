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
    '160030','501285',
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

$idtbmanprev = trim((string)($_POST['idtbmanprev'] ?? ($_GET['idtbmanprev'] ?? '')));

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

function extrairDataInput($valor)
{
    $str = trim((string)($valor ?? ''));
    if ($str === '' || $str === '0000-00-00' || strpos($str, '0000-00-00') === 0) {
        return '';
    }
    $partes = explode(' ', $str);
    return $partes[0] ?? '';
}

function extrairHoraInput($valor)
{
    $str = trim((string)($valor ?? ''));
    if ($str === '' || strpos($str, ' ') === false) {
        return '';
    }
    $partes = explode(' ', $str);
    $hora = trim((string)($partes[1] ?? ''));
    if ($hora === '' || $hora === '00:00:00') {
        return '';
    }
    return substr($hora, 0, 5);
}

function formatarMoedaInput($valorRaw)
{
    $str = trim((string)($valorRaw ?? ''));
    if ($str === '') {
        return 'R$ 0,00';
    }
    $str = str_replace('R$', '', $str);
    $str = trim($str);
    if ($str === '') {
        return 'R$ 0,00';
    }
    if (strpos($str, '.') !== false && strpos($str, ',') === false) {
        $num = (float)$str;
        return 'R$ ' . number_format($num, 2, ',', '.');
    }
    if (strpos($str, ',') !== false) {
        return 'R$ ' . $str;
    }
    return 'R$ ' . $str . ',00';
}

// Valores padrão
$placa = '';
$tipoMan = '';
$hodometro = '';
$data1 = '';
$statusveic = '';
$atualizadoem1 = '';
$solicitante = '';
$status = '';
$etapa = '';
$dataocorrencia1 = '';
$modelo = '';
$Km = '';
$fornman = '';
$descricao = '';
$ccusto = '';
$oficina = '';
$dataagendamento2 = '';
$horaagendamento = '';
$prevsaida1 = '';
$dataentrada1 = '';
$dataretirada1 = '';
$tipopagamento = '';
$reembolsoaprov = '0';
$valorreembolso = 'R$ 0,00';
$valoroficina = 'R$ 0,00';
$valordesconto = 'R$ 0,00';
$valormaoobra = 'R$ 0,00';
$valormaterial = 'R$ 0,00';
$valortransp = 'R$ 0,00';
$outrosvalor = 'R$ 0,00';
$descontarcond = '0';
$datavencimento1 = '';
$datapagamento1 = '';
$formapagam = '';
$condicaopag = '';
$numparc = '';
$valorparcela = 'R$ 0,00';
$dataprimparc1 = '';
$protocolo = '';
$dataconclusao1 = '';
$placaanterior = '';
$observacao = '';
$doc = '';

if ($idtbmanprev !== '') {
    $sql = "SELECT * FROM bdfrota.tbmanprev WHERE idtbmanprev = '" . addslashes($idtbmanprev) . "' LIMIT 1";
    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
    $row = app_fetch_array($resultado, PDO::FETCH_ASSOC);

    if (is_array($row)) {
        $idtbmanprev = (string)($row['idtbmanprev'] ?? $idtbmanprev);
        $placa = normalizarTexto($row['placa'] ?? '');
        $tipoMan = trim((string)($row['tipo'] ?? ''));
        $hodometro = trim((string)($row['hodometro'] ?? ''));
        $data1 = extrairDataInput($row['data'] ?? '');
        $statusveic = normalizarTexto($row['statusveic'] ?? '');
        $atualizadoem1 = extrairDataInput($row['atualizadoem'] ?? '');
        $solicitante = normalizarTexto($row['solicitante'] ?? '');
        $status = normalizarTexto($row['status'] ?? '');
        $etapa = normalizarTexto($row['etapa'] ?? '');
        $dataocorrencia1 = extrairDataInput($row['dataocorrencia'] ?? '');
        $modelo = normalizarTexto($row['modelo'] ?? '');
        $Km = trim((string)($row['Km'] ?? ''));
        $fornman = normalizarTexto($row['fornman'] ?? '');
        $descricao = normalizarTexto($row['descricao'] ?? '');
        $ccusto = normalizarTexto($row['ccusto'] ?? '');
        $oficina = normalizarTexto($row['oficina'] ?? '');

        $dataagRaw = (string)($row['dataagendamento'] ?? '');
        $dataagendamento2 = extrairDataInput($dataagRaw);
        $horaagendamento = extrairHoraInput($dataagRaw);

        $prevsaida1 = extrairDataInput($row['prevsaida'] ?? '');
        $dataentrada1 = extrairDataInput($row['dataentrada'] ?? '');
        $dataretirada1 = extrairDataInput($row['dataretirada'] ?? '');
        $tipopagamento = normalizarTexto($row['tipopagamento'] ?? '');
        $reembolsoaprov = trim((string)($row['reembolsoaprov'] ?? '0'));

        $valorreembolso = formatarMoedaInput($row['valorreembolso'] ?? '');
        $valoroficina = formatarMoedaInput($row['valoroficina'] ?? '');
        $valordesconto = formatarMoedaInput($row['valordesconto'] ?? '');
        $valormaoobra = formatarMoedaInput($row['valormaoobra'] ?? '');
        $valormaterial = formatarMoedaInput($row['valormaterial'] ?? '');
        $valortransp = formatarMoedaInput($row['valortransp'] ?? '');
        $outrosvalor = formatarMoedaInput($row['outrosvalor'] ?? '');
        $valorparcela = formatarMoedaInput($row['valorparcela'] ?? '');

        $descontarcond = trim((string)($row['descontarcond'] ?? '0'));
        $datavencimento1 = extrairDataInput($row['datavencimento'] ?? '');
        $datapagamento1 = extrairDataInput($row['datapagamento'] ?? '');
        $formapagam = normalizarTexto($row['formapagam'] ?? '');
        $condicaopag = normalizarTexto($row['condicaopag'] ?? '');
        $numparc = trim((string)($row['numparc'] ?? ''));
        $dataprimparc1 = extrairDataInput($row['dataprimparc'] ?? '');
        $protocolo = normalizarTexto($row['protocolo'] ?? '');
        $dataconclusao1 = extrairDataInput($row['dataconclusao'] ?? '');
        $placaanterior = normalizarTexto($row['placaanterior'] ?? '');
        $observacao = normalizarTexto($row['observacao'] ?? '');

        $doc = normalizarTexto($row['doc'] ?? '');
        if ($doc !== '' && strpos($doc, '..') !== false) {
            $doc = substr($doc, 2);
        }
    }
}

$centrosCusto = [];
$sqlCc = "SELECT DISTINCT ccusto FROM bdcorp.tbfuncionario WHERE ccusto <> '' AND status = 'Ativo' ORDER BY ccusto";
$resCc = app_query($conexao, $sqlCc) or die(app_db_error($conexao));
while ($rCc = app_fetch_array($resCc, PDO::FETCH_BOTH)) {
    if (!is_array($rCc)) continue;
    $ccVal = normalizarTexto($rCc[0] ?? '');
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
  <meta name="description" content="FFA Infraestrutura - Editar Manutenção" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Editar Manutenção | Portal FFA</title>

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

      .header-badges {
        width: 100%;
      }

      .header-badges .badge {
        flex: 1 1 auto;
        text-align: center;
      }

      .action-bar-sticky .btn,
      .os-action-box .btn {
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
                <i class="fas fa-edit me-2"></i>Editar Manutenção
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Atualize os dados da manutenção, prazos, anexo, valores financeiros e status.
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2 header-badges">
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-car text-primary me-1"></i>
                Placa: <strong><?= htmlspecialchars($placa !== '' ? $placa : '—', ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
              <?php if ($idtbmanprev !== ''): ?>
                <span class="badge bg-primary text-white px-3 py-2 rounded-pill shadow-sm">
                  OS #<?= htmlspecialchars($idtbmanprev, ENT_QUOTES, 'UTF-8') ?>
                </span>
              <?php endif; ?>
            </div>
          </div>

          <form method="post" action="./control/editarmanutencao.php" enctype="multipart/form-data">
            <input type="hidden" name="matr_autor" id="matr_autor" value="<?= htmlspecialchars((string)$matricula1, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="idtbmanprev" id="idtbmanprev" value="<?= htmlspecialchars($idtbmanprev, ENT_QUOTES, 'UTF-8') ?>">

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
                      <option value="MP" <?= ($tipoMan === 'MP') ? 'selected' : '' ?>>Preventiva</option>
                      <option value="MC" <?= ($tipoMan === 'MC') ? 'selected' : '' ?>>Corretiva</option>
                      <option value="OS" <?= ($tipoMan === 'OS') ? 'selected' : '' ?>>Ordem de Serviço</option>
                      <option value="SS" <?= ($tipoMan === 'SS') ? 'selected' : '' ?>>Sinistro</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="hodometro">Hodômetro <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="hodometro" id="hodometro" placeholder="Nº do Hodômetro (em Km)" value="<?= htmlspecialchars($hodometro, ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="data">Data Manutenção <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="date" name="data" id="data" value="<?= htmlspecialchars($data1, ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label class="form-label" for="atualizadoem">Atualizado em</label>
                    <input class="form-control mobile-touch-input" type="date" name="atualizadoem" id="atualizadoem" value="<?= htmlspecialchars($atualizadoem1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-4">
                    <label class="form-label" for="solicitante">Solicitante</label>
                    <input class="form-control mobile-touch-input" type="text" name="solicitante" id="solicitante" value="<?= htmlspecialchars($solicitante, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-4">
                    <label class="form-label" for="ccusto">Centro de custo</label>
                    <select class="form-select mobile-touch-input" name="ccusto" id="ccusto">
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
                      <option value="ABERTO" <?= ($status === 'ABERTO') ? 'selected' : '' ?>>ABERTO</option>
                      <option value="CONCLUIDO" <?= ($status === 'CONCLUIDO') ? 'selected' : '' ?>>CONCLUÍDO</option>
                      <option value="CANCELADO" <?= ($status === 'CANCELADO') ? 'selected' : '' ?>>CANCELADO</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="etapa">Etapa da manutenção</label>
                    <input class="form-control mobile-touch-input" type="text" name="etapa" id="etapa" value="<?= htmlspecialchars($etapa, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataocorrencia">Data de ocorrência</label>
                    <input class="form-control mobile-touch-input" type="date" name="dataocorrencia" id="dataocorrencia" value="<?= htmlspecialchars($dataocorrencia1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="modelo">Modelo</label>
                    <input class="form-control mobile-touch-input" type="text" name="modelo" id="modelo" placeholder="Modelo" value="<?= htmlspecialchars($modelo, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label class="form-label" for="fornman">Fornecedor da manutenção</label>
                    <input class="form-control mobile-touch-input" type="text" name="fornman" id="fornman" value="<?= htmlspecialchars($fornman, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-6 col-lg-6">
                    <label class="form-label" for="oficina">Oficina</label>
                    <input class="form-control mobile-touch-input" type="text" name="oficina" id="oficina" placeholder="Oficina" value="<?= htmlspecialchars($oficina, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12">
                    <label class="form-label" for="descricao">Descrição</label>
                    <textarea class="form-control" name="descricao" id="descricao" rows="4"><?= htmlspecialchars($descricao, ENT_QUOTES, 'UTF-8') ?></textarea>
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
                <div class="row g-3 align-items-end">
                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataagendamento">Data de agendamento</label>
                    <input class="form-control mobile-touch-input" type="date" name="dataagendamento" id="dataagendamento" value="<?= htmlspecialchars($dataagendamento2, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="horaagendamento">Hora do agendamento</label>
                    <input class="form-control mobile-touch-input" type="time" name="horaagendamento" id="horaagendamento" value="<?= htmlspecialchars($horaagendamento, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="arquivo">Anexar arquivo</label>
                    <input class="form-control mobile-touch-input" type="file" name="arquivo" id="arquivo">
                  </div>

                  <?php if ($doc !== ''): ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                      <label class="form-label d-block">Documento Atual</label>
                      <a href=".<?= htmlspecialchars($doc, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-secondary mobile-touch-btn w-100">
                        <i class="fas fa-file-alt"></i> Último Documento Anexado
                      </a>
                    </div>
                  <?php endif; ?>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="prevsaida">Previsão de saída</label>
                    <input class="form-control mobile-touch-input" type="date" name="prevsaida" id="prevsaida" value="<?= htmlspecialchars($prevsaida1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataentrada">Data de entrada</label>
                    <input class="form-control mobile-touch-input" type="date" name="dataentrada" id="dataentrada" value="<?= htmlspecialchars($dataentrada1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataretirada">Data de retirada</label>
                    <input class="form-control mobile-touch-input" type="date" name="dataretirada" id="dataretirada" value="<?= htmlspecialchars($dataretirada1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataconclusao">Data de conclusão</label>
                    <input class="form-control mobile-touch-input" type="date" name="dataconclusao" id="dataconclusao" value="<?= htmlspecialchars($dataconclusao1, ENT_QUOTES, 'UTF-8') ?>">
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
                    <input class="form-control mobile-touch-input" type="text" name="tipopagamento" id="tipopagamento" value="<?= htmlspecialchars($tipopagamento, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="reembolsoaprov">Reembolso aprovado</label>
                    <select name="reembolsoaprov" id="reembolsoaprov" class="form-select mobile-touch-input">
                      <option value="0" <?= ($reembolsoaprov === '0') ? 'selected' : '' ?>>Não</option>
                      <option value="1" <?= ($reembolsoaprov === '1') ? 'selected' : '' ?>>Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valorreembolso">Valor reembolso</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valorreembolso" id="valorreembolso" placeholder="R$ 0,00" value="<?= htmlspecialchars($valorreembolso, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valoroficina">Valor oficina</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valoroficina" id="valoroficina" placeholder="R$ 0,00" value="<?= htmlspecialchars($valoroficina, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valordesconto">Valor do desconto</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valordesconto" id="valordesconto" placeholder="R$ 0,00" value="<?= htmlspecialchars($valordesconto, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valormaoobra">Valor mão de obra</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valormaoobra" id="valormaoobra" placeholder="R$ 0,00" value="<?= htmlspecialchars($valormaoobra, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valormaterial">Valor material</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valormaterial" id="valormaterial" placeholder="R$ 0,00" value="<?= htmlspecialchars($valormaterial, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valortransp">Valor transporte</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valortransp" id="valortransp" placeholder="R$ 0,00" value="<?= htmlspecialchars($valortransp, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="outrosvalor">Outros valores</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="outrosvalor" id="outrosvalor" placeholder="R$ 0,00" value="<?= htmlspecialchars($outrosvalor, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="descontarcond">Descontado do condutor</label>
                    <select name="descontarcond" id="descontarcond" class="form-select mobile-touch-input">
                      <option value="0" <?= ($descontarcond === '0') ? 'selected' : '' ?>>Não</option>
                      <option value="1" <?= ($descontarcond === '1') ? 'selected' : '' ?>>Sim</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="datavencimento">Data de vencimento</label>
                    <input class="form-control mobile-touch-input" type="date" name="datavencimento" id="datavencimento" value="<?= htmlspecialchars($datavencimento1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="datapagamento">Data de pagamento</label>
                    <input class="form-control mobile-touch-input" type="date" name="datapagamento" id="datapagamento" value="<?= htmlspecialchars($datapagamento1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="formapagam">Forma de pagamento</label>
                    <input class="form-control mobile-touch-input" type="text" name="formapagam" id="formapagam" value="<?= htmlspecialchars($formapagam, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="condicaopag">Condição de pagamento</label>
                    <input class="form-control mobile-touch-input" type="text" name="condicaopag" id="condicaopag" value="<?= htmlspecialchars($condicaopag, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="numparc">Número de parcelas</label>
                    <input class="form-control mobile-touch-input" type="text" name="numparc" id="numparc" value="<?= htmlspecialchars($numparc, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="valorparcela">Valor de parcela</label>
                    <input class="form-control mobile-touch-input valor" type="text" name="valorparcela" id="valorparcela" placeholder="R$ 0,00" value="<?= htmlspecialchars($valorparcela, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="dataprimparc">Data da primeira parcela</label>
                    <input class="form-control mobile-touch-input" type="date" name="dataprimparc" id="dataprimparc" value="<?= htmlspecialchars($dataprimparc1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="protocolo">Protocolo</label>
                    <input class="form-control mobile-touch-input" type="text" name="protocolo" id="protocolo" value="<?= htmlspecialchars($protocolo, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="placaanterior">Placa anterior</label>
                    <input class="form-control mobile-touch-input" type="text" name="placaanterior" id="placaanterior" value="<?= htmlspecialchars($placaanterior, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12">
                    <label class="form-label" for="observacao">Observação</label>
                    <textarea class="form-control" name="observacao" id="observacao" placeholder="Observação" rows="4"><?= htmlspecialchars($observacao, ENT_QUOTES, 'UTF-8') ?></textarea>
                  </div>
                </div>
              </div>
            </div>

            <!-- Barra de ações -->
            <div class="action-bar-sticky d-flex flex-column flex-sm-row justify-content-end gap-2 mb-3">
              <a class="btn btn-outline-danger mobile-touch-btn px-4" href="./listagemmanutencaoaberta.php">
                <i class="fas fa-times"></i> Descartar edição
              </a>
              <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                <i class="fas fa-check"></i> Confirmar edição
              </button>
            </div>
          </form>

          <!-- Botão Ordem de Serviço -->
          <div class="text-center mb-3 os-action-box">
            <form method="post" action="../pdf/fpdf/ordemdeservico.php" target="_blank" class="d-inline-block">
              <input type="hidden" name="idtbmanprev" value="<?= htmlspecialchars($idtbmanprev, ENT_QUOTES, 'UTF-8') ?>">
              <button type="submit" class="btn btn-secondary mobile-touch-btn px-4">
                <i class="fas fa-file-pdf"></i> Ordem de Serviço
              </button>
            </form>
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