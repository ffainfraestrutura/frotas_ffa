<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;
$filial = $_SESSION['filial'] ?? '';

if ($perfil === null || (string)$perfil === '') {
    echo "<script>alert('Você deve logar para ter acesso'); window.location='../index.php';</script>";
    exit;
}

if ((string)$perfil !== '10') {
    echo "<script>alert('Você não tem permissão'); window.location='../telainicio.php';</script>";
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

function normalizarTextoSolicitarOrcamento($valor)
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

function escapeSqlSolicitarOrcamento($conn, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($conn, $str);
    }
    return addslashes($str);
}

$matriculaEsc = escapeSqlSolicitarOrcamento($conn ?? null, $matricula);

$saldoNum = 0.0;
$orccompNum = 0.0;

if ($matriculaEsc !== '') {
    $sql2 = "SELECT valor, orcrecebido
             FROM bdcorp.tbdiretor
             WHERE matricula = '$matriculaEsc'
             LIMIT 1";
    $resultado2 = app_query($sql2);
    $row2 = $resultado2 ? app_fetch_array($resultado2) : null;

    if (!is_array($row2)) {
        $sql2 = "SELECT valor, orcrecebido
                 FROM bdcorp.tbgerente
                 WHERE matricula = '$matriculaEsc'
                 LIMIT 1";
        $resultado2 = app_query($sql2) or die(app_db_error());
        $row2 = app_fetch_array($resultado2);
    }

    if (is_array($row2)) {
        $saldoNum = isset($row2[0]) && is_numeric($row2[0])
            ? (float)$row2[0]
            : (isset($row2['valor']) && is_numeric($row2['valor']) ? (float)$row2['valor'] : 0.0);

        $orccompNum = isset($row2[1]) && is_numeric($row2[1])
            ? (float)$row2[1]
            : (isset($row2['orcrecebido']) && is_numeric($row2['orcrecebido']) ? (float)$row2['orcrecebido'] : 0.0);
    }
}

$saldo = number_format($saldoNum, 2, ',', '.');
$orccomp = number_format($orccompNum, 2, ',', '.');
$nomeExibicao = trim(normalizarTextoSolicitarOrcamento($nome));
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Solicitação de Orçamento para FROTA" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Solicitar Orçamento - FROTA | Portal FFA</title>
  <link href="../src/css/styles.css" rel="stylesheet" />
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
      max-width: 1000px;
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
      font-size: 0.95rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
    }

    .resumo-box {
      background-color: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 0.9rem 1rem;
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
                <i class="fas fa-file-invoice-dollar me-2"></i>Solicitação de Orçamento para FROTA
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Gestor: <strong><?= htmlspecialchars($nomeExibicao !== '' ? $nomeExibicao : $matricula, ENT_QUOTES, 'UTF-8') ?></strong>
                <?php if ($matricula !== ''): ?>
                  <span class="ms-1">(<?= htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') ?>)</span>
                <?php endif; ?>
              </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span class="badge bg-success text-white px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-wallet me-1"></i>
                Saldo Atual: <strong>R$ <?= htmlspecialchars($saldo, ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-coins text-primary me-1"></i>
                Valor Orçamento: <strong>R$ <?= htmlspecialchars($orccomp, ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <!-- Card Formulário -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-edit me-2 text-primary"></i>Dados da Solicitação
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="control/pedirorcamento.php" method="post">
                <input type="hidden" name="matricula" value="<?= htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') ?>" />

                <div class="row g-3 mb-3">
                  <div class="col-12 col-md-6">
                    <label class="form-label" for="ivalor">Valor Solicitado <span class="text-danger">*</span></label>
                    <div class="input-group">
                      <span class="input-group-text mobile-touch-input">R$</span>
                      <input
                        class="form-control mobile-touch-input"
                        type="text"
                        name="valor"
                        id="ivalor"
                        required
                        inputmode="numeric"
                        placeholder="0,00"
                        onkeyup="formatarMoeda()"
                      />
                    </div>
                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label" for="ijust">Justificativa <span class="text-danger">*</span></label>
                  <textarea
                    rows="6"
                    class="form-control mobile-touch-input"
                    name="justificativa"
                    id="ijust"
                    placeholder="Escreva a justificativa da solicitação..."
                    required
                  ></textarea>
                </div>

                <div class="resumo-box mb-4">
                  <div class="row g-2 small">
                    <div class="col-12 col-sm-6">
                      <span class="text-muted">Valor Orçamento (recebido acumulado):</span>
                      <strong class="text-dark ms-1">R$ <?= htmlspecialchars($orccomp, ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="col-12 col-sm-6">
                      <span class="text-muted">Saldo Atual:</span>
                      <strong class="text-success ms-1">R$ <?= htmlspecialchars($saldo, ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                  </div>
                </div>

                <div class="d-flex justify-content-end">
                  <button class="btn btn-success mobile-touch-btn px-4" type="submit">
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
    function formatarMoeda() {
      const elemento = document.getElementById('ivalor');
      if (!elemento) {
        return;
      }

      const digitos = String(elemento.value || '').replace(/\D+/g, '');
      if (digitos === '') {
        elemento.value = '';
        return;
      }

      const numero = parseInt(digitos, 10);
      if (Number.isNaN(numero)) {
        elemento.value = '';
        return;
      }

      let formatado = String(numero).padStart(3, '0');
      formatado = formatado.replace(/(\d+)(\d{2})$/, '$1,$2');
      if (formatado.length > 6) {
        formatado = formatado.replace(/(\d+)(\d{3},\d{2})$/, '$1.$2');
      }

      elemento.value = formatado;
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>
</body>

</html>