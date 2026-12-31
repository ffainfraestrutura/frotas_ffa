<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$hoje = date('Y-m-d');

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
}

$matriculasRestritas = [
    '160030', '410109', '501285',
    '410039', '411425', '003931'
];

$npode = in_array((string)$matricula, $matriculasRestritas, true) ? 'não pode' : '';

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

function formatarDataFarol($valorData): string
{
    $str = trim((string)($valorData ?? ''));
    if ($str === '' || $str === '0000-00-00' || $str === '0000-00-00 00:00:00' || strpos($str, '0000-00-00') === 0) {
        return '';
    }

    $partes = explode(' ', $str);
    $ymd = explode('-', $partes[0] ?? '');
    if (count($ymd) !== 3) {
        return $str;
    }

    return $ymd[2] . '/' . $ymd[1] . '/' . $ymd[0];
}

function paraNumeroFarol($valor): float
{
    if ($valor === null || $valor === '') {
        return 0.0;
    }
    $limpo = preg_replace('/[^0-9.-]/', '', (string)$valor);
    return ($limpo !== '' && is_numeric($limpo)) ? (float)$limpo : 0.0;
}

$sql = "SELECT placa, matcond, hodometro, idlocador, dtdisponivelloc, dtdevolucaoloc, uf, basegestao, statusvel
        FROM bdfrota.tbveiculo
        WHERE placa NOT IN ('ABC112','ABC1122','ABC1245')
          AND placa <> ''
          AND status = '1'
          AND tipoposse <> 'AGREGADO'
          AND tipoposse <> 'TERCEIRO'
          AND tipoposse <> 'PARTICULAR'";

$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

$condutoresCache = [];
$fornecedoresCache = [];
$statusVelCache = [];
$linhasFarol = [];

while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)) {
    if (!is_array($row)) {
        continue;
    }

    $placa = normalizarTexto($row['placa'] ?? '');
    $hodometro = normalizarTexto($row['hodometro'] ?? '');
    $matcond = trim((string)($row['matcond'] ?? ''));
    $idlocador = trim((string)($row['idlocador'] ?? ''));
    $dtdevolucaoloc = trim((string)($row['dtdevolucaoloc'] ?? ''));
    $uf = normalizarTexto($row['uf'] ?? '');
    $basegestao = normalizarTexto($row['basegestao'] ?? '');
    $statusvelId = trim((string)($row['statusvel'] ?? ''));

    if (!isset($condutoresCache[$matcond])) {
        $nomeCond = '';
        $ccustoCond = '';
        if ($matcond !== '') {
            $sql1 = "SELECT nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula = '" . addslashes($matcond) . "' LIMIT 1";
            $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
            $row1 = app_fetch_array($resultado1, PDO::FETCH_ASSOC);
            if (is_array($row1)) {
                $nomeCond = normalizarTexto($row1['nome'] ?? '');
                $ccustoCond = normalizarTexto($row1['ccusto'] ?? '');
            }
        }
        $condutoresCache[$matcond] = ['nome' => $nomeCond, 'ccusto' => $ccustoCond];
    }

    $nomecond = $condutoresCache[$matcond]['nome'];
    $ccusto = $condutoresCache[$matcond]['ccusto'];

    $dataocorrencia = '';
    $hodometroman = '';
    $obsultman = '';
    $statusman = '';

    if ($placa !== '') {
        $sql2 = "SELECT MAX(idtbmanprev) AS idtbmanprev FROM bdfrota.tbmanprev WHERE placa = '" . addslashes($placa) . "' AND tipo = 'MP'";
        $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
        $row2 = app_fetch_array($resultado2, PDO::FETCH_ASSOC);
        $idtbmanprev = (is_array($row2) && !empty($row2['idtbmanprev'])) ? trim((string)$row2['idtbmanprev']) : '';

        if ($idtbmanprev !== '') {
            $sql3 = "SELECT dataocorrencia, hodometro, observacao, status FROM bdfrota.tbmanprev WHERE idtbmanprev = '" . addslashes($idtbmanprev) . "' LIMIT 1";
            $resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));
            $row3 = app_fetch_array($resultado3, PDO::FETCH_ASSOC);
            if (is_array($row3)) {
                $dataocorrencia = trim((string)($row3['dataocorrencia'] ?? ''));
                $hodometroman = normalizarTexto($row3['hodometro'] ?? '');
                $obsultman = normalizarTexto($row3['observacao'] ?? '');
                $statusman = normalizarTexto($row3['status'] ?? '');
            }
        }
    }

    if (!isset($fornecedoresCache[$idlocador])) {
        $fantasiaVal = '';
        if ($idlocador !== '') {
            $sql4 = "SELECT fantasia FROM bdfrota.tbfornecedor WHERE idtbfornecedor = '" . addslashes($idlocador) . "' LIMIT 1";
            $resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));
            $row4 = app_fetch_array($resultado4, PDO::FETCH_ASSOC);
            if (is_array($row4)) {
                $fantasiaVal = normalizarTexto($row4['fantasia'] ?? '');
            }
        }
        $fornecedoresCache[$idlocador] = $fantasiaVal;
    }
    $fantasia = $fornecedoresCache[$idlocador];

    $dataagendamento = '';
    if ($placa !== '') {
        $sql5 = "SELECT dataagendamento FROM bdfrota.tbmanprev WHERE placa = '" . addslashes($placa) . "' AND tipo = 'MP' AND status = 'ABERTO' ORDER BY dataagendamento DESC LIMIT 1";
        $resultado5 = app_query($conexao, $sql5) or die(app_db_error($conexao));
        $row5 = app_fetch_array($resultado5, PDO::FETCH_ASSOC);
        if (is_array($row5)) {
            $dataagendamento = trim((string)($row5['dataagendamento'] ?? ''));
        }
    }

    if (!isset($statusVelCache[$statusvelId])) {
        $statusVelLabel = '';
        if ($statusvelId !== '') {
            $sql6 = "SELECT status FROM bdfrota.tbastatusvel WHERE idtbastatusvel = '" . addslashes($statusvelId) . "' LIMIT 1";
            $resultado6 = app_query($conexao, $sql6) or die(app_db_error($conexao));
            $row6 = app_fetch_array($resultado6, PDO::FETCH_ASSOC);
            if (is_array($row6)) {
                $statusVelLabel = normalizarTexto($row6['status'] ?? '');
            }
        }
        $statusVelCache[$statusvelId] = $statusVelLabel;
    }
    $statusvel = $statusVelCache[$statusvelId];

    $dif = (int)round(paraNumeroFarol($hodometro) - paraNumeroFarol($hodometroman));

    if ($statusman !== 'ABERTO') {
        if ($dif >= 11000) {
            $statusFarol = 'PERDEU A MANUTENÇÃO';
            $bgColor = '#ef4444';
            $textColor = '#ffffff';
            $badgeClass = 'bg-danger';
        } elseif ($dif >= 9000) {
            $statusFarol = 'ENVIAR PARA MANUTENÇÃO PREVENTIVA';
            $bgColor = '#facc15';
            $textColor = '#1e293b';
            $badgeClass = 'bg-warning text-dark';
        } else {
            $statusFarol = 'EM INTERVALO';
            $bgColor = '#22c55e';
            $textColor = '#ffffff';
            $badgeClass = 'bg-success';
        }
    } else {
        $statusFarol = 'AGENDADA';
        $bgColor = '#94a3b8';
        $textColor = '#ffffff';
        $badgeClass = 'bg-secondary';
    }

    $dtdevlocf = formatarDataFarol($dtdevolucaoloc);
    $dtocorf = formatarDataFarol($dataocorrencia);
    $dtagendf = formatarDataFarol($dataagendamento);

    $linhasFarol[] = [
        'placa'         => $placa,
        'condutor'      => $nomecond,
        'ccusto'        => $ccusto,
        'ult_man'       => $dtocorf,
        'hodometro'     => $hodometro,
        'hodometroman'  => $hodometroman,
        'dif'           => $dif,
        'locadora'      => $fantasia,
        'dev_locadora'  => $dtdevlocf,
        'status_farol'  => $statusFarol,
        'bg_color'      => $bgColor,
        'text_color'    => $textColor,
        'badge_class'   => $badgeClass,
        'data_agend'    => $dtagendf,
        'obs_ult_man'   => $obsultman,
        'uf'            => $uf,
        'base_gestao'   => $basegestao,
        'status_veic'   => $statusvel,
    ];
}

$totalVeiculos = count($linhasFarol);
$podeGerenciar = ((string)$perfil === '4' && empty($npode));

$opcoesUf = [];
$opcoesStatusFarol = [];
$opcoesStatusVeic = [];
foreach ($linhasFarol as $item) {
    if ($item['uf'] !== '' && !in_array($item['uf'], $opcoesUf, true)) {
        $opcoesUf[] = $item['uf'];
    }
    if ($item['status_farol'] !== '' && !in_array($item['status_farol'], $opcoesStatusFarol, true)) {
        $opcoesStatusFarol[] = $item['status_farol'];
    }
    if ($item['status_veic'] !== '' && !in_array($item['status_veic'], $opcoesStatusVeic, true)) {
        $opcoesStatusVeic[] = $item['status_veic'];
    }
}
natcasesort($opcoesUf);
natcasesort($opcoesStatusFarol);
natcasesort($opcoesStatusVeic);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Farol Manutenção Preventiva" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Farol Manut. Prev. | Portal FFA</title>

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

    .mobile-farol-card {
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

      .header-count-badge,
      .footer-actions-bar form,
      .footer-actions-bar .btn {
        width: 100%;
        text-align: center;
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
                <i class="fas fa-traffic-light me-2"></i>Farol Manutenção Preventiva
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Acompanhe a distância percorrida desde a última preventiva, status do farol e ações rápidas.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-count-badge">
                <i class="fas fa-car text-primary me-1"></i>
                Veículos: <strong><?= (int)$totalVeiculos ?></strong>
              </span>
            </div>
          </div>

          <!-- Filtros -->
          <div class="card card-custom mb-3">
            <div class="card-body p-3 p-md-4">
              <div class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                  <label class="form-label" for="filtroUf">UF</label>
                  <select class="form-select mobile-touch-input filtro-farol" id="filtroUf" data-column="13">
                    <option value="">Todas</option>
                    <?php foreach ($opcoesUf as $ufOpt): ?>
                      <option value="<?= htmlspecialchars($ufOpt, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($ufOpt, ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-4">
                  <label class="form-label" for="filtroStatusFarol">Status</label>
                  <select class="form-select mobile-touch-input filtro-farol" id="filtroStatusFarol" data-column="9">
                    <option value="">Todos</option>
                    <?php foreach ($opcoesStatusFarol as $sfOpt): ?>
                      <option value="<?= htmlspecialchars($sfOpt, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($sfOpt, ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-4">
                  <label class="form-label" for="filtroStatusVeiculo">Status do veículo</label>
                  <select class="form-select mobile-touch-input filtro-farol" id="filtroStatusVeiculo" data-column="15">
                    <option value="">Todos</option>
                    <?php foreach ($opcoesStatusVeic as $svOpt): ?>
                      <option value="<?= htmlspecialchars($svOpt, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($svOpt, ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
            </div>
          </div>

          <!-- Card Principal -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">

              <!-- VISÃO MOBILE (< 992px) -->
              <div class="d-lg-none">
                <div class="mb-3">
                  <label for="mobileSearchFarol" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                    Buscar veículo no farol
                  </label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="mobileSearchFarol" class="form-control mobile-touch-input" placeholder="Placa, condutor, centro de custo, UF ou status...">
                  </div>
                </div>

                <?php if (empty($linhasFarol)): ?>
                  <div class="text-center text-muted py-4">
                    Nenhum veículo encontrado no farol de manutenção preventiva.
                  </div>
                <?php else: ?>
                  <div id="mobileFarolList" class="d-flex flex-column gap-3">
                    <?php foreach ($linhasFarol as $item):
                      $placaSafe    = htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8');
                      $condSafe     = htmlspecialchars($item['condutor'], ENT_QUOTES, 'UTF-8');
                      $ccustoSafe   = htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8');
                      $ultManSafe   = htmlspecialchars($item['ult_man'], ENT_QUOTES, 'UTF-8');
                      $hodoSafe     = htmlspecialchars($item['hodometro'], ENT_QUOTES, 'UTF-8');
                      $hodoManSafe  = htmlspecialchars($item['hodometroman'], ENT_QUOTES, 'UTF-8');
                      $difVal       = (int)$item['dif'];
                      $locSafe      = htmlspecialchars($item['locadora'], ENT_QUOTES, 'UTF-8');
                      $devLocSafe   = htmlspecialchars($item['dev_locadora'], ENT_QUOTES, 'UTF-8');
                      $stFarolSafe  = htmlspecialchars($item['status_farol'], ENT_QUOTES, 'UTF-8');
                      $dtAgSafe     = htmlspecialchars($item['data_agend'], ENT_QUOTES, 'UTF-8');
                      $obsSafe      = htmlspecialchars($item['obs_ult_man'], ENT_QUOTES, 'UTF-8');
                      $ufSafe       = htmlspecialchars($item['uf'], ENT_QUOTES, 'UTF-8');
                      $baseSafe     = htmlspecialchars($item['base_gestao'], ENT_QUOTES, 'UTF-8');
                      $stVeicSafe   = htmlspecialchars($item['status_veic'], ENT_QUOTES, 'UTF-8');
                      $badgeClass   = $item['badge_class'];
                    ?>
                      <div class="mobile-farol-card"
                           data-uf="<?= $ufSafe ?>"
                           data-status-farol="<?= $stFarolSafe ?>"
                           data-status-veic="<?= $stVeicSafe ?>"
                           data-search="<?= mb_strtolower("$placaSafe $condSafe $ccustoSafe $stFarolSafe $stVeicSafe $ufSafe $baseSafe $locSafe $obsSafe", 'UTF-8') ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                          <div>
                            <span class="badge-placa"><?= $placaSafe ?></span>
                            <div class="fw-bold text-dark mt-1"><?= $condSafe !== '' ? $condSafe : '—' ?></div>
                          </div>
                          <span class="badge <?= $badgeClass ?>"><?= $stFarolSafe ?></span>
                        </div>

                        <div class="small text-muted mb-3">
                          <div><strong>Centro de Custo:</strong> <?= $ccustoSafe !== '' ? $ccustoSafe : '—' ?> &middot; <strong>UF:</strong> <?= $ufSafe !== '' ? $ufSafe : '—' ?></div>
                          <div><strong>Hodômetro Atual:</strong> <?= $hodoSafe !== '' ? $hodoSafe . ' km' : '—' ?> &middot; <strong>Últ. Man.:</strong> <?= $hodoManSafe !== '' ? $hodoManSafe . ' km' : '—' ?></div>
                          <div><strong>Diferença:</strong> <strong><?= $difVal ?> km</strong> &middot; <strong>Últ. Manutenção:</strong> <?= $ultManSafe !== '' ? $ultManSafe : '—' ?></div>
                          <div><strong>Status Veículo:</strong> <?= $stVeicSafe !== '' ? $stVeicSafe : '—' ?> &middot; <strong>Base:</strong> <?= $baseSafe !== '' ? $baseSafe : '—' ?></div>
                          <?php if ($locSafe !== '' || $devLocSafe !== ''): ?>
                            <div><strong>Locadora:</strong> <?= $locSafe !== '' ? $locSafe : '—' ?> <?php if ($devLocSafe !== ''): ?>&middot; <strong>Dev.:</strong> <?= $devLocSafe ?><?php endif; ?></div>
                          <?php endif; ?>
                          <?php if ($dtAgSafe !== ''): ?><div><strong>Últ. Agend. Aberto:</strong> <?= $dtAgSafe ?></div><?php endif; ?>
                          <?php if ($obsSafe !== ''): ?><div><strong>Obs. Últ. Man.:</strong> <?= $obsSafe ?></div><?php endif; ?>
                        </div>

                        <?php if ($podeGerenciar): ?>
                          <div class="d-flex flex-wrap gap-2">
                            <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/dadosplaca.php" target="_blank" class="flex-fill m-0">
                              <input type="hidden" name="placa" value="<?= $placaSafe ?>" />
                              <button type="submit" class="btn btn-outline-info w-100 mobile-touch-btn">
                                <i class="fas fa-history"></i> Histórico Placa
                              </button>
                            </form>

                            <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/cadastromanpreventiva.php" target="_blank" class="flex-fill m-0">
                              <input type="hidden" name="placa" value="<?= $placaSafe ?>">
                              <input type="hidden" name="matr_autor" value="<?= htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8') ?>">
                              <button type="submit" class="btn btn-outline-primary w-100 mobile-touch-btn">
                                <i class="fas fa-wrench"></i> Cadastrar Manut.
                              </button>
                            </form>
                          </div>
                        <?php endif; ?>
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
                        <th>Condutor</th>
                        <th>Centro de Custo</th>
                        <th>Última Manutenção</th>
                        <th>Hodômetro Atual</th>
                        <th>Últ. Man. Hodometro</th>
                        <th>Diferença</th>
                        <th>Locadora</th>
                        <th>Dev. para locadora</th>
                        <th>Status</th>
                        <th>Cadastrar manutenção</th>
                        <th>Data últ. agend. em aberto</th>
                        <th>Obs. últ. manutenção</th>
                        <th>UF</th>
                        <th>Base de gestão</th>
                        <th>Status do veículo</th>
                      </tr>
                    </thead>

                    <tbody>
                      <?php foreach ($linhasFarol as $item):
                        $placaSafe    = htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8');
                        $condSafe     = htmlspecialchars($item['condutor'], ENT_QUOTES, 'UTF-8');
                        $ccustoSafe   = htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8');
                        $ultManSafe   = htmlspecialchars($item['ult_man'], ENT_QUOTES, 'UTF-8');
                        $hodoSafe     = htmlspecialchars($item['hodometro'], ENT_QUOTES, 'UTF-8');
                        $hodoManSafe  = htmlspecialchars($item['hodometroman'], ENT_QUOTES, 'UTF-8');
                        $difVal       = (int)$item['dif'];
                        $locSafe      = htmlspecialchars($item['locadora'], ENT_QUOTES, 'UTF-8');
                        $devLocSafe   = htmlspecialchars($item['dev_locadora'], ENT_QUOTES, 'UTF-8');
                        $stFarolSafe  = htmlspecialchars($item['status_farol'], ENT_QUOTES, 'UTF-8');
                        $dtAgSafe     = htmlspecialchars($item['data_agend'], ENT_QUOTES, 'UTF-8');
                        $obsSafe      = htmlspecialchars($item['obs_ult_man'], ENT_QUOTES, 'UTF-8');
                        $ufSafe       = htmlspecialchars($item['uf'], ENT_QUOTES, 'UTF-8');
                        $baseSafe     = htmlspecialchars($item['base_gestao'], ENT_QUOTES, 'UTF-8');
                        $stVeicSafe   = htmlspecialchars($item['status_veic'], ENT_QUOTES, 'UTF-8');
                        $rowStyle     = "style='background-color: " . $item['bg_color'] . "; color: " . $item['text_color'] . ";'";
                      ?>
                        <tr <?= $rowStyle ?>>
                          <td>
                            <?= $placaSafe ?>
                            <?php if ($podeGerenciar): ?>
                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/dadosplaca.php" target="_blank" class="d-inline ms-1">
                                <input type="hidden" name="placa" value="<?= $placaSafe ?>" />
                                <button type="submit" class="btn-icon-action" title="Histórico Placa">
                                  <span style="font-size: 14px;" class="material-symbols-outlined">info</span>
                                </button>
                              </form>
                            <?php endif; ?>
                          </td>
                          <td><?= $condSafe ?></td>
                          <td><?= $ccustoSafe ?></td>
                          <td><?= $ultManSafe ?></td>
                          <td><?= $hodoSafe !== '' ? $hodoSafe . ' km' : '' ?></td>
                          <td><?= $hodoManSafe !== '' ? $hodoManSafe . ' km' : '' ?></td>
                          <td><?= $difVal ?> km</td>
                          <td><?= $locSafe ?></td>
                          <td><?= $devLocSafe ?></td>
                          <td><?= $stFarolSafe ?></td>
                          <td class="text-center">
                            <?php if ($podeGerenciar): ?>
                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/cadastromanpreventiva.php" target="_blank" class="d-inline">
                                <input type="hidden" name="placa" value="<?= $placaSafe ?>">
                                <input type="hidden" name="matr_autor" value="<?= htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn-icon-action" type="submit" title="Cadastrar Manutenção">
                                  <span class="material-symbols-outlined">edit_note</span>
                                </button>
                              </form>
                            <?php endif; ?>
                          </td>
                          <td><?= $dtAgSafe ?></td>
                          <td><?= $obsSafe ?></td>
                          <td><?= $ufSafe ?></td>
                          <td><?= $baseSafe ?></td>
                          <td><?= $stVeicSafe ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>

            </div>
          </div>

          <!-- Ações inferiores -->
          <div class="d-flex justify-content-end footer-actions-bar">
            <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/control/gerarexcelfarol.php" class="m-0">
              <input type="hidden" name="matricula" value="<?= htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8') ?>">
              <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                <i class="fas fa-file-excel"></i> Gerar Excel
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
    $(document).ready(function () {
      var tabelaFarol = null;

      if ($.fn.DataTable) {
        tabelaFarol = new DataTable('#tabela1', {
          pageLength: 25,
          language: {
            decimal: "",
            emptyTable: "Não há dados disponíveis na tabela",
            info: "Mostrando _START_ a _END_ de _TOTAL_ entradas",
            infoEmpty: "Mostrando 0 a 0 de 0 entradas",
            infoFiltered: "(filtrado de _MAX_ entradas totais)",
            infoPostFix: "",
            thousands: ".",
            lengthMenu: "Mostrar _MENU_ entradas",
            loadingRecords: "Carregando...",
            processing: "",
            search: "Buscar:",
            zeroRecords: "Nenhum registro correspondente encontrado",
            paginate: {
              first: "Primeiro",
              last: "Último",
              next: "Próximo",
              previous: "Anterior"
            }
          }
        });

        $('.filtro-farol').on('change', function () {
          var colIndex = Number($(this).data('column'));
          var rawVal = $(this).val();
          var escaped = $.fn.dataTable.util.escapeRegex(rawVal);
          tabelaFarol.column(colIndex).search(rawVal ? '^' + escaped + '$' : '', true, false).draw();
          filtrarCardsMobile();
        });
      }

      function filtrarCardsMobile() {
        var ufSel = ($('#filtroUf').val() || '').toLowerCase();
        var stFarolSel = ($('#filtroStatusFarol').val() || '').toLowerCase();
        var stVeicSel = ($('#filtroStatusVeiculo').val() || '').toLowerCase();
        var termo = ($('#mobileSearchFarol').val() || '').toLowerCase().trim();

        $('#mobileFarolList .mobile-farol-card').each(function () {
          var $card = $(this);
          var cUf = String($card.data('uf') || '').toLowerCase();
          var cSf = String($card.data('statusFarol') || '').toLowerCase();
          var cSv = String($card.data('statusVeic') || '').toLowerCase();
          var cTxt = String($card.data('search') || '').toLowerCase();

          var okUf = !ufSel || cUf === ufSel;
          var okSf = !stFarolSel || cSf === stFarolSel;
          var okSv = !stVeicSel || cSv === stVeicSel;
          var okTxt = !termo || cTxt.indexOf(termo) !== -1;

          $card.toggle(okUf && okSf && okSv && okTxt);
        });
      }

      $('#mobileSearchFarol').on('input', filtrarCardsMobile);
    });
  </script>

</body>
</html>