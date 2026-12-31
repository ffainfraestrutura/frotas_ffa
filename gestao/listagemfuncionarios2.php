<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600;
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nome     = $_SESSION['nome'] ?? null;
$usuariof = $_SESSION['usuario'] ?? null;
$matricula = $_SESSION['matricula'] ?? null;
$perfil   = $_SESSION['perfil'] ?? null;
$tipo     = $_SESSION['tipo'] ?? null;

if ($perfil === null) {
    echo "<script>alert('Você deve logar para ter acesso');window.location='../index.php';</script>";
    exit;
} elseif (in_array((string)$perfil, ['0', '1', '2', '3'], true)) {
    echo "<script>alert('Você não tem permissão');window.location='../index.php';</script>";
    exit;
}

$_SESSION['perfil']    = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome']      = $nome;
$_SESSION['usuario']   = $usuariof;
$_SESSION['tipo']      = $tipo;

include "../conecta2.php";
header("Content-type: text/html; charset=utf-8");

// Busca o estado do usuário logado
$sqla = "SELECT estado FROM bdcorp.tbfuncionario WHERE matricula = '$matricula';";
$resultadoa = app_query($conexao, $sqla) or die(app_db_error($conexao));
$rowa = app_fetch_array($resultadoa, PDO::FETCH_BOTH);
$estadofunc = $rowa['estado'] ?? 'RJ';

// Define a unidade selecionada (POST tem prioridade; senão usa o estado do funcionário)
$unidadef = $_POST['unidade'] ?? (!empty($estadofunc) ? $estadofunc : 'RJ');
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
  <meta name="description" content="FFA Infraestrutura - Listagem de Funcionários" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Listagem de Funcionários | CNH</title>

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

    .btn-cnh {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 0.35rem 0.75rem;
      font-size: 0.82rem;
      font-weight: 500;
      border-radius: 8px;
      transition: all 0.2s ease;
    }

    .btn-cnh .material-symbols-outlined {
      font-size: 18px;
    }

    .dataTables_wrapper .dataTables_filter input {
      border-radius: 8px;
      padding: 0.35rem 0.75rem;
      border: 1px solid #cbd5e1;
    }

    .dataTables_wrapper .dataTables_length select {
      border-radius: 8px;
      padding: 0.35rem 1.75rem 0.35rem 0.75rem;
      border: 1px solid #cbd5e1;
    }
  </style>
</head>

<body class="sb-nav-fixed sb-sidenav-toggled">

  <!-- Menu Lateral / Superior -->
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-4 mt-4" style="max-width: 1320px;">

        <!-- Cabeçalho -->
        <div class="page-header-card mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
          <div>
            <h1 class="h3 mb-1 fw-bold">
              <i class="fas fa-id-card me-2"></i>Listagem de Funcionários
            </h1>
            <p class="mb-0 text-light opacity-75 small">
              Selecione um colaborador abaixo para realizar o cadastro da CNH no sistema de frotas.
            </p>
          </div>
          <div>
            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
              <i class="fas fa-map-marker-alt text-primary me-1"></i>
              Unidade atual: <strong><?= htmlspecialchars($unidadef) ?></strong>
            </span>
          </div>
        </div>

        <!-- Card de Filtro -->
        <div class="card card-custom mb-4">
          <div class="card-body p-4">
            <div class="alert alert-info d-flex align-items-center border-0 rounded-3 mb-3 py-2 px-3" role="alert" style="background-color: #eff6ff; color: #1e40af; font-size: 0.875rem;">
              <i class="fas fa-info-circle me-2 fs-5"></i>
              <div>
                Para otimizar o carregamento, são exibidos inicialmente os colaboradores do seu estado. Para visualizar toda a empresa, filtre por <strong>TODOS</strong>.
              </div>
            </div>

            <form action="./listagemfuncionarios2.php" method="POST" class="row g-3 align-items-end">
              <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                <label for="unidade" class="form-label fw-semibold text-secondary small text-uppercase">
                  Selecione a Unidade
                </label>
                <select class="form-select" id="unidade" name="unidade">
                  <option value="RJ" <?= ($unidadef === 'RJ') ? 'selected' : '' ?>>Rio de Janeiro (RJ)</option>
                  <option value="PR" <?= ($unidadef === 'PR') ? 'selected' : '' ?>>Paraná (PR)</option>
                  <option value="SP" <?= ($unidadef === 'SP') ? 'selected' : '' ?>>São Paulo (SP)</option>
                  <option value="TODOS" <?= ($unidadef === 'TODOS') ? 'selected' : '' ?>>Todas as Unidades (TODOS)</option>
                </select>
              </div>
              <div class="col-12 col-sm-auto">
                <button type="submit" class="btn btn-success px-4">
                  <i class="fas fa-filter me-1"></i> Filtrar
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Card da Tabela -->
        <div class="card card-custom">
          <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
            <span class="fw-semibold text-dark">
              <i class="fas fa-users text-secondary me-2"></i>Colaboradores Pendentes de Cadastro
            </span>
          </div>
          <div class="card-body p-4">
            <div class="table-responsive">
              <table id="tabela1" class="table table-hover align-middle w-100">
                <thead>
                  <tr>
                    <th style="width: 130px;">Matrícula</th>
                    <th>Nome</th>
                    <th>Centro de Custo</th>
                    <th class="text-center" style="width: 170px;">Ação</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  if ($unidadef === 'TODOS') {
                      $sql = "SELECT idtbfuncionario, matricula, nome, ccusto 
                              FROM bdcorp.tbfuncionario 
                              WHERE status <> 'Demitido' 
                                AND matricula NOT IN (SELECT matricula FROM bdfrota.tbcnh WHERE matricula IS NOT NULL) 
                                AND matricula <> '999999' 
                              ORDER BY nome;";
                  } else {
                      $sql = "SELECT idtbfuncionario, matricula, nome, ccusto 
                              FROM bdcorp.tbfuncionario 
                              WHERE status <> 'Demitido' 
                                AND matricula NOT IN (SELECT matricula FROM bdfrota.tbcnh WHERE matricula IS NOT NULL) 
                                AND matricula <> '999999' 
                                AND estado = '$unidadef' 
                              ORDER BY nome;";
                  }

                  $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

                  while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)) {
                      $matriculaFunc = htmlspecialchars($row['matricula'], ENT_QUOTES, 'UTF-8');
                      $nomeFunc      = htmlspecialchars(($row['nome']), ENT_QUOTES, 'UTF-8');
                      $ccustoFunc    = htmlspecialchars(($row['ccusto'] ?? ''), ENT_QUOTES, 'UTF-8');

                      echo "
                      <tr>
                        <td><span class='badge-matricula'>{$matriculaFunc}</span></td>
                        <td class='fw-medium'>{$nomeFunc}</td>
                        <td class='text-muted'>{$ccustoFunc}</td>
                        <td class='text-center'>
                          <form method='post' action='./cadastrocnh.php' target='_blank' class='m-0'>
                            <input type='hidden' name='matricula' value='{$matriculaFunc}'>
                            <button type='submit' class='btn btn-outline-warning text-dark btn-cnh' title='Cadastrar CNH para {$nomeFunc}'>
                              <span class='material-symbols-outlined text-warning'>id_card</span>
                              Cadastrar CNH
                            </button>
                          </form>
                        </td>
                      </tr>";
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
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

  <!-- Scripts Bootstrap e Template -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  

  <!-- Inicialização do DataTables -->
  <script>
    $(document).ready(function () {
      $('#tabela1').DataTable({
        responsive: true,
        pageLength: 15,
        lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Todos"]],
        order: [[1, 'asc']],
        columnDefs: [
          { orderable: false, targets: 3 }
        ],
        language: {
          decimal: "",
          emptyTable: "Nenhum colaborador pendente de cadastro encontrado.",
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
<script src="../src/js/scripts.js"></script>
</body>
</html>