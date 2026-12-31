<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

// Validação de sessão
if (!isset($_SESSION['nome']) || !isset($_SESSION['usuario']) || !isset($_SESSION['matricula'])) {
    echo "<script language='javascript' type='text/javascript'>alert('Sessão expirada. Por favor, faça login novamente.');window.location=\"index.php\"</script>";
    exit;
}

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;

if (!headers_sent() && session_status() === PHP_SESSION_ACTIVE) {
    @session_regenerate_id(false);
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$latitude = '';
$longitude = '';

if ($latitude === '') {
    $latitude = 'N/A';
}
if ($longitude === '') {
    $longitude = 'N/A';
}

// Capturar mensagens de sucesso/erro
$sucesso = $_GET['sucesso'] ?? null;
$erro = $_GET['erro'] ?? null;
$endereco = $_GET['endereco'] ?? null;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoToAquiSup($valor)
{
 return $valor;
}

if (isset($conexao)) {
    app_db_close($conexao);
}

$nomeSupSafe = htmlspecialchars(normalizarTextoToAquiSup($nome), ENT_QUOTES, 'UTF-8');
$matSafe = htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8');
$latSafe = htmlspecialchars($latitude, ENT_QUOTES, 'UTF-8');
$lngSafe = htmlspecialchars($longitude, ENT_QUOTES, 'UTF-8');
$enderecoSafe = $endereco !== null ? htmlspecialchars(normalizarTextoToAquiSup($endereco), ENT_QUOTES, 'UTF-8') : '';
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Tô aqui!" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Tô aqui! | Portal FFA</title>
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
    <?php include "menu.php"; ?>

    <div id="layoutSidenav_content">
        <main class="mb-4">
            <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
                <div class="page-wrapper">

                    <!-- Cabeçalho -->
                    <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
                        <div>
                            <h1 class="h3 mb-1 fw-bold">
                                <i class="fas fa-location-dot me-2"></i>Tô aqui!
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Supervisor: <strong><?= $nomeSupSafe ?></strong>
                            </p>
                        </div>
                        <div>
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                                <i class="fas fa-crosshairs text-primary me-1"></i>
                                GPS: <strong id="gpsDisplay">Obtendo localização...</strong>
                            </span>
                        </div>
                    </div>
                    <div id="gpsStatus" class="alert alert-info shadow-sm mb-3">
                        <i class="fas fa-location-crosshairs me-2"></i>
                        Solicitando acesso à localização...
                    </div>

                    <?php if ((string)$sucesso === '1'): ?>
                        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                            <strong>Sucesso!</strong> Localização registrada com sucesso.
                            <?php if ($enderecoSafe !== ''): ?>
                                <br /><strong>Endereço:</strong> <?= $enderecoSafe ?>
                            <?php endif; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($erro !== null && $erro !== ''): ?>
                        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                            <strong>Erro!</strong>
                            <?php
                            switch ((string)$erro) {
                                case 'dados_incompletos':
                                    echo 'Dados incompletos. Por favor, preencha todos os campos obrigatórios.';
                                    break;
                                case 'banco_dados':
                                    echo 'Erro ao registrar no banco de dados. Por favor, tente novamente.';
                                    break;
                                default:
                                    echo 'Ocorreu um erro desconhecido. Por favor, tente novamente.';
                            }
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Card do Formulário -->
                    <div class="card card-custom mb-4">
                        <div class="card-body p-3 p-md-4">
                            <form action="./control/toaquisup.php" method="post" enctype="multipart/form-data" onsubmit="return validarToAquiSup(this);">
                                <div class="mb-3">
                                    <label class="form-label" for="motivo">Motivo <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-tag"></i></span>
                                        <select class="form-select mobile-touch-input" name="motivo" id="motivo" required>
                                            <option value="">Selecione o motivo</option>
                                            <option value="base">Base</option>
                                            <option value="ponto de encontro">Ponto de Encontro</option>
                                            <option value="matriz">Matriz</option>
                                            <option value="atividade">Atividade</option>
                                        </select>
                                    </div>
                                </div>

                                <input type="hidden" value="" name="latitude" id="latitude" />
                                <input type="hidden" value="" name="longitude" id="longitude" />
                                <input type="hidden" value="<?= $matSafe ?>" name="matricula" />

                                <div class="mb-3">
                                    <label class="form-label" for="ijust">Observação <span class="text-danger">*</span></label>
                                    <textarea rows="6" class="form-control" name="justificativa" id="ijust" placeholder="Escreva a justificativa" required></textarea>
                                </div>

                                <div class="mt-4" id="inputGroupFileAddon04">
                                    <button class="btn btn-success mobile-touch-btn px-4 w-100 w-sm-auto" type="submit" id="btnConfirmarToAqui">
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
        let toAquiEnviando = false;
        let gpsObtido = false;

        const gpsStatus = document.getElementById('gpsStatus');
        const gpsDisplay = document.getElementById('gpsDisplay');
        const latitudeInput = document.getElementById('latitude');
        const longitudeInput = document.getElementById('longitude');
        const btnConfirmar = document.getElementById('btnConfirmarToAqui');

        function obterLocalizacao() {

            if (!navigator.geolocation) {
                gpsStatus.className = 'alert alert-danger shadow-sm';
                gpsStatus.innerHTML = 'Seu navegador não suporta localização GPS.';
                gpsDisplay.textContent = 'Indisponível';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function(position) {

                    const latitude = position.coords.latitude;
                    const longitude = position.coords.longitude;

                    latitudeInput.value = latitude;
                    longitudeInput.value = longitude;

                    gpsDisplay.textContent = latitude + ', ' + longitude;

                    gpsStatus.className = 'alert alert-success shadow-sm';
                    gpsStatus.innerHTML =
                        '<i class="fas fa-check-circle me-2"></i>' +
                        'Localização obtida com sucesso.';

                    gpsObtido = true;

                    if (btnConfirmar) {
                        btnConfirmar.disabled = false;
                    }
                },
                function(error) {

                    gpsObtido = false;

                    latitudeInput.value = '';
                    longitudeInput.value = '';

                    gpsDisplay.textContent = 'Indisponível';

                    gpsStatus.className = 'alert alert-danger shadow-sm';

                    switch (error.code) {
                        case error.PERMISSION_DENIED:
                            gpsStatus.innerHTML =
                                '<i class="fas fa-exclamation-triangle me-2"></i>' +
                                'Você negou o acesso à localização. ' +
                                'Permita o acesso ao GPS para continuar.';
                            break;

                        case error.POSITION_UNAVAILABLE:
                            gpsStatus.innerHTML =
                                'Não foi possível determinar sua localização.';
                            break;

                        case error.TIMEOUT:
                            gpsStatus.innerHTML =
                                'Tempo esgotado ao obter localização. Tente novamente.';
                            break;

                        default:
                            gpsStatus.innerHTML =
                                'Erro desconhecido ao obter localização.';
                    }

                    if (btnConfirmar) {
                        btnConfirmar.disabled = true;
                    }
                }, {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                }
            );
        }

        function validarToAquiSup(form) {

            if (!form) return false;

            if (!gpsObtido || latitudeInput.value === '' || longitudeInput.value === '') {
                alert('A localização GPS ainda não foi obtida. Aguarde ou permita o acesso à localização.');
                return false;
            }

            if (toAquiEnviando) return false;

            const btn = document.getElementById('btnConfirmarToAqui');

            if (btn) {
                btn.disabled = true;
            }

            toAquiEnviando = true;

            return true;
        }

        document.addEventListener('DOMContentLoaded', function() {
            if (btnConfirmar) {
                btnConfirmar.disabled = true;
            }

            obterLocalizacao();
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="src/js/scripts.js"></script>
</body>

</html>