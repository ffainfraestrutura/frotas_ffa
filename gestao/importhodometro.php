<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

$matriculasRestritas = [
    '160030', '410109', '500422', '501285',
    '410039', '501640', '500459', '411425', '003931'
];

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
} elseif (in_array((string)$matricula, $matriculasRestritas, true)) {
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

function normalizarTexto($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = (string)$valor;

    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
    }

    $dicionario = [
        'Ã¡' => 'á', 'Ã¢' => 'â', 'Ã£' => 'ã', 'Ã¤' => 'ä', 'Ãª' => 'ê', 'Ã©' => 'é', 'Ã¨' => 'è',
        'Ã­' => 'í', 'Ã¬' => 'ì', 'Ã³' => 'ó', 'Ã´' => 'ô', 'Ãµ' => 'õ', 'Ã¶' => 'ö',
        'Ãº' => 'ú', 'Ã¼' => 'ü', 'Ã§' => 'ç', 'Ã' => 'Á', 'Ã‚' => 'Â', 'Ãƒ' => 'Ã',
        'Ã„' => 'Ä', 'Ã‰' => 'É', 'ÃŠ' => 'Ê', 'Ã' => 'Í', 'Ã“' => 'Ó', 'Ã”' => 'Ô',
        'Ã•' => 'Õ', 'Ãš' => 'Ú', 'Ãœ' => 'Ü', 'Ã‡' => 'Ç', 'Ã±' => 'ñ', 'Ã‘' => 'Ñ',
        'ÃƒÂ‡' => 'Ç', 'ÃƒÂƒ' => 'Ã', 'ÃƒÂ“' => 'Ó', 'ÃƒÂ‰' => 'É',
        'Âº' => 'º', 'Âª' => 'ª', 'Â°' => '°', 'Â' => ''
    ];

    return strtr($texto, $dicionario);
}

$nomeSafe = htmlspecialchars(normalizarTexto($nome), ENT_QUOTES, 'UTF-8');
$matSafe = htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Atualização de Hodômetro" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>At. Hodômetro | Portal FFA</title>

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

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-user-badge {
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
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">

    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-tachometer-alt me-2"></i>Atualização de Hodômetro
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Importe a planilha (.xls ou .xlsx) para atualizar os hodômetros dos veículos.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-user-badge">
                <i class="fas fa-user text-primary me-1"></i>
                <?= $nomeSafe !== '' ? $nomeSafe : 'Usuário' ?>
                <?= $matSafe !== '' ? " (<strong>$matSafe</strong>)" : '' ?>
              </span>
            </div>
          </div>

          <!-- Card do Formulário -->
          <div class="card card-custom">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <span class="fw-bold text-dark">
                <i class="fas fa-file-excel text-success me-2"></i>Importar Planilha de Hodômetro
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <form method="post" action="./control/importarhodometro.php" enctype="multipart/form-data">
                <div class="row g-3">
                  <div class="col-12 col-md-8 col-lg-6">
                    <label for="arquivo" class="form-label">
                      Selecione o arquivo <span class="text-danger">*</span>
                    </label>
                    <input class="form-control mobile-touch-input" type="file" id="arquivo" name="arquivo" accept=".xls, .xlsx" required>
                    <div class="form-text">Formatos aceitos: .xls e .xlsx.</div>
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
                  <a class="btn btn-outline-secondary mobile-touch-btn px-4" href="./control/docs/modelos/ImportModeloHodometro.xls">
                    <i class="fas fa-download"></i> Modelo Excel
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
        if ($('#anofabric').length) $('#anofabric').mask('0000');
        if ($('#anomodelo').length) $('#anomodelo').mask('0000');
        if ($('#renavam').length) $('#renavam').mask('00000000000');
        if ($('#nummotor').length) $('#nummotor').mask('000000');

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

      $('#chassi').on('input', function () {
        $(this).val($(this).val().toUpperCase());
      });
    });

    function onlynumber(evt) {
      var theEvent = evt || window.event;
      var key = theEvent.keyCode || theEvent.which;
      key = String.fromCharCode(key);
      var regex = /^[0-9.]+$/;
      if (!regex.test(key)) {
        theEvent.returnValue = false;
        if (theEvent.preventDefault) theEvent.preventDefault();
      }
    }

    function verifica(value) {
      var locadora = document.getElementById("locador");
      if (locadora) {
        locadora.disabled = (value !== 'locado');
      }
    }
  </script>

</body>
</html>