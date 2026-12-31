<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

function normalizarTextoSaldoSup($valor)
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

function escapeSqlSaldoSup($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQuerySaldoSup($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaSaldoSup($resultado, $modo = null)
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

function buscarTodasLinhasSaldoSup($connRecurso, $sql)
{
    $res = executarQuerySaldoSup($connRecurso, $sql);
    $linhas = [];
    if ($res) {
        while ($row = buscarLinhaSaldoSup($res, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($row)) {
                $linhas[] = $row;
            }
        }
    }
    return $linhas;
}

function formatarMoedaBrSaldoSup($valor)
{
    $num = is_numeric($valor) ? (float)$valor : (float)str_replace(',', '.', (string)$valor);
    return 'R$ ' . number_format($num, 2, ',', '.');
}

$nomeSessao = normalizarTextoSaldoSup($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoSaldoSup($_SESSION['usuario'] ?? '');
$matriculaSessao = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
}

if ((string)$perfil === '0') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matriculaSessao;
$_SESSION['nome'] = $nomeSessao;
$_SESSION['usuario'] = $usuariof;

$idcoordFiltro = isset($_POST['idtbcoord']) ? trim((string)$_POST['idtbcoord']) : '';

$data = date('Y-m-d');
$ultseg = date('Y-m-d', strtotime($data . ' last monday'));

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? null);

$opcoesCoords = buscarTodasLinhasSaldoSup(
    $dbLink,
    "SELECT DISTINCT a.idtbcoordenador, b.nome
     FROM bdcorp.tbcoord a
     JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
     ORDER BY b.nome ASC"
);

$registros = [];
$exportacaoExcel = [];
$nomeCoordSelecionado = '';

if ($idcoordFiltro !== '') {
    $idCoordEsc = escapeSqlSaldoSup($dbLink, $idcoordFiltro);

    $funcsRows = buscarTodasLinhasSaldoSup(
        $dbLink,
        "SELECT matricula, nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula <> ''"
    );
    $funcsPorMat = [];
    foreach ($funcsRows as $rf) {
        $matF = trim((string)($rf['matricula'] ?? ''));
        if ($matF !== '') {
            $funcsPorMat[$matF] = [
                'nome'   => trim(normalizarTextoSaldoSup($rf['nome'] ?? '')),
                'ccusto' => trim(normalizarTextoSaldoSup($rf['ccusto'] ?? '')),
            ];
        }
    }

    $coordRows = buscarTodasLinhasSaldoSup(
        $dbLink,
        "SELECT matricula FROM bdcorp.tbcoord WHERE idtbcoordenador = '$idCoordEsc' LIMIT 1"
    );
    if (!empty($coordRows)) {
        $matCoordSel = trim((string)($coordRows[0]['matricula'] ?? ''));
        $nomeCoordSelecionado = $funcsPorMat[$matCoordSel]['nome'] ?? '';
    }

    $dtInicioEsc = escapeSqlSaldoSup($dbLink, $ultseg . ' 00:00:00');
    $dtFimEsc = escapeSqlSaldoSup($dbLink, $data . ' 23:59:59');

    $remPosRows = buscarTodasLinhasSaldoSup(
        $dbLink,
        "SELECT matr_autor, SUM(valor) AS total
         FROM bdfrota.tbremanejamento
         WHERE data_e_hora BETWEEN '$dtInicioEsc' AND '$dtFimEsc'
           AND tipo = 1
         GROUP BY matr_autor"
    );
    $remPosPorMat = [];
    foreach ($remPosRows as $rp) {
        $matA = trim((string)($rp['matr_autor'] ?? ''));
        if ($matA !== '') {
            $remPosPorMat[$matA] = (float)($rp['total'] ?? 0);
        }
    }

    $remNegRows = buscarTodasLinhasSaldoSup(
        $dbLink,
        "SELECT matr_autor, SUM(valor) AS total
         FROM bdfrota.tbremanejamento
         WHERE data_e_hora BETWEEN '$dtInicioEsc' AND '$dtFimEsc'
           AND tipo = 0
         GROUP BY matr_autor"
    );
    $remNegPorMat = [];
    foreach ($remNegRows as $rn) {
        $matA = trim((string)($rn['matr_autor'] ?? ''));
        if ($matA !== '') {
            $remNegPorMat[$matA] = (float)($rn['total'] ?? 0);
        }
    }

    $fundoRows = buscarTodasLinhasSaldoSup(
        $dbLink,
        "SELECT matricula, SUM(valor) AS total
         FROM bdfrota.tbremanejamento
         WHERE data_e_hora BETWEEN '$dtInicioEsc' AND '$dtFimEsc'
           AND tipo = 1
           AND perfil_autor = 4
         GROUP BY matricula"
    );
    $fundoPorMat = [];
    foreach ($fundoRows as $rfd) {
        $matM = trim((string)($rfd['matricula'] ?? ''));
        if ($matM !== '') {
            $fundoPorMat[$matM] = (float)($rfd['total'] ?? 0);
        }
    }

    $supRows = buscarTodasLinhasSaldoSup(
        $dbLink,
        "SELECT matricula, ROUND(valor, 2) AS valor, ROUND(totorccomp, 2) AS totorccomp
         FROM bdcorp.tbsupervisor
         WHERE idtbcoordenador = '$idCoordEsc'
         ORDER BY totorccomp DESC"
    );

    foreach ($supRows as $row) {
        $matriculaf = trim((string)($row['matricula'] ?? ''));
        $valorNum = round((float)($row['valor'] ?? 0), 2);
        $totalNum = round((float)($row['totorccomp'] ?? 0), 2);

        $nomeSup = $funcsPorMat[$matriculaf]['nome'] ?? '';
        $ccustoSup = $funcsPorMat[$matriculaf]['ccusto'] ?? '';

        $remPos = $remPosPorMat[$matriculaf] ?? 0.0;
        $remNeg = $remNegPorMat[$matriculaf] ?? 0.0;
        $saldoremanejNum = round($remPos - $remNeg, 2);
        $ffrotaNum = round((float)($fundoPorMat[$matriculaf] ?? 0), 2);

        $valorFmt = formatarMoedaBrSaldoSup($valorNum);
        $saldoRemanejFmt = formatarMoedaBrSaldoSup($saldoremanejNum);
        $ffrotaFmt = formatarMoedaBrSaldoSup($ffrotaNum);
        $totalFmt = formatarMoedaBrSaldoSup($totalNum);

        $registros[] = [
            'matricula'        => $matriculaf,
            'nome'             => $nomeSup,
            'ccusto'           => $ccustoSup,
            'saldo_fmt'        => $valorFmt,
            'saldo_sort'       => $valorNum,
            'remanej_fmt'      => $saldoRemanejFmt,
            'remanej_sort'     => $saldoremanejNum,
            'fundo_fmt'        => $ffrotaFmt,
            'fundo_sort'       => $ffrotaNum,
            'total_fmt'        => $totalFmt,
            'total_sort'       => $totalNum,
        ];

        $exportacaoExcel[] = [
            'Matricula'          => $matriculaf,
            'Nome'               => $nomeSup,
            'Centro de Custo'    => $ccustoSup,
            'Saldo'              => $valorFmt,
            'Sld. Remanejamento' => $saldoRemanejFmt,
            'Fd. Frota'          => $ffrotaFmt,
            'Total Período'      => $totalFmt,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Saldo Supervisor por Período" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>Saldo Supervisor por Período | Portal FFA</title>

  <link href="src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.datatables.net/2.0.3/css/dataTables.dataTables.css" />
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.0.1/css/buttons.dataTables.css" />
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

    .table-saldo-sup {
      font-size: 0.85rem;
    }

    .table-saldo-sup th,
    .table-saldo-sup td {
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
  <?php include "./menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-user-shield me-2"></i>Saldo Supervisor por Período
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Período: <?= htmlspecialchars(date('d/m/Y', strtotime($ultseg)), ENT_QUOTES, 'UTF-8') ?> a <?= htmlspecialchars(date('d/m/Y', strtotime($data)), ENT_QUOTES, 'UTF-8') ?>
                <?php if ($nomeCoordSelecionado !== ''): ?>
                  · Coordenador: <?= htmlspecialchars($nomeCoordSelecionado, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarSaldoSupervisorExcel()">
                  <i class="fas fa-file-excel"></i>
                  <span>Exportar Excel</span>
                </button>
              <?php endif; ?>
              <a href="dashboard.php" class="btn btn-light mobile-touch-btn px-4">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Voltar para Dashboard Inicial</span>
              </a>
            </div>
          </div>

          <!-- Card Filtro -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Filtro por Coordenador
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="./detalhes-saldo-supxcoord.php" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-sm-8 col-md-6">
                  <label class="form-label" for="inputGroupSelect04">
                    Coordenador <span class="text-danger">*</span>
                  </label>
                  <select class="form-select mobile-touch-input" id="inputGroupSelect04" name="idtbcoord" required>
                    <option value="">Selecione o coordenador...</option>
                    <?php foreach ($opcoesCoords as $coordItem): ?>
                      <?php
                      $idC = (string)($coordItem['idtbcoordenador'] ?? '');
                      $nomeC = trim(normalizarTextoSaldoSup($coordItem['nome'] ?? ''));
                      $idCEsc = htmlspecialchars($idC, ENT_QUOTES, 'UTF-8');
                      ?>
                      <option value="<?= $idCEsc ?>" <?= ($idcoordFiltro === $idC) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($nomeC, ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-4 col-md-3">
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Saldos dos Supervisores
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registros) ?> supervisor(es)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-striped table-bordered table-hover table-saldo-sup align-middle mb-0 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matricula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Centro de Custo</th>
                      <th class="text-nowrap text-end">Saldo</th>
                      <th class="text-nowrap text-end">Sld. Remanejamento</th>
                      <th class="text-nowrap text-end">Fd. Frota</th>
                      <th class="text-nowrap text-end">Total Período</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($registros as $item): ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($item['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-end" data-order="<?= htmlspecialchars((string)$item['saldo_sort'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($item['saldo_fmt'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="text-nowrap text-end" data-order="<?= htmlspecialchars((string)$item['remanej_sort'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($item['remanej_fmt'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="text-nowrap text-end" data-order="<?= htmlspecialchars((string)$item['fundo_sort'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($item['fundo_fmt'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="text-nowrap text-end" data-order="<?= htmlspecialchars((string)$item['total_sort'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($item['total_fmt'], ENT_QUOTES, 'UTF-8') ?>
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

  <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
  <script src="https://cdn.datatables.net/2.0.3/js/dataTables.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/dataTables.buttons.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.dataTables.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.html5.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.0.1/js/buttons.print.min.js"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>

  <script>
    const DADOS_EXCEL_SALDO_SUP = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const COORD_SELECIONADO = <?= json_encode($idcoordFiltro, JSON_UNESCAPED_UNICODE) ?>;

    function exportarSaldoSupervisorExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      let worksheet;
      if (Array.isArray(DADOS_EXCEL_SALDO_SUP) && DADOS_EXCEL_SALDO_SUP.length > 0) {
        worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_SALDO_SUP);
      } else {
        const tabela = document.getElementById('datatablesSimple');
        worksheet = XLSX.utils.table_to_sheet(tabela);
      }

      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Saldo Supervisor');

      const sufixoCoord = COORD_SELECIONADO ? ('_coord-' + COORD_SELECIONADO) : '';
      const nomeArquivo = 'saldo-supervisor-periodo' + sufixoCoord + '.xlsx';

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

    $(document).ready(function () {
      new DataTable('#datatablesSimple', {
        order: [[1, 'asc']],
        layout: {
          topStart: {
            buttons: [
              {
                extend: 'excelHtml5',
                title: 'Saldo supervisor por período'
              }
            ]
          }
        },
        language: {
          decimal: '',
          emptyTable: 'Nada para exibir',
          info: 'Mostrando de _START_ até _END_ de _TOTAL_ registros',
          infoEmpty: 'Exibindo página 0 de 0 de 0 registros',
          infoFiltered: '(filtrado do total de _MAX_ registros)',
          search: 'Buscar:',
          zeroRecords: 'Nenhum resultado encontrado',
          paginate: {
            first: 'Primeira',
            last: 'Última',
            next: 'Próxima',
            previous: 'Anterior'
          }
        }
      });
    });
  </script>
</body>

</html>