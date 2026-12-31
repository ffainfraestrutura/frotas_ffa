<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$filial = $_SESSION['filial'] ?? '';

if ($perfil === null || $perfil === '') {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
} elseif ((string)$perfil !== '2') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;

include "../conecta.php";
include_once "../func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoOrcamentoCoord($valor)
{
 return $valor;
}

$matEsc = addslashes((string)$matricula);
$sql2 = "SELECT valor, orcrecebido FROM bdcorp.tbcoord WHERE matricula = '$matEsc' LIMIT 1";
$resultado2 = app_query($sql2) or die(app_db_error());
$row2 = app_fetch_array($resultado2);

$saldoRaw = is_array($row2) ? normalizarTextoOrcamentoCoord($row2['valor'] ?? ($row2[0] ?? '0,00')) : '0,00';
$orccompRaw = is_array($row2) ? normalizarTextoOrcamentoCoord($row2['orcrecebido'] ?? ($row2[1] ?? '0,00')) : '0,00';

$saldo = $saldoRaw !== '' ? $saldoRaw : '0,00';
$orccomp = $orccompRaw !== '' ? $orccompRaw : '0,00';

if (isset($conexao)) {
    app_db_close($conexao);
}

$nomeCoordSafe = htmlspecialchars(normalizarTextoOrcamentoCoord($nome), ENT_QUOTES, 'UTF-8');
$matSafe = htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8');
$orccompSafe = htmlspecialchars($orccomp, ENT_QUOTES, 'UTF-8');
$saldoSafe = htmlspecialchars($saldo, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Solicitação de Orçamento Complementar" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Orçamento Complementar | Portal FFA</title>
  <link href="../src/css/styles.css" rel="stylesheet" />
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

    .resumo-box {
      background-color: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 0.9rem 1rem;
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
      font-size: 0.95rem;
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
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized">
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
                <i class="fas fa-wallet me-2"></i>Solicitação de Orçamento Complementar
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Coordenador: <strong><?= $nomeCoordSafe ?></strong>
              </p>
            </div>
            <?php if ($matSafe !== ''): ?>
              <div>
                <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                  <i class="fas fa-id-badge text-primary me-1"></i>Matrícula: <strong><?= $matSafe ?></strong>
                </span>
              </div>
            <?php endif; ?>
          </div>

          <!-- Card do Formulário -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">
              <form action="./control/solicitarorcamentocomplementar.php" method="post" onsubmit="return validarOrcamentoCoord(this);">
                <div class="mb-3">
                  <label class="form-label" for="ivalor">Solicitação <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <span class="input-group-text">R$</span>
                    <input class="form-control mobile-touch-input" type="text" inputmode="numeric" name="valor" id="ivalor" placeholder="Informe o valor" onkeyup="formatarMoeda(this)" required />
                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label" for="ijust">Justificativa <span class="text-danger">*</span></label>
                  <textarea rows="6" class="form-control" name="justificativa" id="ijust" placeholder="Escreva a justificativa" required></textarea>
                </div>

                <input type="hidden" name="matricula" value="<?= $matSafe ?>" />

                <div class="resumo-box mb-4">
                  <div class="row g-2">
                    <div class="col-12 col-sm-6">
                      <span class="text-muted small d-block">Valor Orçamento</span>
                      <strong class="fs-6 text-dark">R$ <?= $orccompSafe ?></strong>
                    </div>
                    <div class="col-12 col-sm-6">
                      <span class="text-muted small d-block">Saldo Atual</span>
                      <strong class="fs-6 text-primary">R$ <?= $saldoSafe ?></strong>
                    </div>
                  </div>
                </div>

                <div>
                  <button class="btn btn-success mobile-touch-btn px-4 w-100 w-sm-auto" type="submit" id="btnConfirmarOrcamento">
                    <i class="fas fa-check"></i>
                    <span>Confirmar</span>
                  </button>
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
    let orcamentoEnviando = false;

    function formatarMoeda(campo) {
      const elemento = campo || document.getElementById('ivalor');
      if (!elemento) return;

      const digitos = String(elemento.value || '').replace(/\D/g, '');
      if (digitos === '') {
        elemento.value = '';
        return;
      }

      const numero = parseInt(digitos, 10);
      if (Number.isNaN(numero)) {
        elemento.value = '';
        return;
      }

      const centavos = (numero / 100).toFixed(2);
      const partes = centavos.split('.');
      partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
      elemento.value = partes[0] + ',' + partes[1];
    }

    function validarOrcamentoCoord(form) {
      if (!form) return false;
      if (orcamentoEnviando) return false;

      const campoValor = document.getElementById('ivalor');
      if (campoValor && campoValor.value.trim() === '') {
        alert('Informe o valor da solicitação.');
        campoValor.focus();
        return false;
      }

      const btn = document.getElementById('btnConfirmarOrcamento');
      if (btn) {
        btn.disabled = true;
      }
      orcamentoEnviando = true;
      return true;
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>
</body>

</html>