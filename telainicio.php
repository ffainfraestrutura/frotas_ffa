<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} /*elseif ($perfil <> '3' and $perfil <> '4' and $perfil <> '5'){
echo"<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
}*/

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

if (isset($conexao)) {
    app_db_close($conexao);
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Sist Frotas" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Sist Frotas | Portal FFA</title>

  <link href="src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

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
      height: 100%;
    }

    .card-custom .card-header {
      background-color: #ffffff;
      border-bottom: 1px solid #e2e8f0;
      font-weight: 700;
      color: #1e293b;
      padding: 0.9rem 1.15rem;
    }

    .menu-list-item {
      padding: 0.4rem 0;
      border-bottom: 1px solid #f1f5f9;
    }

    .menu-list-item:last-child {
      border-bottom: none;
      padding-bottom: 0;
    }

    .menu-list-link {
      color: #1e293b;
      text-decoration: none;
      font-size: 0.92rem;
      font-weight: 500;
      display: flex;
      align-items: center;
      justify-content: space-between;
      min-height: 34px;
    }

    .menu-list-link:hover {
      color: #2563eb;
    }

    .alert-banner-card {
      background: linear-gradient(135deg, #b91c1c 0%, #dc2626 100%);
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(185, 28, 28, 0.18);
      overflow: hidden;
    }

    .alert-banner-link {
      color: #ffffff;
      text-decoration: none;
      font-weight: 700;
      font-size: 0.95rem;
      letter-spacing: 0.02em;
      padding: 0.95rem 1.15rem;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      min-height: 48px;
    }

    .alert-banner-link:hover {
      color: #f8fafc;
      background-color: rgba(0, 0, 0, 0.08);
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
  <!-- nav -->
  <?php include "./menu.php"; ?>

  <div id="layoutSidenav_content">

    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-truck-moving me-2"></i>Sist Frotas
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Acesso rápido a painéis, relatórios, vistorias, multas e gestão da frota.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-user-check text-primary me-1"></i>
                <?= htmlspecialchars($nome !== '' ? $nome : ($usuariof !== '' ? $usuariof : 'Usuário'), ENT_QUOTES, 'UTF-8') ?>
              </span>
            </div>
          </div>

          <!-- Banner TO AQUI -->
          <div class="alert-banner-card mb-4">
            <div class="row g-0 align-items-center">
              <div class="col-12 col-md-6 border-bottom border-md-bottom-0 border-md-end border-light border-opacity-25">
                <a class="alert-banner-link w-100" href="./reltoaquisup.php">
                  <i class="fas fa-user-tie"></i>
                  <span>VISUALIZAR TO AQUI SUPERVISOR</span>
                </a>
              </div>
              <div class="col-12 col-md-6">
                <a class="alert-banner-link w-100" href="./reltoaqui.php">
                  <i class="fas fa-hard-hat"></i>
                  <span>VISUALIZAR TO AQUI TÉCNICO</span>
                </a>
              </div>
            </div>
          </div>

          <!-- Módulos em Cards -->
          <div class="row g-3 g-md-4">
            <!-- Painel -->
            <div class="col-12 col-md-6 col-xl-4">
              <div class="card card-custom">
                <div class="card-header d-flex align-items-center">
                  <i class="fas fa-th-large text-primary me-2"></i>
                  <span>Painel</span>
                </div>
                <div class="card-body">
                  <ul class="list-unstyled mb-0">
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="./dashboard.php">
                        <span>Início</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                    <?php if ($perfil == '4'): ?>
                      <li class="menu-list-item">
                        <a class="menu-list-link" href="./aprovacaocotafrotas.php">
                          <span>Aprovar Cota Coordenador</span>
                          <i class="fas fa-chevron-right small text-muted"></i>
                        </a>
                      </li>
                      <li class="menu-list-item">
                        <a class="menu-list-link" href="./frotaorccoord.php">
                          <span>Aprovar Orçamento Coordenador</span>
                          <i class="fas fa-chevron-right small text-muted"></i>
                        </a>
                      </li>
                      <li class="menu-list-item">
                        <a class="menu-list-link" href="./cotadiaria.php">
                          <span>Cota Diária</span>
                          <i class="fas fa-chevron-right small text-muted"></i>
                        </a>
                      </li>
                      <li class="menu-list-item">
                        <a class="menu-list-link" href="https://hierarquia.painel-telecom.com/index.php" target="_blank" rel="noopener noreferrer">
                          <span>Hierarquia</span>
                          <i class="fas fa-chevron-right small text-muted"></i>
                        </a>
                      </li>
                      <li class="menu-list-item">
                        <a class="menu-list-link" href="./orcamento.php">
                          <span>Orçamento</span>
                          <i class="fas fa-chevron-right small text-muted"></i>
                        </a>
                      </li>
                    <?php endif; ?>
                  </ul>
                </div>
              </div>
            </div>

            <!-- Relatórios -->
            <div class="col-12 col-md-6 col-xl-4">
              <div class="card card-custom">
                <div class="card-header d-flex align-items-center">
                  <i class="fas fa-chart-line text-primary me-2"></i>
                  <span>Relatórios</span>
                </div>
                <div class="card-body">
                  <ul class="list-unstyled mb-0">
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="./detalhes-kmsem.php">
                        <span>KMs Semanais</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="./relsaldoatual.php">
                        <span>Saldo Semanal</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="./detalhes-saldo-supxcoord.php">
                        <span>Saldo Atual</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="./detalhes-cota-extra-aprovadas.php">
                        <span>Cotas extra aprovadas</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="./detalhes-cota-extra-indevidas.php">
                        <span>Cotas extra indevidas</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                  </ul>
                </div>
              </div>
            </div>

            <!-- Vistoria -->
            <div class="col-12 col-md-6 col-xl-4">
              <div class="card card-custom">
                <div class="card-header d-flex align-items-center">
                  <i class="fas fa-clipboard-check text-primary me-2"></i>
                  <span>Vistoria</span>
                </div>
                <div class="card-body">
                  <ul class="list-unstyled mb-0">
                    <?php if ($perfil == '4'): ?>
                      <li class="menu-list-item">
                        <a class="menu-list-link" href="./checklist/checklistinicio.php">
                          <span>Iniciar uma vistoria</span>
                          <i class="fas fa-chevron-right small text-muted"></i>
                        </a>
                      </li>
                    <?php endif; ?>
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="./checklist/gerarrelatorio.php">
                        <span>Visualizar Relatórios</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                  </ul>
                </div>
              </div>
            </div>

            <!-- Multas -->
            <div class="col-12 col-md-6 col-xl-4">
              <div class="card card-custom">
                <div class="card-header d-flex align-items-center">
                  <i class="fas fa-file-invoice-dollar text-primary me-2"></i>
                  <span>Multas</span>
                </div>
                <div class="card-body">
                  <ul class="list-unstyled mb-0">
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="../multa/multasfrota.php">
                        <span>Listar multas</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="./multa/cadastromulta.php">
                        <span>Cadastrar multa</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                  </ul>
                </div>
              </div>
            </div>

            <!-- Gestão -->
            <div class="col-12 col-md-6 col-xl-4">
              <div class="card card-custom">
                <div class="card-header d-flex align-items-center">
                  <i class="fas fa-cogs text-primary me-2"></i>
                  <span>Gestão</span>
                </div>
                <div class="card-body">
                  <ul class="list-unstyled mb-0">
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="./gestao/listagemcondutores.php">
                        <span>Condutores</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="./gestao/listagemveiculos.php">
                        <span>Veículos</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                    <li class="menu-list-item">
                      <a class="menu-list-link" href="./gestao/listagemmanutencao.php">
                        <span>Manutenção</span>
                        <i class="fas fa-chevron-right small text-muted"></i>
                      </a>
                    </li>
                  </ul>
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