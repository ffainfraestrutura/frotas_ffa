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
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
  echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
} elseif ($matricula1 == '160030' || $matricula1 == '410109' || $matricula1 == '501285' || $matricula1 == '410039' || $matricula1 == '411425' || $matricula1 == '003931') {
  echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
}

/*||$matricula1== '501640'*/

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

include "../conecta2.php";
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
  <meta name="description" content="FFA Infraestrutura - Cadastro de Manutenção Preventiva" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Cadastro de Manutenção Preventiva | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- jQuery e Masks -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
  <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
  <script type="text/javascript" src="https://cdn.jsdelivr.net/gh/plentz/jquery-maskmoney@master/dist/jquery.maskMoney.min.js"></script>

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
    .row>[class*="col-"] {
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
      font-size: 0.85rem;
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
      gap: 0.4rem;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .form-actions-bar .btn {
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
                <i class="fas fa-tools me-2"></i>Cadastro de Manutenção Preventiva
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Informe a placa do veículo para prosseguir com o cadastro da manutenção preventiva.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-car text-primary me-1"></i>
                Etapa: <strong>Placa do Veículo</strong>
              </span>
            </div>
          </div>

          <!-- Card do Formulário -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">
              <form method="post" action="./cadastromanpreventiva.php">
                <div class="row g-3 mb-3">
                  <div class="col-12 col-md-8">
                    <label class="form-label" for="placa">
                      Informe a placa <span class="text-danger">*</span>
                    </label>
                    <input class="form-control mobile-touch-input text-uppercase" type="text" name="placa" id="placa" placeholder="Ex.: ABC1D23 ou ABC-1234" required>
                  </div>
                </div>

                <!-- Campos obrigatórios -->
                <div class="border-top pt-3 small text-danger fw-semibold">
                  * Campos obrigatórios.
                </div>

                <!-- Botões -->
                <div class="mt-4 d-flex flex-column flex-sm-row justify-content-start gap-3 form-actions-bar">
                  <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                    <i class="fas fa-check"></i> Confirmar cadastro
                  </button>
                  <a class="btn btn-danger mobile-touch-btn px-4" href="./listagemmanutencao.php">
                    <i class="fas fa-times"></i> Cancelar cadastro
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
    $(document).ready(function() {
      if ($.fn.mask) {
        $('#hodometro').mask('000000000');

        $('#placa, #placaanterior').mask('AAA0U00', {
          translation: {
            'A': {
              pattern: /[A-Za-z]/
            },
            'U': {
              pattern: /[A-Za-z0-9]/
            }
          },
          onKeyPress: function(value, e, field, options) {
            e.currentTarget.value = value.toUpperCase();
            var val = value.replace(/[^\w]/g, '');
            var isNumeric = !isNaN(parseFloat(val[4])) && isFinite(val[4]);
            var mask = 'AAA 0U00';
            if (val.length > 4 && isNumeric) {
              mask = 'AAA-0000';
            }
            $(field).mask(mask, options);
          }
        });
      }

      if ($.fn.maskMoney) {
        $('.valor').maskMoney({
          prefix: 'R$ ',
          allowNegative: true,
          thousands: '.',
          decimal: ',',
          affixesStay: true
        });
      }

      $('#solicitante, #etapa, #modelo, #fornman, #oficina, #descricao, #tipopagamento, #formapagam, #condicaopag, #protocolo').on('input', function() {
        $(this).val($(this).val().toUpperCase());
      });
    });
  </script>

</body>

</html>