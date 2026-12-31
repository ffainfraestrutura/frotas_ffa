<?php
date_default_timezone_set('America/Sao_Paulo');
// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nome1 = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula1 = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
} elseif (
    $matricula1 == '160030' || $matricula1 == '410109' || $matricula1 == '500422' ||
    $matricula1 == '501285' || $matricula1 == '410039' || $matricula1 == '501640' ||
    $matricula1 == '500459' || $matricula1 == '411425' || $matricula1 == '003931'
) {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

$idtbveiculo = trim((string)($_POST['idtbveiculo'] ?? ''));
$placa = strtoupper(trim((string)($_POST['placa'] ?? '')));

include "../conecta2.php";
header("Content-type: text/html; charset=utf-8");

$crlv = '';
$crv = '';
$cert_ipva = '';

if ($placa !== '') {
    $placaEsc = addslashes($placa);
    $sql = "SELECT crlv, crv, cert_ipva FROM bdfrota.tbveicdocs WHERE placa = '$placaEsc' LIMIT 1";
    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
    if ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
        $crlv = trim((string)($row['crlv'] ?? ''));
        $crv = trim((string)($row['crv'] ?? ''));
        $cert_ipva = trim((string)($row['cert_ipva'] ?? ''));
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Enviar Documentos" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Enviar Documentos | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- jQuery e Masks -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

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
      max-width: 1140px;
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

    .form-label {
      font-weight: 600;
      font-size: 0.9rem;
      color: #1e293b;
      margin-bottom: 0.4rem;
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 0.95rem;
    }

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.92rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
    }

    .badge-placa {
      background-color: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
      font-weight: 700;
      padding: 0.35em 0.65em;
      border-radius: 8px;
      font-family: monospace;
      font-size: 0.85rem;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-placa-badge {
        width: 100%;
        text-align: center;
        display: block;
      }

      .form-actions-group .btn {
        width: 100%;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

  <!-- nav -->
  <?php include "./menu-teste.php"; ?>

  <div id="layoutSidenav_content">

    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-file-upload me-2"></i>Enviar Documentos
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Envie ou atualize o CRLV, CRV e Certificado de IPVA do veículo.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-placa-badge">
                <i class="fas fa-car text-primary me-1"></i>
                Placa: <strong><?= htmlspecialchars($placa !== '' ? $placa : '—', ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <!-- Card do Formulário -->
          <div class="card card-custom">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <span class="fw-bold text-dark">
                <i class="fas fa-folder-open text-primary me-2"></i>Documentos do Veículo
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <form method="post" action="./control/enviardocumento.php" enctype="multipart/form-data">
                <input type="hidden" name="idtbveiculo" value="<?= htmlspecialchars($idtbveiculo, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="mat_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">

                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="placa">
                      Placa <span class="text-danger">*</span>
                    </label>
                    <input class="form-control mobile-touch-input" type="text" name="placa" id="placa" placeholder="Placa" value="<?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>
                </div>

                <hr class="my-4">

                <div class="row g-3">
                  <!-- CRLV -->
                  <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label" for="crlv">CRLV</label>
                    <input class="form-control mobile-touch-input" type="file" name="crlv" id="crlv" accept=".pdf">
                    <?php if ($crlv !== ''): ?>
                      <div class="mt-2">
                        <a href="<?= htmlspecialchars($crlv, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="small fw-semibold text-primary text-decoration-none">
                          <i class="fas fa-file-pdf me-1"></i>Último arquivo
                        </a>
                      </div>
                    <?php endif; ?>
                  </div>

                  <!-- CRV -->
                  <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label" for="crv">Certificado do Registro do Veículo</label>
                    <input class="form-control mobile-touch-input" type="file" name="crv" id="crv">
                    <?php if ($crv !== ''): ?>
                      <div class="mt-2">
                        <a href="<?= htmlspecialchars($crv, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="small fw-semibold text-primary text-decoration-none">
                          <i class="fas fa-file-alt me-1"></i>Último arquivo
                        </a>
                      </div>
                    <?php endif; ?>
                  </div>

                  <!-- Certificado IPVA -->
                  <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label" for="certipva">Certificado IPVA</label>
                    <input class="form-control mobile-touch-input" type="file" name="certipva" id="certipva" accept=".pdf">
                    <?php if ($cert_ipva !== ''): ?>
                      <div class="mt-2">
                        <a href="<?= htmlspecialchars($cert_ipva, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="small fw-semibold text-primary text-decoration-none">
                          <i class="fas fa-file-pdf me-1"></i>Último arquivo
                        </a>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="text-danger small fw-semibold mt-4">
                  * Campos obrigatórios.
                </div>

                <div class="mt-4 pt-3 border-top d-flex flex-column flex-sm-row gap-2 form-actions-group">
                  <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                    <i class="fas fa-check"></i> Confirmar
                  </button>
                  <a class="btn btn-outline-danger mobile-touch-btn px-4" href="./listagemveiculos.php">
                    <i class="fas fa-times"></i> Cancelar
                  </a>
                </div>
              </form>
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

  <script>
    $(document).ready(function () {
      if ($.fn.mask) {
        if ($('#cnh').length) $('#cnh').mask('00000000000', { reverse: true });
        if ($('#pontos').length) $('#pontos').mask('000', { reverse: true });
        if ($('#cartao').length) $('#cartao').mask('0000 0000 0000 0000');

        if ($('#placa').length) {
          $('#placa').mask('AAA0U00', {
            translation: {
              'A': { pattern: /[A-Za-z]/ },
              'U': { pattern: /[A-Za-z0-9]/ }
            },
            onKeyPress: function (value, e, field, options) {
              e.currentTarget.value = value.toUpperCase();
              let val = value.replace(/[^\w]/g, '');
              let isNumeric = !isNaN(parseFloat(val[4])) && isFinite(val[4]);
              let mask = 'AAA 0U00';
              if (val.length > 4 && isNumeric) {
                mask = 'AAA-0000';
              }
              $(field).mask(mask, options);
            }
          });
        }
      }

      $('#nome').on('input', function () {
        $(this).val($(this).val().toUpperCase());
      });
    });
  </script>

</body>
</html>