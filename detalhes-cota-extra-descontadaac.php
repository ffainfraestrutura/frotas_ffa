<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

function normalizarTextoCotasDescontadasAc($valor)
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

function escapeSqlCotasDescontadasAc($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryCotasDescontadasAc($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaCotasDescontadasAc($resultado, $modo = null)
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

function buscarTodasLinhasCotasDescontadasAc($connRecurso, $sql)
{
    $res = executarQueryCotasDescontadasAc($connRecurso, $sql);
    $linhas = [];
    if ($res) {
        while ($row = buscarLinhaCotasDescontadasAc($res, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($row)) {
                $linhas[] = $row;
            }
        }
    }
    return $linhas;
}

$nome = normalizarTextoCotasDescontadasAc($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoCotasDescontadasAc($_SESSION['usuario'] ?? '');
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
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
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$inicioPost = isset($_POST['inicio']) ? trim((string)$_POST['inicio']) : '';
$fimPost = isset($_POST['fim']) ? trim((string)$_POST['fim']) : '';

$hoje = time();
$diaSemana = (int)date('N', $hoje);
$inicioSemana = date('Y-m-d', strtotime('-' . ($diaSemana - 1) . ' days', $hoje));
$fimSemana = date('Y-m-d', strtotime('+' . (7 - $diaSemana) . ' days', $hoje));

function dataFiltroValidaCotasAc($data)
{
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) && strtotime($data) !== false;
}

if (dataFiltroValidaCotasAc($inicioPost) && dataFiltroValidaCotasAc($fimPost)) {
    $inicio = $inicioPost;
    $fim = $fimPost;
} else {
    $inicio = $inicioSemana;
    $fim = $fimSemana;
}

if (strtotime($inicio) > strtotime($fim)) {
    $dataAuxiliar = $inicio;
    $inicio = $fim;
    $fim = $dataAuxiliar;
}

$inicioExibicao = date('d/m/Y', strtotime($inicio));
$fimExibicao = date('d/m/Y', strtotime($fim));

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? null);
$inicioEsc = escapeSqlCotasDescontadasAc($dbLink, $inicio);
$fimEsc = escapeSqlCotasDescontadasAc($dbLink, $fim);

$sql = "SELECT
            ce.matricula,
            ce.valdesc,
            ce.idpedidotec,
            ce.actec,
            ce.dataac,
            ped.valor AS valorpedido,
            carro.ds_placa AS placa,
            func.nome AS nometec,
            func.ccusto AS ccusto,
            (
                SELECT sup.nome
                FROM bdcorp.tbusuario sup
                WHERE sup.idtbsupervisor = utec.idtbsupervisor
                LIMIT 1
            ) AS nomesup
        FROM bdfrota.tbcotaextraindevida ce
        LEFT JOIN bdfrota.tbpedidostec ped ON ped.idtbpedidostec = ce.idpedidotec
        LEFT JOIN bdfrota.tbcarrosxcolaborador carro ON carro.id_colaborador = ce.matricula
        LEFT JOIN bdcorp.tbfuncionario func ON func.matricula = ce.matricula
        LEFT JOIN bdcorp.tbusuario utec ON utec.matricula = ce.matricula
        WHERE ce.actec = 1
          AND DATE(COALESCE(
              STR_TO_DATE(ce.dataac, '%Y-%m-%d %H:%i:%s'),
              STR_TO_DATE(ce.dataac, '%d/%m/%Y %H:%i:%s')
          )) BETWEEN '$inicioEsc' AND '$fimEsc'
        ORDER BY DATE(COALESCE(
            STR_TO_DATE(ce.dataac, '%Y-%m-%d %H:%i:%s'),
            STR_TO_DATE(ce.dataac, '%d/%m/%Y %H:%i:%s')
        )) DESC";

$rows = buscarTodasLinhasCotasDescontadasAc($dbLink, $sql);
$registros = [];
$exportacaoExcel = [];

foreach ($rows as $row) {
    $mattec = trim(normalizarTextoCotasDescontadasAc($row['matricula'] ?? ''));
    $valdesc = trim((string)($row['valdesc'] ?? ''));
    $valorpedido = trim((string)($row['valorpedido'] ?? ''));
    $placa = trim(normalizarTextoCotasDescontadasAc($row['placa'] ?? ''));
    $nometec = trim(normalizarTextoCotasDescontadasAc($row['nometec'] ?? ''));
    $ccusto = trim(normalizarTextoCotasDescontadasAc($row['ccusto'] ?? ''));
    $nomesup = trim(normalizarTextoCotasDescontadasAc($row['nomesup'] ?? ''));
    $dataac = trim((string)($row['dataac'] ?? ''));

    $dataaceitef = '';
    if ($dataac !== '') {
        $dataaceiteObj = date_create($dataac);
        if ($dataaceiteObj) {
            $dataaceitef = date_format($dataaceiteObj, 'd/m/Y H:i:s');
        }
    }

    $registros[] = [
        'matricula'    => $mattec,
        'nome'         => $nometec,
        'ccusto'       => $ccusto,
        'placa'        => $placa,
        'supervisor'   => $nomesup,
        'valor_pedido' => $valorpedido,
        'valor_desc'   => $valdesc,
        'data_hora'    => $dataaceitef,
    ];

    $exportacaoExcel[] = [
        'Matricula'        => $mattec,
        'Nome'             => $nometec,
        'Centro de Custo'  => $ccusto,
        'Placa'            => $placa,
        'Supervisor'       => $nomesup,
        'Valor Pedido'     => $valorpedido,
        'Valor Descontado' => $valdesc,
        'Data'             => $dataaceitef,
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Cotas Extra Indevidas Aceitas" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>Cotas Extra Indevidas Aceitas | Portal FFA</title>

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
      max-width: 1420px;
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

    .table-cotas-ac {
      font-size: 0.83rem;
    }

    .table-cotas-ac th,
    .table-cotas-ac td {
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
                <i class="fas fa-file-invoice-dollar me-2"></i>Relatório Cotas Extra Indevidas Aceitas
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Período aceito: <?= htmlspecialchars($inicioExibicao, ENT_QUOTES, 'UTF-8') ?> a <?= htmlspecialchars($fimExibicao, ENT_QUOTES, 'UTF-8') ?>
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarCotasDescontadasAcExcel()">
                  <i class="fas fa-file-excel"></i>
                  <span>Exportar Excel</span>
                </button>
              <?php endif; ?>
              <a href="./dashboard.php" class="btn btn-light mobile-touch-btn px-4">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Voltar para Dashboard</span>
              </a>
            </div>
          </div>

          <!-- Card Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Selecione o Período
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="" method="post" autocomplete="off" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="inicio">
                    Início <span class="text-danger">*</span>
                  </label>
                  <input
                    class="form-control mobile-touch-input"
                    type="date"
                    name="inicio"
                    id="inicio"
                    value="<?= htmlspecialchars($inicio, ENT_QUOTES, 'UTF-8') ?>"
                    required
                    autocomplete="off"
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="fim">
                    Fim <span class="text-danger">*</span>
                  </label>
                  <input
                    class="form-control mobile-touch-input"
                    type="date"
                    name="fim"
                    id="fim"
                    value="<?= htmlspecialchars($fim, ENT_QUOTES, 'UTF-8') ?>"
                    required
                    autocomplete="off"
                  />
                </div>

                <div class="col-12 col-md-4">
                  <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                    <i class="fas fa-check"></i>
                    <span>Confirmar</span>
                  </button>
                </div>
              </form>

              <div class="alert alert-info mt-3 mb-0 py-2 px-3 small" role="alert">
                <i class="fa-solid fa-filter me-1"></i>
                Filtro aplicado: registros aceitos entre <?= htmlspecialchars($inicioExibicao, ENT_QUOTES, 'UTF-8') ?> e <?= htmlspecialchars($fimExibicao, ENT_QUOTES, 'UTF-8') ?>.
              </div>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Cotas Extra Indevidas Aceitas
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registros) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-striped table-bordered table-hover table-cotas-ac align-middle mb-3 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matricula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Centro de Custo</th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Supervisor</th>
                      <th class="text-nowrap text-end">Valor Pedido</th>
                      <th class="text-nowrap text-end">Valor Descontado</th>
                      <th class="text-nowrap">Data</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($registros as $item): ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($item['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['supervisor'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-end"><?= htmlspecialchars($item['valor_pedido'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-end"><?= htmlspecialchars($item['valor_desc'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['data_hora'], ENT_QUOTES, 'UTF-8') ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <form action="./control/gerarexcel-detalhes-cota-extra-descontadaac.php" method="post" class="mt-3">
                <input type="hidden" name="diai" value="<?= htmlspecialchars($inicio, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="diaf" value="<?= htmlspecialchars($fim, ENT_QUOTES, 'UTF-8') ?>" />
                <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                  <i class="fas fa-file-excel"></i>
                  <span>GERAR EXCEL</span>
                </button>
              </form>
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

  <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
  <script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>
  <script src="src/js/datatables-simple-demo.js"></script>

  <script type="text/javascript">
    const DADOS_EXCEL_COTAS_AC = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const PERIODO_COTAS_AC = <?= json_encode($inicio . '_a_' . $fim, JSON_UNESCAPED_UNICODE) ?>;

    function exportarCotasDescontadasAcExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      if (!Array.isArray(DADOS_EXCEL_COTAS_AC) || DADOS_EXCEL_COTAS_AC.length === 0) {
        alert('Não há dados para exportar.');
        return;
      }

      const worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_COTAS_AC);
      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Cotas Extra Aceitas');

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const link = document.createElement('a');
      link.href = url;
      link.download = 'cotas-extra-indevidas-aceitas_' + PERIODO_COTAS_AC + '.xlsx';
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