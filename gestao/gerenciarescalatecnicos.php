<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nome1 = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula1 = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? '';
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === '' && isset($_GET['perfil'])) {
    $perfil = trim((string)$_GET['perfil']);
}

if ($matricula1 === '' && isset($_GET['mat'])) {
    $matricula1 = trim((string)$_GET['mat']);
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

// Validação de acesso - apenas perfil 2 (coordenador) ou perfis autorizados > 0
if ((string)$perfil === '0' || (string)$perfil === '') {
    echo "<script>alert('Você não tem permissão para acessar esta página'); window.location='../index.php';</script>";
    exit;
}

include "../conecta.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoEscalaFimSemana($valor)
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

$diaEncerramento = 5; // padrão de segurança: sexta-feira
$horarioEncerramento = 15; // padrão de segurança: 15h

$sqlHorario = "SELECT dia_encerramento, hora_encerramento
               FROM tbconfiguracao_escala_tecnicos
               ORDER BY id DESC
               LIMIT 1";
$resultadoHorario = app_query($conn, $sqlHorario);

if ($resultadoHorario && app_num_rows($resultadoHorario) > 0) {
    $linhaHorario = app_fetch_assoc($resultadoHorario);
    if (is_array($linhaHorario)) {
        $diaTabela = (int)($linhaHorario['dia_encerramento'] ?? $diaEncerramento);
        $horaTabela = (int)($linhaHorario['hora_encerramento'] ?? $horarioEncerramento);

        if ($diaTabela >= 0 && $diaTabela <= 6) {
            $diaEncerramento = $diaTabela;
        }

        if ($horaTabela >= 0 && $horaTabela <= 23) {
            $horarioEncerramento = $horaTabela;
        }
    }
}

$diasSemana = [
    'domingo',
    'segunda-feira',
    'terça-feira',
    'quarta-feira',
    'quinta-feira',
    'sexta-feira',
    'sábado',
];
$diaEncerramentoTexto = $diasSemana[$diaEncerramento] ?? 'sexta-feira';
$horarioEncerramentoTexto = sprintf('%02d:00', $horarioEncerramento);

$nomeExibicao = trim(normalizarTextoEscalaFimSemana($nome1));
$matriculaExibicao = trim(normalizarTextoEscalaFimSemana($matricula1));
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Gerenciar Escala Fim de Semana" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Gerenciar Escala Fim de Semana | Portal FFA</title>
  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://code.jquery.com/jquery-3.7.0.js"></script>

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
      max-width: 1100px;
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
      max-width: 640px;
      margin: 0 auto;
      border: none;
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
      background-color: #ffffff;
    }

    .form-label {
      font-weight: 600;
      font-size: 0.92rem;
      color: #1e293b;
      margin-bottom: 0.35rem;
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 0.95rem;
    }

    .mobile-touch-btn {
      min-height: 46px;
      font-weight: 600;
      font-size: 0.95rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
    }

    .iframe-escala-fds {
      width: 100%;
      height: 78vh;
      border: none;
      display: block;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .iframe-escala-fds {
        height: 84vh;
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
                <i class="fas fa-calendar-check me-2"></i>Gerenciar Escala Fim de Semana
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Escala para o próximo fim de semana (sábado e domingo)
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill fs-6 shadow-sm">
                <i class="fas fa-clock text-primary me-1"></i>
                Encerramento: <strong><?= htmlspecialchars($diaEncerramentoTexto, ENT_QUOTES, 'UTF-8') ?> às <?= htmlspecialchars($horarioEncerramentoTexto, ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <!-- Card Principal -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-users-gear me-2 text-primary"></i>Escala de Técnicos
            </div>

            <div class="card-body p-3 p-md-4 text-center">
              <div class="mb-4">
                <label for="coordNomeInput" class="form-label d-block">
                  <i class="fas fa-user-tie me-1 text-primary"></i>Coordenador
                </label>
                <input type="text"
                  id="coordNomeInput"
                  class="form-control mobile-touch-input text-center bg-light"
                  value="<?= htmlspecialchars($nomeExibicao, ENT_QUOTES, 'UTF-8') ?>"
                  readonly />
                <div class="form-text mt-1">
                  Matrícula: <strong><?= htmlspecialchars($matriculaExibicao, ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
              </div>

              <div class="alert alert-info text-start mb-4" role="alert">
                <i class="fas fa-calendar-week me-1"></i>
                <strong>Semana:</strong> A escala sempre exibe o próximo fim de semana (sábado e domingo).
              </div>

              <div class="alert alert-warning text-start mb-4" id="avisoHorario" style="display: none;" role="alert">
                <div class="fw-bold mb-1">
                  <i class="fas fa-clock me-1"></i>Atenção!
                </div>
                <p class="mb-0 small">
                  As edições da semana são encerradas na
                  <strong><?= htmlspecialchars($diaEncerramentoTexto, ENT_QUOTES, 'UTF-8') ?></strong>,
                  às <strong><?= htmlspecialchars($horarioEncerramentoTexto, ENT_QUOTES, 'UTF-8') ?></strong>.
                </p>
              </div>

              <div class="d-grid">
                <button type="button"
                  class="btn btn-primary mobile-touch-btn w-100 shadow-sm"
                  onclick="abrirEscala()"
                  id="btnAbrir">
                  <i class="fas fa-calendar-check"></i>
                  <span>Abrir Gerenciamento de Escala</span>
                </button>
              </div>

              <div class="alert alert-danger text-start mt-4 mb-0" id="avisoEncerrado" style="display: none;" role="alert">
                <div class="fw-bold mb-1">
                  <i class="fas fa-lock me-1"></i>Edições Encerradas
                </div>
                <p class="mb-0 small">
                  Agendamentos de escala encerrados. Aguarde até segunda-feira para realizar novos agendamentos.
                </p>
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

  <!-- Modal Escala Fim de Semana -->
  <div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
      <div class="modal-content border-0 shadow">
        <div class="modal-header bg-dark text-white">
          <h5 class="modal-title fw-semibold" id="importModalLabel">Gerenciar Escala Fim de Semana</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body p-0">
          <iframe id="iframeEscala" src="" title="Escala Fim de Semana" class="iframe-escala-fds"></iframe>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>
  <script>
    const DIA_ENCERRAMENTO = <?= (int)$diaEncerramento ?>;
    const HORA_ENCERRAMENTO = <?= (int)$horarioEncerramento ?>;
    const DIAS_SEMANA = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];

    function passouDoDiaEncerramento(diaAtual, diaLimite) {
      if (diaLimite === 0) {
        return diaAtual >= 1 && diaAtual <= 6;
      }
      return diaAtual > diaLimite || diaAtual === 0;
    }

    function verificarHorario() {
      const agora = new Date();
      const diaSemana = agora.getDay();
      const horas = agora.getHours();

      const btnAbrir = document.getElementById('btnAbrir');
      const avisoEncerrado = document.getElementById('avisoEncerrado');
      const avisoHorario = document.getElementById('avisoHorario');

      if (!btnAbrir || !avisoEncerrado || !avisoHorario) {
        return;
      }

      const bloqueado = (diaSemana === DIA_ENCERRAMENTO && horas >= HORA_ENCERRAMENTO) ||
                        passouDoDiaEncerramento(diaSemana, DIA_ENCERRAMENTO);

      if (bloqueado) {
        btnAbrir.style.display = 'none';
        avisoEncerrado.style.display = 'block';
        avisoHorario.style.display = 'none';
      } else {
        btnAbrir.style.display = 'inline-flex';
        avisoEncerrado.style.display = 'none';
        avisoHorario.style.display = 'block';
      }
    }

    function abrirEscala() {
      const iframe = document.getElementById('iframeEscala');
      const modalEl = document.getElementById('importModal');
      const modalLabel = document.getElementById('importModalLabel');

      if (!iframe || !modalEl || typeof bootstrap === 'undefined') {
        return;
      }

      if (modalLabel) {
        modalLabel.textContent = 'Escala Fim de Semana - Técnicos';
      }

      iframe.src = '../escala_fim_semana_tecnico.php';
      const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      modal.show();
    }

    window.addEventListener('message', function (event) {
      if (event.data === 'fecharModal') {
        const modalEl = document.getElementById('importModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
          const modal = bootstrap.Modal.getInstance(modalEl);
          if (modal) {
            modal.hide();
          }
        }
      }
    });

    document.addEventListener('DOMContentLoaded', function () {
      const modalEl = document.getElementById('importModal');
      if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', function () {
          const iframe = document.getElementById('iframeEscala');
          if (iframe) {
            iframe.src = '';
          }
        });
      }

      verificarHorario();
      setInterval(verificarHorario, 60000);
    });
  </script>
</body>

</html>