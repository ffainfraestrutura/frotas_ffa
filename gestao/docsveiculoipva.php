<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula1 = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null || $perfil === '') {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

include "../conecta2.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoDoc($valor)
{
 return $valor;
}

$matEsc = addslashes((string)$matricula1);
$placa = '';
$cert_ipva = '';

$sql = "SELECT placa FROM bdfrota.tbveiculo WHERE matcond = '$matEsc' LIMIT 1";
$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
$row = app_fetch_array($resultado, PDO::FETCH_ASSOC);

if (is_array($row)) {
    $placa = strtoupper(trim(normalizarTextoDoc($row['placa'] ?? '')));
}

if ($placa !== '') {
    $placaEsc = addslashes($placa);
    $sql1 = "SELECT cert_ipva FROM bdfrota.tbveicdocs WHERE placa = '$placaEsc' LIMIT 1";
    $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
    $row1 = app_fetch_array($resultado1, PDO::FETCH_ASSOC);

    if (is_array($row1)) {
        $cert_ipva = trim(normalizarTextoDoc($row1['cert_ipva'] ?? ''));
    }
}

if (isset($conexao)) {
    app_db_close($conexao);
}

$temArquivo = ($cert_ipva !== '' && $cert_ipva !== '#');
$urlPdfSafe = htmlspecialchars($cert_ipva, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Documentos do Veículo" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Documentos do Veículo | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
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
      border: none;
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
      background-color: #ffffff;
    }

    .pdf-viewer-frame {
      width: 100%;
      height: 520px;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      background-color: #f8fafc;
    }

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.92rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .pdf-viewer-frame {
        height: 380px;
      }

      .doc-actions .btn {
        width: 100%;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

  <!-- nav -->
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">

    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-file-contract me-2"></i>Documentos do Veículo
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Visualização e download do certificado de IPVA vinculado ao veículo.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-car text-primary me-1"></i>
                Placa: <strong><?= htmlspecialchars($placa !== '' ? $placa : 'Não vinculada', ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <!-- Card do Documento -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">
              <?php if ($temArquivo): ?>
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 mb-3">
                  <div class="fw-semibold text-dark">
                    <i class="fas fa-file-pdf text-danger me-2"></i>Documento IPVA
                  </div>
                  <div class="d-flex flex-column flex-sm-row gap-2 doc-actions">
                    <a href="<?= $urlPdfSafe ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary mobile-touch-btn px-3">
                      <i class="fas fa-external-link-alt"></i>
                      <span>Abrir em nova aba</span>
                    </a>
                    <a href="<?= $urlPdfSafe ?>" download class="btn btn-secondary mobile-touch-btn px-3">
                      <i class="fas fa-download"></i>
                      <span>Download do Arquivo</span>
                    </a>
                  </div>
                </div>

                <embed class="pdf-viewer-frame" src="<?= $urlPdfSafe ?>#zoom=page-width" type="application/pdf" />
              <?php else: ?>
                <div class="text-center py-5 text-muted">
                  <i class="fas fa-folder-open fa-3x mb-3 opacity-50"></i>
                  <p class="mb-0 fw-medium">Arquivo não existe.</p>
                </div>
              <?php endif; ?>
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
  <script src="../src/js/scripts.js"></script>

</body>

</html>