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
} elseif ($perfil <> '4' && $perfil <> '5' && $perfil <> '11') {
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

$unidade = $_POST['unidade'] ?? '';
$unidadef = !empty($unidade) ? $unidade : '';

if ($matricula == '160030' || $matricula == '501285' || $matricula == '410039' || $matricula == '411425' || $matricula == '003931') {
  $npode = "não pode";
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Listagem Geral de Condutores" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Listagem Geral de Condutores | Frotas</title>

  <!-- Material Symbols -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20,400,0,0" />

  <!-- Estilos próprios / Bootstrap -->
  <link href="../src/css/styles.css" rel="stylesheet" />

  <!-- DataTables Bootstrap 5 CSS -->
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

  <style type="text/css">
    body {
      background-color: #f4f6f9;
      font-size: 13px;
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
      font-weight: 700;
      text-transform: uppercase;
      font-size: 0.72rem;
      letter-spacing: 0.04em;
      border-bottom: 2px solid #e2e8f0;
      white-space: nowrap;
      padding: 0.85rem 0.65rem;
    }

    .table tbody td {
      vertical-align: middle;
      font-size: 0.82rem;
      color: #1e293b;
      padding: 0.65rem;
    }

    .badge-code {
      background-color: #e2e8f0;
      color: #1e293b;
      font-weight: 600;
      padding: 0.3em 0.6em;
      border-radius: 6px;
      font-family: monospace;
      font-size: 0.82rem;
      display: inline-block;
    }

    .badge-placa {
      background-color: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
      font-weight: 700;
      padding: 0.25em 0.55em;
      border-radius: 6px;
      font-family: monospace;
      font-size: 0.82rem;
      display: inline-block;
    }

    .btn-icon-inline {
      border: none;
      background: transparent;
      color: #64748b;
      padding: 2px 4px;
      border-radius: 4px;
      display: inline-flex;
      align-items: center;
      transition: color 0.15s ease, background-color 0.15s ease;
    }

    .btn-icon-inline:hover {
      color: #0d6efd;
      background-color: #e2e8f0;
    }

    .btn-table-action {
      border: 1px solid #cbd5e1;
      background-color: #f8fafc;
      color: #334155;
      border-radius: 8px;
      padding: 0.3rem 0.55rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: all 0.15s ease;
    }

    .btn-table-action:hover {
      background-color: #e2e8f0;
      border-color: #94a3b8;
      color: #0f172a;
    }

    .btn-toolbar-custom {
      border-radius: 8px;
      font-size: 0.82rem;
      font-weight: 600;
      padding: 0.48rem 0.95rem;
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
    }

    .dataTables_wrapper .dataTables_filter input,
    .dataTables_wrapper .dataTables_length select {
      border-radius: 8px;
      border: 1px solid #cbd5e1;
      font-size: 0.82rem;
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

  <!-- nav -->
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-4 mt-4">

        <!-- Cabeçalho -->
        <div class="page-header-card mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
          <div>
            <h1 class="h3 mb-1 fw-bold">
              <i class="fas fa-users-cog me-2"></i>Listagem Geral de Condutores
            </h1>
            <p class="mb-0 text-light opacity-75 small">
              Consulta de condutores vinculados à frota, situação cadastral, CNH e histórico de movimentações.
            </p>
          </div>
          <div>
            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
              <i class="fas fa-map-marker-alt text-primary me-1"></i>
              Unidade: <strong><?= !empty($unidadef) ? htmlspecialchars($unidadef) : 'Nenhuma selecionada' ?></strong>
            </span>
          </div>
        </div>

        <!-- Card de Filtros e Avisos -->
        <div class="card card-custom mb-4">
          <div class="card-body p-4">
            <div class="row g-2 mb-3">
              <div class="col-12">
                <div class="alert alert-light border d-flex align-items-start gap-2 mb-2 py-2 px-3 rounded-3" style="background-color: #f8fafc;">
                  <i class="fas fa-info-circle text-primary mt-1"></i>
                  <div class="small text-secondary">
                    <strong>Dica:</strong> Esta tela inicia sem resultados para otimizar o carregamento. Selecione uma unidade e clique em <strong>Filtrar</strong>.
                    <br>
                    Visando a unificação dos processos, a associação ou dissociação do veículo ao condutor deve ser realizada através de um <strong>checklist (vistoria)</strong>.
                  </div>
                </div>
              </div>
            </div>

            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3">
              <!-- Formulário de Filtro -->
              <form action="./listagemgeralcondutores.php" method="POST" class="d-flex flex-wrap align-items-end gap-2">
                <div>
                  <label for="unidade" class="form-label fw-semibold text-secondary small text-uppercase mb-1">
                    Selecione a Unidade
                  </label>
                  <select class="form-select" id="unidade" name="unidade" style="min-width: 190px;">
                    <option value="" <?= ($unidadef == '') ? 'selected' : '' ?>>Selecione...</option>
                    <option value="RJ" <?= ($unidadef == 'RJ') ? 'selected' : '' ?>>RJ - Rio de Janeiro</option>
                    <option value="PR" <?= ($unidadef == 'PR') ? 'selected' : '' ?>>PR - Paraná</option>
                    <option value="SP" <?= ($unidadef == 'SP') ? 'selected' : '' ?>>SP - São Paulo</option>
                    <option value="MG" <?= ($unidadef == 'MG') ? 'selected' : '' ?>>MG - Minas Gerais</option>
                    <option value="ES" <?= ($unidadef == 'ES') ? 'selected' : '' ?>>ES - Espírito Santo</option>
                    <option value="TODOS" <?= ($unidadef == 'TODOS') ? 'selected' : '' ?>>TODOS</option>
                  </select>
                </div>

                <button type="submit" class="btn btn-success btn-toolbar-custom">
                  <i class="fas fa-filter"></i> Filtrar
                </button>
              </form>

              <!-- Barra de Ações do Perfil 4 -->
              <?php if ($perfil == 4 && empty($npode)): ?>
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <form action="https://ffa.frotas.painel-telecom.com/gestao/importcnh.php" method="post" target="_blank" class="m-0">
                    <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula) ?>">
                    <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars($perfil) ?>">
                    <button type="submit" class="btn btn-primary btn-toolbar-custom">
                      <i class="fas fa-file-import"></i> Importar CNHs em Lote
                    </button>
                  </form>

                  <a class="btn btn-success btn-toolbar-custom" target="_blank" href="https://ffa.frotas.painel-telecom.com/gestao/listagemfuncionarios2.php">
                    <i class="fas fa-plus-circle"></i> Cadastrar Nova CNH
                  </a>

                  <a class="btn btn-secondary btn-toolbar-custom" target="_blank" href="https://ffa.frotas.painel-telecom.com/gestao/listagemcnh.php">
                    <i class="fas fa-id-card"></i> CNHs Cadastradas
                  </a>

                  <form action="https://ffa.frotas.painel-telecom.com/gestao/control/gerarexceltodoscond.php" target="_blank" method="POST" class="m-0">
                    <input type="hidden" name="unidadef" value="<?= htmlspecialchars($unidadef) ?>">
                    <button type="submit" class="btn btn-outline-success btn-toolbar-custom">
                      <i class="fas fa-file-excel"></i> Excel Todos Condutores
                    </button>
                  </form>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Card da Tabela -->
        <div class="card card-custom">
          <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark">
              <i class="fas fa-table text-secondary me-2"></i>Condutores Encontrados
            </span>
          </div>

          <div class="card-body p-4">
            <?php if (empty($unidadef)): ?>
              <div class="alert alert-info border-0 d-flex align-items-center gap-2 mb-4" style="background-color: #eff6ff; color: #1e40af;">
                <i class="fas fa-hand-pointer"></i>
                <span>Selecione uma unidade acima e clique em <strong>Filtrar</strong> para carregar os dados.</span>
              </div>
            <?php endif; ?>

            <div class="table-responsive">
              <table id="tabela1" class="table table-hover align-middle w-100">
                <thead>
                  <tr>
                    <th>Matrícula</th>
                    <th>Nome</th>
                    <th>Situação Func.</th>
                    <th>Centro de Custo</th>
                    <th>Status Condutor</th>
                    <th>Placa</th>
                    <th>Data Associação</th>
                    <th>Data Dissociação</th>
                    <th class="text-center">CNH</th>
                    <th class="text-center">Docs</th>
                    <th>Atualizado em</th>
                    <th>Atualizado por</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  if (!empty($unidadef)) {
                    if ($unidadef === 'TODOS') {
                      $sql = "SELECT DISTINCT(matricula) FROM bdfrota.tbcondutor WHERE placaassoc<>'ABC1234' AND matricula<>'003535' AND matricula<>'004115' AND placaassoc<>'ABC1245';";
                    } else {
                      $sql = "SELECT DISTINCT(matricula) FROM bdfrota.tbcondutor WHERE matricula<>'003535' AND matricula<>'004115' AND placaassoc<>'ABC1234' AND placaassoc<>'ABC1245' AND placaassoc IN (SELECT placa FROM bdfrota.tbveiculo WHERE unidade='$unidadef');";
                    }

                    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

                    while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)) {
                      $matcond = $row['matricula'];

                      $sql2 = "SELECT MAX(idtbcondutor) AS id FROM bdfrota.tbcondutor WHERE matricula='$matcond';";
                      $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
                      $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
                      $id = $row2['id'];

                      // Pegando os dados do último id
                      $sql3 = "SELECT * FROM bdfrota.tbcondutor WHERE idtbcondutor = '$id'";
                      $resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));
                      $row3 = app_fetch_array($resultado3, PDO::FETCH_BOTH);
                      $idtbcondutor = $row3['idtbcondutor'] ?? '';
                      $datadissoc = $row3['datadissoc'] ?? '0000-00-00 00:00:00';
                      $dataassoc = $row3['dataassoc'] ?? '0000-00-00 00:00:00';
                      $placaassoc = $row3['placaassoc'] ?? '';
                      $ativo = $row3['ativo'] ?? 0;

                      $sql4 = "SELECT nome, status, ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$matcond'";
                      $resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));
                      $row4 = app_fetch_array($resultado4, PDO::FETCH_BOTH);

                      $nomecond = $row4['nome'] ?? '';
                      $statusfunc = $row4['status'] ?? '';
                      $statusfunc = ($statusfunc == 4) ? 'Afastado' : $statusfunc;
                      $ccusto = $row4['ccusto'] ?? '';

                      $sqlCnh = "SELECT matricula FROM bdfrota.tbcnh WHERE matricula='$matcond';";
                      $resultadoCnh = app_query($conexao, $sqlCnh) or die(app_db_error($conexao));
                      $lin3 = app_num_rows($resultadoCnh);

                      // Tratando datas
                      if ($dataassoc == '0000-00-00 00:00:00' || empty($dataassoc)) {
                        $datafim = "00/00/0000";
                      } else {
                        $dataassoc1 = new DateTime($dataassoc);
                        $datafim = $dataassoc1->format('d/m/Y');
                      }

                      if ($datadissoc == '0000-00-00 00:00:00' || empty($datadissoc)) {
                        $datadfim = "00/00/0000";
                      } else {
                        $datadissoc1 = new DateTime($datadissoc);
                        $datadfim = $datadissoc1->format('d/m/Y');
                      }

                      $sql5 = "SELECT MAX(idtblog) AS idtblog FROM bdfrota.tblog WHERE matricula='$matcond' AND (tipo='cadastro' OR tipo='edição');";
                      $resultado5 = app_query($conexao, $sql5) or die(app_db_error($conexao));
                      $row5 = app_fetch_array($resultado5, PDO::FETCH_BOTH);
                      $idtblog1 = $row5['idtblog'] ?? '';

                      $sql6 = "SELECT acao, mat_autor, data_e_hora FROM bdfrota.tblog WHERE idtblog='$idtblog1'";
                      $resultado6 = app_query($conexao, $sql6) or die(app_db_error($conexao));
                      $row6 = app_fetch_array($resultado6, PDO::FETCH_BOTH);
                      $acao1 = $row6['acao'] ?? '';
                      $autor1 = $row6['mat_autor'] ?? '';
                      $datamov = $row6['data_e_hora'] ?? '';

                      // Seleciona nome autor da última modificação
                      if ($autor1 == '003535' || $autor1 == '003427') {
                        $autor1 = 'EQUIPE TI';
                      } elseif (!empty($autor1)) {
                        $sql7 = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula='$autor1';";
                        $resultado7 = app_query($conexao, $sql7) or die(app_db_error($conexao));
                        $row7 = app_fetch_array($resultado7, PDO::FETCH_BOTH);
                        $autor1 = $row7['nome'] ?? '';
                      }

                      if (!empty($datamov)) {
                        $datamov1 = new DateTime($datamov);
                        $datamovf = $datamov1->format('d/m/Y');
                      } else {
                        $datamovf = "";
                      }

                      // Badges de status
                      if ($ativo == 1) {
                        $badgeCondutor = "<span class='badge bg-success-subtle text-success border border-success-subtle'>Ativo</span>";
                      } else {
                        $badgeCondutor = "<span class='badge bg-secondary-subtle text-secondary border border-secondary-subtle'>Não ativo</span>";
                      }

                      $statusLower = mb_strtolower((string)$statusfunc, 'UTF-8');
                      if ($statusLower === 'demitido') {
                        $badgeFunc = "<span class='badge bg-danger-subtle text-danger border border-danger-subtle'>" . htmlspecialchars($statusfunc) . "</span>";
                      } elseif ($statusLower === 'afastado') {
                        $badgeFunc = "<span class='badge bg-warning-subtle text-dark border border-warning-subtle'>" . htmlspecialchars($statusfunc) . "</span>";
                      } else {
                        $badgeFunc = "<span class='badge bg-primary-subtle text-primary border border-primary-subtle'>" . htmlspecialchars($statusfunc) . "</span>";
                      }

                      if ($perfil == 4 && empty($npode)) {
                        if ($lin3 > 0) {
                          $editarcnh = "
                          <td class='text-center'>
                            <form method='post' action='https://ffa.frotas.painel-telecom.com/gestao/editarcnh.php' target='_blank' class='m-0'>
                              <input type='hidden' name='matricula' value='$matcond'>
                              <input type='hidden' name='matr_autor' value='$matricula'>
                              <input type='hidden' name='perfil' value='$perfil'>
                              <button class='btn-table-action' type='submit' title='Editar CNH'>
                                <span class='material-symbols-outlined' style='font-size:18px;'>edit_note</span>
                              </button>
                            </form>
                          </td>";
                        } else {
                          $editarcnh = "
                          <td class='text-center'>
                            <form method='post' action='https://ffa.frotas.painel-telecom.com/gestao/cadastrocnh.php' target='_blank' class='m-0'>
                              <input type='hidden' name='matricula' value='$matcond'>
                              <input type='hidden' name='matr_autor' value='$matricula'>
                              <input type='hidden' name='perfil' value='$perfil'>
                              <button class='btn-table-action text-warning' type='submit' title='Cadastrar CNH'>
                                <span class='material-symbols-outlined' style='font-size:18px;'>id_card</span>
                              </button>
                            </form>
                          </td>";
                        }

                        $anexardocs = "
                        <td class='text-center'>
                          <form method='post' action='https://ffa.frotas.painel-telecom.com/gestao/enviardocscond.php' target='_blank' class='m-0'>
                            <input type='hidden' name='matcondutor' value='$matcond'>
                            <input type='hidden' name='matr_autor' value='$matricula'>
                            <input type='hidden' name='perf_autor' value='$perfil'>
                            <button class='btn-table-action' type='submit' title='Anexar documentos'>
                              <span class='material-symbols-outlined' style='font-size:18px;'>attach_file</span>
                            </button>
                          </form>
                        </td>";
                      } else {
                        $editarcnh = "<td class='text-center text-muted'>-</td>";
                        $anexardocs = "<td class='text-center text-muted'>-</td>";
                      }

                      $title = !empty($acao1) ? htmlspecialchars("Descrição: $acao1; Realizado por: $autor1", ENT_QUOTES, 'UTF-8') : '';

                      $infocond = "
                      <form method='post' action='./dadoscondutor.php' target='_blank' class='d-inline m-0'>
                        <input type='hidden' name='matcond' value='$matcond'/>
                        <button type='submit' class='btn-icon-inline' title='Histórico do Condutor'>
                          <span style='font-size:16px;' class='material-symbols-outlined'>info</span>
                        </button>
                      </form>";

                      $infoplaca = !empty($placaassoc) ? "
                      <form method='post' action='./dadosplaca.php' target='_blank' class='d-inline m-0'>
                        <input type='hidden' name='placa' value='$placaassoc'/>
                        <button type='submit' class='btn-icon-inline' title='Histórico da Placa'>
                          <span style='font-size:16px;' class='material-symbols-outlined'>info</span>
                        </button>
                      </form>" : "";

                      if ($matcond != '' && $nomecond != '') {
                        $matcondSafe = htmlspecialchars($matcond, ENT_QUOTES, 'UTF-8');
                        $nomecondSafe = htmlspecialchars($nomecond, ENT_QUOTES, 'UTF-8');
                        $ccustoSafe = htmlspecialchars($ccusto, ENT_QUOTES, 'UTF-8');
                        $placaSafe = htmlspecialchars($placaassoc, ENT_QUOTES, 'UTF-8');
                        $autorSafe = htmlspecialchars($autor1, ENT_QUOTES, 'UTF-8');

                        print "
                        <tr>
                          <td><span class='badge-code'>$matcondSafe</span></td>
                          <td>
                            <div class='d-flex align-items-center justify-content-between gap-1'>
                              <span class='fw-semibold'>$nomecondSafe</span>
                              $infocond
                            </div>
                          </td>
                          <td>$badgeFunc</td>
                          <td class='text-muted'>$ccustoSafe</td>
                          <td>$badgeCondutor</td>
                          <td>
                            <div class='d-flex align-items-center gap-1'>
                              <span class='badge-placa'>$placaSafe</span>
                              $infoplaca
                            </div>
                          </td>
                          <td>$datafim</td>
                          <td>$datadfim</td>
                          $editarcnh
                          $anexardocs
                          <td title='$title'>$datamovf</td>
                          <td class='text-muted small'>$autorSafe</td>
                        </tr>";
                      }
                    }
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

  <!-- FontAwesome JS -->
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- Bootstrap -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

  <!-- jQuery -->
  <script type="text/javascript" src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

  <!-- DataTables + Bootstrap 5 -->
  <script type="text/javascript" src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
  <script type="text/javascript" src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

  <!-- Moment.js & Date Sorting -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.24.0/moment.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.24.0/locale/pt-br.js"></script>
  <script src="https://cdn.datatables.net/plug-ins/1.10.21/sorting/datetime-moment.js"></script>
  <script type="text/javascript" src="https://cdn.datatables.net/plug-ins/1.10.20/sorting/date-eu.js"></script>

  <script src="../src/js/scripts.js"></script>

  <script type="text/javascript">
    $(document).ready(function () {
      if ($.fn.dataTable && $.fn.dataTable.moment) {
        $.fn.dataTable.moment('DD/MM/YYYY');
      }

      $('#tabela1').DataTable({
        pageLength: 15,
        lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Todos"]],
        order: [[1, 'asc']],
        columns: [
          null,                // Matrícula
          null,                // Nome
          null,                // Situação Func.
          null,                // Centro de Custo
          null,                // Status Condutor
          null,                // Placa
          { type: "date-eu" }, // Data Associação
          { type: "date-eu" }, // Data Dissociação
          { orderable: false }, // CNH
          { orderable: false }, // Docs
          { type: "date-eu" }, // Atualizado em
          null                 // Atualizado por
        ],
        language: {
          decimal: ",",
          emptyTable: "Nenhum condutor encontrado para o filtro selecionado.",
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
    });
  </script>

</body>

</html>