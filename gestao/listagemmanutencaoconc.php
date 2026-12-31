<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$hoje1 = date('Y-m-d');

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil <> '4' && $perfil <> '5' && $perfil <> '11') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
}

$npode = '';
if ($matricula == '160030' || $matricula == '500422' || $matricula == '501285' || $matricula == '410039' || $matricula == '501640' || $matricula == '500459') {
    $npode = 'nao pode';
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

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

function formatarDataConc($valorData): string
{
    $str = trim((string)($valorData ?? ''));
    if ($str === '' || $str === '0000-00-00' || $str === '0000-00-00 00:00:00' || strpos($str, '0000-00-00') === 0) {
        return '00/00/0000';
    }

    $partes = explode(' ', $str);
    $ymd = explode('-', $partes[0] ?? '');
    if (count($ymd) !== 3) {
        return $str;
    }

    return $ymd[2] . '/' . $ymd[1] . '/' . $ymd[0];
}

$datainicial = trim((string)($_POST['datai'] ?? ''));
$datafinal = trim((string)($_POST['dataf'] ?? ''));
$tipofim = trim((string)($_POST['tipo'] ?? ''));

$condicoes = [
    "tipo <> 'Desativada'",
    "placa <> 'ABC1234'",
    "placa <> ''",
    "status <> 'ABERTO'"
];

$filtroPeriodoAtivo = ($datainicial !== '' && $datafinal !== '');

if ($filtroPeriodoAtivo) {
    $condicoes[] = "data >= '" . addslashes($datainicial) . "'";
    $condicoes[] = "data <= '" . addslashes($datafinal) . "'";
    if ($tipofim !== '') {
        $condicoes[] = "tipo = '" . addslashes($tipofim) . "'";
    }
} else {
    $condicoes[] = "data >= '" . addslashes($hoje1) . "'";
    $condicoes[] = "data <= '" . addslashes($hoje1) . "'";
}

$sql = "SELECT * FROM bdfrota.tbmanprev WHERE " . implode(' AND ', $condicoes);
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

$unidadesCache = [];
$manutencoes = [];

while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)) {
    if (!is_array($row)) {
        continue;
    }

    $idtbmanprev = (string)($row['idtbmanprev'] ?? ($row[0] ?? ''));
    $placa = normalizarTexto($row['placa'] ?? '');
    $data = trim((string)($row['data'] ?? ''));
    $tipoMan = trim((string)($row['tipo'] ?? ''));
    $dataconclusao = trim((string)($row['dataconclusao'] ?? ''));
    $dataagendamento = trim((string)($row['dataagendamento'] ?? ''));
    $statusMan = normalizarTexto($row['status'] ?? '');
    $oficina = normalizarTexto($row['oficina'] ?? '');
    $observacao = normalizarTexto($row['observacao'] ?? '');
    $hodometro = normalizarTexto($row['hodometro'] ?? '');

    if (!isset($unidadesCache[$placa])) {
        $unidVal = '';
        if ($placa !== '') {
            $sql1 = "SELECT unidade FROM bdfrota.tbveiculo WHERE placa = '" . addslashes($placa) . "' LIMIT 1";
            $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
            $row1 = app_fetch_array($resultado1, PDO::FETCH_ASSOC);
            if (is_array($row1)) {
                $unidVal = normalizarTexto($row1['unidade'] ?? '');
            }
        }
        $unidadesCache[$placa] = $unidVal;
    }

    $dataf = formatarDataConc($data);
    $dataagendamentof = formatarDataConc($dataagendamento);
    $dataconclusaof = formatarDataConc($dataconclusao);

    if ($tipoMan === 'MP') {
        $tipoLabel = 'Manutenção Preventiva';
    } elseif ($tipoMan === 'OS') {
        $tipoLabel = 'Ordem de Serviço';
    } elseif ($tipoMan === 'MC') {
        $tipoLabel = 'Manutenção Corretiva';
    } elseif ($tipoMan === 'SS') {
        $tipoLabel = 'Sinistro';
    } else {
        $tipoLabel = normalizarTexto($tipoMan);
    }

    if ($statusMan === '1') {
        $statusLabel = 'ABERTO';
    } elseif ($statusMan === '2') {
        $statusLabel = 'CONCLUIDO';
    } else {
        $statusLabel = $statusMan;
    }

    $manutencoes[] = [
        'idtbmanprev'      => $idtbmanprev,
        'placa'            => $placa,
        'unidade'          => $unidadesCache[$placa],
        'data_agendamento' => $dataagendamentof,
        'data_cadastro'    => $dataf,
        'data_conclusao'   => $dataconclusaof,
        'tipo_label'       => $tipoLabel,
        'hodometro'        => $hodometro,
        'status_label'     => $statusLabel,
        'oficina'          => $oficina,
        'observacao'       => $observacao,
    ];
}

$linhas = count($manutencoes);
$podeGerenciar = ((string)$perfil === '4' && empty($npode));
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Veículos com Manutenção Concluída" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Veículos com Manutenção Concluída | Portal FFA</title>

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
    }

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.9rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
    }

    .badge-placa {
      background-color: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
      font-weight: 700;
      padding: 0.22em 0.5em;
      border-radius: 6px;
      font-family: monospace;
      font-size: 0.8rem;
      display: inline-block;
    }

    .btn-icon-action {
      border: none;
      background-color: transparent;
      padding: 2px 4px;
      vertical-align: middle;
      cursor: pointer;
    }

    .mobile-conc-card {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      background-color: #ffffff;
      padding: 1rem;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }

    #tabela1 th,
    #tabela1 td {
      white-space: nowrap;
      vertical-align: middle;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-count-badge {
        width: 100%;
        text-align: center;
        display: block;
      }

      .top-actions-bar form,
      .top-actions-bar .btn,
      .footer-actions-bar form,
      .footer-actions-bar .btn {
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
                <i class="fas fa-check-circle me-2"></i>Veículos com Manutenção Concluída
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulte manutenções concluídas por período de cadastro, tipo, ordens de serviço e exportação.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-count-badge">
                <i class="fas fa-clipboard-check text-success me-1"></i>
                Total: <strong><?= (int)$linhas ?></strong>
              </span>
            </div>
          </div>

          <!-- Filtros -->
          <div class="card card-custom mb-3">
            <div class="card-body p-3 p-md-4">
              <form action="./listagemmanutencaoconc.php" method="POST">
                <p class="small text-muted mb-1">
                  A tela se carregará com as manutenções concluídas cadastradas com a data de hoje. Para carregar mais registros, utilize os filtros de data.
                </p>
                <p class="fw-semibold text-dark mb-3">
                  <i class="fas fa-filter text-primary me-1"></i>
                  Filtre as manutenções concluídas por data de cadastro:
                </p>

                <div class="row g-3 mb-3">
                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="datai">Data inicial <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="date" name="datai" id="datai" value="<?= htmlspecialchars($datainicial, ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="dataf">Data final <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="date" name="dataf" id="dataf" value="<?= htmlspecialchars($datafinal, ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="tipo">Tipo de Manutenção</label>
                    <select class="form-select mobile-touch-input" name="tipo" id="tipo">
                      <option value="">Selecione...</option>
                      <option value="MP" <?= ($tipofim === 'MP') ? 'selected' : '' ?>>Preventiva</option>
                      <option value="MC" <?= ($tipofim === 'MC') ? 'selected' : '' ?>>Corretiva</option>
                      <option value="OS" <?= ($tipofim === 'OS') ? 'selected' : '' ?>>Ordem de Serviço</option>
                      <option value="SS" <?= ($tipofim === 'SS') ? 'selected' : '' ?>>Sinistro</option>
                    </select>
                  </div>
                </div>

                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                  <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                    <i class="fas fa-search"></i> Filtrar
                  </button>
                  <div class="small text-muted">
                    <span class="text-danger fw-bold">*</span> Campos obrigatórios
                  </div>
                </div>
              </form>
            </div>
          </div>

          <!-- Ações de Cadastro / Importação -->
          <?php if ($podeGerenciar): ?>
            <div class="d-flex flex-column flex-sm-row gap-2 mb-3 top-actions-bar">
              <a class="btn btn-primary mobile-touch-btn px-3" href="https://ffa.frotas.painel-telecom.com/gestao/importmanutencao.php" target="_blank">
                <i class="fas fa-file-import"></i> Importar Manutenções em Lote
              </a>

              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/iniciocadastromanpreventiva.php" target="_blank" class="m-0">
                <input type="hidden" name="perfil" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="mat_autor" value="<?= htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                  <i class="fas fa-plus"></i> Nova
                </button>
              </form>
            </div>
          <?php endif; ?>

          <!-- Total -->
          <div class="mb-2 small text-muted fw-semibold">
            <?php if ($filtroPeriodoAtivo): ?>
              Total de manutenções concluídas cadastradas no período filtrado: <span class="text-dark"><?= (int)$linhas ?></span>.
            <?php else: ?>
              Total de manutenções concluídas: <span class="text-dark"><?= (int)$linhas ?></span>.
            <?php endif; ?>
          </div>

          <!-- Card Principal -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">

              <!-- VISÃO MOBILE (< 992px) -->
              <div class="d-lg-none">
                <div class="mb-3">
                  <label for="mobileSearchConc" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                    Buscar manutenção concluída
                  </label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="mobileSearchConc" class="form-control mobile-touch-input" placeholder="Placa, unidade, tipo, oficina ou status...">
                  </div>
                </div>

                <?php if (empty($manutencoes)): ?>
                  <div class="text-center text-muted py-4">
                    Nenhuma manutenção concluída encontrada para o critério selecionado.
                  </div>
                <?php else: ?>
                  <div id="mobileConcList" class="d-flex flex-column gap-3">
                    <?php foreach ($manutencoes as $m):
                      $idManSafe  = htmlspecialchars($m['idtbmanprev'], ENT_QUOTES, 'UTF-8');
                      $placaSafe  = htmlspecialchars($m['placa'], ENT_QUOTES, 'UTF-8');
                      $unidSafe   = htmlspecialchars($m['unidade'], ENT_QUOTES, 'UTF-8');
                      $dtAgSafe   = htmlspecialchars($m['data_agendamento'], ENT_QUOTES, 'UTF-8');
                      $dtCadSafe  = htmlspecialchars($m['data_cadastro'], ENT_QUOTES, 'UTF-8');
                      $dtConcSafe = htmlspecialchars($m['data_conclusao'], ENT_QUOTES, 'UTF-8');
                      $tipoSafe   = htmlspecialchars($m['tipo_label'], ENT_QUOTES, 'UTF-8');
                      $hodoSafe   = htmlspecialchars($m['hodometro'], ENT_QUOTES, 'UTF-8');
                      $statusSafe = htmlspecialchars($m['status_label'], ENT_QUOTES, 'UTF-8');
                      $oficSafe   = htmlspecialchars($m['oficina'], ENT_QUOTES, 'UTF-8');
                      $obsSafe    = htmlspecialchars($m['observacao'], ENT_QUOTES, 'UTF-8');
                    ?>
                      <div class="mobile-conc-card" data-search="<?= mb_strtolower("$placaSafe $unidSafe $tipoSafe $oficSafe $obsSafe $statusSafe $hodoSafe", 'UTF-8') ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                          <div>
                            <span class="badge-placa"><?= $placaSafe ?></span>
                            <div class="fw-bold text-dark mt-1"><?= $tipoSafe ?></div>
                          </div>
                          <span class="badge bg-success"><?= $statusSafe !== '' ? $statusSafe : 'CONCLUIDO' ?></span>
                        </div>

                        <div class="small text-muted mb-3">
                          <div><strong>Unidade:</strong> <?= $unidSafe !== '' ? $unidSafe : '—' ?> &middot; <strong>Oficina:</strong> <?= $oficSafe !== '' ? $oficSafe : '—' ?></div>
                          <div><strong>Agendamento:</strong> <?= $dtAgSafe ?> &middot; <strong>Cadastro:</strong> <?= $dtCadSafe ?></div>
                          <div><strong>Conclusão:</strong> <?= $dtConcSafe ?> &middot; <strong>Hodômetro:</strong> <?= $hodoSafe !== '' ? $hodoSafe : '—' ?></div>
                          <?php if ($obsSafe !== ''): ?><div><strong>Observação:</strong> <?= $obsSafe ?></div><?php endif; ?>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                          <form method="post" action="../pdf/fpdf/ordemdeservico.php" target="_blank" class="flex-fill m-0">
                            <input type="hidden" name="idtbmanprev" value="<?= $idManSafe ?>">
                            <button type="submit" class="btn btn-outline-secondary w-100 mobile-touch-btn">
                              <i class="fas fa-eye"></i> Ver OS
                            </button>
                          </form>

                          <?php if ($podeGerenciar): ?>
                            <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/historicoplacamanutencao.php" target="_blank" class="flex-fill m-0">
                              <input type="hidden" name="placa" value="<?= $placaSafe ?>">
                              <button type="submit" class="btn btn-outline-info w-100 mobile-touch-btn">
                                <i class="fas fa-history"></i> Histórico
                              </button>
                            </form>

                            <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/editarmanutencao.php" target="_blank" class="flex-fill m-0">
                              <input type="hidden" name="idtbmanprev" value="<?= $idManSafe ?>">
                              <button type="submit" class="btn btn-outline-primary w-100 mobile-touch-btn">
                                <i class="fas fa-edit"></i> Editar
                              </button>
                            </form>
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>

              <!-- VISÃO DESKTOP (>= 992px) -->
              <div class="d-none d-lg-block">
                <div class="table-responsive">
                  <table id="tabela1" class="table table-striped table-hover w-100">
                    <thead>
                      <tr>
                        <th>Placa</th>
                        <th>Unidade</th>
                        <th>Data de Agendamento</th>
                        <th>Data de Cadastro</th>
                        <th>Data de Conclusão</th>
                        <th>Tipo</th>
                        <th>Hodometro Cadastrado</th>
                        <th>Status</th>
                        <th>Oficina</th>
                        <th>Observação</th>
                        <th>Editar manutenção</th>
                        <th>Ordem de Serviço</th>
                      </tr>
                    </thead>

                    <tbody>
                      <?php foreach ($manutencoes as $m):
                        $idManSafe  = htmlspecialchars($m['idtbmanprev'], ENT_QUOTES, 'UTF-8');
                        $placaSafe  = htmlspecialchars($m['placa'], ENT_QUOTES, 'UTF-8');
                        $unidSafe   = htmlspecialchars($m['unidade'], ENT_QUOTES, 'UTF-8');
                        $dtAgSafe   = htmlspecialchars($m['data_agendamento'], ENT_QUOTES, 'UTF-8');
                        $dtCadSafe  = htmlspecialchars($m['data_cadastro'], ENT_QUOTES, 'UTF-8');
                        $dtConcSafe = htmlspecialchars($m['data_conclusao'], ENT_QUOTES, 'UTF-8');
                        $tipoSafe   = htmlspecialchars($m['tipo_label'], ENT_QUOTES, 'UTF-8');
                        $hodoSafe   = htmlspecialchars($m['hodometro'], ENT_QUOTES, 'UTF-8');
                        $statusSafe = htmlspecialchars($m['status_label'], ENT_QUOTES, 'UTF-8');
                        $oficSafe   = htmlspecialchars($m['oficina'], ENT_QUOTES, 'UTF-8');
                        $obsSafe    = htmlspecialchars($m['observacao'], ENT_QUOTES, 'UTF-8');
                      ?>
                        <tr>
                          <td>
                            <?= $placaSafe ?>
                            <?php if ($podeGerenciar): ?>
                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/historicoplacamanutencao.php" target="_blank" class="d-inline ms-1">
                                <input type="hidden" name="placa" value="<?= $placaSafe ?>" />
                                <button type="submit" class="btn-icon-action" title="Histórico Manutenções">
                                  <span style="font-size: 14px;" class="material-symbols-outlined text-primary">info</span>
                                </button>
                              </form>
                            <?php endif; ?>
                          </td>
                          <td><?= $unidSafe ?></td>
                          <td><?= $dtAgSafe ?></td>
                          <td><?= $dtCadSafe ?></td>
                          <td><?= $dtConcSafe ?></td>
                          <td><?= $tipoSafe ?></td>
                          <td><?= $hodoSafe ?></td>
                          <td><?= $statusSafe ?></td>
                          <td><?= $oficSafe ?></td>
                          <td><?= $obsSafe ?></td>
                          <td class="text-center">
                            <?php if ($podeGerenciar): ?>
                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/editarmanutencao.php" target="_blank" class="d-inline">
                                <input type="hidden" name="idtbmanprev" value="<?= $idManSafe ?>">
                                <button class="btn-icon-action" type="submit" title="Editar Manutenção">
                                  <span class="material-symbols-outlined">edit_note</span>
                                </button>
                              </form>
                            <?php endif; ?>
                          </td>
                          <td class="text-center">
                            <form method="post" action="../pdf/fpdf/ordemdeservico.php" target="_blank" class="d-inline">
                              <input type="hidden" name="idtbmanprev" value="<?= $idManSafe ?>">
                              <button class="btn-icon-action" type="submit" title="Visualizar Ordem de Serviço">
                                <span class="material-symbols-outlined">visibility</span>
                              </button>
                            </form>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>

            </div>
          </div>

          <!-- Ações inferiores -->
          <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 footer-actions-bar">
            <form action="https://ffa.frotas.painel-telecom.com/gestao/control/gerarexcelmanconc.php" method="post" class="m-0">
              <input type="hidden" name="matricula" value="<?= htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="datain" value="<?= htmlspecialchars($datainicial, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="datafi" value="<?= htmlspecialchars($datafinal, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="tipofim" value="<?= htmlspecialchars($tipofim, ENT_QUOTES, 'UTF-8') ?>">
              <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                <i class="fas fa-file-excel"></i> Gerar Excel
              </button>
            </form>

            <a class="btn btn-secondary mobile-touch-btn px-4" href="./listagemveiculos.php">
              <i class="fas fa-car"></i> Veículos Cadastrados
            </a>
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
    $(document).ready(function () {
      $('#mobileSearchConc').on('input', function () {
        var termo = $(this).val().toLowerCase().trim();
        $('#mobileConcList .mobile-conc-card').each(function () {
          var texto = $(this).data('search') || '';
          $(this).toggle(texto.indexOf(termo) !== -1);
        });
      });

      if ($.fn.DataTable) {
        $('#tabela1').DataTable({
          order: [[3, 'desc']],
          pageLength: 25,
          language: {
            decimal: "",
            emptyTable: "Nada para exibir",
            info: "Mostrando de _START_ até _END_ de _TOTAL_ registros",
            infoEmpty: "Exibindo página 0 de 0 de 0 registros",
            infoFiltered: "(filtrado do total de _MAX_ registros)",
            infoPostFix: "",
            thousands: ".",
            lengthMenu: "Exibir _MENU_ registros",
            loadingRecords: "Carregando...",
            processing: "Processando...",
            search: "Buscar:",
            zeroRecords: "Nenhum resultado encontrado",
            paginate: {
              first: "Primeira",
              last: "Última",
              next: "Próxima",
              previous: "Anterior"
            }
          }
        });
      }
    });
  </script>

</body>
</html>