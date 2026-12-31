<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

function normalizarTextoPendentesCondutor($valor)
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

function executarQueryPendentesCondutor($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaPendentesCondutor($resultado, $modo = null)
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

$nome1 = normalizarTextoPendentesCondutor($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoPendentesCondutor($_SESSION['usuario'] ?? '');
$matricula1 = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

$data = date('Y-m-d');

include "../conecta.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? null);

$sql1 = "SELECT DISTINCT idtbvistoria, datavistoria, placa, nome, vistoriador, unidade, idnextfleet
         FROM bdfrota.tbvistoria
         WHERE placa <> 'ABC1234'
           AND assinadocond = '0'
           AND nome <> ''
           AND nome <> 'LETICIA DUARTE ROSA'
           AND vistoriador <> 'LETICIA DUARTE ROSA'
         ORDER BY datavistoria DESC";

$resultado1 = executarQueryPendentesCondutor($dbLink, $sql1);

$registros = [];
$exportacaoExcel = [];

if ($resultado1) {
    while ($row1 = buscarLinhaPendentesCondutor($resultado1, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
        if (!is_array($row1)) {
            continue;
        }

        $placa = trim(normalizarTextoPendentesCondutor($row1['placa'] ?? ''));
        $datavistoria = trim((string)($row1['datavistoria'] ?? ''));
        $nometec = trim(normalizarTextoPendentesCondutor($row1['nome'] ?? ''));
        $vistoriador = trim(normalizarTextoPendentesCondutor($row1['vistoriador'] ?? ''));
        $unidade = trim(normalizarTextoPendentesCondutor($row1['unidade'] ?? ''));

        $dataFormatada = '-';
        $dataSort = '00000000000000';
        if ($datavistoria !== '' && strpos($datavistoria, '0000-00-00') !== 0) {
            try {
                $dt = new DateTime($datavistoria);
                $dataFormatada = $dt->format('d/m/Y H:i:s');
                $dataSort = $dt->format('YmdHis');
            } catch (Throwable $e) {
                $dataFormatada = $datavistoria;
            }
        }

        $registros[] = [
            'placa'       => $placa,
            'data_texto'  => $dataFormatada,
            'data_sort'   => $dataSort,
            'condutor'    => $nometec,
            'vistoriador' => $vistoriador,
            'unidade'     => $unidade,
        ];

        $exportacaoExcel[] = [
            'Relatório placa nº' => $placa,
            'Data'               => $dataFormatada,
            'Condutor'           => $nometec,
            'Vistoriador'        => $vistoriador,
            'Unidade'            => $unidade,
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
  <meta name="description" content="FFA Infraestrutura - Relatórios Pendentes de Assinatura" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Vistoria · Pendentes de Assinatura | Portal FFA</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/2.1.5/css/dataTables.dataTables.css" />
  <link href="../src/css/styles.css" rel="stylesheet" />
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
      max-width: 1320px;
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

    .table-pendentes-cond {
      font-size: 0.85rem;
    }

    .table-pendentes-cond th,
    .table-pendentes-cond td {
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
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-file-signature me-2"></i>Relatórios Pendentes de Assinatura
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Vistorias aguardando assinatura do condutor por placa, data e unidade
              </p>
            </div>
            <div>
              <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="baixarExcel()">
                <i class="fas fa-file-excel"></i>
                <span>Baixar Excel</span>
              </button>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Vistorias Pendentes
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registros) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabela1" class="table table-striped table-bordered table-hover table-pendentes-cond align-middle mb-0 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Relatório placa nº</th>
                      <th class="text-nowrap">Data</th>
                      <th class="text-nowrap">Condutor</th>
                      <th class="text-nowrap">Vistoriador</th>
                      <th class="text-nowrap">Unidade</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($registros as $item): ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap" data-order="<?= htmlspecialchars($item['data_sort'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($item['data_texto'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['condutor'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['vistoriador'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['unidade'], ENT_QUOTES, 'UTF-8') ?></td>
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

  <script src="https://code.jquery.com/jquery-3.7.1.js" crossorigin="anonymous"></script>
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/2.1.5/js/dataTables.js"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

  <script type="text/javascript">
    const DADOS_EXCEL_PENDENTES = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    $(document).ready(function () {
      new DataTable('#tabela1', {
        order: [[1, 'desc']],
        searching: true,
        info: false,
        language: {
          decimal: '',
          emptyTable: 'Nada para exibir',
          info: 'Mostrando de _START_ até _END_ de _TOTAL_ registros',
          infoEmpty: 'Exibindo página 0 de 0 de 0 registros',
          infoFiltered: '(filtrado do total de _MAX_ registros)',
          infoPostFix: '',
          thousands: '.',
          lengthMenu: 'Exibir _MENU_ registros',
          loadingRecords: 'Carregando...',
          processing: 'Processando...',
          search: 'Buscar:',
          zeroRecords: 'Nenhum resultado encontrado',
          paginate: {
            first: 'Primeira',
            last: 'Última',
            next: 'Próxima',
            previous: 'Anterior'
          },
          aria: {
            sortAscending: ': activate to sort column ascending',
            sortDescending: ': activate to sort column descending'
          }
        },
        lengthMenu: [
          [10, 50, 100, 200, -1],
          [10, 50, 100, 200, 'Todos']
        ],
        pageLength: 100
      });
    });

    function baixarExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      let worksheet;
      if (Array.isArray(DADOS_EXCEL_PENDENTES) && DADOS_EXCEL_PENDENTES.length > 0) {
        worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_PENDENTES);
      } else {
        const tabela = document.getElementById('tabela1');
        worksheet = XLSX.utils.table_to_sheet(tabela);
      }

      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Planilha1');

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const a = document.createElement('a');
      a.href = url;
      a.download = 'assinaturaspendentes.xlsx';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);

      setTimeout(function () {
        URL.revokeObjectURL(url);
      }, 1000);
    }
  </script>
</body>

</html>