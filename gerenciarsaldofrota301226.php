<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];

// Lista de matrículas autorizadas
$matriculas_autorizadas = array('601004', '086272', '601000');

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"telainicio.php\"</script>";
    exit;
} elseif ($perfil <> '4') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"telainicio.php\"</script>";
    exit;
} elseif (!in_array($matricula, $matriculas_autorizadas)) {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão para acessar esta tela');window.location=\"telainicio.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$data = date('Y-m-d');
$useg = date('Y-m-d', strtotime($data . 'last monday'));

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

$sql1 = "SELECT idtbsaldofrota, saldoatual, data_e_hora 
         FROM bdfrota.tbsaldofrota 
         ORDER BY data_e_hora DESC 
         LIMIT 1";

$resultado1 = app_query($sql1) or die(app_db_error());
$row1 = app_fetch_array($resultado1);

// Valores padrão caso a tabela esteja vazia
$id_saldo = 0;
$saldofrota = 0;
$data_hora_saldo = null;
$data_hora_saldo_formatada = '';

if ($row1) {
    $id_saldo = $row1[0];
    $saldofrota = $row1[1];
    $data_hora_saldo = $row1[2];

    if (!empty($data_hora_saldo)) {
        $data_hora_saldo_formatada = date('d/m/Y', strtotime($data_hora_saldo));
    }
}

$saldofrota_original = $saldofrota;
$saldofrota = number_format((float)$saldofrota, 2, '.', '');
$saldofrota_exibicao = number_format((float)$saldofrota_original, 2, ',', '.');

// ============================================
// PROCESSAR ATUALIZAÇÃO DE SALDO
// ============================================
if (isset($_POST['atualizar_saldo'])) {
    $novo_saldo = floatval($_POST['novo_saldo'] ?? 0);
    $hoje = date('Y-m-d H:i:s');

    $sql_insert = "INSERT INTO bdfrota.tbsaldofrota (data_e_hora, saldoinicial, saldoatual, modificadoem) VALUES ('$hoje', $novo_saldo, $novo_saldo, '$hoje')";
    $resultado_insert = app_query($sql_insert) or die(app_db_error());

    if ($resultado_insert) {
        $acao = 'Atualizou saldo da frota';
        $flag = '1';
        enviarlog($hoje, $acao, $flag, $matricula, $matricula, $saldofrota_original, $novo_saldo);

        echo "<script language='javascript' type='text/javascript'>alert('Saldo atualizado com sucesso!');window.location=\"gerenciarsaldofrota.php\"</script>";
        exit;
    } else {
        echo "<script language='javascript' type='text/javascript'>alert('Erro ao atualizar saldo!');window.location=\"gerenciarsaldofrota.php\"</script>";
        exit;
    }
}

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

$dataSaldoSafe = htmlspecialchars($data_hora_saldo_formatada, ENT_QUOTES, 'UTF-8');
$saldoInputSafe = htmlspecialchars($saldofrota, ENT_QUOTES, 'UTF-8');
$saldoExibicaoSafe = htmlspecialchars($saldofrota_exibicao, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Gerenciar Saldo Frota" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Gerenciar Saldo Frota | Portal FFA</title>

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

    .form-control {
      border-radius: 8px;
      border-color: #cbd5e1;
      font-size: 0.95rem;
    }

    .form-control:focus {
      border-color: #3b82f6;
      box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.15);
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 1rem;
      font-weight: 600;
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

    .step-btn {
      min-width: 44px;
      min-height: 44px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-saldo-badge {
        width: 100%;
        text-align: center;
        display: block;
      }

      .action-buttons-group .btn {
        width: 100%;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
  <?php include "./menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-wallet me-2"></i>Gerenciar Saldo da Frota
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Defina ou ajuste o saldo disponível no fundo da frota para distribuição e aprovação de cotas.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-saldo-badge">
                <i class="fas fa-piggy-bank text-success me-1"></i>
                Fundo atual: <strong>R$ <?= $saldoExibicaoSafe ?></strong>
              </span>
            </div>
          </div>

          <!-- Card para Editar Saldo -->
          <div class="card card-custom">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <span class="fw-bold text-dark">
                <i class="fas fa-sliders-h text-primary me-2"></i>
                Atualizar Saldo da Frota
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <form method="post" action="" id="formSaldo">
                <div class="row g-3">
                  <div class="col-12 col-md-6">
                    <label for="data_hora_saldo" class="form-label">
                      Última atualização registrada
                    </label>
                    <input type="text" class="form-control mobile-touch-input" id="data_hora_saldo" value="<?= $dataSaldoSafe !== '' ? $dataSaldoSafe : 'Sem registro anterior' ?>" disabled>
                  </div>

                  <div class="col-12 col-md-6">
                    <label for="novo_saldo" class="form-label">
                      Novo Saldo (R$) <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                      <span class="input-group-text">R$</span>
                      <button class="btn btn-outline-danger step-btn" type="button" onclick="ajustarSaldo(-1)" title="Diminuir R$ 1,00">
                        <i class="fas fa-minus"></i>
                      </button>
                      <input
                        type="number"
                        step="0.01"
                        min="0"
                        inputmode="decimal"
                        class="form-control text-center mobile-touch-input"
                        id="novo_saldo"
                        name="novo_saldo"
                        value="<?= $saldoInputSafe ?>"
                        required>
                      <button class="btn btn-outline-success step-btn" type="button" onclick="ajustarSaldo(1)" title="Aumentar R$ 1,00">
                        <i class="fas fa-plus"></i>
                      </button>
                    </div>
                    <div class="form-text text-muted small">
                      Use os botões <strong>+</strong> e <strong>-</strong> para ajustar R$ 1,00 por clique ou digite o valor desejado.
                    </div>
                  </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex flex-column flex-sm-row gap-2 action-buttons-group">
                  <button
                    type="submit"
                    name="atualizar_saldo"
                    class="btn btn-success mobile-touch-btn px-4"
                    onclick="return confirm('Tem certeza que deseja atualizar o saldo da frota?')">
                    <i class="fas fa-save"></i> Salvar Novo Saldo
                  </button>
                  <button type="button" class="btn btn-outline-secondary mobile-touch-btn px-4" onclick="window.location.reload()">
                    <i class="fas fa-undo"></i> Cancelar
                  </button>
                </div>

                <div class="alert alert-info mt-4 mb-0 d-flex align-items-center gap-2 small" role="alert">
                  <i class="fas fa-info-circle fs-6 flex-shrink-0"></i>
                  <div>
                    <strong>Atenção:</strong> salvar um novo saldo registrará uma nova movimentação no histórico e no log do sistema. Verifique o valor antes de confirmar.
                  </div>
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

  <script>
    function ajustarSaldo(tipo) {
      var input = document.getElementById('novo_saldo');
      var valor = parseFloat(input.value) || 0;
      valor = valor + tipo;
      if (valor < 0) {
        valor = 0;
      }
      input.value = valor.toFixed(2);
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
</body>

</html>