<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$idsup = isset($_POST['idtbsup']) ? trim((string)$_POST['idtbsup']) : '';
$idcoord = isset($_POST['coordenador']) ? trim((string)$_POST['coordenador']) : '';

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoMemorandos($valor)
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

function escapeSqlMemorandos($conn, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($conn, $str);
    }
    return addslashes($str);
}

$memorandosLinhas = [];
$sql = "SELECT matricula FROM bdcorp.tbusuario WHERE perfil IN ('0', '1', '2')";
$resultado = app_query($sql) or die(app_db_error());

while ($row = app_fetch_array($resultado)) {
    if (!is_array($row)) {
        continue;
    }

    $mattec = trim((string)($row['matricula'] ?? ($row[0] ?? '')));
    if ($mattec === '') {
        continue;
    }

    $mattecEsc = escapeSqlMemorandos($conn ?? null, $mattec);

    $sqlFunc = "SELECT nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$mattecEsc' LIMIT 1";
    $resultadoFunc = app_query($sqlFunc) or die(app_db_error());
    $rowFunc = app_fetch_array($resultadoFunc);

    $nometec = is_array($rowFunc)
        ? trim(normalizarTextoMemorandos($rowFunc['nome'] ?? ($rowFunc[0] ?? '')))
        : '';
    $ccusto = is_array($rowFunc)
        ? trim(normalizarTextoMemorandos($rowFunc['ccusto'] ?? ($rowFunc[1] ?? '')))
        : '';

    $sqlMemo = "SELECT dataaceite, doc, idtbmemorando FROM bdfrota.tbmemorando WHERE matricula = '$mattecEsc' LIMIT 1";
    $resultadoMemo = app_query($sqlMemo) or die(app_db_error());

    $assinado = 'Não';
    $dataaceite = '';
    $doc = '';
    $idmemorando = '';

    if ($resultadoMemo && app_num_rows($resultadoMemo) > 0) {
        $rowMemo = app_fetch_array($resultadoMemo);
        if (is_array($rowMemo)) {
            $assinado = 'Sim';
            $dataaceite = trim((string)($rowMemo['dataaceite'] ?? ($rowMemo[0] ?? '')));
            $doc = trim((string)($rowMemo['doc'] ?? ($rowMemo[1] ?? '')));
            $idmemorando = trim((string)($rowMemo['idtbmemorando'] ?? ($rowMemo[2] ?? '')));
        }
    }

    $memorandosLinhas[] = [
        'mattec'      => $mattec,
        'nometec'     => $nometec,
        'ccusto'      => $ccusto,
        'dataaceite'  => $dataaceite,
        'assinado'    => $assinado,
        'doc'         => $doc,
        'idmemorando' => $idmemorando,
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Relatório Memorandos Aceitos" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Relatório Memorandos Aceitos | Portal FFA</title>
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
      max-width: 1360px;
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

    .table-memorandos {
      font-size: 0.85rem;
    }

    .table-memorandos th,
    .table-memorandos td {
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
                <i class="fas fa-file-signature me-2"></i>Relatório Memorandos Aceitos
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulta do status de aceite de memorandos, centros de custo e visualização de documentos
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <a href="dashboard.php" class="btn btn-outline-light mobile-touch-btn px-3">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Dashboard Inicial</span>
              </a>
              <form action="./control/gerarexcelmemorando.php" method="post" class="m-0">
                <input type="hidden" name="idtbsup" value="<?= htmlspecialchars($idsup, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="coordenador" value="<?= htmlspecialchars($idcoord, ENT_QUOTES, 'UTF-8') ?>" />
                <button type="submit" class="btn btn-success mobile-touch-btn px-3 w-100">
                  <i class="fa-solid fa-file-excel"></i>
                  <span>Gerar Excel</span>
                </button>
              </form>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Memorandos por Funcionário
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($memorandosLinhas) ?> registro(s)
              </span>
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-bordered table-hover table-memorandos align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Centro de Custo</th>
                      <th class="text-nowrap">Data Aceite</th>
                      <th class="text-nowrap text-center">Assinado</th>
                      <th class="text-nowrap text-center">Doc</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($memorandosLinhas as $item): ?>
                      <?php
                      $isAssinado = ($item['assinado'] === 'Sim');
                      $badgeAssinado = $isAssinado
                          ? "<span class='badge bg-success'>Sim</span>"
                          : "<span class='badge bg-secondary'>Não</span>";
                      ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($item['mattec'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['nometec'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['dataaceite'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-center"><?= $badgeAssinado ?></td>
                        <td class="text-nowrap text-center">
                          <form method="post" action="./memorando_assinado.php" target="_blank" class="m-0 d-inline">
                            <input type="hidden" name="mattec" value="<?= htmlspecialchars($item['mattec'], ENT_QUOTES, 'UTF-8') ?>" />
                            <button class="btn btn-sm btn-outline-primary mobile-touch-btn" type="submit" title="Visualizar Memorando">
                              <i class="fa-solid fa-eye"></i>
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
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const tabelaEl = document.getElementById('datatablesSimple');
      if (tabelaEl && typeof simpleDatatables !== 'undefined' && typeof simpleDatatables.DataTable === 'function') {
        new simpleDatatables.DataTable(tabelaEl);
      }
    });
  </script>
</body>

</html>