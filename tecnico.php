<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null || $perfil === '') {
    echo "<script>alert('Você deve logar para ter acesso');window.location='index.php';</script>";
    exit;
}

if ((string)$perfil !== '0') {
    echo "<script>alert('Você não tem permissão');window.location='index.php';</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['form_token'] = bin2hex(random_bytes(32));

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoComb($valor)
{
 return $valor;
}

$matEsc = addslashes((string)$matricula);

// Multas pendentes de assinatura
$sql = "SELECT * FROM bdfrota.tbmulta
        WHERE etapa LIKE 'AGUARDANDO ASSINATURA%'
          AND autoinfracao IN (
              SELECT autoinfra FROM bdfrota.tbmovidatramite
              WHERE matricula = '$matEsc'
                AND (reciboass = '' OR reciboass = 'nao' OR recibolocass = 0)
          )";
$resultado = app_query($sql) or die(app_db_error());
$nummultas = (int)app_num_rows($resultado);

// Descontos pendentes de aceite
$sql = "SELECT count(*) as qtd_descontos
        FROM bdfrota.tbdescontousoindevido
        WHERE matricula = '$matEsc'
          AND aval_coordenador = 1
          AND aceite_colaborador is null";
$resDescontos = app_query($sql) or die(app_db_error());
$rowDescontos = app_fetch_assoc($resDescontos);
$numdescontos = is_array($rowDescontos) ? (int)($rowDescontos['qtd_descontos'] ?? 0) : 0;

// Bloqueio por uso indevido
$sql = "SELECT count(*) as qtd_bloqueio
        FROM bdfrota.tbdescontousoindevido
        WHERE matricula = '$matEsc'
          AND bloqueio = 1
          AND data_ocorrencia = curdate() - 5";
$resBloqueio = app_query($sql) or die(app_db_error());
$rowBloqueio = app_fetch_assoc($resBloqueio);
$bloqueio = is_array($rowBloqueio) ? (int)($rowBloqueio['qtd_bloqueio'] ?? 0) : 0;

// Supervisor do técnico
$sql_sup = "SELECT u2.nome as nome_supervisor
            FROM bdcorp.tbusuario u1
            LEFT JOIN bdcorp.tbsupervisor s ON u1.idtbsupervisor = s.idtbsupervisor
            LEFT JOIN bdcorp.tbusuario u2 ON s.matricula = u2.matricula
            WHERE u1.matricula = '$matEsc'";
$resultado_sup = app_query($sql_sup);

$tem_supervisor = false;
$nome_supervisor = '';
if ($resultado_sup && app_num_rows($resultado_sup) > 0) {
    $row_sup = app_fetch_array($resultado_sup);
    if (is_array($row_sup)) {
        $nome_supervisor = trim(normalizarTextoComb($row_sup['nome_supervisor'] ?? ''));
        if ($nome_supervisor !== '') {
            $tem_supervisor = true;
        }
    }
}

// Cota extra indevida pendente
$sqlCotaInd = "SELECT * FROM bdfrota.tbcotaextraindevida
               WHERE matricula = '$matEsc' AND actec = '0'";
$resCotaInd = app_query($sqlCotaInd) or die(app_db_error());
$temCotaIndevida = app_num_rows($resCotaInd) >= 1;

// Veículo e manutenção preventiva
$sql1 = "SELECT hodometro, placa FROM bdfrota.tbveiculo WHERE matcond = '$matEsc' LIMIT 1";
$resultado1 = app_query($sql1) or die(app_db_error());
$row1 = app_fetch_array($resultado1);
$hodometro = is_array($row1) ? (float)($row1['hodometro'] ?? 0) : 0;
$placa = is_array($row1) ? strtoupper(trim(normalizarTextoComb($row1['placa'] ?? ''))) : '';

$dataocorrencia = '';
$hodometroman = 0;
if ($placa !== '') {
    $placaEsc = addslashes($placa);
    $sql2 = "SELECT max(idtbmanprev) as idtbmanprev
             FROM bdfrota.tbmanprev
             WHERE placa = '$placaEsc' AND status = 'CONCLUIDO'";
    $resultado2 = app_query($sql2) or die(app_db_error());
    $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
    $idtbmanprev = is_array($row2) ? trim((string)($row2['idtbmanprev'] ?? '')) : '';

    if ($idtbmanprev !== '') {
        $idManEsc = addslashes($idtbmanprev);
        $sql3 = "SELECT * FROM bdfrota.tbmanprev WHERE idtbmanprev = '$idManEsc' LIMIT 1";
        $resultado3 = app_query($sql3) or die(app_db_error());
        $row3 = app_fetch_array($resultado3, PDO::FETCH_BOTH);
        if (is_array($row3)) {
            $dataocorrencia = (string)($row3['dataocorrencia'] ?? '');
            $hodometroman = (float)($row3['hodometro'] ?? 0);
        }
    }
}

$dif = $hodometro - $hodometroman;
$avisoManutencao = ($dif < 11000 && $dif >= 9000);

// Período da semana atual (segunda a domingo)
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

$sqlSaldo = "SELECT
                ROUND(COALESCE(ts.orcsemanal, 0) + COALESCE(cota_semana.total_cotas, 0), 2) AS valoraplicado,
                ROUND(ts.kmproj, 2) AS kmproj,
                ROUND(ts.kmosatual, 2) AS kmosatual,
                ROUND(ts.kmproj * 0.75, 2) AS limite
            FROM (
                SELECT *
                FROM bdfrota.tbsaldo
                WHERE matricula = '$matEsc'
                ORDER BY data DESC
                LIMIT 1
            ) ts
            LEFT JOIN (
                SELECT
                    matricula,
                    SUM(valorinserido) AS total_cotas
                FROM bdfrota.tbcotaextraac
                WHERE matricula = '$matEsc'
                  AND data >= '$segunda 00:00:00'
                  AND data <= '$domingo 23:59:59'
                GROUP BY matricula
            ) cota_semana ON ts.matricula = cota_semana.matricula";
$resSaldo = app_query($sqlSaldo) or die(app_db_error());
$rowSaldo = app_fetch_array($resSaldo);

$valoraplicado = (is_array($rowSaldo) && ($rowSaldo['valoraplicado'] ?? '') !== '') ? $rowSaldo['valoraplicado'] : 0;
$kmproj = (is_array($rowSaldo) && ($rowSaldo['kmproj'] ?? '') !== '') ? $rowSaldo['kmproj'] : 0;
$kmosatual = (is_array($rowSaldo) && ($rowSaldo['kmosatual'] ?? '') !== '') ? $rowSaldo['kmosatual'] : 0;
$limite = (is_array($rowSaldo) && ($rowSaldo['limite'] ?? '') !== '') ? $rowSaldo['limite'] : 0;

$nomeExibicao = normalizarTextoComb($nome);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Solicitação de Combustível" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Solicitação de Combustível | Portal FFA</title>
  <link href="src/css/styles.css" rel="stylesheet" />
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

    .metric-card {
      background-color: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 0.9rem 1rem;
      height: 100%;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
      transition: transform 0.15s ease, border-color 0.15s ease;
    }

    .metric-card-link {
      text-decoration: none;
      color: inherit;
      display: block;
      height: 100%;
    }

    .metric-card-link:hover .metric-card {
      border-color: #94a3b8;
      transform: translateY(-1px);
    }

    .metric-label {
      font-size: 0.75rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      color: #64748b;
      margin-bottom: 0.35rem;
    }

    .metric-value {
      font-size: 1.05rem;
      font-weight: 700;
      color: #0f172a;
    }

    .form-label {
      font-weight: 600;
      font-size: 0.9rem;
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

      .metric-value {
        font-size: 0.95rem;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized">
  <!-- nav -->
  <?php include "menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-gas-pump me-2"></i>Solicitação de Combustível
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Técnico: <strong><?= htmlspecialchars($nomeExibicao, ENT_QUOTES, 'UTF-8') ?></strong>
                <?php if ($tem_supervisor): ?>
                  &middot; Supervisor: <strong><?= htmlspecialchars($nome_supervisor, ENT_QUOTES, 'UTF-8') ?></strong>
                <?php else: ?>
                  &middot; <span class="fst-italic opacity-75">Supervisor não atribuído</span>
                <?php endif; ?>
              </p>
            </div>
            <div class="d-flex align-items-center gap-2">
              <?php if ($placa !== ''): ?>
                <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                  <i class="fas fa-car text-primary me-1"></i>
                  Placa: <strong><?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
              <?php endif; ?>
              <?php if ($temCotaIndevida): ?>
                <a href="./cotasdesconto.php" class="btn btn-warning btn-sm rounded-pill fw-semibold px-3 py-2" title="Cota extra indevida pendente">
                  <i class="fas fa-envelope-open-text me-1"></i> Cota Indevida
                </a>
              <?php endif; ?>
            </div>
          </div>

          <?php if ($nummultas > 0): ?>
            <div class="alert alert-danger border-danger shadow-sm mb-3 mb-md-4" role="alert" style="border-left: 5px solid #dc3545;">
              <div class="d-flex align-items-center">
                <div class="flex-shrink-0">
                  <i class="fas fa-exclamation-triangle fa-2x text-danger me-3"></i>
                </div>
                <div class="flex-grow-1">
                  <h5 class="alert-heading mb-1 fs-6 fw-bold">
                    <i class="fas fa-file-signature me-1"></i>Multas Pendentes de Assinatura
                  </h5>
                  <p class="mb-1 small">
                    Você possui <strong><?= (int)$nummultas ?></strong> multa(s) pendente(s) que requer(em) sua assinatura.
                  </p>
                  <p class="mb-0 text-muted small">
                    <i class="fas fa-info-circle me-1"></i>Por favor, compareça na frota para regularizar sua situação.
                  </p>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($avisoManutencao): ?>
            <div class="alert alert-warning border-0 shadow-sm mb-3 mb-md-4 small" role="alert">
              <i class="fas fa-wrench me-1"></i>
              <em>Procure a Frota e envie seu veículo para manutenção.</em>
            </div>
          <?php endif; ?>

          <!-- Indicadores semanais -->
          <div class="row g-2 g-md-3 mb-3 mb-md-4">
            <div class="col-6 col-lg-3">
              <div class="metric-card">
                <div class="metric-label">Valor Recebido</div>
                <div class="metric-value">R$ <?= htmlspecialchars((string)$valoraplicado, ENT_QUOTES, 'UTF-8') ?></div>
              </div>
            </div>

            <div class="col-6 col-lg-3">
              <div class="metric-card">
                <div class="metric-label">KM Projetado</div>
                <div class="metric-value"><?= htmlspecialchars((string)$kmproj, ENT_QUOTES, 'UTF-8') ?> km</div>
              </div>
            </div>

            <div class="col-6 col-lg-3">
              <a href="./rotasdettec.php" class="metric-card-link" title="Ver detalhes das rotas">
                <div class="metric-card d-flex align-items-center justify-content-between gap-2">
                  <div>
                    <div class="metric-label">KM Atual Rodado OS</div>
                    <div class="metric-value"><?= htmlspecialchars((string)$kmosatual, ENT_QUOTES, 'UTF-8') ?> km</div>
                  </div>
                  <i class="fas fa-route text-secondary fs-5"></i>
                </div>
              </a>
            </div>

            <div class="col-6 col-lg-3">
              <div class="metric-card">
                <div class="metric-label">Limite Solic. Devida</div>
                <div class="metric-value"><?= htmlspecialchars((string)$limite, ENT_QUOTES, 'UTF-8') ?> km</div>
              </div>
            </div>
          </div>

          <?php if ($bloqueio > 0): ?>
            <div class="card card-custom mb-4">
              <div class="card-body p-4 text-center">
                <i class="fas fa-ban text-danger fa-2x mb-3"></i>
                <p class="mb-0 fw-semibold text-danger fs-6">
                  Foram identificados usos indevidos associados à sua matrícula, aguardando análise do coordenador responsável. O acesso ao sistema será restabelecido somente após a conclusão de todo o processo, incluindo as etapas posteriores à avaliação do coordenador.
                </p>
              </div>
            </div>
          <?php elseif ($numdescontos > 0): ?>
            <div class="card card-custom mb-4">
              <div class="card-body p-4 text-center">
                <i class="fas fa-file-signature text-danger fa-2x mb-3"></i>
                <p class="mb-2 fw-semibold text-danger fs-6">
                  Existem descontos por uso indevido do veículo aguardando sua assinatura.
                </p>
                <p class="mb-3 fw-semibold text-danger fs-6">
                  Você poderá voltar a utilizar o sistema após a assinatura.
                </p>
                <a href="./relatoriodescontousoindevidotec.php" class="btn btn-primary mobile-touch-btn px-4">
                  <i class="fas fa-pen-nib"></i> Assinar
                </a>
              </div>
            </div>
          <?php else: ?>
            <div class="card card-custom mb-4">
              <div class="card-body p-3 p-md-4">
                <form id="formSolicitacaoCombustivel" action="./control/tecnico.php" method="post" enctype="multipart/form-data">
                  <input type="hidden" name="form_token" value="<?= htmlspecialchars((string)$_SESSION['form_token'], ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="matricula" value="<?= htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="placa" value="<?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') ?>">

                  <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                      <label class="form-label" for="ivalor">
                        Solicitação <span class="text-danger">*</span>
                      </label>
                      <div class="input-group">
                        <span class="input-group-text">R$</span>
                        <input class="form-control mobile-touch-input" type="text" name="valor" id="ivalor" required placeholder="Informe o valor" onkeyup="formatarMoeda()" maxlength="6">
                      </div>
                    </div>

                    <div class="col-12 col-md-6">
                      <label class="form-label" for="kmhodometro">
                        Hodômetro <span class="text-danger">*</span>
                      </label>
                      <div class="input-group">
                        <span class="input-group-text">Hodômetro</span>
                        <input class="form-control mobile-touch-input" type="number" name="kmhodometro" id="kmhodometro" required min="1" step="1" placeholder="Valor do hodômetro na foto" oninput="if(this.value.length > 10) this.value = this.value.slice(0, 10); if (this.value !== '' && Number(this.value) <= 0) this.value = '';">
                      </div>
                    </div>
                  </div>

                  <div class="mb-3">
                    <label class="form-label" for="ijust">
                      Justificativa <span class="text-danger">*</span>
                    </label>
                    <textarea rows="5" class="form-control" name="justificativa" id="ijust" placeholder="Escreva a justificativa" required></textarea>
                  </div>

                  <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <label for="inputGroupFile04" class="btn btn-primary mobile-touch-btn mb-0">
                      <i class="fas fa-camera"></i>
                      <span>Foto Hodômetro</span>
                    </label>
                    <span id="nomeArquivoHodometro" class="small text-muted">Nenhum arquivo selecionado</span>
                    <input type="file" class="form-control d-none" id="inputGroupFile04" aria-describedby="inputGroupFileAddon04" aria-label="Upload" capture="camera" name="arquivo" required>
                  </div>

                  <div class="border-top pt-3 small text-danger fw-semibold">
                    * Campos obrigatórios.
                  </div>

                  <div class="mt-3 d-none" id="inputGroupFileAddon04">
                    <button class="btn btn-success mobile-touch-btn px-4 w-100 w-sm-auto" type="submit" id="btnConfirmar" <?= ($numdescontos == 0 ? "" : "disabled") ?>>
                      <i class="fas fa-check"></i> Confirmar
                    </button>
                  </div>
                </form>
              </div>
            </div>
          <?php endif; ?>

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

  <?php
  if (isset($conexao)) {
      app_db_close($conexao);
  }
  ?>

  <script>
    function formatarMoeda() {
      var elemento = document.getElementById('ivalor');
      if (!elemento) return;
      var valor = elemento.value + '';
      valor = parseInt(valor.replace(/[\D]+/g, ''), 10);
      valor = valor + '';
      valor = valor.replace(/([0-9]{2})$/g, ",$1");

      if (valor.length > 6) {
        valor = valor.replace(/([0-9]{3}),([0-9]{2}$)/g, ".$1,$2");
      }

      elemento.value = valor;
      if (valor === 'NaN') elemento.value = '';
    }

    function verificarTermoAssinado() {
      fetch('./control/verificarTermo.php?matricula=<?= urlencode((string)$matricula) ?>')
        .then(function (response) { return response.json(); })
        .then(function (data) {
          if (data && !data.assinado) {
            alert("Você deve assinar o termo de política de uso de veiculos da frota antes de acessar esta página.");
            window.location.href = './memorando.php';
          }
        })
        .catch(function (error) {
          console.error('Erro ao verificar termo:', error);
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
      verificarTermoAssinado();

      var fileInput = document.getElementById("inputGroupFile04");
      var btnContainer = document.getElementById("inputGroupFileAddon04");
      var nomeArquivo = document.getElementById("nomeArquivoHodometro");
      var formEl = document.getElementById("formSolicitacaoCombustivel");

      if (fileInput && btnContainer) {
        fileInput.addEventListener("change", function () {
          if (!fileInput.files || fileInput.files.length === 0) {
            btnContainer.classList.add("d-none");
            if (nomeArquivo) nomeArquivo.textContent = "Nenhum arquivo selecionado";
          } else {
            btnContainer.classList.remove("d-none");
            if (nomeArquivo) nomeArquivo.textContent = fileInput.files[0].name;
          }
        });
      }

      if (formEl) {
        formEl.addEventListener("submit", function (e) {
          var temSupervisor = <?= $tem_supervisor ? 'true' : 'false' ?>;
          if (!temSupervisor) {
            e.preventDefault();
            alert('Pedido não concluído, colaborador sem supervisor.');
            return;
          }
          var btnConfirmar = document.getElementById("btnConfirmar");
          if (btnConfirmar) {
            btnConfirmar.disabled = true;
            btnConfirmar.innerText = "Enviando...";
          }
        });
      }
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
</body>

</html>