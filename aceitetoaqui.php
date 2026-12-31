<?php
// Configurações de localidade e timezone
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');

// Inicia sessão
require_once __DIR__ . '/config/session.php';
$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$filial = $_SESSION['filial'] ?? '';

// Verifica se o usuário está logado
if ($perfil === null || $perfil === '') {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} elseif ((string)$perfil !== '1') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

// Define variáveis de sessão
$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;

$data = date('Y-m-d');

// Inclui arquivos de conexão e funções
include "conecta.php";
$pdo = app_db('FROTAS');
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoToAqui($valor)
{
 return $valor;
}

// Calcula as datas da semana atual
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

$sqlSup = "SELECT idtbsupervisor FROM bdcorp.tbsupervisor WHERE matricula = :p0 LIMIT 1";
$stmtSup = app_prepare_strict($pdo, $sqlSup);
app_stmt_execute($stmtSup, [':p0' => $matricula]);
$rowSup = $stmtSup->fetch(PDO::FETCH_BOTH);
$idtbsupervisor = is_array($rowSup) ? ($rowSup['idtbsupervisor'] ?? ($rowSup[0] ?? '')) : '';

if ($idtbsupervisor === '' || $idtbsupervisor === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
}

$sqlCota = "SELECT 1 FROM bdfrota.tbcotaextraindevida
             WHERE matricula IN (SELECT matricula FROM bdcorp.tbusuario WHERE idtbsupervisor = :p0)
               AND dataac >= :p1
             LIMIT 1";
$stmtCota = app_prepare_strict($pdo, $sqlCota);
app_stmt_execute($stmtCota, [':p0' => $idtbsupervisor, ':p1' => $data . ' 00:00:00']);
$temCotaIndevida = ($stmtCota->fetch(PDO::FETCH_BOTH) !== false);

$sqlLista = "SELECT a.matricula, b.nome, COUNT(c.idtbtoaqui) as total
             FROM bdcorp.tbusuario a
             INNER JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
             INNER JOIN bdfrota.tbtoaqui c ON a.matricula = c.matricula
             WHERE a.idtbsupervisor = :p0
               AND c.aceite = 0
             GROUP BY a.matricula, b.nome
             ORDER BY b.nome";
$stmtLista = app_prepare_strict($pdo, $sqlLista);
app_stmt_execute($stmtLista, [':p0' => $idtbsupervisor]);
$tecnicosPendentes = [];
while ($rowLista = $stmtLista->fetch(PDO::FETCH_BOTH)) {
    if (!is_array($rowLista)) {
        continue;
    }
    $tecnicosPendentes[] = [
        'matricula' => normalizarTextoToAqui($rowLista['matricula'] ?? ($rowLista[0] ?? '')),
        'nome'      => normalizarTextoToAqui($rowLista['nome'] ?? ($rowLista[1] ?? '')),
        'total'     => (int)($rowLista['total'] ?? ($rowLista[2] ?? 0)),
    ];
}

if (isset($conexao)) {
    app_db_close($conexao);
}
if (isset($pdo)) {
    $pdo = null;
}

$nomeSupSafe = htmlspecialchars(normalizarTextoToAqui($nome), ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Aceite Tô Aqui" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Aceite Tô Aqui | Portal FFA</title>
  <link href="src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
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
      max-width: 1200px;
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

    #datatablesSimple,
    #detalhesTable {
      font-size: 0.88rem;
      width: 100% !important;
    }

    #datatablesSimple th,
    #datatablesSimple td,
    #detalhesTable th,
    #detalhesTable td {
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

    .alerta-cota-link {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 44px;
      min-height: 44px;
      background-color: rgba(255, 255, 255, 0.12);
      border-radius: 10px;
      padding: 0.4rem 0.65rem;
      text-decoration: none;
    }

    .alerta-cota-link:hover {
      background-color: rgba(255, 255, 255, 0.22);
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .modal-acoes-wrap {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
      }

      .modal-acoes-wrap .btn {
        width: 100%;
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
                <i class="fas fa-map-marker-alt me-2"></i>Aprovação de Rota — Tô Aqui
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Supervisor: <strong><?= $nomeSupSafe ?></strong> &bull; Semana: <?= htmlspecialchars($segunda, ENT_QUOTES, 'UTF-8') ?> a <?= htmlspecialchars($domingo, ENT_QUOTES, 'UTF-8') ?>
              </p>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-clock text-primary me-1"></i>
                Pendentes: <strong><?= count($tecnicosPendentes) ?></strong>
              </span>
              <?php if ($temCotaIndevida): ?>
                <a href="./cotasdescontosup.php" class="alerta-cota-link" title="Cota extra indevida registrada">
                  <img src="./src/images/email.svg" alt="Ícone de e-mail" style="height: 1.6em; vertical-align: middle;" />
                </a>
              <?php endif; ?>
            </div>
          </div>

          <!-- Card da Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-table me-2 text-primary"></i>Registros Pendentes por Técnico
            </div>

            <div class="card-body p-3 p-md-4">
              <div id="containertab" class="table-responsive">
                <table id="datatablesSimple" class="table table-striped table-bordered align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Pendências</th>
                      <th class="text-nowrap">Ver Detalhes</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($tecnicosPendentes as $tec): ?>
                      <?php
                      $matSafe = htmlspecialchars($tec['matricula'], ENT_QUOTES, 'UTF-8');
                      $nomeTecSafe = htmlspecialchars($tec['nome'], ENT_QUOTES, 'UTF-8');
                      $totalSafe = (int)$tec['total'];
                      ?>
                      <tr>
                        <td class="text-nowrap"><?= $matSafe ?></td>
                        <td class="text-nowrap"><?= $nomeTecSafe ?></td>
                        <td class="text-nowrap"><span class="badge bg-warning text-dark"><?= $totalSafe ?></span></td>
                        <td class="text-nowrap">
                          <button type="button" class="btn btn-outline-info mobile-touch-btn px-3" data-matricula="<?= $matSafe ?>" data-nome="<?= $nomeTecSafe ?>" onclick="verDetalhes(this.dataset.matricula, this.dataset.nome)">
                            <i class="fas fa-eye"></i>
                            <span>Ver Detalhes</span>
                          </button>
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

  <!-- Modal -->
  <div class="modal fade" id="detalhesModal" tabindex="-1" aria-labelledby="detalhesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title" id="detalhesModalLabel">Detalhes de "To Aqui"</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-3 p-md-4">
          <form id="detalhesForm" action="./control/aceitetoaquinh.php" method="post" onsubmit="return validarDecisaoToAqui(this);">
            <input type="hidden" name="matricula" id="matricula" />
            <div class="table-responsive">
              <table id="detalhesTable" class="table table-striped table-bordered align-middle mb-3">
                <thead class="table-light">
                  <tr>
                    <th class="text-nowrap">Seleção</th>
                    <th class="text-nowrap">Motivo</th>
                    <th>Endereço</th>
                    <th>OBS:</th>
                    <th class="text-nowrap">Data</th>
                  </tr>
                </thead>
                <tbody>
                  <!-- Detalhes carregados dinamicamente -->
                </tbody>
              </table>
            </div>
            <div class="d-flex flex-wrap gap-2 modal-acoes-wrap">
              <button type="submit" name="decisao" value="1" class="btn btn-outline-success mobile-touch-btn px-3">
                <i class="fas fa-check"></i>
                <span>Aceitar Selecionado</span>
              </button>
              <button type="submit" name="decisao" value="2" class="btn btn-outline-danger mobile-touch-btn px-3">
                <i class="fas fa-times"></i>
                <span>Rejeitar Selecionado</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
    const limite = 1;
    let modalDetalhesInstance = null;

    function escapeHtmlToAqui(texto) {
      return String(texto ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    }

    function obterModalDetalhes() {
      const el = document.getElementById('detalhesModal');
      if (!el || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
        return null;
      }
      if (!modalDetalhesInstance) {
        modalDetalhesInstance = bootstrap.Modal.getOrCreateInstance(el);
      }
      return modalDetalhesInstance;
    }

    function verDetalhes(matricula, nome) {
      $('#detalhesModalLabel').text('Detalhes de "To Aqui" - ' + (nome || ''));
      $('#matricula').val(matricula || '');
      const tbody = $('#detalhesTable tbody');
      tbody.empty();

      $.ajax({
        url: 'get_detalhes.php',
        method: 'GET',
        data: { matricula: matricula },
        dataType: 'json',
        success: function (response) {
          const lista = Array.isArray(response) ? response : [];
          if (lista.length === 0) {
            tbody.append('<tr><td colspan="5" class="text-center text-muted py-3">Nenhum detalhe encontrado.</td></tr>');
          } else {
            lista.forEach(function (item) {
              const idSafe = escapeHtmlToAqui(item.idtbtoaqui);
              const motivoSafe = escapeHtmlToAqui(item.motivo);
              const obsSafe = escapeHtmlToAqui(item.obs);
              const horaSafe = escapeHtmlToAqui(item.hora);
              const tr = document.createElement('tr');

              const tdCheck = document.createElement('td');
              tdCheck.className = 'text-nowrap text-center';
              const chk = document.createElement('input');
              chk.type = 'checkbox';
              chk.name = 'aceite[]';
              chk.value = item.idtbtoaqui;
              chk.style.width = '18px';
              chk.style.height = '18px';
              tdCheck.appendChild(chk);

              const tdMotivo = document.createElement('td');
              tdMotivo.textContent = item.motivo ?? '';

              const tdEndereco = document.createElement('td');
              tdEndereco.id = 'endereco-toaqui-' + idSafe;
              if (item.endereco && String(item.endereco).trim() !== '') {
                tdEndereco.textContent = item.endereco;
              } else if (item.latitude && item.longitude) {
                const btnConv = document.createElement('button');
                btnConv.type = 'button';
                btnConv.className = 'btn btn-outline-primary btn-sm mobile-touch-btn px-2';
                btnConv.textContent = 'Visualizar endereço';
                btnConv.onclick = function () {
                  converterEnderecoToAqui(item.idtbtoaqui, btnConv);
                };
                tdEndereco.appendChild(btnConv);
              } else {
                const spanSem = document.createElement('span');
                spanSem.className = 'text-danger';
                spanSem.textContent = 'Sem coordenada para converter';
                tdEndereco.appendChild(spanSem);
              }

              const tdObs = document.createElement('td');
              tdObs.textContent = item.obs ?? '';

              const tdHora = document.createElement('td');
              tdHora.className = 'text-nowrap';
              tdHora.textContent = item.hora ?? '';

              tr.appendChild(tdCheck);
              tr.appendChild(tdMotivo);
              tr.appendChild(tdEndereco);
              tr.appendChild(tdObs);
              tr.appendChild(tdHora);
              tbody.append(tr);
            });
          }

          const inst = obterModalDetalhes();
          if (inst) {
            inst.show();
          } else {
            $('#detalhesModal').modal('show');
          }
        },
        error: function () {
          alert('Erro ao carregar os detalhes do registro.');
        }
      });
    }

    function converterEnderecoToAqui(idtbtoaqui, botao) {
      const textoOriginal = $(botao).text();
      $(botao).prop('disabled', true).text('Convertendo...');

      $.ajax({
        url: './control/converter_endereco_toaqui.php',
        method: 'POST',
        data: { idtbtoaqui: idtbtoaqui },
        dataType: 'json',
        success: function (response) {
          if (response && response.sucesso) {
            $('#endereco-toaqui-' + idtbtoaqui).text(response.endereco || '');
          } else {
            alert((response && response.mensagem) || 'Não foi possível converter o endereço.');
            $(botao).prop('disabled', false).text(textoOriginal);
          }
        },
        error: function () {
          alert('Erro ao converter endereço. Tente novamente.');
          $(botao).prop('disabled', false).text(textoOriginal);
        }
      });
    }

    function validarDecisaoToAqui(form) {
      const selecionados = form.querySelectorAll('input[name="aceite[]"]:checked').length;
      if (selecionados === 0) {
        alert('Selecione um registro antes de confirmar.');
        return false;
      }
      return true;
    }

    $(document).on('change', 'input[name="aceite[]"]', function () {
      const selecionados = $('input[name="aceite[]"]:checked').length;
      if (selecionados > limite) {
        alert('Você só pode selecionar até ' + limite + ' registros.');
        this.checked = false;
      }
    });

    $(document).ready(function () {
      if ($.fn.DataTable) {
        $('#datatablesSimple').DataTable({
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