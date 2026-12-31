<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nomeUsuario = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipoUsuario = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
}

if ((string)$perfil === '') {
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

function formatarDataMeusChamados($valorData)
{
    $limpa = trim((string)$valorData);
    if ($limpa === '' || $limpa === '0000-00-00' || strpos($limpa, '0000-00-00') === 0) {
        return '-';
    }

    try {
        $dt = new DateTime($limpa);
        return $dt->format('d/m/Y');
    } catch (Throwable $e) {
        return '-';
    }
}

$sql = "SELECT * FROM bdfrota.tbchamados WHERE nome = :nome ORDER BY data_abert DESC";
$stmt = app_prepare_strict(app_db('FROTAS'), $sql);
$stmt->bindValue(':nome', (string)$nomeUsuario, PDO::PARAM_STR);
app_stmt_execute($stmt);

$chamadosUsuario = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $placa = trim(($row['placa'] ?? ''));
    $dataAbertFormatada = formatarDataMeusChamados($row['data_abert'] ?? '');
    $dataFechFormatada = formatarDataMeusChamados($row['data_fech'] ?? '');
    $statusRaw = (string)($row['status'] ?? '');

    if ($statusRaw === '1') {
        $statusf = 'Aberto';
    } elseif ($statusRaw === '2') {
        $statusf = 'Fechado';
    } elseif ($statusRaw === '3') {
        $statusf = 'Agendado';
    } elseif ($statusRaw === '4') {
        $statusf = 'Cancelado';
    } else {
        $statusf = '-';
    }

    $tipodechamado = trim(($row['tipodechamado'] ?? ''));
    $tiposinistro = trim(($row['tiposinistro'] ?? ''));
    $tipomanuprev = trim(($row['tipomanuprev'] ?? ''));
    $tipomanucor = trim(($row['tipomanucor'] ?? ''));
    $enderecog = trim(($row['enderecog'] ?? ''));
    $respostaRaw = trim(($row['resposta'] ?? ''));
    $resposta = $respostaRaw !== '' ? $respostaRaw : '-';

    if ($tipodechamado === 'Comunicado de Sinistro') {
        $tipoProblema = $tiposinistro;
    } elseif ($tipodechamado === 'Solicitação de Manutenção Preventiva') {
        $tipoProblema = $tipomanuprev;
    } elseif ($tipodechamado === 'Solicitação de Manutenção Corretiva') {
        $tipoProblema = $tipomanucor;
    } elseif ($tipodechamado === 'Solicitação de Guincho') {
        $tipoProblema = $enderecog;
    } else {
        $tipoProblema = '';
    }

    $chamadosUsuario[] = [
        'placa'       => $placa,
        'data_abert'  => $dataAbertFormatada,
        'status'      => $statusf,
        'categoria'   => $tipodechamado,
        'problema'    => $tipoProblema,
        'resposta'    => $resposta,
        'data_fech'   => $dataFechFormatada,
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Meus Chamados" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Meus Chamados | Portal FFA</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css" />
  <link href="../src/css/styles.css" rel="stylesheet" />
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

    .table-meus-chamados {
      font-size: 0.84rem;
    }

    .table-meus-chamados th,
    .table-meus-chamados td {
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
                <i class="fas fa-ticket-alt me-2"></i>Meus Chamados
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Acompanhamento dos chamados abertos por <?= htmlspecialchars(($nomeUsuario), ENT_QUOTES, 'UTF-8') ?>
              </p>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Histórico de Chamados
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($chamadosUsuario) ?> chamado(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabela1" class="table table-striped table-bordered table-hover table-meus-chamados align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-center"></th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Data de abertura</th>
                      <th class="text-nowrap">Status</th>
                      <th class="text-nowrap">Categoria</th>
                      <th class="text-nowrap">Problema / Endereço (para guincho)</th>
                      <th class="text-nowrap">Resposta</th>
                      <th class="text-nowrap">Data de fechamento</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($chamadosUsuario as $item): ?>
                      <tr>
                        <td class="text-center">
                          <span class="material-symbols-outlined align-middle">add</span>
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['data_abert'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['categoria'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($item['problema'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($item['resposta'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['data_fech'], ENT_QUOTES, 'UTF-8') ?></td>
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

  <script type="text/javascript" src="https://code.jquery.com/jquery-3.5.1.js"></script>
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>
  <script type="text/javascript" src="https://cdn.datatables.net/responsive/2.2.3/js/dataTables.responsive.min.js"></script>
  <script type="text/javascript" src="https://cdn.datatables.net/select/1.3.1/js/dataTables.select.min.js"></script>
  <script src="https://cdn.datatables.net/plug-ins/1.10.12/sorting/date-eu.js"></script>
  <script src="../src/js/scripts.js"></script>

  <script type="text/javascript">
    $(document).ready(function () {
      $('#tabela1').DataTable({
        responsive: true,
        columns: [
          { orderable: false },
          null,
          { type: 'date-eu' },
          null,
          null,
          null,
          null,
          { type: 'date-eu' }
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
  </script>
</body>

</html>