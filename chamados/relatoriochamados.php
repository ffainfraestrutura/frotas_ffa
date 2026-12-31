<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nomeUsuario = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipoUsuario = $_SESSION['tipo'] ?? '';

if ($perfil === null || (string)$perfil === '') {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
}

if (!in_array((string)$perfil, ['4', '5', '6', '10'], true)) {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nomeUsuario;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipoUsuario;

include_once "../func/log.php";
include "conecta.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoRelChamados($valor)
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

function escapeSqlRelChamados($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryRelChamados($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaRelChamados($resultado, $modo = null)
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

function validarDataRelChamados($dataStr)
{
    $limpa = trim((string)$dataStr);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $limpa)) {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $limpa);
    if (!$dt || $dt->format('Y-m-d') !== $limpa) {
        return '';
    }
    return $dt->format('Y-m-d');
}

$comAcentos = ['à', 'á', 'â', 'ã', 'ä', 'å', 'ç', 'è', 'é', 'ê', 'ë', 'ì', 'í', 'î', 'ï', 'ñ', 'ò', 'ó', 'ô', 'õ', 'ö', 'ù', 'ü', 'ú', 'ÿ', 'À', 'Á', 'Â', 'Ã', 'Ä', 'Å', 'Ç', 'È', 'É', 'Ê', 'Ë', 'Ì', 'Í', 'Î', 'Ï', 'Ñ', 'Ò', 'Ó', 'Ô', 'Õ', 'Ö', 'Ù', 'Ü', 'Ú'];
$semAcentos = ['a', 'a', 'a', 'a', 'a', 'a', 'c', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'n', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'y', 'A', 'A', 'A', 'A', 'A', 'A', 'C', 'E', 'E', 'E', 'E', 'I', 'I', 'I', 'I', 'N', 'O', 'O', 'O', 'O', 'O', 'U', 'U', 'U'];

$dbLink = $con ?? ($conn ?? null);

$autor = isset($_POST['autor']) ? trim((string)$_POST['autor']) : '';
$ccusto1 = isset($_POST['ccusto1']) ? trim((string)$_POST['ccusto1']) : '';
$status = isset($_POST['status']) && trim((string)$_POST['status']) !== '' ? trim((string)$_POST['status']) : '%%';
$status2 = $status;

$dataiRaw = isset($_POST['datai']) ? trim((string)$_POST['datai']) : '';
$datafRaw = isset($_POST['dataf']) ? trim((string)$_POST['dataf']) : '';

$datai = validarDataRelChamados($dataiRaw);
$dataf = validarDataRelChamados($datafRaw);

if ($datai === '' || $dataf === '') {
    $datai = date('Y-m-d');
    $dataf = date('Y-m-d');
}

$ccusto2 = trim(str_replace($comAcentos, $semAcentos, normalizarTextoRelChamados($ccusto1)));
$datafMaisUm = date('Y-m-d', strtotime($dataf . ' +1 day'));

$statusOpcoes = [];
$resStatus = executarQueryRelChamados($dbLink, "SELECT * FROM bdfrota.tbastatuscham");
if ($resStatus) {
    while ($row2 = buscarLinhaRelChamados($resStatus, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
        if (!is_array($row2)) {
            continue;
        }
        $idSt = trim((string)($row2['idtbstatuscham'] ?? ''));
        $descSt = trim(normalizarTextoRelChamados($row2['status'] ?? ''));
        if ($idSt !== '') {
            $statusOpcoes[] = ['id' => $idSt, 'nome' => $descSt];
        }
    }
}

$ccustoOpcoes = [];
$resCcusto = executarQueryRelChamados($dbLink, "SELECT DISTINCT ccusto FROM bdfrota.tbchamados WHERE matricula <> '003535' ORDER BY ccusto");
if ($resCcusto) {
    while ($row3 = buscarLinhaRelChamados($resCcusto, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
        if (!is_array($row3)) {
            continue;
        }
        $ccVal = trim(normalizarTextoRelChamados($row3['ccusto'] ?? ''));
        if ($ccVal !== '') {
            $ccustoOpcoes[] = $ccVal;
        }
    }
}

$autoresOpcoes = [];
$resAutores = executarQueryRelChamados($dbLink, "SELECT DISTINCT nome FROM bdfrota.tbchamados WHERE nome <> '' AND nome IS NOT NULL ORDER BY nome");
if ($resAutores) {
    while ($row4 = buscarLinhaRelChamados($resAutores, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
        if (!is_array($row4)) {
            continue;
        }
        $nomeAut = trim(normalizarTextoRelChamados($row4['nome'] ?? ''));
        if ($nomeAut !== '') {
            $autoresOpcoes[] = $nomeAut;
        }
    }
}

$diaiEsc = escapeSqlRelChamados($dbLink, $datai);
$datafMaisUmEsc = escapeSqlRelChamados($dbLink, $datafMaisUm);
$statusEsc = escapeSqlRelChamados($dbLink, $status);

$sql = "SELECT *
        FROM bdfrota.tbchamados
        WHERE data_abert BETWEEN '$diaiEsc' AND '$datafMaisUmEsc'
          AND status LIKE '$statusEsc'";

if ($ccusto1 !== '') {
    $ccusto2Esc = escapeSqlRelChamados($dbLink, $ccusto2);
    $sql .= " AND ccusto = '$ccusto2Esc'";
}

if ($autor !== '') {
    $autorEsc = escapeSqlRelChamados($dbLink, $autor);
    $sql .= " AND nome = '$autorEsc'";
}

$chamadosLinhas = [];
$resultado = executarQueryRelChamados($dbLink, $sql);
if ($resultado) {
    while ($row = buscarLinhaRelChamados($resultado, defined('PDO::FETCH_BOTH') ? PDO::FETCH_BOTH : null)) {
        if (!is_array($row)) {
            continue;
        }

        $numero = (string)($row['idtbchamados'] ?? ($row[0] ?? ''));
        $ccustoRow = trim(normalizarTextoRelChamados($row['ccusto'] ?? ''));
        $tipodechamado = trim(normalizarTextoRelChamados($row['tipodechamado'] ?? ''));
        $tiposinistro = trim(normalizarTextoRelChamados($row['tiposinistro'] ?? ''));
        $tipomanuprev = trim(normalizarTextoRelChamados($row['tipomanuprev'] ?? ''));
        $tipomanucor = trim(normalizarTextoRelChamados($row['tipomanucor'] ?? ''));
        $enderecogRow = trim(normalizarTextoRelChamados($row['enderecog'] ?? ''));
        $dataAbertRaw = trim((string)($row['data_abert'] ?? ''));
        $dataFechRaw = trim((string)($row['data_fech'] ?? ''));
        $statusRow = (string)($row['status'] ?? '');

        $dataAbertFormatada = '-';
        if ($dataAbertRaw !== '' && strpos($dataAbertRaw, '0000-00-00') !== 0) {
            try {
                $dtA = new DateTime($dataAbertRaw);
                $dataAbertFormatada = $dtA->format('d/m/Y');
            } catch (Throwable $e) {
                $dataAbertFormatada = $dataAbertRaw;
            }
        }

        if ($dataFechRaw !== '' && $dataFechRaw !== '0000-00-00 00:00:00' && strpos($dataFechRaw, '0000-00-00') !== 0) {
            try {
                $dtF = new DateTime($dataFechRaw);
                $dataFechFormatada = $dtF->format('d/m/Y');
            } catch (Throwable $e) {
                $dataFechFormatada = '00/00/0000';
            }
        } else {
            $dataFechFormatada = '00/00/0000';
        }

        if ($tipodechamado === 'Comunicado de Sinistro') {
            $tipoProblema = $tiposinistro;
        } elseif ($tipodechamado === 'Solicitação de Manutenção Preventiva') {
            $tipoProblema = $tipomanuprev;
        } elseif ($tipodechamado === 'Solicitação de Manutenção Corretiva') {
            $tipoProblema = $tipomanucor;
        } elseif ($tipodechamado === 'Solicitação de Guincho') {
            $tipoProblema = $enderecogRow;
        } else {
            $tipoProblema = '';
        }

        if ($statusRow === '1') {
            $statusf = 'Aberto';
        } elseif ($statusRow === '2') {
            $statusf = 'Fechado';
        } elseif ($statusRow === '3') {
            $statusf = 'Agendado';
        } elseif ($statusRow === '4') {
            $statusf = 'Cancelado';
        } else {
            $statusf = $statusRow !== '' ? $statusRow : '-';
        }

        $chamadosLinhas[] = [
            'numero'     => $numero,
            'data_abert' => $dataAbertFormatada,
            'data_fech'  => $dataFechFormatada,
            'categoria'  => $tipodechamado,
            'problema'   => $tipoProblema,
            'ccusto'     => $ccustoRow,
            'status'     => $statusf,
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
  <meta name="description" content="FFA Infraestrutura - Relatório de Chamados" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Rel Chamados Frota | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css" />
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
      max-width: 1440px;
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

    .table-rel-chamados {
      font-size: 0.84rem;
    }

    .table-rel-chamados th,
    .table-rel-chamados td {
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
                <i class="fas fa-file-alt me-2"></i>Relatório de Chamados
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulta filtrada de chamados por período, status, centro de custo e autor
              </p>
            </div>
          </div>

          <!-- Card Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Filtros do Relatório
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="./relatoriochamados.php" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="datai">
                    Data inicial <span class="text-danger">*</span>
                  </label>
                  <input
                    class="form-control mobile-touch-input"
                    type="date"
                    id="datai"
                    name="datai"
                    value="<?= htmlspecialchars($datai, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="dataf">
                    Data final <span class="text-danger">*</span>
                  </label>
                  <input
                    class="form-control mobile-touch-input"
                    type="date"
                    id="dataf"
                    name="dataf"
                    value="<?= htmlspecialchars($dataf, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="status">
                    Status <span class="text-danger">*</span>
                  </label>
                  <select name="status" id="status" class="form-select mobile-touch-input" required>
                    <option value="">Selecione...</option>
                    <option value="%%" <?= ($status === '%%') ? 'selected' : '' ?>>TODOS</option>
                    <?php foreach ($statusOpcoes as $stOpt): ?>
                      <?php $selSt = ($status === $stOpt['id']) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($stOpt['id'], ENT_QUOTES, 'UTF-8') ?>" <?= $selSt ?>>
                        <?= htmlspecialchars($stOpt['nome'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="ccusto1">Centro de custo</label>
                  <select class="form-select mobile-touch-input" name="ccusto1" id="ccusto1">
                    <option value="">Selecione...</option>
                    <?php foreach ($ccustoOpcoes as $ccOpt): ?>
                      <?php $selCc = ($ccusto1 !== '' && $ccusto1 === $ccOpt) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($ccOpt, ENT_QUOTES, 'UTF-8') ?>" <?= $selCc ?>>
                        <?= htmlspecialchars($ccOpt, ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-6">
                  <label class="form-label" for="autor">Autor do chamado</label>
                  <select class="form-select mobile-touch-input" name="autor" id="autor">
                    <option value="">Selecione...</option>
                    <?php foreach ($autoresOpcoes as $autOpt): ?>
                      <?php $selAut = ($autor !== '' && $autor === $autOpt) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($autOpt, ENT_QUOTES, 'UTF-8') ?>" <?= $selAut ?>>
                        <?= htmlspecialchars($autOpt, ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-6 d-flex flex-column flex-sm-row gap-2">
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-filter"></i>
                    <span>Filtrar</span>
                  </button>
                  <button type="button" onclick="exportExcel()" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-file-excel"></i>
                    <span>Gerar Excel da Página</span>
                  </button>
                </div>

                <div class="col-12">
                  <p class="small text-danger mb-0">* Campos obrigatórios.</p>
                </div>
              </form>
            </div>
          </div>

          <!-- Card Tabela e Exportação -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Resultados do Relatório
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($chamadosLinhas) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabela1" class="table table-striped table-bordered table-hover table-rel-chamados align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Nº</th>
                      <th class="text-nowrap">Data de abertura</th>
                      <th class="text-nowrap">Data de fechamento</th>
                      <th class="text-nowrap">Categoria</th>
                      <th class="text-nowrap">Problema</th>
                      <th class="text-nowrap">Centro de custo</th>
                      <th class="text-nowrap">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($chamadosLinhas as $item): ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($item['numero'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['data_abert'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['data_fech'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['categoria'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($item['problema'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <div class="mt-4">
                <form action="./control/gerarexcel.php" method="post">
                  <input type="hidden" name="datai1" value="<?= htmlspecialchars($datai, ENT_QUOTES, 'UTF-8') ?>" />
                  <input type="hidden" name="dataf1" value="<?= htmlspecialchars($datafMaisUm, ENT_QUOTES, 'UTF-8') ?>" />
                  <input type="hidden" name="autor1" value="<?= htmlspecialchars($autor, ENT_QUOTES, 'UTF-8') ?>" />
                  <input type="hidden" name="ccusto2" value="<?= htmlspecialchars($ccusto1, ENT_QUOTES, 'UTF-8') ?>" />
                  <input type="hidden" name="status2" value="<?= htmlspecialchars($status2, ENT_QUOTES, 'UTF-8') ?>" />
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-file-excel"></i>
                    <span>Gerar Excel Completo</span>
                  </button>
                </form>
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

  <script type="text/javascript" src="https://code.jquery.com/jquery-3.5.1.js"></script>
  <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>
  <script src="https://cdn.datatables.net/plug-ins/1.10.12/sorting/date-eu.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>
  <script src="../src/js/scripts.js"></script>

  <script type="text/javascript">
    $(document).ready(function () {
      $('#tabela1').DataTable({
        columns: [
          null,
          { type: 'date-eu' },
          { type: 'date-eu' },
          null,
          null,
          null,
          null
        ],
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
          }
        }
      });
    });

    function exportExcel() {
      const tableOriginal = document.getElementById('tabela1');
      if (!tableOriginal) {
        return;
      }

      if (typeof XLSX !== 'undefined') {
        const wb = XLSX.utils.table_to_book(tableOriginal, { sheet: 'Relatorio' });
        XLSX.writeFile(wb, 'Relatorio_Chamados_Pagina.xlsx');
        return;
      }

      const tableClone = tableOriginal.cloneNode(true);
      tableClone.querySelectorAll('.d-none').forEach(function (el) {
        el.classList.remove('d-none');
      });
      const blob = new Blob(['\ufeff', tableClone.outerHTML], { type: 'application/vnd.ms-excel' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = 'Relatorio_Geral.xls';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      URL.revokeObjectURL(url);
    }
  </script>
</body>

</html>