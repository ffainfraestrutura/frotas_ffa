<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;
$filial = $_SESSION['filial'] ?? '';

include "./controleacesso.php" ;
include "../conecta.php";
include_once "../func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoAprovarGerentes($valor)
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

function escapeSqlAprovarGerentes($conn, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($conn, $str);
    }
    return addslashes($str);
}

$matriculaEsc = escapeSqlAprovarGerentes($conn ?? null, $matricula);

$saldo_diretor = 0.0;
$orccomp_diretor = 0.0;

$sql2 = "SELECT valor, orcrecebido
         FROM bdcorp.tbdiretor
         WHERE matricula = '$matriculaEsc'
         LIMIT 1";
$resultado2 = app_query($sql2) or die(app_db_error());
$row2 = app_fetch_array($resultado2);
if (is_array($row2)) {
    $saldo_diretor = isset($row2[0]) && is_numeric($row2[0]) ? (float)$row2[0] : (isset($row2['valor']) && is_numeric($row2['valor']) ? (float)$row2['valor'] : 0.0);
    $orccomp_diretor = isset($row2[1]) && is_numeric($row2[1]) ? (float)$row2[1] : (isset($row2['orcrecebido']) && is_numeric($row2['orcrecebido']) ? (float)$row2['orcrecebido'] : 0.0);
}

$saldo = number_format($saldo_diretor, 2, ',', '.');
$orccomp = number_format($orccomp_diretor, 2, ',', '.');

$sql = "SELECT
            g.matricula,
            g.valor AS saldo,
            g.orcrecebido,
            f.nome,
            f.codempresa,
            p.justificativa,
            ROUND(p.valor, 2) AS valor_pedido,
            p.idtbpedidosdiretor,
            DATE_FORMAT(p.data, '%d/%m/%Y %H:%i:%s') AS data_formatada
        FROM
            bdcorp.tbgerente g
        INNER JOIN
            bdcorp.tbfuncionario f ON g.matricula = f.matricula
        INNER JOIN
            bdfrota.tbpedidosdiretor p ON g.matricula = p.matricula
        INNER JOIN
            bdcorp.tbdiretor d ON g.idtbdiretor = d.id
        WHERE
            p.flag = 0
            AND d.matricula = '$matriculaEsc'
        ORDER BY
            p.data DESC, f.nome ASC";

$resultado = app_query($sql) or die(app_db_error());
$pedidos = [];
while ($row = app_fetch_assoc($resultado)) {
    if (is_array($row)) {
        $pedidos[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Aprovar Orçamento de Gerentes" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Aprovar Orçamento de Gerentes | Portal FFA</title>
  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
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
      max-width: 1400px;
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
      min-width: 44px;
      font-weight: 600;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .table-pedidos {
      font-size: 0.85rem;
    }

    .table-pedidos th,
    .table-pedidos td {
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
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-check-double me-2"></i>Aprovar Orçamento de Gerentes
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Análise e decisão de solicitações de orçamento complementar dos gerentes vinculados
              </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span class="badge bg-success text-white px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-wallet me-1"></i>
                Saldo Diretor: <strong>R$ <?= htmlspecialchars($saldo, ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-coins text-primary me-1"></i>
                Orç. Recebido: <strong>R$ <?= htmlspecialchars($orccomp, ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <!-- Card Pedidos -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Pedidos de Gerentes
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($pedidos) ?> pendente(s)
              </span>
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-bordered table-hover table-pedidos align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Gerente</th>
                      <th class="text-nowrap text-end">Saldo Atual</th>
                      <th class="text-nowrap text-end">Orç. Recebido</th>
                      <th class="text-nowrap text-center">Filial</th>
                      <th class="text-nowrap">Data e Hora</th>
                      <th>Justificativa</th>
                      <th class="text-nowrap text-end">Valor Solicitado</th>
                      <th class="text-nowrap text-center">Decisão</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($pedidos as $row): ?>
                      <?php
                      $matriculager = trim((string)($row['matricula'] ?? ''));
                      $saldoGerNum = isset($row['saldo']) && is_numeric($row['saldo']) ? (float)$row['saldo'] : 0.0;
                      $orcRecebidoNum = isset($row['orcrecebido']) && is_numeric($row['orcrecebido']) ? (float)$row['orcrecebido'] : 0.0;

                      $saldoger = number_format($saldoGerNum, 2, ',', '.');
                      $orcrecebido = number_format($orcRecebidoNum, 2, ',', '.');

                      $nomeGerente = trim(normalizarTextoAprovarGerentes($row['nome'] ?? ''));
                      $codempresa = (string)($row['codempresa'] ?? '');
                      $filialPedido = ($codempresa === '2') ? 'SP' : 'RJ';
                      $justificativa = trim(normalizarTextoAprovarGerentes($row['justificativa'] ?? ''));

                      $valor_pedido_num = isset($row['valor_pedido']) && is_numeric($row['valor_pedido']) ? (float)$row['valor_pedido'] : 0.0;
                      $valorpedido = number_format($valor_pedido_num, 2, ',', '.');

                      $idPedido = (int)($row['idtbpedidosdiretor'] ?? 0);
                      $dataehora = trim((string)($row['data_formatada'] ?? ''));

                      $tem_saldo = ($valor_pedido_num <= $saldo_diretor);
                      $classe_saldo = $tem_saldo ? 'text-success fw-bold' : 'text-danger fw-bold';
                      $icone_saldo = $tem_saldo ? '✓' : '✗';
                      ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($matriculager, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($nomeGerente, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-end">R$ <?= htmlspecialchars($saldoger, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-end">R$ <?= htmlspecialchars($orcrecebido, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-center"><?= htmlspecialchars($filialPedido, ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($dataehora, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><small><?= htmlspecialchars($justificativa, ENT_QUOTES, 'UTF-8') ?></small></td>
                        <td class="text-nowrap text-end <?= $classe_saldo ?>">
                          <?= $icone_saldo ?> R$ <?= htmlspecialchars($valorpedido, ENT_QUOTES, 'UTF-8') ?>
                          <?php if (!$tem_saldo): ?>
                            <br><small class="fw-normal">(Saldo insuficiente)</small>
                          <?php endif; ?>
                        </td>
                        <td class="text-nowrap text-center">
                          <div class="d-inline-flex gap-1">
                            <form method="post" action="./control/aprovarorcamentocomplementar.php" class="m-0">
                              <input type="hidden" name="matriculager" value="<?= htmlspecialchars($matriculager, ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="decisao" value="2" />
                              <input type="hidden" name="id" value="<?= $idPedido ?>" />
                              <input type="hidden" name="valor" value="<?= htmlspecialchars($valorpedido, ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="valor_ant" value="<?= htmlspecialchars($saldoger, ENT_QUOTES, 'UTF-8') ?>" />
                              <button type="submit"
                                class="btn btn-sm btn-outline-success mobile-touch-btn"
                                title="<?= $tem_saldo ? 'Aprovar pedido' : 'Saldo insuficiente - não é possível aprovar' ?>"
                                <?= $tem_saldo ? '' : 'disabled' ?>>
                                <span class="material-symbols-outlined">done</span>
                              </button>
                            </form>

                            <form method="post" action="./control/aprovarorcamentocomplementar.php" class="m-0">
                              <input type="hidden" name="matriculager" value="<?= htmlspecialchars($matriculager, ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="decisao" value="1" />
                              <input type="hidden" name="id" value="<?= $idPedido ?>" />
                              <input type="hidden" name="valor" value="<?= htmlspecialchars($valorpedido, ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="valor_ant" value="<?= htmlspecialchars($saldoger, ENT_QUOTES, 'UTF-8') ?>" />
                              <button type="submit"
                                class="btn btn-sm btn-outline-danger mobile-touch-btn"
                                title="Negar pedido">
                                <span class="material-symbols-outlined">close</span>
                              </button>
                            </form>
                          </div>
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
  <script src="../src/js/scripts.js"></script>
  <script src="../src/js/simple-datatable.js" crossorigin="anonymous"></script>
  <script src="../src/js/datatables-simple-demo.js"></script>
</body>

</html>