<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

function normalizarTextoKmsSemanais($valor)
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

function escapeSqlKmsSemanais($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryKmsSemanais($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaKmsSemanais($resultado, $modo = null)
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

function buscarTodasLinhasKmsSemanais($connRecurso, $sql)
{
    $res = executarQueryKmsSemanais($connRecurso, $sql);
    $linhas = [];
    if ($res) {
        while ($row = buscarLinhaKmsSemanais($res, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($row)) {
                $linhas[] = $row;
            }
        }
    }
    return $linhas;
}

$nome = normalizarTextoKmsSemanais($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoKmsSemanais($_SESSION['usuario'] ?? '');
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

$idsupFiltro = trim((string)($_POST['idtbsup'] ?? ''));
$idcoordFiltro = trim((string)($_POST['coordenador'] ?? ''));

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? null);

$coordenadoresRows = buscarTodasLinhasKmsSemanais(
    $dbLink,
    "SELECT DISTINCT a.idtbcoordenador, b.nome
     FROM bdcorp.tbcoord a
     JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
     ORDER BY b.nome ASC"
);

$supervisoresRows = buscarTodasLinhasKmsSemanais(
    $dbLink,
    "SELECT DISTINCT a.matricula, c.idtbcoordenador, b.nome, a.idtbsupervisor, b.ccusto
     FROM bdcorp.tbsupervisor a
     JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
     JOIN bdcorp.tbcoord c ON a.idtbcoordenador = c.idtbcoordenador
     ORDER BY b.nome ASC"
);

$opcoesCoord = [];
$mapaIdxCoord = [];
$idxC = 0;
foreach ($coordenadoresRows as $rc) {
    $idC = trim((string)($rc['idtbcoordenador'] ?? ''));
    $nomeC = trim(normalizarTextoKmsSemanais($rc['nome'] ?? ''));
    if ($idC !== '') {
        if (!isset($mapaIdxCoord[$idC])) {
            $mapaIdxCoord[$idC] = $idxC;
            $idxC++;
        }
        $opcoesCoord[] = [
            'id'        => $idC,
            'nome'      => $nomeC,
            'dom_id'    => 'coord-' . $mapaIdxCoord[$idC],
        ];
    }
}

$opcoesSup = [];
$mapaIdxSup = [];
$idxS = 0;
foreach ($supervisoresRows as $rs) {
    $matS = trim((string)($rs['matricula'] ?? ''));
    $idC = trim((string)($rs['idtbcoordenador'] ?? ''));
    $nomeS = trim(normalizarTextoKmsSemanais($rs['nome'] ?? ''));
    $idSupF = trim((string)($rs['idtbsupervisor'] ?? ''));
    if ($idSupF !== '') {
        if (!isset($mapaIdxSup[$matS])) {
            $mapaIdxSup[$matS] = $idxS;
            $idxS++;
        }
        $prefixoCoord = $mapaIdxCoord[$idC] ?? 0;
        $domIdSup = $prefixoCoord . '-' . $mapaIdxSup[$matS];
        $opcoesSup[] = [
            'id'     => $idSupF,
            'nome'   => $nomeS,
            'dom_id' => $domIdSup,
        ];
    }
}

$registros = [];
$exportacaoExcel = [];

if ($idsupFiltro !== '' || $idcoordFiltro !== '') {
    $sqlBase = "SELECT matricula,
                       nome,
                       ccusto,
                       CONCAT(endereco, ', ', numres, ' - ', cidade, ' - ', estado) AS endereco,
                       CONCAT(REPLACE(latitude, ',', '.'), ', ', REPLACE(longitude, ',', '.')) AS latlong
                FROM bdcorp.tbfuncionario
                WHERE LOWER(TRIM(status)) <> 'demitido'";

    if ($idsupFiltro === 'td' || $idcoordFiltro === 'td') {
        $sqlFunc = $sqlBase . " AND matricula IN (
            SELECT matricula
            FROM bdcorp.tbusuario
            WHERE perfil = '0'
              AND idtbsupervisor IS NOT NULL
              AND idtbsupervisor <> '0'
        )";
    } elseif ($idsupFiltro !== '') {
        $idSupEsc = escapeSqlKmsSemanais($dbLink, $idsupFiltro);
        $sqlFunc = $sqlBase . " AND matricula IN (
            SELECT matricula
            FROM bdcorp.tbusuario
            WHERE perfil = '0'
              AND idtbsupervisor = '$idSupEsc'
        )";
    } else {
        $idCoordEsc = escapeSqlKmsSemanais($dbLink, $idcoordFiltro);
        $sqlFunc = $sqlBase . " AND matricula IN (
            SELECT tu.matricula
            FROM bdcorp.tbusuario tu
            JOIN bdcorp.tbsupervisor ts ON tu.idtbsupervisor = ts.idtbsupervisor
            WHERE tu.perfil = '0'
              AND ts.idtbcoordenador = '$idCoordEsc'
        )";
    }

    $rowsFunc = buscarTodasLinhasKmsSemanais($dbLink, $sqlFunc);
    foreach ($rowsFunc as $row) {
        $mattec = trim(normalizarTextoKmsSemanais($row['matricula'] ?? ''));
        $nometec = trim(normalizarTextoKmsSemanais($row['nome'] ?? ''));
        $ccusto = trim(normalizarTextoKmsSemanais($row['ccusto'] ?? ''));
        $endcasa = trim(normalizarTextoKmsSemanais($row['endereco'] ?? ''));
        $latxlong = trim(normalizarTextoKmsSemanais($row['latlong'] ?? ''));

        $registros[] = [
            'matricula' => $mattec,
            'nome'      => $nometec,
            'ccusto'    => $ccusto,
            'endereco'  => $endcasa,
            'latlong'   => $latxlong,
        ];

        $exportacaoExcel[] = [
            'Matricula'            => $mattec,
            'Nome'                 => $nometec,
            'Centro de Custo'      => $ccusto,
            'Endereço'             => $endcasa,
            'Latitude x Longitude' => $latxlong,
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
  <meta name="description" content="FFA Infraestrutura - KMs Semanais" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>KMs Semanais | Portal FFA</title>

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

    .table-kms-semanais {
      font-size: 0.82rem;
    }

    .table-kms-semanais th,
    .table-kms-semanais td {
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
                <i class="fas fa-route me-2"></i>KMs Semanais
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulta de técnicos ativos por coordenador ou supervisor
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarKmsSemanaisExcel()">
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

          <!-- Card Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Filtros de Seleção
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-md-6">
                  <label class="form-label" for="selectcoordenador">Coordenador</label>
                  <select class="form-select mobile-touch-input" name="coordenador" id="selectcoordenador">
                    <option id="coord-none" value="">Selecione o coordenador</option>
                    <?php foreach ($opcoesCoord as $cItem): ?>
                      <?php $idCEsc = htmlspecialchars($cItem['id'], ENT_QUOTES, 'UTF-8'); ?>
                      <option
                        id="<?= htmlspecialchars($cItem['dom_id'], ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= $idCEsc ?>"
                        <?= ($idcoordFiltro === $cItem['id']) ? 'selected' : '' ?>
                      >
                        <?= htmlspecialchars($cItem['nome'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-6">
                  <label class="form-label" for="selectsupervisor">Supervisor</label>
                  <select class="form-select mobile-touch-input" name="idtbsup" id="selectsupervisor">
                    <option id="sup-none" value="">Selecione o supervisor</option>
                    <?php foreach ($opcoesSup as $sItem): ?>
                      <?php $idSEsc = htmlspecialchars($sItem['id'], ENT_QUOTES, 'UTF-8'); ?>
                      <option
                        id="<?= htmlspecialchars($sItem['dom_id'], ENT_QUOTES, 'UTF-8') ?>"
                        value="<?= $idSEsc ?>"
                        <?= ($idsupFiltro === $sItem['id']) ? 'selected' : '' ?>
                      >
                        <?= htmlspecialchars($sItem['nome'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                    <option id="sup-todos" value="td" <?= ($idsupFiltro === 'td') ? 'selected' : '' ?>>TODOS</option>
                  </select>
                </div>

                <div class="col-12">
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
                <i class="fas fa-table me-2 text-primary"></i>Técnicos e Endereços
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($registros) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-striped table-bordered table-hover table-kms-semanais align-middle mb-3 w-100">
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
                    <?php foreach ($registros as $item): ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($item['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($item['endereco'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['latlong'], ENT_QUOTES, 'UTF-8') ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <?php if ($idsupFiltro !== ''): ?>
                <form action="./control/gerarexceldetkmsemanal.php" method="post" class="mt-3">
                  <input type="hidden" name="idtbsup" value="<?= htmlspecialchars($idsupFiltro, ENT_QUOTES, 'UTF-8') ?>" />
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-file-excel"></i>
                    <span>GERAR EXCEL</span>
                  </button>
                </form>
              <?php endif; ?>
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
    const DADOS_EXCEL_KMS_SEMANAIS = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function exportarKmsSemanaisExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      if (!Array.isArray(DADOS_EXCEL_KMS_SEMANAIS) || DADOS_EXCEL_KMS_SEMANAIS.length === 0) {
        alert('Não há dados para exportar.');
        return;
      }

      const worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_KMS_SEMANAIS);
      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'KMs Semanais');

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const link = document.createElement('a');
      link.href = url;
      link.download = 'kms-semanais.xlsx';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);

      setTimeout(function () {
        URL.revokeObjectURL(url);
      }, 1000);
    }

    $(document).ready(function () {
      $("#selectcoordenador").change(function () {
        const selectcoordenador = document.getElementById('selectcoordenador');
        const idcoordenador = selectcoordenador[selectcoordenador.selectedIndex].id;
        const selectsupervisor = document.getElementById('selectsupervisor');

        if (!idcoordenador || idcoordenador === 'coord-none') {
          for (let i = 0; i < selectsupervisor.length; i++) {
            $(selectsupervisor.options[i]).removeAttr('disabled').show();
          }
          return;
        }

        const prefixo = idcoordenador.replace('coord-', '') + '-';
        for (let i = 0; i < selectsupervisor.length; i++) {
          const opt = selectsupervisor.options[i];
          const idsupervisor = opt.id || '';
          if (idsupervisor === 'sup-none' || idsupervisor === 'sup-todos' || idsupervisor.startsWith(prefixo)) {
            $(opt).removeAttr('disabled').show();
          } else {
            $(opt).attr('disabled', 'disabled').hide();
          }
        }
      });

      $("#selectsupervisor").change(function () {
        const selectcoordenador = document.getElementById('selectcoordenador');
        const selectsupervisor = document.getElementById('selectsupervisor');
        const idsupervisor = selectsupervisor[selectsupervisor.selectedIndex].id || '';

        if (!idsupervisor.includes('-')) {
          return;
        }

        const partes = idsupervisor.split('-');
        const coordIdx = partes[0];
        const targetId = 'coord-' + coordIdx;

        for (let i = 0; i < selectcoordenador.length; i++) {
          selectcoordenador[i].selected = (selectcoordenador[i].id === targetId);
        }
      });
    });
  </script>
</body>

</html>