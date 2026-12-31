<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$filial = $_SESSION['filial'] ?? '';

if ($perfil === null || $matricula === '') {
    echo "<script type='text/javascript'>alert('Você deve logar para ter acesso');window.location='index.php';</script>";
    exit;
}

if (!in_array((string)$perfil, ['1', '2', '3'], true)) {
    echo "<script type='text/javascript'>alert('Você não tem permissão');window.location='index.php';</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoTransferencia($valor)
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

function escapeSqlTransferencia($conn, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($conn, $str);
    }
    return addslashes($str);
}

function obterCentroCustoBase($conn, $matricula)
{
    $matEsc = escapeSqlTransferencia($conn, $matricula);
    $sqlaux = "SELECT ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$matEsc' LIMIT 1";
    $resultadoaux = app_query($sqlaux) or die(app_db_error());
    $rowaux = app_fetch_array($resultadoaux);
    $ccusto = is_array($rowaux) ? trim(normalizarTextoTransferencia($rowaux['ccusto'] ?? ($rowaux[0] ?? ''))) : '';

    if (strpos($ccusto, 'IHS') !== false) {
        return 'IHS';
    }
    if (strpos($ccusto, 'CLARO') !== false) {
        return 'CLARO';
    }
    if (strpos($ccusto, 'LIGGA') !== false) {
        return 'LIGGA';
    }

    return $ccusto;
}

$ccustoBase = obterCentroCustoBase($conn ?? null, $matricula);
$ccustoBaseEsc = escapeSqlTransferencia($conn ?? null, $ccustoBase);

$linhasTecnicos = [];
$linhasSupervisores = [];
$linhasCoordenadores = [];

if ((string)$perfil === '1') {
    $sql = "SELECT a.matricula, a.nome, a.idtbsupervisor, b.ccusto
            FROM bdcorp.tbusuario a
            JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
            WHERE a.perfil = 0
              AND b.status != 'Demitido'
            ORDER BY
                CASE
                    WHEN b.ccusto LIKE '%$ccustoBaseEsc%' THEN 0
                    ELSE 1
                END,
                b.nome ASC";
    $resultado = app_query($sql) or die(app_db_error());

    while ($row = app_fetch_array($resultado)) {
        if (!is_array($row)) {
            continue;
        }
        $matriculatec = trim((string)($row['matricula'] ?? ($row[0] ?? '')));
        $nometec = trim(normalizarTextoTransferencia($row['nome'] ?? ($row[1] ?? '')));
        $idtbsup = trim((string)($row['idtbsupervisor'] ?? ($row[2] ?? '')));
        $ccustotec = trim(normalizarTextoTransferencia($row['ccusto'] ?? ($row[3] ?? '')));

        $nomesup = '';
        if ($idtbsup !== '') {
            $idSupEsc = escapeSqlTransferencia($conn ?? null, $idtbsup);
            $sql2 = "SELECT b.nome
                     FROM bdcorp.tbsupervisor a
                     JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
                     WHERE a.idtbsupervisor = '$idSupEsc'
                     LIMIT 1";
            $resultado2 = app_query($sql2) or die(app_db_error());
            $row2 = app_fetch_array($resultado2);
            if (is_array($row2)) {
                $nomesup = trim(normalizarTextoTransferencia($row2['nome'] ?? ($row2[0] ?? '')));
            }
        }

        $linhasTecnicos[] = [
            'matricula' => $matriculatec,
            'nome'      => $nometec,
            'ccusto'    => $ccustotec,
            'sup_atual' => $nomesup,
        ];
    }
} elseif ((string)$perfil === '2') {
    $sql_sup = "SELECT u.matricula, f.nome, f.cargo, s.idtbcoordenador, f.ccusto
                FROM bdcorp.tbusuario u
                JOIN bdcorp.tbfuncionario f ON u.matricula = f.matricula
                JOIN bdcorp.tbsupervisor s ON u.matricula = s.matricula
                WHERE u.perfil = 1
                  AND f.status != 'Demitido'
                ORDER BY
                    CASE
                        WHEN f.ccusto LIKE '%$ccustoBaseEsc%' THEN 0
                        ELSE 1
                    END,
                    f.nome ASC";
    $resultado_sup = app_query($sql_sup) or die(app_db_error());

    while ($row_sup = app_fetch_array($resultado_sup)) {
        if (!is_array($row_sup)) {
            continue;
        }
        $matricula_sup = trim((string)($row_sup['matricula'] ?? ($row_sup[0] ?? '')));
        $nome_sup = trim(normalizarTextoTransferencia($row_sup['nome'] ?? ($row_sup[1] ?? '')));
        $idtbcoordenador_sup = trim((string)($row_sup['idtbcoordenador'] ?? ($row_sup[3] ?? '')));
        $ccusto_sup = trim(normalizarTextoTransferencia($row_sup['ccusto'] ?? ($row_sup[4] ?? '')));

        $nomecoordenador_sup = 'Sem coordenador';
        if ($idtbcoordenador_sup !== '') {
            $idCoordEsc = escapeSqlTransferencia($conn ?? null, $idtbcoordenador_sup);
            $sql_coord = "SELECT c.matricula
                          FROM bdcorp.tbcoord c
                          WHERE c.idtbcoordenador = '$idCoordEsc'
                          LIMIT 1";
            $resultado_coord = app_query($sql_coord) or die(app_db_error());
            $row_coord = app_fetch_array($resultado_coord);
            $matricula_coord = is_array($row_coord) ? trim((string)($row_coord['matricula'] ?? ($row_coord[0] ?? ''))) : '';

            if ($matricula_coord !== '') {
                $matCoordEsc = escapeSqlTransferencia($conn ?? null, $matricula_coord);
                $sql_nome = "SELECT nome
                             FROM bdcorp.tbfuncionario
                             WHERE matricula = '$matCoordEsc'
                             LIMIT 1";
                $resultado_nome = app_query($sql_nome) or die(app_db_error());
                $row_nome = app_fetch_array($resultado_nome);
                $nomeEncontrado = is_array($row_nome) ? trim(normalizarTextoTransferencia($row_nome['nome'] ?? ($row_nome[0] ?? ''))) : '';
                if ($nomeEncontrado !== '') {
                    $nomecoordenador_sup = $nomeEncontrado;
                }
            }
        }

        $linhasSupervisores[] = [
            'matricula'   => $matricula_sup,
            'nome'        => $nome_sup,
            'ccusto'      => $ccusto_sup,
            'coord_atual' => $nomecoordenador_sup,
        ];
    }
} elseif ((string)$perfil === '3') {
    $sql_coord = "SELECT c.matricula, f.nome, f.cargo, c.idtbgerente, f.ccusto
                  FROM bdcorp.tbcoord c
                  JOIN bdcorp.tbfuncionario f ON c.matricula = f.matricula
                  WHERE f.status != 'Demitido'
                  ORDER BY
                      CASE
                          WHEN f.ccusto LIKE '%$ccustoBaseEsc%' THEN 0
                          ELSE 1
                      END,
                      f.nome ASC";
    $resultado_coord = app_query($sql_coord) or die(app_db_error());

    while ($row_coord = app_fetch_array($resultado_coord)) {
        if (!is_array($row_coord)) {
            continue;
        }
        $matricula_coord = trim((string)($row_coord['matricula'] ?? ($row_coord[0] ?? '')));
        $nome_coord = trim(normalizarTextoTransferencia($row_coord['nome'] ?? ($row_coord[1] ?? '')));
        $idtbgerente_coord = trim((string)($row_coord['idtbgerente'] ?? ($row_coord[3] ?? '')));
        $ccusto_coord = trim(normalizarTextoTransferencia($row_coord['ccusto'] ?? ($row_coord[4] ?? '')));

        $nomegerente_coord = 'Sem gerente';
        if ($idtbgerente_coord !== '') {
            $idGerEsc = escapeSqlTransferencia($conn ?? null, $idtbgerente_coord);
            $sql_ger = "SELECT f.nome
                        FROM bdcorp.tbgerente g
                        JOIN bdcorp.tbfuncionario f ON g.matricula = f.matricula
                        WHERE g.idtbgerente = '$idGerEsc'
                        LIMIT 1";
            $resultado_ger = app_query($sql_ger) or die(app_db_error());
            $row_ger = app_fetch_array($resultado_ger);
            $nomeGerEncontrado = is_array($row_ger) ? trim(normalizarTextoTransferencia($row_ger['nome'] ?? ($row_ger[0] ?? ''))) : '';
            if ($nomeGerEncontrado !== '') {
                $nomegerente_coord = $nomeGerEncontrado;
            }
        }

        $linhasCoordenadores[] = [
            'matricula'    => $matricula_coord,
            'nome'         => $nome_coord,
            'ccusto'       => $ccusto_coord,
            'gerente_atual'=> $nomegerente_coord,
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
  <meta name="description" content="FFA Infraestrutura - Transferir Funcionário" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Transferir Funcionário | Portal FFA</title>
  <link href="src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
  <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>

  <style>
    html,
    body {
      background-color: #f4f6f9;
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
      font-size: 0.88rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
    }

    .table-portal {
      font-size: 0.86rem;
      width: 100% !important;
    }

    .table-portal th,
    .table-portal td {
      vertical-align: middle;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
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
                <i class="fas fa-right-left me-2"></i>Transferir Funcionário
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Transferência hierárquica por perfil de acesso
              </p>
            </div>
          </div>

          <?php if ((string)$perfil === '1'): ?>
            <div class="card card-custom mb-4">
              <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
                <i class="fas fa-user-tie me-2 text-primary"></i>Transferir para Supervisor - Técnicos
              </div>
              <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                  <table id="datatablesSimple" class="table table-striped table-bordered table-portal align-middle mb-0">
                    <thead class="table-light">
                      <tr>
                        <th class="text-nowrap">Matrícula</th>
                        <th class="text-nowrap">Nome</th>
                        <th class="text-nowrap">Centro de Custo</th>
                        <th class="text-nowrap">Supervisor Atual</th>
                        <th class="text-nowrap">Transferir</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($linhasTecnicos as $tec): ?>
                        <tr>
                          <td class="text-nowrap"><?= htmlspecialchars($tec['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($tec['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($tec['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($tec['sup_atual'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap">
                            <form action="./control/transferirfuncionario.php" method="post" class="m-0">
                              <input type="hidden" name="matriculatec" value="<?= htmlspecialchars($tec['matricula'], ENT_QUOTES, 'UTF-8') ?>" />
                              <button type="submit" class="btn btn-success mobile-touch-btn px-3">
                                <i class="fas fa-arrow-right-arrow-left"></i>
                                <span>Transferir</span>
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
          <?php endif; ?>

          <?php if ((string)$perfil === '2'): ?>
            <div class="card card-custom mb-4">
              <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
                <i class="fas fa-user-tie me-2 text-primary"></i>Transferir para Coordenador - Supervisores
              </div>
              <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                  <table id="datatablesSimple2" class="table table-striped table-bordered table-portal align-middle mb-0">
                    <thead class="table-light">
                      <tr>
                        <th class="text-nowrap">Matrícula</th>
                        <th class="text-nowrap">Nome</th>
                        <th class="text-nowrap">Centro de Custo</th>
                        <th class="text-nowrap">Coordenador Atual</th>
                        <th class="text-nowrap">Transferir</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($linhasSupervisores as $sup): ?>
                        <tr>
                          <td class="text-nowrap"><?= htmlspecialchars($sup['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($sup['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($sup['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($sup['coord_atual'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap">
                            <form action="./control/transferirfuncionario.php" method="post" class="m-0">
                              <input type="hidden" name="matricula_sup" value="<?= htmlspecialchars($sup['matricula'], ENT_QUOTES, 'UTF-8') ?>" />
                              <button type="submit" class="btn btn-success mobile-touch-btn px-3">
                                <i class="fas fa-arrow-right-arrow-left"></i>
                                <span>Transferir</span>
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
          <?php endif; ?>

          <?php if ((string)$perfil === '3'): ?>
            <div class="card card-custom mb-4">
              <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
                <i class="fas fa-user-tie me-2 text-primary"></i>Transferir para Gerente - Coordenadores
              </div>
              <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                  <table id="datatablesSimple3" class="table table-striped table-bordered table-portal align-middle mb-0">
                    <thead class="table-light">
                      <tr>
                        <th class="text-nowrap">Matrícula</th>
                        <th class="text-nowrap">Nome</th>
                        <th class="text-nowrap">Centro de Custo</th>
                        <th class="text-nowrap">Gerente Atual</th>
                        <th class="text-nowrap">Transferir</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($linhasCoordenadores as $coord): ?>
                        <tr>
                          <td class="text-nowrap"><?= htmlspecialchars($coord['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($coord['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($coord['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($coord['gerente_atual'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap">
                            <form action="./control/transferirfuncionario.php" method="post" class="m-0">
                              <input type="hidden" name="matricula_coord" value="<?= htmlspecialchars($coord['matricula'], ENT_QUOTES, 'UTF-8') ?>" />
                              <button type="submit" class="btn btn-success mobile-touch-btn px-3">
                                <i class="fas fa-arrow-right-arrow-left"></i>
                                <span>Transferir</span>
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
          <?php endif; ?>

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

  <script>
    $(document).ready(function () {
      if ($.fn.DataTable) {
        ['#datatablesSimple', '#datatablesSimple2', '#datatablesSimple3'].forEach(function (selector) {
          if ($(selector).length) {
            $(selector).DataTable({
              scrollX: true,
              order: [[1, 'asc']],
              language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.1/i18n/pt-BR.json',
                emptyTable: 'Sem registros disponíveis'
              }
            });
          }
        });
      }
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
</body>

</html>