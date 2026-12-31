<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
$tipo = $_SESSION['tipo'];

if ($perfil === null) {
  echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
  exit;
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
  echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
  exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

include "../conecta2.php";
header("Content-type: text/html; charset=utf-8");

$sqla = "SELECT estado FROM bdcorp.tbfuncionario WHERE matricula='$matricula';";
$resultadoa = app_query($conexao, $sqla) or die(app_db_error($conexao));
$rowa = app_fetch_array($resultadoa, PDO::FETCH_BOTH);
$estadofunc = $rowa['estado'] ?? '';

$unidade = $_POST['unidade'] ?? 'RJ';

if (!empty($unidade)) {
  $unidadef = $unidade;
} else {
  $unidadef = !empty($estadofunc) ? $estadofunc : 'RJ';
}

$unidadesPermitidas = ['RJ', 'PR', 'SP', 'TODOS'];
if (!in_array($unidadef, $unidadesPermitidas, true)) {
  $unidadef = 'RJ';
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Listagem de CNHs Cadastradas" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Listagem de CNHs | Frotas</title>

  <!-- Estilos base -->
  <link href="../src/css/styles.css" rel="stylesheet" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- Material Symbols -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

  <!-- jQuery & DataTables (Bootstrap 5 + Responsive) -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" />
  <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" />
  <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
  <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
  <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

  <style>
    body {
      background-color: #f4f6f9;
    }

    .page-header-card {
      background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
      color: #ffffff;
      border-radius: 12px;
      padding: 1.5rem 2rem;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
    }

    .card-custom {
      border: none;
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
      background-color: #ffffff;
    }

    .table thead th {
      background-color: #f8fafc;
      color: #334155;
      font-weight: 600;
      text-transform: uppercase;
      font-size: 0.78rem;
      letter-spacing: 0.04em;
      border-bottom: 2px solid #e2e8f0;
      padding-top: 0.85rem;
      padding-bottom: 0.85rem;
    }

    .table tbody td {
      vertical-align: middle;
      font-size: 0.92rem;
      color: #1e293b;
      padding-top: 0.75rem;
      padding-bottom: 0.75rem;
    }

    .badge-matricula {
      background-color: #e2e8f0;
      color: #334155;
      font-weight: 600;
      padding: 0.35em 0.65em;
      border-radius: 6px;
      font-family: monospace;
      font-size: 0.85rem;
    }

    .btn-edit-cnh {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 0.35rem 0.75rem;
      font-size: 0.82rem;
      font-weight: 500;
      border-radius: 8px;
      transition: all 0.2s ease;
    }

    .btn-edit-cnh .material-symbols-outlined {
      font-size: 18px;
    }

    .btn-toolbar-custom {
      border-radius: 8px;
      font-weight: 600;
      font-size: 0.88rem;
      padding: 0.5rem 1rem;
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
    }

    .dataTables_wrapper .dataTables_filter input,
    .dataTables_wrapper .dataTables_length select {
      border-radius: 8px;
      border: 1px solid #cbd5e1;
      padding: 0.35rem 0.75rem;
    }
  </style>
</head>

<body class="sb-nav-fixed sb-sidenav-toggled">

  <!-- nav -->
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-4 mt-4" style="max-width: 1320px;">

        <!-- Cabeçalho -->
        <div class="page-header-card mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
          <div>
            <h1 class="h3 mb-1 fw-bold">
              <i class="fas fa-address-card me-2"></i>Listagem de CNHs Cadastradas
            </h1>
            <p class="mb-0 text-light opacity-75 small">
              Consulte ou edite as Carteiras Nacionais de Habilitação já registradas no sistema de frotas.
            </p>
          </div>
          <div>
            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
              <i class="fas fa-map-marker-alt text-primary me-1"></i>
              Unidade atual: <strong><?= htmlspecialchars($unidadef) ?></strong>
            </span>
          </div>
        </div>

        <!-- Card de Filtro e Novo Cadastro -->
        <div class="card card-custom mb-4">
          <div class="card-body p-4">
            <div class="alert alert-info d-flex align-items-center border-0 rounded-3 mb-3 py-2 px-3" role="alert" style="background-color: #eff6ff; color: #1e40af; font-size: 0.875rem;">
              <i class="fas fa-info-circle me-2 fs-5"></i>
              <div>
                Para otimizar o carregamento, são exibidos inicialmente os colaboradores ativos com CNH cadastrada do seu estado. Para visualizar todos, filtre por <strong>TODOS</strong>.
              </div>
            </div>

            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3">
              <form action="./listagemcnh.php" method="POST" class="row g-3 align-items-end m-0">
                <div class="col-12 col-sm-auto" style="min-width: 210px;">
                  <label for="unidade" class="form-label fw-semibold text-secondary small text-uppercase">
                    Selecione a Unidade
                  </label>
                  <select class="form-select" id="unidade" name="unidade">
                    <option value="RJ" <?= ($unidadef == 'RJ') ? 'selected' : '' ?>>Rio de Janeiro (RJ)</option>
                    <option value="PR" <?= ($unidadef == 'PR') ? 'selected' : '' ?>>Paraná (PR)</option>
                    <option value="SP" <?= ($unidadef == 'SP') ? 'selected' : '' ?>>São Paulo (SP)</option>
                    <option value="TODOS" <?= ($unidadef == 'TODOS') ? 'selected' : '' ?>>Todas as Unidades (TODOS)</option>
                  </select>
                </div>

                <div class="col-12 col-sm-auto">
                  <button type="submit" class="btn btn-success btn-toolbar-custom">
                    <i class="fas fa-filter"></i> Filtrar
                  </button>
                </div>
              </form>

              <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-primary btn-toolbar-custom" href="./listagemfuncionarios2.php">
                  <i class="fas fa-plus-circle"></i> Novo Cadastro de CNH
                </a>
              </div>
            </div>

            <p class="text-muted small mt-3 mb-0">
              Caso o colaborador desejado ainda não tenha CNH cadastrada no sistema, utilize <strong>Novo Cadastro de CNH</strong> e retorne a esta tela.
            </p>
          </div>
        </div>

        <!-- Card da Tabela -->
        <div class="card card-custom mb-4">
          <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
            <span class="fw-semibold text-dark">
              <i class="fas fa-id-card text-secondary me-2"></i>Colaboradores com CNH Cadastrada
            </span>
          </div>

          <div class="card-body p-4">
            <div class="table-responsive">
              <table id="tabela1" class="table table-hover align-middle w-100">
                <thead>
                  <tr>
                    <th style="width: 140px;">Matrícula</th>
                    <th>Nome</th>
                    <th class="text-center" style="width: 170px;">Editar CNH</th>
                  </tr>
                </thead>

                <tbody>
                  <?php
                  if ($unidadef === 'TODOS') {
                    $sql = "SELECT * FROM bdfrota.tbcnh WHERE matricula IN (SELECT matricula FROM bdcorp.tbfuncionario WHERE status = 'Ativo');";
                  } else {
                    $sql = "SELECT * FROM bdfrota.tbcnh WHERE matricula IN (SELECT matricula FROM bdcorp.tbfuncionario WHERE estado = '$unidadef' AND status = 'Ativo');";
                  }

                  $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

                  while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)) {
                    $matcond = $row['matricula'];

                    $sql1 = "SELECT nome, status FROM bdcorp.tbfuncionario WHERE matricula = '$matcond';";
                    $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
                    $row1 = app_fetch_array($resultado1, PDO::FETCH_BOTH);
                    $nomeCond = ($row1['nome'] ?? '');
                    $statusFunc = $row1['status'] ?? '';

                    if ($statusFunc === 'Ativo' && !empty($matcond) && !empty($nomeCond)) {
                      $matcondSafe = htmlspecialchars($matcond, ENT_QUOTES, 'UTF-8');
                      $nomeCondSafe = htmlspecialchars($nomeCond, ENT_QUOTES, 'UTF-8');

                      echo "
                      <tr>
                        <td><span class='badge-matricula'>{$matcondSafe}</span></td>
                        <td class='fw-medium'>{$nomeCondSafe}</td>
                        <td class='text-center'>
                          <form method='post' action='./editarcnh.php' target='_blank' class='m-0'>
                            <input type='hidden' name='matricula' value='{$matcondSafe}'>
                            <button type='submit' class='btn btn-outline-primary btn-edit-cnh' title='Editar CNH de {$nomeCondSafe}'>
                              <span class='material-symbols-outlined'>edit_note</span>
                              Editar CNH
                            </button>
                          </form>
                        </td>
                      </tr>";
                    }
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Rodapé de Navegação -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">
          <a class="btn btn-outline-danger btn-toolbar-custom" href="./listagemcondutores.php">
            <i class="fas fa-arrow-left"></i> Voltar para página anterior
          </a>

          <a class="btn btn-secondary btn-toolbar-custom" href="./listagemcondutores.php">
            <i class="fas fa-users"></i> Listar Todos Condutores
          </a>
        </div>

      </div>
    </main>

    <footer class="py-4 bg-white border-top mt-auto">
      <div class="container-fluid px-4">
        <div class="d-flex align-items-center justify-content-between small">
          <div class="text-muted">Copyright &copy; FFA Infraestrutura <?= date('Y') ?></div>
        </div>
      </div>
    </footer>
  </div>

  </div><!-- div para fechar a div que fica aberta no menu.php -->

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

  <script>
    $(document).ready(function () {
      $('#tabela1').DataTable({
        responsive: true,
        pageLength: 15,
        lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Todos"]],
        order: [[1, 'asc']],
        columnDefs: [
          { orderable: false, targets: 2 }
        ],
        language: {
          decimal: ",",
          emptyTable: "Nenhum colaborador com CNH cadastrada encontrado.",
          info: "Mostrando de _START_ até _END_ de _TOTAL_ registros",
          infoEmpty: "Mostrando 0 até 0 de 0 registros",
          infoFiltered: "(filtrado de _MAX_ registros no total)",
          thousands: ".",
          lengthMenu: "Exibir _MENU_ registros",
          loadingRecords: "Carregando...",
          processing: "Processando...",
          search: "Buscar:",
          zeroRecords: "Nenhum resultado encontrado para a busca",
          paginate: {
            first: "Primeira",
            last: "Última",
            next: "Próxima",
            previous: "Anterior"
          }
        }
      });
    });
  </script>

</body>

</html>