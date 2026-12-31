<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

function normalizarTextoExtratoKmProj($valor)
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

function escapeSqlExtratoKmProj($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryExtratoKmProj($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaExtratoKmProj($resultado, $modo = null)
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

function buscarTodasLinhasExtratoKmProj($connRecurso, $sql)
{
    $res = executarQueryExtratoKmProj($connRecurso, $sql);
    $linhas = [];
    if ($res) {
        while ($row = buscarLinhaExtratoKmProj($res, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($row)) {
                $linhas[] = $row;
            }
        }
    }
    return $linhas;
}

$nomeSessao = normalizarTextoExtratoKmProj($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoExtratoKmProj($_SESSION['usuario'] ?? '');
$matriculaSessao = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? null);

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matriculaSessao;
$_SESSION['nome'] = $nomeSessao;
$_SESSION['usuario'] = $usuariof;

$idtbpedidostec = trim((string)($_POST['idtbpedido'] ?? ''));
$mattec = '';
$dataac = '';
$nomeTec = '';
$ccustoTec = '';
$semanasDados = [];
$segundasf = [];
$domingosf = [];
$mkmrodados = 0;
$rsrodados = 0.0;
$skmrodados3 = 0;
$exportacaoExcel = [];

if ($idtbpedidostec !== '') {
    $idEsc = escapeSqlExtratoKmProj($dbLink, $idtbpedidostec);
    $pedidoRows = buscarTodasLinhasExtratoKmProj(
        $dbLink,
        "SELECT matricula, dataaceite FROM bdfrota.tbcotaextraac WHERE id = '$idEsc' LIMIT 1"
    );
    if (!empty($pedidoRows)) {
        $mattec = trim(normalizarTextoExtratoKmProj($pedidoRows[0]['matricula'] ?? ''));
        $dataac = trim((string)($pedidoRows[0]['dataaceite'] ?? ''));
    }
}

$dataComparacao = '2023-10-02';
if ($dataac !== '' && substr($dataac, 0, 10) <= $dataComparacao) {
    echo "<script language='javascript' type='text/javascript'>alert('Só existem dados acima de 02/10/2023');window.location=\"index.php\"</script>";
    exit;
}

if ($mattec !== '') {
    $matEsc = escapeSqlExtratoKmProj($dbLink, $mattec);
    $funcRows = buscarTodasLinhasExtratoKmProj(
        $dbLink,
        "SELECT nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$matEsc' LIMIT 1"
    );
    if (!empty($funcRows)) {
        $nomeTec = trim(normalizarTextoExtratoKmProj($funcRows[0]['nome'] ?? ''));
        $ccustoTec = trim(normalizarTextoExtratoKmProj($funcRows[0]['ccusto'] ?? ''));
    }
}

if ($mattec !== '' && $dataac !== '') {
    try {
        $data_referencia = new DateTime($dataac);
        if ((int)$data_referencia->format('N') === 1) {
            $usegunda = $data_referencia->format('Y-m-d');
        } else {
            $data_referencia->modify('last monday');
            $usegunda = $data_referencia->format('Y-m-d');
        }

        $data_referenciad = new DateTime($usegunda);
        $data_referenciad->modify('next sunday');

        $segundas = [];
        $domingos = [];
        $i = 0;
        while (count($segundas) < 3) {
            $data_referenciad->modify('last monday');
            $segVal = $data_referenciad->format('Y-m-d');
            $segundas[] = $segVal;
            $segundasf[] = $data_referenciad->format('d/m/Y');

            $data_referenciad2 = new DateTime($segundas[$i]);
            $data_referenciad2->modify('next sunday');
            $domVal = $data_referenciad2->format('Y-m-d');
            $domingos[] = $domVal;
            $domingosf[] = $data_referenciad2->format('d/m/Y');

            $data_referenciad->modify('-1 day');
            $i++;
        }

        if (strpos($ccustoTec, 'CLARO') !== false) {
            $tabela = "bdfrota.tbosrotalatlong";
        } else {
            $tabela = "bdfrota.tbosrota";
        }

        $matEsc = escapeSqlExtratoKmProj($dbLink, $mattec);

        for ($idx = 0; $idx < 3; $idx++) {
            $segIniEsc = escapeSqlExtratoKmProj($dbLink, $segundas[$idx]);
            $domFimEsc = escapeSqlExtratoKmProj($dbLink, $domingos[$idx] . ' 23:59:59');

            $rowsDias = buscarTodasLinhasExtratoKmProj(
                $dbLink,
                "SELECT data
                 FROM $tabela
                 WHERE matricula = '$matEsc'
                   AND data >= '$segIniEsc'
                   AND data <= '$domFimEsc'
                 GROUP BY data
                 ORDER BY data ASC"
            );

            $skmSemana = 0;
            $linhasDia = [];

            foreach ($rowsDias as $rowDia) {
                $dataRaw = trim((string)($rowDia['data'] ?? ''));
                $partesData = explode(' ', $dataRaw);
                $datat = $partesData[0] !== '' ? $partesData[0] : $dataRaw;

                $dataDiaEsc = escapeSqlExtratoKmProj($dbLink, $dataRaw);
                $rowsKmDia = buscarTodasLinhasExtratoKmProj(
                    $dbLink,
                    "SELECT ROUND(kmsrodados, 0) AS kmsrodados
                     FROM bdfrota.tbkmrodadosdia
                     WHERE matricula = '$matEsc' AND dia = '$dataDiaEsc'
                     LIMIT 1"
                );

                $kmsrodados = 0;
                if (!empty($rowsKmDia) && is_numeric($rowsKmDia[0]['kmsrodados'] ?? null)) {
                    $kmsrodados = (int)$rowsKmDia[0]['kmsrodados'];
                }

                $skmSemana += $kmsrodados;
                $linhasDia[] = [
                    'dia' => $datat,
                    'kms' => $kmsrodados,
                ];

                $exportacaoExcel[] = [
                    'Semana'    => ($segundasf[$idx] ?? '') . ' - ' . ($domingosf[$idx] ?? ''),
                    'Matrícula' => $mattec,
                    'Nome'      => $nomeTec,
                    'Dia'       => $datat,
                    'KMs'       => $kmsrodados,
                ];
            }

            $semanasDados[] = [
                'titulo' => 'Semana ' . ($segundasf[$idx] ?? '') . ' - ' . ($domingosf[$idx] ?? ''),
                'total_label' => 'Semana ' . ($segundasf[$idx] ?? '') . ' - ' . ($domingosf[$idx] ?? '') . ' total',
                'dias'   => $linhasDia,
                'total'  => $skmSemana,
            ];
        }

        $skmrodados1 = (int)($semanasDados[0]['total'] ?? 0);
        $skmrodados2 = (int)($semanasDados[1]['total'] ?? 0);
        $skmrodados3 = (int)($semanasDados[2]['total'] ?? 0);

        $mkmrodados = (int)round(($skmrodados1 + $skmrodados2 + $skmrodados3) / 3, 0);
        $rsrodados = round(($mkmrodados / 10) * 5.62, 2);
    } catch (Throwable $e) {
        $semanasDados = [];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Extrato KM Projetado" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>Extrato KM Projetado | Portal FFA</title>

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

    .table-km-proj {
      font-size: 0.85rem;
    }

    .table-km-proj th,
    .table-km-proj td {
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
                <i class="fas fa-chart-line me-2"></i>Extrato KM Projetado
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                <?php if ($mattec !== '' || $nomeTec !== ''): ?>
                  <?= htmlspecialchars(trim($mattec . ' ' . $nomeTec), ENT_QUOTES, 'UTF-8') ?>
                  <?php if ($ccustoTec !== ''): ?>
                    · <?= htmlspecialchars($ccustoTec, ENT_QUOTES, 'UTF-8') ?>
                  <?php endif; ?>
                <?php else: ?>
                  Histórico semanal e média projetada de quilometragem
                <?php endif; ?>
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarExtratoKmProjExcel()">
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

          <!-- Semanas -->
          <?php foreach ($semanasDados as $semanaBloco): ?>
            <div class="card card-custom mb-3 mb-md-4">
              <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
                <i class="fas fa-calendar-week me-2 text-primary"></i><?= htmlspecialchars($semanaBloco['titulo'], ENT_QUOTES, 'UTF-8') ?>
              </div>
              <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                  <table class="table table-striped table-bordered table-hover table-km-proj align-middle mb-0 w-100">
                    <thead class="table-light">
                      <tr>
                        <th class="text-nowrap">Dia</th>
                        <th class="text-nowrap text-end">KMs</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($semanaBloco['dias'] as $diaItem): ?>
                        <tr>
                          <td class="text-nowrap"><?= htmlspecialchars($diaItem['dia'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap text-end"><?= htmlspecialchars((string)$diaItem['kms'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light">
                      <tr>
                        <th><?= htmlspecialchars($semanaBloco['total_label'], ENT_QUOTES, 'UTF-8') ?></th>
                        <th class="text-end"><?= htmlspecialchars((string)$semanaBloco['total'], ENT_QUOTES, 'UTF-8') ?></th>
                      </tr>
                    </tfoot>
                  </table>
                </div>
              </div>
            </div>
          <?php endforeach; ?>

          <!-- Média Projetada -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-calculator me-2 text-primary"></i>Média Projetada
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table class="table table-striped table-bordered table-hover table-km-proj align-middle mb-3 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap text-end">KM</th>
                      <th class="text-nowrap text-end">R$</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td class="text-nowrap text-end"><?= htmlspecialchars((string)$mkmrodados, ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-nowrap text-end">R$ <?= number_format($rsrodados, 2, ',', '.') ?></td>
                    </tr>
                  </tbody>
                  <?php if (!empty($segundasf) && !empty($domingosf)): ?>
                    <tfoot class="table-light">
                      <tr>
                        <th>Semana <?= htmlspecialchars((string)($segundasf[2] ?? ''), ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars((string)($domingosf[2] ?? ''), ENT_QUOTES, 'UTF-8') ?> total</th>
                        <th class="text-end"><?= htmlspecialchars((string)$skmrodados3, ENT_QUOTES, 'UTF-8') ?></th>
                      </tr>
                    </tfoot>
                  <?php endif; ?>
                </table>
              </div>
              <p class="text-danger mb-0 small">
                <b>OBS: Utilizamos o valor do combustível atual para o cálculo de média</b>
              </p>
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
    const DADOS_EXCEL_KM_PROJ = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const MATRICULA_KM_PROJ = <?= json_encode($mattec, JSON_UNESCAPED_UNICODE) ?>;

    function exportarExtratoKmProjExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      if (!Array.isArray(DADOS_EXCEL_KM_PROJ) || DADOS_EXCEL_KM_PROJ.length === 0) {
        alert('Não há dados para exportar.');
        return;
      }

      const worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_KM_PROJ);
      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Extrato KM Projetado');

      const nomeArquivo = MATRICULA_KM_PROJ
        ? ('extrato-km-projetado_' + MATRICULA_KM_PROJ + '.xlsx')
        : 'extrato-km-projetado.xlsx';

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