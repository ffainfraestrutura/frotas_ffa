<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null || (string)$perfil === '') {
    echo "<script>alert('Você deve logar para ter acesso'); window.location='index.php';</script>";
    exit;
}

if ((string)$perfil === '0') {
    echo "<script>alert('Você não tem permissão'); window.location='index.php';</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$diai = isset($_POST['diai']) ? trim((string)$_POST['diai']) : '';
$diaf = isset($_POST['diaf']) ? trim((string)$_POST['diaf']) : '';
$matsup = isset($_POST['matsupf']) ? trim((string)$_POST['matsupf']) : '';
$filtro_quantidade = isset($_POST['filtro_quantidade']) ? trim((string)$_POST['filtro_quantidade']) : '';

$filtrosValidos = ['critico', 'alto', 'medio', 'baixo'];
if (!in_array($filtro_quantidade, $filtrosValidos, true)) {
    $filtro_quantidade = '';
}

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoRanking($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = function_exists('')
        ? ((string)$valor)
        : (string)$valor;

    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
    }

    return $texto;
}

function escapeSqlRanking($conn, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($conn, $str);
    }
    return addslashes($str);
}

function validarDataRanking($dataStr)
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataStr)) {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $dataStr);
    if (!$dt || $dt->format('Y-m-d') !== $dataStr) {
        return '';
    }
    return $dt->format('Y-m-d');
}

function formatarDataBrRanking($dataValor)
{
    $str = trim((string)$dataValor);
    if ($str === '' || $str === '0000-00-00' || strpos($str, '0000-00-00') === 0) {
        return '-';
    }
    $ts = strtotime($str);
    if ($ts === false) {
        return $str;
    }
    return date('d/m/Y', $ts);
}

$diaiValida = validarDataRanking($diai);
$diafValida = validarDataRanking($diaf);
$periodoAtivo = ($diaiValida !== '' && $diafValida !== '');

$labelsFiltro = [
    'critico' => 'Crítico (10+ usos)',
    'alto'    => 'Alto (5-9 usos)',
    'medio'   => 'Médio (3-4 usos)',
    'baixo'   => 'Baixo (1-2 usos)',
];

$totalFuncionarios = 0;
$totalOcorrencias = 0;
$maxPorFuncionario = 0;
$mediaPorFuncionario = 0.0;
$linhasRanking = [];
$dadosParaExportar = [];

if ($periodoAtivo) {
    $diaiEsc = escapeSqlRanking($conn ?? null, $diaiValida);
    $diafEsc = escapeSqlRanking($conn ?? null, $diafValida);

    $sqlStats = "SELECT
                    COUNT(DISTINCT td.matricula) AS total_funcionarios,
                    COUNT(*) AS total_ocorrencias
                 FROM bdfrota.tbdescontousoindevido td
                 LEFT JOIN bdcorp.tbfuncionario f ON td.matricula = f.matricula
                 WHERE td.data_ocorrencia >= '$diaiEsc'
                   AND td.data_ocorrencia <= '$diafEsc'
                   AND td.valor_desconto >= 24.00
                   AND (f.status IS NULL OR f.status != 'Demitido')";

    $resultStats = app_query($sqlStats);
    $stats = $resultStats ? app_fetch_array($resultStats) : null;
    if (is_array($stats)) {
        $totalFuncionarios = (int)($stats['total_funcionarios'] ?? ($stats[0] ?? 0));
        $totalOcorrencias = (int)($stats['total_ocorrencias'] ?? ($stats[1] ?? 0));
    }

    $sqlMaxMedia = "SELECT
                        MAX(qtd_ocorrencias) AS max_por_funcionario,
                        AVG(qtd_ocorrencias) AS media_por_funcionario
                    FROM (
                        SELECT COUNT(*) AS qtd_ocorrencias
                        FROM bdfrota.tbdescontousoindevido td
                        LEFT JOIN bdcorp.tbfuncionario f ON td.matricula = f.matricula
                        WHERE td.data_ocorrencia >= '$diaiEsc'
                          AND td.data_ocorrencia <= '$diafEsc'
                          AND td.valor_desconto >= 24.00
                          AND (f.status IS NULL OR f.status != 'Demitido')
                        GROUP BY td.matricula
                    ) AS contagem";

    $resultMaxMedia = app_query($sqlMaxMedia);
    $maxMedia = $resultMaxMedia ? app_fetch_array($resultMaxMedia) : null;
    if (is_array($maxMedia)) {
        $maxVal = $maxMedia['max_por_funcionario'] ?? ($maxMedia[0] ?? 0);
        $mediaVal = $maxMedia['media_por_funcionario'] ?? ($maxMedia[1] ?? 0);
        $maxPorFuncionario = is_numeric($maxVal) ? (int)$maxVal : 0;
        $mediaPorFuncionario = is_numeric($mediaVal) ? (float)$mediaVal : 0.0;
    }

    $sql = "SELECT
                td.matricula,
                f.nome AS nome_funcionario,
                f.ccusto,
                COUNT(*) AS total_usos_indevidos,
                MIN(td.data_ocorrencia) AS primeira_ocorrencia,
                MAX(td.data_ocorrencia) AS ultima_ocorrencia
            FROM bdfrota.tbdescontousoindevido td
            LEFT JOIN bdcorp.tbfuncionario f ON td.matricula = f.matricula
            WHERE td.data_ocorrencia >= '$diaiEsc'
              AND td.data_ocorrencia <= '$diafEsc'
              AND td.valor_desconto >= 24.00
              AND (f.status IS NULL OR f.status != 'Demitido')
            GROUP BY td.matricula, f.nome, f.ccusto";

    if ($filtro_quantidade !== '') {
        $sql .= " HAVING ";
        switch ($filtro_quantidade) {
            case 'critico':
                $sql .= "total_usos_indevidos >= 10";
                break;
            case 'alto':
                $sql .= "total_usos_indevidos BETWEEN 5 AND 9";
                break;
            case 'medio':
                $sql .= "total_usos_indevidos BETWEEN 3 AND 4";
                break;
            case 'baixo':
                $sql .= "total_usos_indevidos BETWEEN 1 AND 2";
                break;
        }
    }

    $sql .= " ORDER BY total_usos_indevidos DESC, td.matricula ASC";

    $resultado = app_query($sql);
    if ($resultado && app_num_rows($resultado) > 0) {
        $posicao = 1;
        while ($row = app_fetch_array($resultado)) {
            if (!is_array($row)) {
                continue;
            }

            $qtdUsos = isset($row['total_usos_indevidos']) && is_numeric($row['total_usos_indevidos'])
                ? (int)$row['total_usos_indevidos']
                : 0;

            if ($qtdUsos >= 10) {
                $classeRow = 'nivel-critico';
                $badgeClasse = 'bg-danger';
            } elseif ($qtdUsos >= 5) {
                $classeRow = 'nivel-alto';
                $badgeClasse = 'bg-warning text-dark';
            } elseif ($qtdUsos >= 3) {
                $classeRow = 'nivel-medio';
                $badgeClasse = 'bg-warning text-dark';
            } else {
                $classeRow = 'nivel-baixo';
                $badgeClasse = 'bg-success';
            }

            $matItem = trim((string)($row['matricula'] ?? ''));
            $nomeItem = trim(normalizarTextoRanking($row['nome_funcionario'] ?? ''));
            $ccustoItem = trim(normalizarTextoRanking($row['ccusto'] ?? ''));
            $primeiraFmt = formatarDataBrRanking($row['primeira_ocorrencia'] ?? '');
            $ultimaFmt = formatarDataBrRanking($row['ultima_ocorrencia'] ?? '');
            $posicaoTexto = "{$posicao}°";

            $linhasRanking[] = [
                'posicao'            => $posicaoTexto,
                'matricula'          => $matItem,
                'nome'               => $nomeItem,
                'ccusto'             => $ccustoItem,
                'qtd_usos'           => $qtdUsos,
                'primeira_ocorrencia'=> $primeiraFmt,
                'ultima_ocorrencia'  => $ultimaFmt,
                'classe_row'         => $classeRow,
                'badge_classe'       => $badgeClasse,
            ];

            $dadosParaExportar[] = [
                'posicao'            => $posicaoTexto,
                'matricula'          => $matItem,
                'nome'               => $nomeItem,
                'ccusto'             => $ccustoItem,
                'total_usos'         => $qtdUsos,
                'primeira_ocorrencia'=> $primeiraFmt,
                'ultima_ocorrencia'  => $ultimaFmt,
            ];

            $posicao++;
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
  <meta name="description" content="FFA Infraestrutura - Ranking de Uso Indevido" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Ranking Uso Indevido por Funcionário | Portal FFA</title>
  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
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
      max-width: 1400px;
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

    .stat-card {
      background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
      color: #ffffff;
      padding: 1.25rem;
      border-radius: 12px;
      text-align: center;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
      height: 100%;
    }

    .stat-card h2 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 0.25rem;
    }

    .stat-card p {
      font-size: 0.85rem;
      opacity: 0.85;
      margin: 0;
    }

    .nivel-critico {
      background-color: rgba(220, 53, 69, 0.1) !important;
      border-left: 4px solid #dc3545;
    }

    .nivel-alto {
      background-color: rgba(253, 126, 20, 0.12) !important;
      border-left: 4px solid #fd7e14;
    }

    .nivel-medio {
      background-color: rgba(255, 193, 7, 0.14) !important;
      border-left: 4px solid #ffc107;
    }

    .nivel-baixo {
      background-color: rgba(40, 167, 69, 0.1) !important;
      border-left: 4px solid #28a745;
    }

    .count-badge {
      font-size: 0.85rem;
      padding: 0.45em 0.85em;
      border-radius: 20px;
      font-weight: 700;
      display: inline-block;
      text-align: center;
    }

    .table-ranking {
      font-size: 0.85rem;
    }

    .table-ranking th,
    .table-ranking td {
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

<body class="sb-nav-fixed vsc-initialized">
  <?php include "menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-ranking-star me-2"></i>Ranking de Uso Indevido
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Funcionários classificados por quantidade de ocorrências de uso indevido
              </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <a href="dashboard.php" class="btn btn-outline-light mobile-touch-btn px-3">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Dashboard</span>
              </a>
              <button type="button" class="btn btn-success mobile-touch-btn px-3" onclick="gerarExcel()">
                <i class="fas fa-file-excel"></i>
                <span>Exportar Excel</span>
              </button>
            </div>
          </div>

          <!-- Card Filtro -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Filtros de Pesquisa
            </div>
            <div class="card-body p-3 p-md-4">
              <form method="post" class="row g-3 align-items-end">
                <?php if ($matsup !== ''): ?>
                  <input type="hidden" name="matsupf" value="<?= htmlspecialchars($matsup, ENT_QUOTES, 'UTF-8') ?>" />
                <?php endif; ?>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="diai">
                    <i class="fas fa-calendar-alt me-1 text-primary"></i>Data Início <span class="text-danger">*</span>
                  </label>
                  <input
                    min="2023-03-17"
                    type="date"
                    class="form-control mobile-touch-input"
                    name="diai"
                    id="diai"
                    value="<?= htmlspecialchars($diaiValida !== '' ? $diaiValida : $diai, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="diaf">
                    <i class="fas fa-calendar-alt me-1 text-primary"></i>Data Fim <span class="text-danger">*</span>
                  </label>
                  <input
                    min="2023-03-17"
                    type="date"
                    class="form-control mobile-touch-input"
                    name="diaf"
                    id="diaf"
                    value="<?= htmlspecialchars($diafValida !== '' ? $diafValida : $diaf, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="filtro_quantidade">
                    <i class="fas fa-layer-group me-1 text-primary"></i>Filtrar por Quantidade
                  </label>
                  <select class="form-select mobile-touch-input" name="filtro_quantidade" id="filtro_quantidade">
                    <option value="">Todas as quantidades</option>
                    <option value="critico" <?= ($filtro_quantidade === 'critico') ? 'selected' : '' ?>>Crítico (10+ usos)</option>
                    <option value="alto" <?= ($filtro_quantidade === 'alto') ? 'selected' : '' ?>>Alto (5-9 usos)</option>
                    <option value="medio" <?= ($filtro_quantidade === 'medio') ? 'selected' : '' ?>>Médio (3-4 usos)</option>
                    <option value="baixo" <?= ($filtro_quantidade === 'baixo') ? 'selected' : '' ?>>Baixo (1-2 usos)</option>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3 d-grid">
                  <button type="submit" class="btn btn-primary mobile-touch-btn">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <?php if ($periodoAtivo): ?>
            <div class="alert alert-info border-0 shadow-sm rounded-3 mb-3 mb-md-4">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                <div>
                  <i class="fas fa-chart-line me-1"></i>
                  <strong>Período analisado:</strong>
                  <?= htmlspecialchars(formatarDataBrRanking($diaiValida), ENT_QUOTES, 'UTF-8') ?>
                  até
                  <?= htmlspecialchars(formatarDataBrRanking($diafValida), ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php if ($filtro_quantidade !== '' && isset($labelsFiltro[$filtro_quantidade])): ?>
                  <div>
                    <strong>Faixa:</strong> <?= htmlspecialchars($labelsFiltro[$filtro_quantidade], ENT_QUOTES, 'UTF-8') ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- Card Ranking -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Classificação de Funcionários
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($linhasRanking) ?> funcionário(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <?php if ($periodoAtivo): ?>
                <div class="row g-3 mb-4">
                  <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stat-card">
                      <h2><?= $totalFuncionarios ?></h2>
                      <p><i class="fas fa-users me-1"></i> Funcionários com Ocorrências</p>
                    </div>
                  </div>
                  <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stat-card">
                      <h2><?= $totalOcorrencias ?></h2>
                      <p><i class="fas fa-exclamation-triangle me-1"></i> Total de Usos Indevidos</p>
                    </div>
                  </div>
                  <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stat-card">
                      <h2><?= $maxPorFuncionario ?></h2>
                      <p><i class="fas fa-arrow-up me-1"></i> Máximo por Funcionário</p>
                    </div>
                  </div>
                  <div class="col-12 col-sm-6 col-lg-3">
                    <div class="stat-card">
                      <h2><?= number_format($mediaPorFuncionario, 1, ',', '.') ?></h2>
                      <p><i class="fas fa-chart-bar me-1"></i> Média por Funcionário</p>
                    </div>
                  </div>
                </div>
              <?php endif; ?>

              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-hover table-ranking align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap text-center">Posição</th>
                      <th class="text-nowrap text-center">Matrícula</th>
                      <th class="text-nowrap">Nome do Funcionário</th>
                      <th class="text-nowrap text-center">Centro de Custo</th>
                      <th class="text-nowrap text-center">Total Usos Indevidos</th>
                      <th class="text-nowrap text-center">Primeira Ocorrência</th>
                      <th class="text-nowrap text-center">Última Ocorrência</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (!$periodoAtivo): ?>
                      <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                          <i class="fas fa-calendar-alt fa-lg mb-2 d-block"></i>
                          Selecione a <strong>Data Início</strong> e a <strong>Data Fim</strong> para gerar o ranking.
                        </td>
                      </tr>
                    <?php elseif (empty($linhasRanking)): ?>
                      <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                          <i class="fas fa-info-circle fa-lg mb-2 d-block"></i>
                          Nenhuma ocorrência encontrada para o período e filtros selecionados.
                        </td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($linhasRanking as $item): ?>
                        <tr class="<?= htmlspecialchars($item['classe_row'], ENT_QUOTES, 'UTF-8') ?>">
                          <td class="text-nowrap text-center fw-bold">
                            <?= htmlspecialchars($item['posicao'], ENT_QUOTES, 'UTF-8') ?>
                          </td>
                          <td class="text-nowrap text-center fw-semibold">
                            <?= htmlspecialchars($item['matricula'], ENT_QUOTES, 'UTF-8') ?>
                          </td>
                          <td class="text-nowrap fw-semibold">
                            <?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?>
                          </td>
                          <td class="text-nowrap text-center">
                            <?= htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8') ?>
                          </td>
                          <td class="text-nowrap text-center">
                            <span class="badge <?= htmlspecialchars($item['badge_classe'], ENT_QUOTES, 'UTF-8') ?> count-badge">
                              <?= (int)$item['qtd_usos'] ?> USOS
                            </span>
                          </td>
                          <td class="text-nowrap text-center">
                            <?= htmlspecialchars($item['primeira_ocorrencia'], ENT_QUOTES, 'UTF-8') ?>
                          </td>
                          <td class="text-nowrap text-center">
                            <?= htmlspecialchars($item['ultima_ocorrencia'], ENT_QUOTES, 'UTF-8') ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="card-footer bg-light py-3 px-3 px-md-4">
              <div class="row g-2 small">
                <div class="col-12 fw-semibold text-dark mb-1">
                  <i class="fas fa-info-circle me-1 text-primary"></i>Legenda dos Níveis:
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                  <span class="badge bg-danger me-1">Crítico</span> 10+ usos indevidos
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                  <span class="badge bg-warning text-dark me-1">Alto</span> 5–9 usos indevidos
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                  <span class="badge bg-warning text-dark me-1">Médio</span> 3–4 usos indevidos
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                  <span class="badge bg-success me-1">Baixo</span> 1–2 usos indevidos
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

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
  <script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

  <script>
    const todosOsDados = <?= json_encode($dadosParaExportar, JSON_UNESCAPED_UNICODE) ?>;

    document.addEventListener('DOMContentLoaded', function () {
      const tabela = document.getElementById('datatablesSimple');
      if (tabela && typeof simpleDatatables !== 'undefined' && typeof simpleDatatables.DataTable === 'function') {
        new simpleDatatables.DataTable(tabela, {
          perPage: 20,
          perPageSelect: [20, 50, 100, -1],
          searchable: true,
          sortable: true,
          labels: {
            placeholder: "Buscar funcionário...",
            perPage: "Exibir {select} registros por página",
            noRows: "Nenhum registro encontrado",
            info: "Mostrando {start} a {end} de {rows} funcionários"
          }
        });
      }
    });

    function gerarExcel() {
        // Usar os dados armazenados do PHP (TODOS os registros)
        if (!todosOsDados || todosOsDados.length === 0) {
            alert('Nenhum dado disponível para exportação!');
            return;
        }

        // Cabeçalhos
        const headers = ['POSIÇÃO', 'MATRÍCULA', 'NOME DO FUNCIONÁRIO', 'CENTRO DE CUSTO', 'TOTAL USOS INDEVIDOS', 'PRIMEIRA OCORRÊNCIA', 'ÚLTIMA OCORRÊNCIA'];

        // Processar TODOS os dados do PHP
        const dadosTratados = todosOsDados.map(row => [
            row.posicao,
            row.matricula,
            row.nome,
            row.ccusto,
            row.total_usos,
            row.primeira_ocorrencia,
            row.ultima_ocorrencia
        ]);

        // Informações do cabeçalho
        const periodo = "<?php echo isset($datati) && isset($datat) ? "$datati até $datat" : ""; ?>";
        
        // Monta planilha
        let planilha = [];
        planilha.push(['RANKING DE USO INDEVIDO POR FUNCIONÁRIO']);
        planilha.push([]);
        if (periodo) {
            planilha.push([`Período: ${periodo}`]);
        }
        planilha.push([`Gerado em: ${new Date().toLocaleString('pt-BR')}`]);
        planilha.push([`Total de registros: ${dadosTratados.length}`]);
        planilha.push([]);
        planilha.push(headers);
        planilha.push(...dadosTratados);

        // Gera Excel
        const worksheet = XLSX.utils.aoa_to_sheet(planilha);
        const workbook = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(workbook, worksheet, "Ranking Uso Indevido");
        
        // Nome do arquivo
        const agora = new Date();
        const dataFormatada = agora.toISOString().slice(0, 10);
        const nomeArquivo = `ranking_uso_indevido_${dataFormatada}.xlsx`;
        
        XLSX.writeFile(workbook, nomeArquivo);
    }
  </script>
</body>

</html>