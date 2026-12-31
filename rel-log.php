<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

function normalizarTextoRelLog($valor)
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

function buscarLinhaRelLog($resultado, $modo = null)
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

$nome = normalizarTextoRelLog($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoRelLog($_SESSION['usuario'] ?? '');
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$hojeData = date('Y-m-d', strtotime('today'));
$diaSemanaNum = (int)date('N', strtotime($hojeData));

if ($diaSemanaNum === 7) {
    $segunda = date('Y-m-d', strtotime('last monday', strtotime($hojeData)));
    $domingo = $hojeData;
} elseif ($diaSemanaNum === 1) {
    $segunda = $hojeData;
    $domingo = date('Y-m-d', strtotime('next sunday', strtotime($hojeData)));
} else {
    $segunda = date('Y-m-d', strtotime('last monday', strtotime($hojeData)));
    $domingo = date('Y-m-d', strtotime('next sunday', strtotime($hojeData)));
}

$dataInicialfi = (isset($_POST['datai']) && trim((string)$_POST['datai']) !== '')
    ? trim((string)$_POST['datai'])
    : $segunda;
$dataFinalfi = (isset($_POST['dataf']) && trim((string)$_POST['dataf']) !== '')
    ? trim((string)$_POST['dataf'])
    : $domingo;

$acaofi = isset($_POST['acao']) ? trim((string)$_POST['acao']) : '';
$matriculafi = isset($_POST['matricula']) ? trim((string)$_POST['matricula']) : '';
$matautorfi = isset($_POST['mat_autor']) ? trim((string)$_POST['mat_autor']) : '';
$placafi = isset($_POST['placa']) ? trim((string)$_POST['placa']) : '';
$tipofi = isset($_POST['tipo']) ? trim((string)$_POST['tipo']) : '';

include "conecta.php";
include_once "./func/log.php";
include_once "./func/rel-log-query.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $conexao ?? ($con ?? ($conn ?? null));

$registros = [];
$exportacaoExcel = [];

if ($dataInicialfi !== '' && $dataFinalfi !== '') {
    $resultado = montarConsultaRelatorioLog($dbLink, [
        'datai'     => $dataInicialfi,
        'dataf'     => $dataFinalfi,
        'acao'      => $acaofi,
        'matricula' => $matriculafi,
        'mat_autor' => $matautorfi,
        'placa'     => $placafi,
        'tipo'      => $tipofi,
    ]);

    if ($resultado === false) {
        die(app_db_error($dbLink));
    }

    while ($row = buscarLinhaRelLog($resultado)) {
        if (!is_array($row)) {
            continue;
        }
        $acao = trim(normalizarTextoRelLog($row[0] ?? ''));
        $data_e_hora = trim((string)($row[1] ?? ''));
        $matricula1 = trim(normalizarTextoRelLog($row[2] ?? ''));
        $mat_autor = trim(normalizarTextoRelLog($row[3] ?? ''));
        $valor = trim(normalizarTextoRelLog($row[4] ?? ''));
        $nome1 = trim(normalizarTextoRelLog($row[5] ?? ''));
        $nome2 = trim(normalizarTextoRelLog($row[6] ?? ''));

        $registros[] = [
            'mat_autor'    => $mat_autor,
            'nome_atuante' => $nome2,
            'acao'         => $acao,
            'valor'        => $valor,
            'matricula1'   => $matricula1,
            'nome_func'    => $nome1,
            'data_e_hora'  => $data_e_hora,
        ];

        $exportacaoExcel[] = [
            'Matricula Atuante'    => $mat_autor,
            'Nome Atuante'         => $nome2,
            'Ação'                 => $acao,
            'valor'                => $valor,
            'Matricula Funcionário' => $matricula1,
            'Nome Funcionário'     => $nome1,
            'Data e hora'          => $data_e_hora,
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
  <meta name="description" content="FFA Infraestrutura - Relatório de Log" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>RELATÓRIO DE LOG | Portal FFA</title>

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

    .table-rel-log {
      font-size: 0.83rem;
    }

    .table-rel-log th,
    .table-rel-log td {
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
                <i class="fas fa-clipboard-list me-2"></i>Relatório LOG
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Auditoria de ações, alterações e registros por período
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarRelLogExcel()">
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
              <i class="fas fa-filter me-2 text-primary"></i>Selecione o Período e Filtros
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="./rel-log.php" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="exampleInputDate1">
                    Data Inicial <span class="text-danger">*</span>
                  </label>
                  <input
                    type="date"
                    class="form-control mobile-touch-input"
                    id="exampleInputDate1"
                    name="datai"
                    value="<?= htmlspecialchars($dataInicialfi, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="exampleInputDate2">
                    Data Final <span class="text-danger">*</span>
                  </label>
                  <input
                    type="date"
                    class="form-control mobile-touch-input"
                    id="exampleInputDate2"
                    name="dataf"
                    value="<?= htmlspecialchars($dataFinalfi, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="matricula">Matrícula</label>
                  <input
                    type="text"
                    class="form-control mobile-touch-input"
                    id="matricula"
                    name="matricula"
                    placeholder="Digite a matrícula"
                    value="<?= htmlspecialchars($matriculafi, ENT_QUOTES, 'UTF-8') ?>"
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="mat_autor">Matrícula Autor</label>
                  <input
                    type="text"
                    class="form-control mobile-touch-input"
                    id="mat_autor"
                    name="mat_autor"
                    placeholder="Digite a matrícula do autor"
                    value="<?= htmlspecialchars($matautorfi, ENT_QUOTES, 'UTF-8') ?>"
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="placa">Placa</label>
                  <input
                    type="text"
                    class="form-control mobile-touch-input"
                    id="placa"
                    name="placa"
                    placeholder="Digite a placa"
                    value="<?= htmlspecialchars($placafi, ENT_QUOTES, 'UTF-8') ?>"
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="acao">Ação</label>
                  <input
                    type="text"
                    class="form-control mobile-touch-input"
                    id="acao"
                    name="acao"
                    placeholder="Digite a ação"
                    value="<?= htmlspecialchars($acaofi, ENT_QUOTES, 'UTF-8') ?>"
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="tipo">Tipo</label>
                  <select class="form-select mobile-touch-input" id="tipo" name="tipo">
                    <option value="">Todos</option>
                    <option value="atualizou" <?= ($tipofi === 'atualizou') ? 'selected' : '' ?>>atualizou</option>
                    <option value="cadastro" <?= ($tipofi === 'cadastro') ? 'selected' : '' ?>>cadastro</option>
                    <option value="chamado" <?= ($tipofi === 'chamado') ? 'selected' : '' ?>>chamado</option>
                    <option value="checklist" <?= ($tipofi === 'checklist') ? 'selected' : '' ?>>checklist</option>
                    <option value="checklist-manual" <?= ($tipofi === 'checklist-manual') ? 'selected' : '' ?>>checklist-manual</option>
                    <option value="checklistp1" <?= ($tipofi === 'checklistp1') ? 'selected' : '' ?>>checklistp1</option>
                    <option value="checklistp1mc" <?= ($tipofi === 'checklistp1mc') ? 'selected' : '' ?>>checklistp1mc</option>
                    <option value="checklistp2" <?= ($tipofi === 'checklistp2') ? 'selected' : '' ?>>checklistp2</option>
                    <option value="edição" <?= ($tipofi === 'edição') ? 'selected' : '' ?>>edição</option>
                    <option value="multa" <?= ($tipofi === 'multa') ? 'selected' : '' ?>>multa</option>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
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
                <i class="fas fa-table me-2 text-primary"></i>Registros de Log
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registros) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-striped table-bordered table-hover table-rel-log align-middle mb-3 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matricula Atuante</th>
                      <th class="text-nowrap">Nome Atuante</th>
                      <th class="text-nowrap">Ação</th>
                      <th class="text-nowrap">valor</th>
                      <th class="text-nowrap">Matricula Funcionário</th>
                      <th class="text-nowrap">Nome Funcionário</th>
                      <th class="text-nowrap">Data e hora</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if ($dataInicialfi === '' || $dataFinalfi === ''): ?>
                      <tr>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                        <td>Sem Dados</td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($registros as $item): ?>
                        <tr>
                          <td class="text-nowrap"><?= htmlspecialchars($item['mat_autor'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['nome_atuante'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($item['acao'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($item['valor'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['matricula1'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['nome_func'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($item['data_e_hora'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>

              <form action="./control/gerarexcellog.php" method="post" class="mt-3">
                <input type="hidden" name="datai" value="<?= htmlspecialchars($dataInicialfi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="dataf" value="<?= htmlspecialchars($dataFinalfi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="matricula" value="<?= htmlspecialchars($matriculafi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="mat_autor" value="<?= htmlspecialchars($matautorfi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="placa" value="<?= htmlspecialchars($placafi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="acao" value="<?= htmlspecialchars($acaofi, ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipofi, ENT_QUOTES, 'UTF-8') ?>" />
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

  <script>
    const DADOS_EXCEL_REL_LOG = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const PERIODO_REL_LOG = <?= json_encode($dataInicialfi . '_a_' . $dataFinalfi, JSON_UNESCAPED_UNICODE) ?>;

    function exportarRelLogExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      if (!Array.isArray(DADOS_EXCEL_REL_LOG) || DADOS_EXCEL_REL_LOG.length === 0) {
        alert('Não há dados para exportar.');
        return;
      }

      const worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_REL_LOG);
      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Relatório LOG');

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const link = document.createElement('a');
      link.href = url;
      link.download = 'relatorio-log_' + PERIODO_REL_LOG + '.xlsx';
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