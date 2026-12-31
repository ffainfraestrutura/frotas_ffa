<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null || (string)$perfil === '') {
    echo "<script>alert('Você deve logar para ter acesso'); window.location='index.php';</script>";
    exit;
}

if (!in_array((string)$perfil, ['3', '4', '5'], true)) {
    echo "<script>alert('Você não tem permissão'); window.location='index.php';</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

$data = date('Y-m-d');
include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Relatórios Tô Aqui" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Relatórios Tô Aqui | Portal FFA</title>
  <link href="src/css/styles.css" rel="stylesheet" />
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

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.95rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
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
                <i class="fas fa-location-dot me-2"></i>Relatórios Tô Aqui
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Acesso rápido aos relatórios de presença e acompanhamento Tô Aqui
              </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-calendar-day text-primary me-1"></i>
                <strong><?= htmlspecialchars(date('d/m/Y', strtotime($data)), ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <!-- Card de Acesso aos Relatórios -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-compass me-2 text-primary"></i>Selecione o Relatório
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="row g-3">
                <div class="col-12 col-md-6">
                  <div class="p-3 border rounded-3 h-100 d-flex flex-column justify-content-between gap-3 bg-light bg-opacity-50">
                    <div>
                      <h2 class="h6 fw-bold mb-1 text-dark">
                        <i class="fas fa-user-tie me-2 text-danger"></i>Tô Aqui Supervisor
                      </h2>
                      <p class="text-muted small mb-0">
                        Visualização e conferência de registros Tô Aqui para supervisores.
                      </p>
                    </div>
                    <a href="reltoaquisup.php" class="btn btn-danger mobile-touch-btn w-100">
                      <i class="fas fa-arrow-up-right-from-square"></i>
                      <span>Visualizar Tô Aqui Supervisor</span>
                    </a>
                  </div>
                </div>

                <div class="col-12 col-md-6">
                  <div class="p-3 border rounded-3 h-100 d-flex flex-column justify-content-between gap-3 bg-light bg-opacity-50">
                    <div>
                      <h2 class="h6 fw-bold mb-1 text-dark">
                        <i class="fas fa-helmet-safety me-2 text-primary"></i>Tô Aqui Técnico
                      </h2>
                      <p class="text-muted small mb-0">
                        Visualização e conferência de registros Tô Aqui para técnicos em campo.
                      </p>
                    </div>
                    <a href="reltoaqui.php" class="btn btn-primary mobile-touch-btn w-100">
                      <i class="fas fa-arrow-up-right-from-square"></i>
                      <span>Visualizar Tô Aqui Técnico</span>
                    </a>
                  </div>
                </div>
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
  <script src="src/js/scripts.js"></script>
</body>

</html>