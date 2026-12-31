<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$latRaw = isset($_GET['latitude']) ? trim((string)$_GET['latitude']) : '';
$lonRaw = isset($_GET['longitude']) ? trim((string)$_GET['longitude']) : '';

$temLat = ($latRaw !== '' && strtoupper($latRaw) !== 'N/A' && is_numeric($latRaw));
$temLon = ($lonRaw !== '' && strtoupper($lonRaw) !== 'N/A' && is_numeric($lonRaw));
$temCoordenadas = ($temLat && $temLon);

$latitude = $temLat ? (float)$latRaw : 'N/A';
$longitude = $temLon ? (float)$lonRaw : 'N/A';

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoToAqui($valor)
{
 return $valor;
}

function haversine($lat1, $lon1, $lat2, $lon2)
{
    $R = 6371; // Raio da Terra em km
    $lat1 = deg2rad((float)$lat1);
    $lon1 = deg2rad((float)$lon1);
    $lat2 = deg2rad((float)$lat2);
    $lon2 = deg2rad((float)$lon2);

    $dLat = $lat2 - $lat1;
    $dLon = $lon2 - $lon1;

    $a = sin($dLat / 2) * sin($dLat / 2) +
        cos($lat1) * cos($lat2) *
        sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a)));
    return $R * $c * 1000; // Distância em metros
}

$matEsc = addslashes((string)$matricula);
$ccusto = '';
$uftrab = '';

$sqlaux = "SELECT ccusto, uf_trabalho FROM bdcorp.tbfuncionario WHERE matricula = '$matEsc' LIMIT 1";
$resultadoaux = app_query($sqlaux) or die(app_db_error());
$rowaux = app_fetch_array($resultadoaux);

if (is_array($rowaux)) {
    $ccusto = normalizarTextoToAqui($rowaux[0] ?? ($rowaux['ccusto'] ?? ''));
    $uftrab = strtoupper(trim(normalizarTextoToAqui($rowaux[1] ?? ($rowaux['uf_trabalho'] ?? ''))));
}

if ($uftrab === 'RJ') {
    $uftrab_classificado = (stripos($ccusto, 'Claro') !== false) ? 'RJC' : 'RJI';
} else {
    $uftrab_classificado = $uftrab;
}

$mostrarOptionAtividade = true;
$mostrarOptionBase = false;
$mostrarOptionMatriz = false;

if ($temCoordenadas) {
    $sqlBases = "SELECT latitude, longitude, idtbempresa as codempresa, idtbfilial ascodfilial FROM bdcorp.tbfilial";
    $resultadoBases = app_query($sqlBases) or die(app_db_error());

    while ($row = app_fetch_assoc($resultadoBases)) {
        if (!is_array($row)) {
            continue;
        }
        $latBaseRaw = trim((string)($row['latitude'] ?? ''));
        $lonBaseRaw = trim((string)($row['longitude'] ?? ''));
        if ($latBaseRaw === '' || $lonBaseRaw === '' || !is_numeric($latBaseRaw) || !is_numeric($lonBaseRaw)) {
            continue;
        }

        $codempresa = $row['codempresa'] ?? null;
        $codfilial = $row['codfilial'] ?? null;

        $distancia = haversine((float)$latitude, (float)$longitude, (float)$latBaseRaw, (float)$lonBaseRaw);

        if ($distancia <= 330) {
            $mostrarOptionBase = true;
            if ((int)$codempresa === 1 && (int)$codfilial === 1) {
                $mostrarOptionMatriz = true;
            }
        }
    }
}

$mostrarMensagemNaoElegivel = !$mostrarOptionBase && !$mostrarOptionMatriz && !$mostrarOptionAtividade;
$nomeExibicao = normalizarTextoToAqui($nome);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Tô Aqui" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Tô Aqui | Portal FFA</title>
  <link href="src/css/styles.css" rel="stylesheet" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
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
                <i class="fas fa-map-marker-alt me-2"></i>Tô Aqui!
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Técnico: <strong><?= htmlspecialchars($nomeExibicao, ENT_QUOTES, 'UTF-8') ?></strong>
                <?php if ($uftrab_classificado !== ''): ?>
                  &middot; UF: <strong><?= htmlspecialchars($uftrab_classificado, ENT_QUOTES, 'UTF-8') ?></strong>
                <?php endif; ?>
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-crosshairs text-primary me-1"></i>
                <?php if ($temCoordenadas): ?>
                  GPS: <strong><?= htmlspecialchars(number_format((float)$latitude, 5) . ', ' . number_format((float)$longitude, 5), ENT_QUOTES, 'UTF-8') ?></strong>
                <?php else: ?>
                  GPS: <strong>Pendente</strong>
                <?php endif; ?>
              </span>
            </div>
          </div>

          <!-- Status de Geolocalização (quando não há coordenadas na URL) -->
          <?php if (!$temCoordenadas): ?>
            <div class="card card-custom mb-3 mb-md-4" id="cardGeolocalizacao">
              <div class="card-body p-3 p-md-4">
                <div id="geoCarregando" class="d-flex align-items-center gap-3">
                  <div class="spinner-border spinner-border-sm text-primary flex-shrink-0" role="status" aria-hidden="true"></div>
                  <div>
                    <div class="fw-semibold text-dark small">Obtendo sua localização...</div>
                    <div class="text-muted small">Permita o acesso ao GPS do navegador para verificar proximidade de Base ou Matriz.</div>
                  </div>
                </div>

                <div id="geoErro" class="d-none mt-2">
                  <div class="alert alert-warning small mb-2" role="alert" id="geoMensagemErro"></div>
                  <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-primary btn-sm mobile-touch-btn px-3" id="btnRepetirGeo">
                      <i class="fas fa-redo"></i> Tentar novamente
                    </button>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($mostrarMensagemNaoElegivel): ?>
            <div class="card card-custom mb-4">
              <div class="card-body p-4 text-center">
                <div class="alert alert-danger mb-3" role="alert">
                  Você não está elegível para nenhuma das opções disponíveis.
                </div>
                <a href="./tecnico.php" class="btn btn-primary mobile-touch-btn px-4">
                  <i class="fas fa-arrow-left"></i> Voltar
                </a>
              </div>
            </div>
          <?php else: ?>
            <div class="card card-custom mb-4">
              <div class="card-body p-3 p-md-4">
                <form id="formToAqui" action="./control/toaqui.php" method="post" enctype="multipart/form-data" onsubmit="return validarMotivo();">
                  <div class="mb-3">
                    <label class="form-label" for="motivo">
                      Motivo <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                      <span class="input-group-text">Motivo</span>
                      <select class="form-select mobile-touch-input" name="motivo" id="motivo" required>
                        <option value="">Selecione o motivo</option>
                        <?php if ($mostrarOptionBase): ?>
                          <option value="base">Base</option>
                        <?php endif; ?>
                        <?php if ($mostrarOptionMatriz): ?>
                          <option value="matriz">Matriz</option>
                        <?php endif; ?>
                        <?php if ($mostrarOptionAtividade): ?>
                          <option value="atividade">Atividade</option>
                        <?php endif; ?>
                      </select>
                    </div>
                  </div>

                  <input type="hidden" id="campoLatitude" value="<?= htmlspecialchars((string)$latitude, ENT_QUOTES, 'UTF-8') ?>" name="latitude" />
                  <input type="hidden" id="campoLongitude" value="<?= htmlspecialchars((string)$longitude, ENT_QUOTES, 'UTF-8') ?>" name="longitude" />
                  <input type="hidden" name="matricula" value="<?= htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8') ?>" />
                  <input type="hidden" name="uftrab" value="<?= htmlspecialchars($uftrab_classificado, ENT_QUOTES, 'UTF-8') ?>" />

                  <div class="mb-3">
                    <label class="form-label" for="ijust">Observação</label>
                    <textarea rows="5" class="form-control" name="justificativa" id="ijust" placeholder="Escreva a justificativa"></textarea>
                  </div>

                  <div class="mt-3">
                    <button class="btn btn-success mobile-touch-btn px-4 w-100 w-sm-auto" type="submit" id="btnConfirmarToAqui">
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
    let formSubmitted = false;

    function validarMotivo() {
      if (formSubmitted) {
        return false;
      }

      const motivoEl = document.getElementById('motivo');
      const submitButton = document.getElementById('btnConfirmarToAqui') || document.querySelector('button[type="submit"]');
      const motivo = motivoEl ? motivoEl.value : '';

      if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = 'Enviando...';
      }

      if (motivo === '') {
        alert('Por favor, selecione um motivo antes de enviar.');
        if (submitButton) {
          submitButton.disabled = false;
          submitButton.textContent = 'Confirmar';
        }
        return false;
      }

      formSubmitted = true;
      return true;
    }

    (function () {
      const temCoordenadas = <?= $temCoordenadas ? 'true' : 'false' ?>;
      if (temCoordenadas) return;

      const boxCarregando = document.getElementById('geoCarregando');
      const boxErro = document.getElementById('geoErro');
      const msgErro = document.getElementById('geoMensagemErro');
      const btnRepetir = document.getElementById('btnRepetirGeo');

      function mostrarErroGeo(mensagem) {
        if (boxCarregando) boxCarregando.classList.add('d-none');
        if (msgErro) msgErro.textContent = mensagem;
        if (boxErro) boxErro.classList.remove('d-none');
      }

      function solicitarLocalizacao() {
        if (boxErro) boxErro.classList.add('d-none');
        if (boxCarregando) boxCarregando.classList.remove('d-none');

        if (!navigator.geolocation) {
          mostrarErroGeo('Geolocalização não é suportada pelo seu navegador. Você ainda pode registrar "Atividade".');
          return;
        }

        navigator.geolocation.getCurrentPosition(
          function (position) {
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;
            const url = new URL(window.location.href);
            url.searchParams.set('latitude', lat);
            url.searchParams.set('longitude', lon);
            window.location.replace(url.toString());
          },
          function (error) {
            mostrarErroGeo('Não foi possível obter a localização: ' + error.message + '. Você ainda pode registrar "Atividade".');
          },
          {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0
          }
        );
      }

      if (btnRepetir) {
        btnRepetir.addEventListener('click', solicitarLocalizacao);
      }

      document.addEventListener('DOMContentLoaded', solicitarLocalizacao);
    })();
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
</body>

</html>