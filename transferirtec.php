<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$filial = $_SESSION['filial'] ?? '';

if ($perfil === null || $perfil === '') {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} elseif ((string)$perfil !== '1') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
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

function normalizarTextoTransferir($valor)
{
 return $valor;
}

$matSupEsc = addslashes((string)$matricula);

$sqlaux = "SELECT ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$matSupEsc' LIMIT 1";
$resultadoaux = app_query($sqlaux) or die(app_db_error());
$rowaux = app_fetch_array($resultadoaux);
$ccusto = is_array($rowaux) ? normalizarTextoTransferir($rowaux['ccusto'] ?? ($rowaux[0] ?? '')) : '';

if ($ccusto !== '') {
    if (strpos($ccusto, 'IHS') !== false) {
        $ccusto = 'IHS';
    } elseif (strpos($ccusto, 'CLARO') !== false) {
        $ccusto = 'CLARO';
    } elseif (strpos($ccusto, 'LIGGA') !== false) {
        $ccusto = 'LIGGA';
    }
}

$tecnicosAtivos = [];
$sql = "SELECT a.matricula, a.nome, a.idtbsupervisor
        FROM bdcorp.tbusuario a
        JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
        WHERE a.perfil = 0
          AND b.status = 'Ativo'
          AND a.nome <> ''
        ORDER BY a.nome";

$resultado = app_query($sql) or die(app_db_error());
while ($row = app_fetch_array($resultado)) {
    if (!is_array($row)) {
        continue;
    }

    $matriculatec = trim(normalizarTextoTransferir($row['matricula'] ?? ($row[0] ?? '')));
    $nometec = trim(normalizarTextoTransferir($row['nome'] ?? ($row[1] ?? '')));
    $idtbsup = trim(normalizarTextoTransferir($row['idtbsupervisor'] ?? ($row[2] ?? '')));

    $nomesup = '';
    if ($idtbsup !== '') {
        $idSupEsc = addslashes($idtbsup);
        $sql2 = "SELECT a.matricula, b.nome
                 FROM bdcorp.tbsupervisor a
                 JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
                 WHERE a.idtbsupervisor = '$idSupEsc'
                 LIMIT 1";
        $resultado2 = app_query($sql2) or die(app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nomesup = is_array($row2) ? trim(normalizarTextoTransferir($row2['nome'] ?? ($row2[1] ?? ''))) : '';
    }

    $tecnicosAtivos[] = [
        'matricula' => $matriculatec,
        'nome'      => $nometec,
        'supervisor'=> $nomesup !== '' ? $nomesup : 'Sem supervisor',
    ];
}

if (isset($conexao)) {
    app_db_close($conexao);
}

$nomeSupSafe = htmlspecialchars(normalizarTextoTransferir($nome), ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Transferir Técnico" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Transferir Técnico | Portal FFA</title>
  <link href="src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="src/vendor/jquery/jquery-3.2.1.min.js"></script>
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
      max-width: 1300px;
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

    #tabelaTransferir {
      font-size: 0.88rem;
      width: 100% !important;
    }

    #tabelaTransferir th,
    #tabelaTransferir td {
      vertical-align: middle;
    }

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.9rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized">
  <!-- nav -->
  <?php include "menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-exchange-alt me-2"></i>Transferir Técnico
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Supervisor: <strong><?= $nomeSupSafe ?></strong>
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-users text-primary me-1"></i>
                Técnicos Ativos: <strong><?= count($tecnicosAtivos) ?></strong>
              </span>
            </div>
          </div>

          <!-- Card da Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-table me-2 text-primary"></i>Relação de Técnicos para Transferência
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabelaTransferir" class="table table-striped table-bordered align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Supervisor Atual</th>
                      <th class="text-nowrap">Transferir</th>
                    </tr>
                  </thead>

                  <tbody>
                    <?php foreach ($tecnicosAtivos as $tec): ?>
                      <?php
                      $matSafe = htmlspecialchars($tec['matricula'], ENT_QUOTES, 'UTF-8');
                      $nomeSafe = htmlspecialchars($tec['nome'], ENT_QUOTES, 'UTF-8');
                      $supSafe = htmlspecialchars($tec['supervisor'], ENT_QUOTES, 'UTF-8');
                      ?>
                      <tr>
                        <td class="text-nowrap"><?= $matSafe ?></td>
                        <td class="text-nowrap"><?= $nomeSafe ?></td>
                        <td class="text-nowrap"><?= $supSafe ?></td>
                        <td class="text-nowrap">
                          <form action="./control/transferirtec.php" method="post" class="m-0">
                            <input type="hidden" name="matriculatec" value="<?= $matSafe ?>" />
                            <button type="submit" class="btn btn-success mobile-touch-btn px-3">
                              <i class="fas fa-user-check"></i>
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
        $('#tabelaTransferir').DataTable({
          order: [[1, 'asc']],
          scrollX: true,
          language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.1/i18n/pt-BR.json'
          }
        });
      }
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
</body>

</html>