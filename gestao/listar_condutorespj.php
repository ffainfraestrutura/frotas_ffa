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
} elseif ($perfil == '0') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil == '1') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil == '2') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
} elseif ($matricula1 == '500422') {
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

    $texto = (string)$valor;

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

// Opções de Centro de Custo
$ccustosPj = [];
$sql_ccusto = "SELECT DISTINCT UPPER(ccusto) AS ccusto 
               FROM bdcorp.tbfuncionario 
               WHERE matricula LIKE '62%' 
                 AND ccusto IS NOT NULL 
                 AND ccusto != '' 
               ORDER BY ccusto";
$resultado_ccusto = app_query($conexao, $sql_ccusto);
if ($resultado_ccusto) {
    while ($row_ccusto = app_fetch_array($resultado_ccusto, PDO::FETCH_ASSOC)) {
        $ccusto_item = normalizarTexto((string)($row_ccusto['ccusto'] ?? ''));
        if ($ccusto_item !== '' && !is_numeric($ccusto_item) && !preg_match('/^\d+$/', $ccusto_item)) {
            $ccustosPj[] = $ccusto_item;
        }
    }
}

// Opções de Cargo
$cargosPj = [];
$sql_cargo = "SELECT DISTINCT UPPER(cargo) AS cargo 
              FROM bdcorp.tbfuncionario 
              WHERE matricula LIKE '62%' 
                AND cargo IS NOT NULL 
                AND cargo != '' 
              ORDER BY cargo";
$resultado_cargo = app_query($conexao, $sql_cargo);
if ($resultado_cargo) {
    while ($row_cargo = app_fetch_array($resultado_cargo, PDO::FETCH_ASSOC)) {
        $cargo_item = normalizarTexto((string)($row_cargo['cargo'] ?? ''));
        if ($cargo_item !== '' && !is_numeric($cargo_item) && !preg_match('/^\d+$/', $cargo_item)) {
            $cargosPj[] = $cargo_item;
        }
    }
}

// Lista de condutores PJ
$condutoresPj = [];
$sql = "SELECT f.matricula, f.nome, f.ccusto, f.cargo, 
               f.uf_trabalho, f.dtadmissao, f.status
        FROM bdcorp.tbfuncionario f
        WHERE f.matricula LIKE '62%'
        ORDER BY f.nome";

$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    $dtadmissao = $row['dtadmissao'] ?? '';
    $data_formatada = '';
    if (!empty($dtadmissao) && $dtadmissao !== '0000-00-00') {
        $data_formatada = date('d/m/Y', strtotime($dtadmissao));
    }

    $status_raw = strtoupper(trim((string)($row['status'] ?? '')));
    $badge_class = 'badge-ativo';
    switch ($status_raw) {
        case 'INATIVO':
            $badge_class = 'badge-inativo';
            break;
        case 'AFASTADO':
            $badge_class = 'badge-afastado';
            break;
        case 'FERIAS':
            $badge_class = 'badge-ferias';
            break;
    }

    $condutoresPj[] = [
        'matricula'      => (string)($row['matricula'] ?? ''),
        'nome'           => normalizarTexto($row['nome'] ?? ''),
        'ccusto'         => normalizarTexto($row['ccusto'] ?? ''),
        'cargo'          => normalizarTexto($row['cargo'] ?? ''),
        'uf'             => (string)($row['uf_trabalho'] ?? ''),
        'data_formatada' => $data_formatada,
        'status'         => normalizarTexto($row['status'] ?? ''),
        'status_raw'     => $status_raw,
        'badge_class'    => $badge_class,
    ];
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Lista de Funcionários PJ" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Lista de Funcionários PJ | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.0/css/all.min.css" />

  <!-- jQuery e DataTables (Bootstrap 5) -->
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
      max-width: 1520px;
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
      font-size: 0.88rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
    }

    .badge-ativo {
      background-color: #198754;
      color: #ffffff;
    }

    .badge-inativo {
      background-color: #dc3545;
      color: #ffffff;
    }

    .badge-afastado {
      background-color: #ffc107;
      color: #1e293b;
    }

    .badge-ferias {
      background-color: #0dcaf0;
      color: #1e293b;
    }

    .table thead th {
      background-color: #f8fafc;
      color: #334155;
      font-weight: 700;
      text-transform: uppercase;
      font-size: 0.72rem;
      letter-spacing: 0.04em;
      border-bottom: 2px solid #e2e8f0;
      white-space: nowrap;
      padding: 0.75rem 0.6rem;
    }

    .table tbody td {
      vertical-align: middle;
      font-size: 0.82rem;
      color: #1e293b;
      padding: 0.6rem;
    }

    .badge-code {
      background-color: #e2e8f0;
      color: #1e293b;
      font-weight: 600;
      padding: 0.25em 0.55em;
      border-radius: 6px;
      font-family: monospace;
      font-size: 0.8rem;
      display: inline-block;
    }

    .mobile-pj-card {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      background-color: #ffffff;
      padding: 1rem;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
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
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

  <!-- nav -->
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">

    <main class="mb-5">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-user-tie me-2"></i>Funcionários e Condutores PJ
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Gerencie condutores PJ (matrículas 62%), filtros por status, centro de custo, cargo e ações rápidas.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-count-badge">
                <i class="fas fa-users text-primary me-1"></i>
                Total PJ: <strong><?= count($condutoresPj) ?></strong>
              </span>
            </div>
          </div>

          <!-- Atalhos e Ações -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-body p-3">
              <div class="row g-2">
                <div class="col-6 col-md-4 col-xl">
                  <a href="https://ffa.frotas.painel-telecom.com/gestao/listagemgeralcondutores.php" class="btn btn-secondary w-100 mobile-touch-btn" target="_blank">
                    <i class="fas fa-users"></i> Listagem Geral
                  </a>
                </div>
                <div class="col-6 col-md-4 col-xl">
                  <a href="https://ffa.frotas.painel-telecom.com/gestao/listagemcnh.php" class="btn btn-info text-white w-100 mobile-touch-btn" target="_blank" data-bs-toggle="tooltip" data-bs-placement="top" title="Aqui você pode consultar os dados da CNH dos colaboradores e a operadora do cartão de combustível.">
                    <i class="fas fa-list"></i> Listagem CNH
                  </a>
                </div>
                <div class="col-6 col-md-4 col-xl">
                  <a href="https://ffa.frotas.painel-telecom.com/gestao/listagemfuncionarios2.php" class="btn btn-primary w-100 mobile-touch-btn" target="_blank">
                    <i class="fas fa-id-card"></i> Cadastrar CNH
                  </a>
                </div>
                <div class="col-6 col-md-6 col-xl">
                  <a href="./control/gerarexcelcondutorespj.php" class="btn btn-outline-success w-100 mobile-touch-btn" target="_blank">
                    <i class="fas fa-file-excel"></i> Exportar Excel
                  </a>
                </div>
                <div class="col-12 col-md-6 col-xl">
                  <!-- <a href="./cadastrar_condutorespj.php" class="btn btn-success w-100 mobile-touch-btn">
                    <i class="fas fa-plus"></i> Novo Condutor
                  </a> -->
                </div>
              </div>
            </div>
          </div>

          <!-- Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <span class="fw-bold text-dark">
                <i class="fas fa-filter text-primary me-2"></i>Filtros
              </span>
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-lg-2">
                  <label for="filtroStatus" class="form-label">Status</label>
                  <select class="form-select mobile-touch-input" id="filtroStatus">
                    <option value="">Todos</option>
                    <option value="ATIVO" selected>Ativo</option>
                    <option value="INATIVO">Inativo</option>
                    <option value="AFASTADO">Afastado</option>
                    <option value="FERIAS">Férias</option>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                  <label for="filtroCcusto" class="form-label">Centro de Custo</label>
                  <select class="form-select mobile-touch-input" id="filtroCcusto">
                    <option value="">Todos</option>
                    <?php foreach ($ccustosPj as $ccItem):
                      $ccSafe = htmlspecialchars($ccItem, ENT_QUOTES, 'UTF-8');
                    ?>
                      <option value="<?= $ccSafe ?>"><?= $ccSafe ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                  <label for="filtroCargo" class="form-label">Cargo</label>
                  <select class="form-select mobile-touch-input" id="filtroCargo">
                    <option value="">Todos</option>
                    <?php foreach ($cargosPj as $cgItem):
                      $cgSafe = htmlspecialchars($cgItem, ENT_QUOTES, 'UTF-8');
                    ?>
                      <option value="<?= $cgSafe ?>"><?= $cgSafe ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-4">
                  <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary flex-fill mobile-touch-btn" onclick="filtrarTabela()">
                      <i class="fas fa-filter"></i> Filtrar
                    </button>
                    <button type="button" class="btn btn-outline-secondary flex-fill mobile-touch-btn" onclick="limparFiltros()">
                      <i class="fas fa-eraser"></i> Limpar
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Card Principal -->
          <div class="card card-custom">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
              <span class="fw-bold text-dark">
                <i class="fas fa-table text-secondary me-2"></i>Condutores PJ
              </span>
            </div>

            <div class="card-body p-3 p-md-4">

              <!-- VISÃO MOBILE (< 992px) -->
              <div class="d-lg-none">
                <div class="mb-3">
                  <label for="mobileSearchPj" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                    Buscar condutor
                  </label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="mobileSearchPj" class="form-control mobile-touch-input" placeholder="Nome, matrícula, cargo ou centro de custo...">
                  </div>
                </div>

                <?php if (empty($condutoresPj)): ?>
                  <div class="text-center text-muted py-4">
                    Nenhum condutor PJ encontrado.
                  </div>
                <?php else: ?>
                  <div id="mobilePjList" class="d-flex flex-column gap-3">
                    <?php foreach ($condutoresPj as $pj):
                      $matPj    = htmlspecialchars($pj['matricula'], ENT_QUOTES, 'UTF-8');
                      $nomePj   = htmlspecialchars($pj['nome'], ENT_QUOTES, 'UTF-8');
                      $ccPj     = htmlspecialchars($pj['ccusto'], ENT_QUOTES, 'UTF-8');
                      $cgPj     = htmlspecialchars($pj['cargo'], ENT_QUOTES, 'UTF-8');
                      $ufPj     = htmlspecialchars($pj['uf'], ENT_QUOTES, 'UTF-8');
                      $dtPj     = htmlspecialchars($pj['data_formatada'], ENT_QUOTES, 'UTF-8');
                      $stPj     = htmlspecialchars($pj['status'], ENT_QUOTES, 'UTF-8');
                      $stRaw    = htmlspecialchars($pj['status_raw'], ENT_QUOTES, 'UTF-8');
                      $bdgClass = htmlspecialchars($pj['badge_class'], ENT_QUOTES, 'UTF-8');
                    ?>
                      <div class="mobile-pj-card"
                        data-status="<?= $stRaw ?>"
                        data-ccusto="<?= mb_strtoupper($ccPj, 'UTF-8') ?>"
                        data-cargo="<?= mb_strtoupper($cgPj, 'UTF-8') ?>"
                        data-search="<?= mb_strtolower("$matPj $nomePj $ccPj $cgPj $ufPj $stPj", 'UTF-8') ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                          <div>
                            <div class="fw-bold text-dark fs-6"><?= $nomePj ?></div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                              <span class="badge-code"><?= $matPj ?></span>
                              <?php if ($ufPj !== ''): ?>
                                <span class="badge bg-light text-dark border"><?= $ufPj ?></span>
                              <?php endif; ?>
                            </div>
                          </div>
                          <span class="badge <?= $bdgClass ?>"><?= $stPj ?></span>
                        </div>

                        <div class="small text-muted mb-3">
                          <div><strong>Centro de Custo:</strong> <?= $ccPj !== '' ? $ccPj : '—' ?></div>
                          <div><strong>Cargo:</strong> <?= $cgPj !== '' ? $cgPj : '—' ?></div>
                          <div><strong>Admissão:</strong> <?= $dtPj !== '' ? $dtPj : '—' ?></div>
                        </div>

                        <a href="editar_condutorespj.php?matricula=<?= urlencode($pj['matricula']) ?>" class="btn btn-warning w-100 mobile-touch-btn">
                          <i class="fas fa-edit"></i> Editar Condutor
                        </a>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>

              <!-- VISÃO DESKTOP (>= 992px) -->
              <div class="d-none d-lg-block">
                <div class="table-responsive">
                  <table class="table table-striped table-hover align-middle w-100" id="tabelaCondutores" style="font-size: 12px;">
                    <thead>
                      <tr>
                        <th>Matrícula</th>
                        <th class="text-nowrap">Nome</th>
                        <th>Centro de Custo</th>
                        <th>Cargo</th>
                        <th>UF</th>
                        <th>Data Admissão</th>
                        <th>Status</th>
                        <th class="text-center">Ações</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($condutoresPj as $pj):
                        $matPj    = htmlspecialchars($pj['matricula'], ENT_QUOTES, 'UTF-8');
                        $nomePj   = htmlspecialchars($pj['nome'], ENT_QUOTES, 'UTF-8');
                        $ccPj     = htmlspecialchars($pj['ccusto'], ENT_QUOTES, 'UTF-8');
                        $cgPj     = htmlspecialchars($pj['cargo'], ENT_QUOTES, 'UTF-8');
                        $ufPj     = htmlspecialchars($pj['uf'], ENT_QUOTES, 'UTF-8');
                        $dtPj     = htmlspecialchars($pj['data_formatada'], ENT_QUOTES, 'UTF-8');
                        $stPj     = htmlspecialchars($pj['status'], ENT_QUOTES, 'UTF-8');
                        $stRaw    = htmlspecialchars($pj['status_raw'], ENT_QUOTES, 'UTF-8');
                        $bdgClass = htmlspecialchars($pj['badge_class'], ENT_QUOTES, 'UTF-8');
                      ?>
                        <tr data-status="<?= $stRaw ?>" data-ccusto="<?= $ccPj ?>" data-cargo="<?= $cgPj ?>">
                          <td class="text-nowrap"><span class="badge-code"><?= $matPj ?></span></td>
                          <td class="fw-semibold text-nowrap"><?= $nomePj ?></td>
                          <td><?= $ccPj ?></td>
                          <td><?= $cgPj ?></td>
                          <td class="text-nowrap"><?= $ufPj ?></td>
                          <td class="text-nowrap"><?= $dtPj ?></td>
                          <td class="text-nowrap"><span class="badge <?= $bdgClass ?>"><?= $stPj ?></span></td>
                          <td class="text-center text-nowrap">
                            <a href="editar_condutorespj.php?matricula=<?= urlencode($pj['matricula']) ?>" class="btn btn-sm btn-warning" title="Editar">
                              <i class="fas fa-edit"></i>
                            </a>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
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
  <script src="../src/js/scripts.js"></script>

  <script>
    var table;
    var tabelaInicializada = false;

    function aplicarFiltroMobile() {
      var statusFiltro = ($('#filtroStatus').val() || '').toUpperCase().trim();
      var ccustoFiltro = ($('#filtroCcusto').val() || '').toUpperCase().trim();
      var cargoFiltro = ($('#filtroCargo').val() || '').toUpperCase().trim();
      var termoBusca = ($('#mobileSearchPj').val() || '').toLowerCase().trim();

      $('#mobilePjList .mobile-pj-card').each(function () {
        var $card = $(this);
        var cardStatus = String($card.data('status') || '').toUpperCase().trim();
        var cardCcusto = String($card.data('ccusto') || '').toUpperCase().trim();
        var cardCargo = String($card.data('cargo') || '').toUpperCase().trim();
        var cardSearch = String($card.data('search') || '').toLowerCase();

        var matchStatus = !statusFiltro || cardStatus === statusFiltro;
        var matchCcusto = !ccustoFiltro || cardCcusto === ccustoFiltro;
        var matchCargo = !cargoFiltro || cardCargo === cargoFiltro;
        var matchBusca = !termoBusca || cardSearch.indexOf(termoBusca) !== -1;

        $card.toggle(matchStatus && matchCcusto && matchCargo && matchBusca);
      });
    }

    function filtrarTabela() {
      aplicarFiltroMobile();

      if (!tabelaInicializada || !table) {
        return;
      }

      var statusFiltro = ($('#filtroStatus').val() || '').toUpperCase().trim();
      var ccustoFiltro = ($('#filtroCcusto').val() || '').toUpperCase().trim();
      var cargoFiltro = ($('#filtroCargo').val() || '').toUpperCase().trim();

      $.fn.dataTable.ext.search = [];

      $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'tabelaCondutores') {
          return true;
        }
        var statusTabela = String(data[6] || '').replace(/<[^>]*>/g, '').trim().toUpperCase();
        var ccustoTabela = String(data[2] || '').trim().toUpperCase();
        var cargoTabela = String(data[3] || '').trim().toUpperCase();

        var statusMatch = !statusFiltro || statusTabela === statusFiltro;
        var ccustoMatch = !ccustoFiltro || ccustoTabela === ccustoFiltro;
        var cargoMatch = !cargoFiltro || cargoTabela === cargoFiltro;

        return statusMatch && ccustoMatch && cargoMatch;
      });

      table.draw();
    }

    function limparFiltros() {
      $('#filtroStatus').val('');
      $('#filtroCcusto').val('');
      $('#filtroCargo').val('');
      $('#mobileSearchPj').val('');
      $.fn.dataTable.ext.search = [];

      aplicarFiltroMobile();
      if (table) {
        table.draw();
      }
    }

    $(document).ready(function () {
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
      tooltipTriggerList.forEach(function (tooltipTriggerEl) {
        new bootstrap.Tooltip(tooltipTriggerEl);
      });

      if (typeof $.fn.DataTable === 'function' && $('#tabelaCondutores').length) {
        table = $('#tabelaCondutores').DataTable({
          scrollX: true,
          pageLength: 25,
          lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
          order: [[1, 'asc']],
          columnDefs: [
            { orderable: false, targets: 7 }
          ],
          language: {
            decimal: ",",
            emptyTable: "Nenhum condutor PJ encontrado.",
            info: "Mostrando de _START_ até _END_ de _TOTAL_ registros",
            infoEmpty: "Mostrando 0 até 0 de 0 registros",
            infoFiltered: "(filtrado de _MAX_ registros no total)",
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
          },
          initComplete: function () {
            tabelaInicializada = true;
            filtrarTabela();
          }
        });
      }

      $('#filtroStatus, #filtroCcusto, #filtroCargo').on('change', function () {
        filtrarTabela();
      });

      $('#mobileSearchPj').on('input', function () {
        aplicarFiltroMobile();
      });
    });
  </script>

</body>
</html>