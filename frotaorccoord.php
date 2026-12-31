<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];

// Lista de matrículas autorizadas
$matriculas_autorizadas = array('601000', '601004', '004607', '086272', '000000');

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"telainicio.php\"</script>";
    exit;
} elseif ($perfil <> '4') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"telainicio.php\"</script>";
    exit;
} elseif (!in_array($matricula, $matriculas_autorizadas)) {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão para acessar esta tela');window.location=\"telainicio.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$data = date('Y-m-d');
$useg = date('Y-m-d', strtotime($data . 'last monday'));

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

if (app_strftime('%A') == "domingo") {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d');
} elseif (app_strftime('%A') == "segunda") {
    $segunda = date('Y-m-d');
    $domingo = date('Y-m-d', strtotime('next sunday'));
} else {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d', strtotime('next sunday'));
}

$sql1 = "SELECT saldoatual FROM bdfrota.tbsaldofrota WHERE data_e_hora < '" . date('Y-m-d 00:00:00', strtotime('next monday')) . "' ORDER BY idtbsaldofrota DESC LIMIT 1";
$resultado1 = app_query($sql1) or die(app_db_error());
$row1 = app_fetch_array($resultado1);
$saldofrotaRaw = $row1[0] ?? 0;
$saldofrota = str_replace(".", ",", (string)round((float)$saldofrotaRaw, 2));

$sql = "SELECT 
            p.matricula,
            p.justificativa,
            ROUND(p.valor,2)      AS novoorccomp,
            p.idtbpedidosgerente,
            p.data,

            COALESCE(g.valor, d.valor, 0)               AS saldosup,
            COALESCE(g.orcrecebido, d.orcrecebido, 0)   AS orcrecebido,

            f.nome,
            f.codempresa,

            COALESCE(r.remanejpositivo,0)  AS remanejpositivo,
            COALESCE(r.remanejnegativo,0)  AS remanejnegativo,
            COALESCE(r.ffrota,0)           AS ffrota

        FROM bdfrota.tbpedidosgerente p

        LEFT JOIN bdcorp.tbgerente g 
            ON p.matricula = g.matricula

        LEFT JOIN bdcorp.tbdiretor d 
            ON p.matricula = d.matricula

        LEFT JOIN bdcorp.tbfuncionario f 
            ON p.matricula = f.matricula

        LEFT JOIN (
            SELECT 
                matr_autor,
                SUM(CASE WHEN tipo = 1 THEN valor ELSE 0 END) AS remanejpositivo,
                SUM(CASE WHEN tipo = 0 THEN valor ELSE 0 END) AS remanejnegativo,
                SUM(CASE WHEN tipo = 1 AND perfil_autor = 4 THEN valor ELSE 0 END) AS ffrota
            FROM bdfrota.tbremanejamento
            WHERE data_e_hora BETWEEN '$useg 00:00:00' AND '$data 23:59:59'
            GROUP BY matr_autor
        ) r 
            ON r.matr_autor = p.matricula

        WHERE p.flag = 0
          AND (g.matricula IS NOT NULL OR d.matricula IS NOT NULL)
        ORDER BY p.data DESC
";

$resultado = app_query($sql) or die(app_db_error());

$pedidos = [];
while ($row = app_fetch_assoc($resultado)) {
    $codempresa = $row['codempresa'];
    $pedidos[] = [
        'matriculasup' => (string)$row['matricula'],
        'saldosup'     => str_replace(".", ",", (string)round((float)$row['saldosup'], 2)),
        'orccomp'      => str_replace(".", ",", (string)round((float)$row['orcrecebido'], 2)),
        'nomeSup'      => (string)$row['nome'],
        'filial'       => ($codempresa == 2) ? 'SP' : 'RJ',
        'justificativa'=> (string)$row['justificativa'],
        'novoorccomp'  => str_replace(".", ",", (string)$row['novoorccomp']),
        'id'           => (int)$row['idtbpedidosgerente'],
        'dataehora'    => (string)$row['data'],
        'saldoremanej' => (string)((float)$row['remanejpositivo'] - (float)$row['remanejnegativo']),
        'ffrota'       => str_replace(".", ",", (string)$row['ffrota']),
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Aprovar Pedidos de Orçamento" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Aprovar Pedidos de Orçamento | Portal FFA</title>

  <link href="src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet"
    href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- jQuery e DataTables (Bootstrap 5) -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" />
  <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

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

    .table thead th {
      background-color: #f8fafc;
      color: #334155;
      font-weight: 700;
      text-transform: uppercase;
      font-size: 0.72rem;
      letter-spacing: 0.04em;
      border-bottom: 2px solid #e2e8f0;
      white-space: nowrap;
      padding: 0.8rem 0.6rem;
    }

    .table tbody td {
      vertical-align: middle;
      font-size: 0.82rem;
      color: #1e293b;
      padding: 0.65rem 0.6rem;
    }

    .badge-code {
      background-color: #e2e8f0;
      color: #1e293b;
      font-weight: 600;
      padding: 0.28em 0.55em;
      border-radius: 6px;
      font-family: monospace;
      font-size: 0.8rem;
      display: inline-block;
    }

    .badge-filial {
      background-color: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
      font-weight: 700;
      padding: 0.25em 0.55em;
      border-radius: 6px;
      font-size: 0.78rem;
      display: inline-block;
    }

    .badge-solicitacao {
      background-color: #fef3c7;
      color: #92400e;
      border: 1px solid #fde68a;
      font-weight: 700;
      padding: 0.3em 0.6em;
      border-radius: 6px;
      white-space: nowrap;
      display: inline-block;
    }

    .justificativa-cell {
      max-width: 220px;
      font-size: 0.78rem;
      color: #475569;
      line-height: 1.35;
    }

    .btn-icon-action {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 0.35rem 0.55rem;
      border-radius: 8px;
    }

    .btn-icon-action .material-symbols-outlined {
      font-size: 18px;
    }

    /* Cards para telas menores (< 992px) */
    .mobile-pedido-card {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      background-color: #ffffff;
      padding: 1rem;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }

    .metric-box {
      background-color: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 0.5rem 0.65rem;
      height: 100%;
    }

    .metric-label {
      font-size: 0.7rem;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      color: #64748b;
      font-weight: 600;
      display: block;
      margin-bottom: 2px;
    }

    .metric-value {
      font-size: 0.88rem;
      font-weight: 700;
      color: #0f172a;
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 1rem;
    }

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.9rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-fundo-badge {
        width: 100%;
        text-align: center;
        display: block;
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
                <i class="fas fa-clipboard-check me-2"></i>Aprovar Pedidos de Orçamento
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Analise as solicitações de orçamento extra de gerentes e diretores frente ao fundo da frota.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-fundo-badge">
                <i class="fas fa-piggy-bank text-success me-1"></i>
                Fundo atual da frota: <strong>R$ <?= htmlspecialchars($saldofrota, ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <!-- VISÃO MOBILE (< 992px) -->
          <div class="d-lg-none">
            <div class="card card-custom mb-3">
              <div class="card-body p-3">
                <label for="mobileSearchPedidos" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                  Buscar solicitação
                </label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                  <input type="search" id="mobileSearchPedidos" class="form-control mobile-touch-input" placeholder="Nome, matrícula ou filial...">
                </div>
              </div>
            </div>

            <?php if (empty($pedidos)): ?>
              <div class="card card-custom">
                <div class="card-body p-4 text-center text-muted">
                  Nenhum pedido de orçamento pendente encontrado.
                </div>
              </div>
            <?php else: ?>
              <div id="mobilePedidosList" class="d-flex flex-column gap-3">
                <?php foreach ($pedidos as $ped):
                  $matSup   = htmlspecialchars($ped['matriculasup'], ENT_QUOTES, 'UTF-8');
                  $nomeSup  = htmlspecialchars($ped['nomeSup'], ENT_QUOTES, 'UTF-8');
                  $saldoSup = htmlspecialchars($ped['saldosup'], ENT_QUOTES, 'UTF-8');
                  $orcComp  = htmlspecialchars($ped['orccomp'], ENT_QUOTES, 'UTF-8');
                  $sldRem   = htmlspecialchars($ped['saldoremanej'], ENT_QUOTES, 'UTF-8');
                  $ffrota   = htmlspecialchars($ped['ffrota'], ENT_QUOTES, 'UTF-8');
                  $filial   = htmlspecialchars($ped['filial'], ENT_QUOTES, 'UTF-8');
                  $dtHora   = htmlspecialchars($ped['dataehora'], ENT_QUOTES, 'UTF-8');
                  $justif   = htmlspecialchars($ped['justificativa'], ENT_QUOTES, 'UTF-8');
                  $novoOrc  = htmlspecialchars($ped['novoorccomp'], ENT_QUOTES, 'UTF-8');
                  $idPed    = (int)$ped['id'];
                ?>
                  <div class="mobile-pedido-card" data-search="<?= mb_strtolower("$matSup $nomeSup $filial $justif", 'UTF-8') ?>">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                      <div>
                        <div class="fw-bold text-dark fs-6"><?= $nomeSup ?></div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                          <span class="badge-code"><?= $matSup ?></span>
                          <span class="badge-filial"><?= $filial ?></span>
                        </div>
                      </div>
                      <span class="badge-solicitacao">R$ <?= $novoOrc ?></span>
                    </div>

                    <div class="small text-muted mb-3">
                      <i class="far fa-clock me-1"></i><?= $dtHora ?>
                    </div>

                    <div class="row g-2 mb-3">
                      <div class="col-6">
                        <div class="metric-box">
                          <span class="metric-label">Saldo Atual</span>
                          <span class="metric-value">R$ <?= $saldoSup ?></span>
                        </div>
                      </div>
                      <div class="col-6">
                        <div class="metric-box">
                          <span class="metric-label">Orç. Complementar</span>
                          <span class="metric-value">R$ <?= $orcComp ?></span>
                        </div>
                      </div>
                      <div class="col-6">
                        <div class="metric-box">
                          <span class="metric-label">Sld. Remanej.</span>
                          <span class="metric-value">R$ <?= $sldRem ?></span>
                        </div>
                      </div>
                      <div class="col-6">
                        <div class="metric-box">
                          <span class="metric-label">Fd. Frota</span>
                          <span class="metric-value">R$ <?= $ffrota ?></span>
                        </div>
                      </div>
                    </div>

                    <div class="p-2 rounded-3 bg-light border mb-3">
                      <span class="metric-label">Justificativa</span>
                      <div class="small text-dark"><?= !empty($justif) ? $justif : 'Sem justificativa informada.' ?></div>
                    </div>

                    <div class="d-flex flex-column gap-2">
                      <form method="post" action="./control/frotaorccoord.php" class="m-0">
                        <input type="hidden" name="matriculasup" value="<?= $matSup ?>">
                        <input type="hidden" name="decisao" value="2">
                        <input type="hidden" name="id" value="<?= $idPed ?>">
                        <input type="hidden" name="valor" value="<?= $novoOrc ?>">
                        <input type="hidden" name="valor_ant" value="<?= $saldoSup ?>">
                        <button type="submit" class="btn btn-success w-100 mobile-touch-btn">
                          <span class="material-symbols-outlined">done</span>
                          Aprovar Pedido
                        </button>
                      </form>

                      <form method="post" action="./control/frotaorccoord.php" class="m-0">
                        <input type="hidden" name="matriculasup" value="<?= $matSup ?>">
                        <input type="hidden" name="decisao" value="1">
                        <input type="hidden" name="id" value="<?= $idPed ?>">
                        <button type="submit" class="btn btn-outline-danger w-100 mobile-touch-btn">
                          <span class="material-symbols-outlined">close</span>
                          Recusar Pedido
                        </button>
                      </form>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- VISÃO DESKTOP (>= 992px) -->
          <div class="card card-custom d-none d-lg-block">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
              <span class="fw-bold text-dark">
                <i class="fas fa-table text-secondary me-2"></i>
                Orçamento Gerentes e Diretores
              </span>
            </div>

            <div class="card-body p-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-hover align-middle w-100" style="font-size: 12px;">
                  <thead>
                    <tr>
                      <th>Matrícula</th>
                      <th>Gerente / Diretor</th>
                      <th>Saldo</th>
                      <th>Orç. Complementar</th>
                      <th>Sld. Remanejamento</th>
                      <th>Fd. Frota</th>
                      <th>Filial</th>
                      <th>Data e Hora</th>
                      <th>Justificativa</th>
                      <th>Novo Orç.</th>
                      <th>Decisão</th>
                    </tr>
                  </thead>

                  <tbody>
                    <?php foreach ($pedidos as $ped):
                      $matSup   = htmlspecialchars($ped['matriculasup'], ENT_QUOTES, 'UTF-8');
                      $nomeSup  = htmlspecialchars($ped['nomeSup'], ENT_QUOTES, 'UTF-8');
                      $saldoSup = htmlspecialchars($ped['saldosup'], ENT_QUOTES, 'UTF-8');
                      $orcComp  = htmlspecialchars($ped['orccomp'], ENT_QUOTES, 'UTF-8');
                      $sldRem   = htmlspecialchars($ped['saldoremanej'], ENT_QUOTES, 'UTF-8');
                      $ffrota   = htmlspecialchars($ped['ffrota'], ENT_QUOTES, 'UTF-8');
                      $filial   = htmlspecialchars($ped['filial'], ENT_QUOTES, 'UTF-8');
                      $dtHora   = htmlspecialchars($ped['dataehora'], ENT_QUOTES, 'UTF-8');
                      $justif   = htmlspecialchars($ped['justificativa'], ENT_QUOTES, 'UTF-8');
                      $novoOrc  = htmlspecialchars($ped['novoorccomp'], ENT_QUOTES, 'UTF-8');
                      $idPed    = (int)$ped['id'];
                    ?>
                      <tr>
                        <td><span class="badge-code"><?= $matSup ?></span></td>
                        <td class="fw-semibold text-nowrap"><?= $nomeSup ?></td>
                        <td class="text-nowrap">R$ <?= $saldoSup ?></td>
                        <td class="text-nowrap">R$ <?= $orcComp ?></td>
                        <td class="text-nowrap">R$ <?= $sldRem ?></td>
                        <td class="text-nowrap">R$ <?= $ffrota ?></td>
                        <td><span class="badge-filial"><?= $filial ?></span></td>
                        <td class="text-nowrap small"><?= $dtHora ?></td>
                        <td class="justificativa-cell" title="<?= $justif ?>"><?= $justif ?></td>
                        <td><span class="badge-solicitacao">R$ <?= $novoOrc ?></span></td>
                        <td class="text-nowrap">
                          <div class="d-flex align-items-center gap-2">
                            <form method="post" action="./control/frotaorccoord.php" class="m-0">
                              <input type="hidden" name="matriculasup" value="<?= $matSup ?>">
                              <input type="hidden" name="decisao" value="2">
                              <input type="hidden" name="id" value="<?= $idPed ?>">
                              <input type="hidden" name="valor" value="<?= $novoOrc ?>">
                              <input type="hidden" name="valor_ant" value="<?= $saldoSup ?>">
                              <button type="submit" class="btn btn-outline-success btn-icon-action" title="Aprovar pedido">
                                <span class="material-symbols-outlined">done</span>
                              </button>
                            </form>

                            <form method="post" action="./control/frotaorccoord.php" class="m-0">
                              <input type="hidden" name="matriculasup" value="<?= $matSup ?>">
                              <input type="hidden" name="decisao" value="1">
                              <input type="hidden" name="id" value="<?= $idPed ?>">
                              <button type="submit" class="btn btn-outline-danger btn-icon-action" title="Recusar pedido">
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

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"
    crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>

  <script>
    $(document).ready(function () {
      $('#mobileSearchPedidos').on('input', function () {
        var termo = $(this).val().toLowerCase().trim();
        $('#mobilePedidosList .mobile-pedido-card').each(function () {
          var texto = $(this).data('search') || '';
          $(this).toggle(texto.indexOf(termo) !== -1);
        });
      });

      if (typeof $.fn.DataTable === 'function') {
        $('#datatablesSimple').DataTable({
          scrollX: true,
          pageLength: 15,
          lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Todos"]],
          order: [[7, 'desc']],
          columnDefs: [
            { orderable: false, targets: 10 }
          ],
          language: {
            decimal: ",",
            emptyTable: "Nenhum pedido de orçamento pendente encontrado.",
            info: "Mostrando de _START_ até _END_ de _TOTAL_ registros",
            infoEmpty: "Mostrando 0 até 0 de 0 registros",
            infoFiltered: "(filtrado de _MAX_ registros no total)",
            thousands: ".",
            lengthMenu: "Exibir _MENU_ registros",
            loadingRecords: "Carregando...",
            processing: "Processando...",
            search: "Buscar:",
            zeroRecords: "Nenhum resultado encontrado",
            paginate: {
              first: "Primeira",
              last: "Última",
              next: "Próxima",
              previous: "Anterior"
            }
          }
        });
      }
    });
  </script>
</body>

</html>