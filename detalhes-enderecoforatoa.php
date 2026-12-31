<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

function normalizarTextoForaToa($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = function_exists('app_latin1_to_utf8')
        ? app_latin1_to_utf8((string)$valor)
        : (string)$valor;

    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
    }

    return $texto;
}

function escapeSqlForaToa($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        $params = (new ReflectionFunction('app_escape_string'))->getNumberOfParameters();
        if ($params >= 2 && $connRecurso !== null) {
            return app_escape_string($connRecurso, $str);
        }
        return app_escape_string($str);
    }
    return addslashes($str);
}

function executarQueryForaToa($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2 && $connRecurso !== null) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaForaToa($resultado, $modo = null)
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

function buscarTodasLinhasForaToa($connRecurso, $sql)
{
    $res = executarQueryForaToa($connRecurso, $sql);
    $linhas = [];
    if ($res) {
        while ($row = buscarLinhaForaToa($res, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($row)) {
                $linhas[] = $row;
            }
        }
    }
    return $linhas;
}

$nome = normalizarTextoForaToa($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoForaToa($_SESSION['usuario'] ?? '');
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

include "conecta.php";
if (file_exists(__DIR__ . '/conecta2.php')) {
    include_once __DIR__ . '/conecta2.php';
}
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $conexao ?? ($con ?? ($conn ?? null));

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$idtbpedidostec = trim((string)($_POST['idtbpedido'] ?? ''));
$mattec = '';
$dataac = '';
$diai = '';
$diaf = '';
$nometec = '';
$ccustoTec = '';
$registros = [];
$exportacaoExcel = [];
$dataComparacao = '2023-10-02';

if ($idtbpedidostec !== '') {
    $idEsc = escapeSqlForaToa($dbLink, $idtbpedidostec);
    $pedidoRows = buscarTodasLinhasForaToa(
        $dbLink,
        "SELECT matricula, dataaceite FROM bdfrota.tbcotaextraac WHERE id = '$idEsc' LIMIT 1"
    );
    if (!empty($pedidoRows)) {
        $mattec = trim(normalizarTextoForaToa($pedidoRows[0]['matricula'] ?? ''));
        $dataac = trim((string)($pedidoRows[0]['dataaceite'] ?? ''));
    }
}

if ($dataac !== '') {
    $dataSomente = substr($dataac, 0, 10);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataSomente) && $dataSomente <= $dataComparacao) {
        echo "<script language='javascript' type='text/javascript'>alert('Só existem dados acima de 02/10/2023');window.location=\"index.php\"</script>";
        exit;
    }

    try {
        $data_referencia = new DateTime($dataac);
        if ((int)$data_referencia->format('N') === 1) {
            $usegunda = $data_referencia->format('Y-m-d');
        } else {
            $data_referencia->modify('last monday');
            $usegunda = $data_referencia->format('Y-m-d');
        }

        $dataDomingo = new DateTime($usegunda);
        $dataDomingo->modify('next sunday');
        $pdomingo = $dataDomingo->format('Y-m-d');

        $diai = $usegunda;
        $diaf = $pdomingo;
    } catch (Throwable $e) {
        $diai = '';
        $diaf = '';
    }
}

$matriculaf = $mattec;

if ($mattec !== '') {
    $matEsc = escapeSqlForaToa($dbLink, $mattec);
    $funcRows = buscarTodasLinhasForaToa(
        $dbLink,
        "SELECT nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$matEsc' LIMIT 1"
    );
    if (!empty($funcRows)) {
        $nometec = trim(normalizarTextoForaToa($funcRows[0]['nome'] ?? ''));
        $ccustoTec = trim(normalizarTextoForaToa($funcRows[0]['ccusto'] ?? ''));
    }

    if ($diai !== '' && $diaf !== '') {
        $diaiEsc = escapeSqlForaToa($dbLink, $diai . ' 00:00:00');
        $diafEsc = escapeSqlForaToa($dbLink, $diaf . ' 23:59:59');

        if (strpos(strtoupper($ccustoTec), 'CLARO') !== false) {
            $tabelaRota = 'bdfrota.tbosrotalatlong';
        } else {
            $tabelaRota = 'bdfrota.tbosrota';
        }

        $sqlRota = "SELECT data, provedor, operador, motivo, endereco, eta
                    FROM {$tabelaRota}
                    WHERE data >= '$diaiEsc'
                      AND data <= '$diafEsc'
                      AND matricula = '$matEsc'
                      AND foratoa = 1
                    ORDER BY data ASC, eta ASC";

        $rowsRota = buscarTodasLinhasForaToa($dbLink, $sqlRota);
        $cacheOperadores = [];

        foreach ($rowsRota as $row) {
            $dataf = trim((string)($row['data'] ?? ''));
            $operador = trim(normalizarTextoForaToa($row['operador'] ?? ''));
            $motivo = trim(normalizarTextoForaToa($row['motivo'] ?? ''));
            $enderecof = trim(normalizarTextoForaToa($row['endereco'] ?? ''));
            $eta = trim(normalizarTextoForaToa($row['eta'] ?? ''));

            $datafinal = '';
            if ($dataf !== '') {
                $dataf1 = explode(' ', $dataf);
                $dataf2 = explode('-', $dataf1[0]);
                if (count($dataf2) === 3) {
                    $datafinal = $dataf2[2] . '/' . $dataf2[1] . '/' . $dataf2[0];
                } else {
                    $datafinal = $dataf1[0];
                }
            }

            if (!isset($cacheOperadores[$operador])) {
                $nomeOp = $operador;
                if ($operador !== '') {
                    $opEsc = escapeSqlForaToa($dbLink, $operador);
                    $opRows = buscarTodasLinhasForaToa(
                        $dbLink,
                        "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '$opEsc' LIMIT 1"
                    );
                    if (!empty($opRows) && trim((string)($opRows[0]['nome'] ?? '')) !== '') {
                        $nomeOp = trim(normalizarTextoForaToa($opRows[0]['nome']));
                    }
                }
                $cacheOperadores[$operador] = $nomeOp;
            }
            $nomeop = $cacheOperadores[$operador];

            $registros[] = [
                'matricula' => $mattec,
                'nome'      => $nometec,
                'endereco'  => $enderecof,
                'operador'  => $nomeop,
                'motivo'    => $motivo,
                'data'      => $datafinal,
                'hora'      => $eta,
            ];

            $exportacaoExcel[] = [
                'Matricula' => $mattec,
                'Nome'      => $nometec,
                'Endereço'  => $enderecof,
                'Operador'  => $nomeop,
                'Motivo'    => $motivo,
                'Data'      => $datafinal,
                'Hora'      => $eta,
            ];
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
  <meta name="description" content="FFA Infraestrutura - Relatório Atividades Fora TOA" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>Relatório Atividades Fora TOA | Portal FFA</title>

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

    .table-fora-toa {
      font-size: 0.84rem;
    }

    .table-fora-toa th,
    .table-fora-toa td {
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
                <i class="fas fa-tasks me-2"></i>Relatório Atividades Fora TOA
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                <?php if ($mattec !== '' || $nometec !== ''): ?>
                  <?= htmlspecialchars(trim($mattec . ' ' . $nometec), ENT_QUOTES, 'UTF-8') ?>
                  <?php if ($diai !== '' && $diaf !== ''): ?>
                    · Semana <?= htmlspecialchars(date('d/m/Y', strtotime($diai)), ENT_QUOTES, 'UTF-8') ?> a <?= htmlspecialchars(date('d/m/Y', strtotime($diaf)), ENT_QUOTES, 'UTF-8') ?>
                  <?php endif; ?>
                <?php else: ?>
                  Atividades registradas fora do TOA na semana de referência
                <?php endif; ?>
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarForaToaExcel()">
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
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Atividades Fora TOA
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registros) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple2" class="table table-striped table-bordered table-hover table-fora-toa align-middle mb-0 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matricula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Endereço</th>
                      <th class="text-nowrap">Operador</th>
                      <th class="text-nowrap">Motivo</th>
                      <th class="text-nowrap">Data</th>
                      <th class="text-nowrap">Hora</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($registros)): ?>
                      <tr>
                        <td colspan="7" class="text-center text-muted py-3">
                          Nenhuma atividade fora do TOA encontrada para o período.
                        </td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($registros as $item): ?>
                        <tr>
                          <td class="text-nowrap"><?= htmlspecialchars($item['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($item['endereco'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['operador'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($item['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['data'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['hora'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                      <?php endforeach; ?>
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
    const DADOS_EXCEL_FORA_TOA = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const MATRICULA_FORA_TOA = <?= json_encode($matriculaf, JSON_UNESCAPED_UNICODE) ?>;

    function exportarForaToaExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      if (!Array.isArray(DADOS_EXCEL_FORA_TOA) || DADOS_EXCEL_FORA_TOA.length === 0) {
        alert('Não há dados para exportar.');
        return;
      }

      const worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_FORA_TOA);
      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Fora TOA');

      const nomeArquivo = MATRICULA_FORA_TOA
        ? ('atividades-fora-toa_' + MATRICULA_FORA_TOA + '.xlsx')
        : 'atividades-fora-toa.xlsx';

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const link = document.createElement('a');
      link.href = url;
      link.download = nomeArquivo;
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