<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';


function escapeSqlEndCasa($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryEndCasa($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaEndCasa($resultado, $modo = null)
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

$nome = ($_SESSION['nome'] ?? '');
$usuariof = ($_SESSION['usuario'] ?? '');
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? null);

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$idtbpedidostec = trim((string)($_POST['idtbpedido'] ?? ''));
$mattec = '';
$nometec = '';
$ccusto = '';
$endcasa = '';
$latxlong = '';

if ($idtbpedidostec !== '') {
    $idEsc = escapeSqlEndCasa($dbLink, $idtbpedidostec);
    $resPedido = executarQueryEndCasa(
        $dbLink,
        "SELECT matricula FROM bdfrota.tbcotaextraac WHERE id = '$idEsc' LIMIT 1"
    );
    if ($resPedido) {
        $rowPedido = buscarLinhaEndCasa($resPedido, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null);
        if (is_array($rowPedido)) {
            $mattec = trim(($rowPedido['matricula'] ?? ''));
        }
    }
}

if ($mattec !== '') {
    $matEsc = escapeSqlEndCasa($dbLink, $mattec);
    $sqlFunc = "SELECT nome,
                       ccusto,
                       CONCAT(endereco, ', ', numres, ' - ', cidade, ' - ', estado) AS endereco,
                       CONCAT(REPLACE(latitude, ',', '.'), ', ', REPLACE(longitude, ',', '.')) AS latlong
                FROM bdcorp.tbfuncionario
                WHERE matricula = '$matEsc'
                LIMIT 1";
    $resFunc = executarQueryEndCasa($dbLink, $sqlFunc);
    if ($resFunc) {
        $rowFunc = buscarLinhaEndCasa($resFunc, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null);
        if (is_array($rowFunc)) {
            $nometec = trim(($rowFunc['nome'] ?? ''));
            $ccusto = trim(($rowFunc['ccusto'] ?? ''));
            $endcasa = trim(($rowFunc['endereco'] ?? ''));
            $latxlong = trim(($rowFunc['latlong'] ?? ''));
        }
    }
}

$exportacaoExcel = [];
if ($mattec !== '' || $nometec !== '' || $endcasa !== '') {
    $exportacaoExcel[] = [
        'Matricula'            => $mattec,
        'Nome'                 => $nometec,
        'Centro de Custo'      => $ccusto,
        'Endereço'             => $endcasa,
        'Latitude x Longitude' => $latxlong,
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Endereço Casa" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>Endereço Casa | Portal FFA</title>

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
      max-width: 1280px;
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

    .table-end-casa {
      font-size: 0.85rem;
    }

    .table-end-casa th,
    .table-end-casa td {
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

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
  <?php include "menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-house-user me-2"></i>Endereço Casa
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Dados residenciais e coordenadas cadastradas do funcionário
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarEnderecoCasaExcel()">
                  <i class="fas fa-file-excel"></i>
                  <span>Exportar Excel</span>
                </button>
              <?php endif; ?>
              <a href="./detalhes-cota-extra-indevidas.php" class="btn btn-light mobile-touch-btn px-4">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Voltar</span>
              </a>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-map-marker-alt me-2 text-primary"></i>Informações Residenciais
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple2" class="table table-striped table-bordered table-hover table-end-casa align-middle mb-0 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matricula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Centro de Custo</th>
                      <th class="text-nowrap">Endereço</th>
                      <th class="text-nowrap">Latitude x Longitude</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if ($mattec !== '' || $nometec !== '' || $endcasa !== ''): ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($nometec, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($ccusto, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($endcasa, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($latxlong, ENT_QUOTES, 'UTF-8') ?></td>
                      </tr>
                    <?php else: ?>
                      <tr>
                        <td colspan="5" class="text-center text-muted py-3">
                          Nenhum registro encontrado para o pedido informado.
                        </td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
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
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>

  <script type="text/javascript">
    const DADOS_EXCEL_END_CASA = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function exportarEnderecoCasaExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      let worksheet;
      if (Array.isArray(DADOS_EXCEL_END_CASA) && DADOS_EXCEL_END_CASA.length > 0) {
        worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_END_CASA);
      } else {
        const tabela = document.getElementById('datatablesSimple2');
        worksheet = XLSX.utils.table_to_sheet(tabela);
      }

      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Endereço Casa');

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const link = document.createElement('a');
      link.href = url;
      link.download = 'endereco-casa.xlsx';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);

      setTimeout(function () {
        URL.revokeObjectURL(url);
      }, 1000);
    }
  </script>
</body>

</html>