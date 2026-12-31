<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nome1 = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula1 = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;

$data = date('Y-m-d');

include "conecta.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoChecklistManual($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = function_exists('app_latin1_to_utf8')
        ? app_latin1_to_utf8((string)$valor)
        : (string)$valor;

    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
    }

    return $texto;
}

function verificarAssinaturaManualExistente($matricula)
{
    $matLimpa = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$matricula);
    if ($matLimpa === '') {
        return false;
    }

    $assinaturaURL = "https://files.painel-telecom.com/assinaturas/" . rawurlencode($matLimpa) . ".png";

    if (function_exists('curl_init')) {
        $ch = curl_init($assinaturaURL);
        curl_setopt_array($ch, [
            CURLOPT_NOBODY         => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($httpCode >= 200 && $httpCode < 300);
    }

    $contexto = stream_context_create([
        'http' => [
            'method'  => 'HEAD',
            'timeout' => 3,
        ],
    ]);
    $headers = @get_headers($assinaturaURL, false, $contexto);
    if (!is_array($headers) || empty($headers[0])) {
        return false;
    }
    return (strpos($headers[0], '200') !== false || strpos($headers[0], '302') !== false);
}

$possuiAssinatura = verificarAssinaturaManualExistente($matricula1);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Checklist Manual" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Checklist Manual - Início | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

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
      max-width: 960px;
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
      font-size: 0.92rem;
      color: #1e293b;
      margin-bottom: 0.35rem;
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
      gap: 0.45rem;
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
                <i class="fas fa-clipboard-check me-2"></i>Checklist Manual · Início
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Vistoriador: <?= htmlspecialchars(normalizarTextoChecklistManual($nome1), ENT_QUOTES, 'UTF-8') ?>
                <?php if ($matricula1 !== ''): ?>
                  · Matrícula <?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
              </p>
            </div>
          </div>

          <!-- Card Formulário -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-car me-2 text-primary"></i>Identificação do Veículo
            </div>

            <div class="card-body p-3 p-md-4">
              <p class="text-muted mb-3">
                Insira a placa do veículo para iniciar a vistoria manual.
              </p>

              <form method="post" action="./checklistp1-manual.php" class="row g-3 align-items-end">
                <div class="col-12 col-sm-8 col-md-9">
                  <label class="form-label" for="placa">
                    <i class="fas fa-car me-1 text-primary"></i>Placa <span class="text-danger">*</span>
                  </label>
                  <input
                    type="text"
                    name="placa"
                    id="placa"
                    class="form-control mobile-touch-input text-uppercase"
                    placeholder="Nº da Placa"
                    required
                  />
                </div>

                <div class="col-12 col-sm-4 col-md-3">
                  <button class="btn btn-success mobile-touch-btn w-100 px-4" type="submit">
                    <i class="fas fa-check"></i>
                    <span>OK</span>
                  </button>
                </div>
              </form>

              <div class="mt-4 alert alert-info mb-0" role="alert">
                <div class="fw-bold mb-1">
                  <i class="fas fa-info-circle me-1"></i>Informação
                </div>
                <ul class="mb-0 ps-3 small">
                  <li>Se você não possui uma assinatura digital cadastrada, não poderá realizar a vistoria. É necessário que o vistoriador possua assinatura cadastrada para poder assinar o relatório.</li>
                </ul>
              </div>

              <?php if (!$possuiAssinatura): ?>
                <div class="mt-3 alert alert-danger mb-0" role="alert">
                  <i class="fas fa-exclamation-triangle me-1"></i>
                  <strong>Atenção!</strong> Você não possui assinatura cadastrada. É necessário ter uma assinatura digital para realizar vistorias.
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

  <script type="text/javascript">
    $(document).ready(function () {
      if ($.fn.mask) {
        $('#placa').mask('AAA0U00', {
          translation: {
            'A': { pattern: /[A-Za-z]/ },
            'U': { pattern: /[A-Za-z0-9]/ }
          },
          onKeyPress: function (value, e, field, options) {
            e.currentTarget.value = value.toUpperCase();
            const val = value.replace(/[^\w]/g, '');
            const isNumeric = val.length > 4 && !isNaN(parseFloat(val[4])) && isFinite(val[4]);
            const mask = isNumeric ? 'AAA-0000' : 'AAA 0U00';
            $(field).mask(mask, options);
          }
        });
      }
    });
  </script>
</body>

</html>