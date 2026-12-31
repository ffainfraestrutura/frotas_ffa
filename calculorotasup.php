<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/bootstrap.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$filial = $_SESSION['filial'] ?? '';

if ($perfil === null || $perfil === '') {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} elseif ((string)$perfil !== '1') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;

$origem = isset($_POST['origem']) ? trim((string)$_POST['origem']) : '';
$destino = isset($_POST['destino']) ? trim((string)$_POST['destino']) : '';
$volta = isset($_POST['volta']) ? trim((string)$_POST['volta']) : '';
$tipoveiculof = $_POST['tipoveiculo'] ?? '';
$mattec = isset($_POST['tecnico']) ? trim((string)$_POST['tecnico']) : '';

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoRota($valor)
{
 return $valor;
}

function geocodificarEnderecoMapbox($endereco, $accessToken)
{
    $enderecoLimpo = trim((string)$endereco);
    if ($enderecoLimpo === '') {
        return null;
    }

    $url = "https://api.mapbox.com/geocoding/v5/mapbox.places/" . rawurlencode($enderecoLimpo) . ".json?access_token=" . rawurlencode($accessToken);
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 10,
            'header'  => "User-Agent: PortalFFA/1.0\r\n",
        ],
    ]);

    $response = @file_get_contents($url, false, $ctx);
    if ($response === false) {
        return null;
    }

    $data = json_decode($response, true);
    if (!is_array($data) || empty($data['features']) || !isset($data['features'][0]['geometry']['coordinates'])) {
        return null;
    }

    $coords = $data['features'][0]['geometry']['coordinates'];
    if (!is_array($coords) || !isset($coords[0], $coords[1]) || !is_numeric($coords[0]) || !is_numeric($coords[1])) {
        return null;
    }

    return [
        'lon' => (float)$coords[0],
        'lat' => (float)$coords[1],
    ];
}

function calcularDistanciaOsrmKm($origemCoords, $destinoCoords)
{
    if (!is_array($origemCoords) || !is_array($destinoCoords)) {
        return 0.0;
    }

    $pontoA = $origemCoords['lon'] . ',' . $origemCoords['lat'];
    $pontoB = $destinoCoords['lon'] . ',' . $destinoCoords['lat'];
    $url = "https://router.project-osrm.org/route/v1/driving/" . $pontoA . ";" . $pontoB . "?steps=true&alternatives=false";

    $ctx = stream_context_create([
        'http' => [
            'timeout' => 10,
            'header'  => "User-Agent: PortalFFA/1.0\r\n",
        ],
    ]);

    $response = @file_get_contents($url, false, $ctx);
    if ($response === false) {
        return 0.0;
    }

    $routeData = json_decode($response, true);
    if (!is_array($routeData) || ($routeData['code'] ?? '') !== 'Ok' || !isset($routeData['routes'][0]['distance'])) {
        return 0.0;
    }

    return round(((float)$routeData['routes'][0]['distance']) / 1000, 2);
}

$matSupEsc = addslashes((string)$matricula);
$tecnicosOpcoes = [];

$sqlSup = "SELECT idtbsupervisor FROM bdcorp.tbsupervisor WHERE matricula = '$matSupEsc' LIMIT 1";
$resSup = app_query($sqlSup) or die(app_db_error());
$rowSup = app_fetch_array($resSup);
$idtbsupervisor = is_array($rowSup) ? ($rowSup['idtbsupervisor'] ?? ($rowSup[0] ?? '')) : '';

if ($idtbsupervisor !== '' && $idtbsupervisor !== null) {
    $supEsc = addslashes((string)$idtbsupervisor);
    $sqlTecLista = "SELECT DISTINCT matricula, nome FROM bdcorp.tbusuario WHERE idtbsupervisor = '$supEsc' ORDER BY nome";
    $resTecLista = app_query($sqlTecLista) or die(app_db_error());
    while ($rowTec = app_fetch_array($resTecLista)) {
        if (!is_array($rowTec)) {
            continue;
        }
        $matItem = trim(normalizarTextoRota($rowTec['matricula'] ?? ($rowTec[0] ?? '')));
        $nomeItem = trim(normalizarTextoRota($rowTec['nome'] ?? ($rowTec[1] ?? '')));
        if ($matItem !== '') {
            $tecnicosOpcoes[] = [
                'matricula' => $matItem,
                'nome'      => $nomeItem,
            ];
        }
    }
}

$exibirResultado = ($origem !== '');
$nometec = '';
$km = 0.0;
$litros = 0.0;
$valor = 0.0;
$erroRota = '';

if ($exibirResultado) {
    $matTecEsc = addslashes($mattec);
    $sqlNomeTec = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '$matTecEsc' LIMIT 1";
    $resNomeTec = app_query($sqlNomeTec) or die(app_db_error());
    $rowNomeTec = app_fetch_array($resNomeTec);
    $nometec = is_array($rowNomeTec) ? normalizarTextoRota($rowNomeTec['nome'] ?? ($rowNomeTec[0] ?? '')) : '';
    $accessToken = htmlspecialchars(app_required_url('MAPBOX_ACCESS_TOKEN'), ENT_QUOTES, 'UTF-8');
    $coordsOrigem = geocodificarEnderecoMapbox($origem, $accessToken);
    $coordsDestino = geocodificarEnderecoMapbox($destino, $accessToken);
    $coordsVolta = ($volta !== '') ? geocodificarEnderecoMapbox($volta, $accessToken) : null;

    if ($coordsOrigem === null || $coordsDestino === null) {
        $erroRota = 'Não foi possível localizar as coordenadas de Origem ou Destino. Verifique o padrão do endereço.';
    } else {
        $km1 = calcularDistanciaOsrmKm($coordsOrigem, $coordsDestino);
        $km2 = ($volta !== '' && $coordsVolta !== null) ? calcularDistanciaOsrmKm($coordsDestino, $coordsVolta) : 0.0;
        $km = round($km1 + $km2, 2);

        $sqlComb = "SELECT valorlitro FROM bdfrota.tbabastecimento WHERE matricula = '$matTecEsc' AND valorlitro > 5 ORDER BY data DESC LIMIT 1";
        $resComb = app_query($sqlComb) or die(app_db_error());
        $rowComb = app_fetch_array($resComb);
        $numLinhasComb = app_num_rows($resComb);

        if ($numLinhasComb <= 0 || !is_array($rowComb) || !isset($rowComb['valorlitro']) && !isset($rowComb[0])) {
            $valorlitro = 5.60;
        } else {
            $vlRaw = $rowComb['valorlitro'] ?? $rowComb[0];
            $valorlitro = is_numeric($vlRaw) && (float)$vlRaw > 0 ? (float)$vlRaw : 5.60;
        }

        $consumo_litro = 11;
        $litros = round($km / $consumo_litro, 2);
        $valor = round($litros * $valorlitro, 2);
    }
}

if (isset($conexao)) {
    app_db_close($conexao);
}

$nomeSupSafe = htmlspecialchars(normalizarTextoRota($nome), ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Cálculo Rota Supervisor" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Cálculo Rota Supervisor | Portal FFA</title>
    <link href="src/css/styles.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
    <script src="src/vendor/jquery/jquery-3.2.1.min.js"></script>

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

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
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
                                <i class="fas fa-route me-2"></i>Cálculo Rota Supervisor
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Padrão de escrita: <strong>Rua Tanagra, 42 - Rio de Janeiro, RJ</strong>
                            </p>
                        </div>
                        <?php if ($nomeSupSafe !== ''): ?>
                            <div>
                                <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                                    <i class="fas fa-user-tie text-primary me-1"></i><?= $nomeSupSafe ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Card do Formulário de Cálculo -->
                    <div class="card card-custom mb-3 mb-md-4">
                        <div class="card-body p-3 p-md-4">
                            <form action="./calculorotasup.php" method="post" onsubmit="return validarCalculoRota();">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="selecttecnico">Técnico</label>
                                        <select class="form-select mobile-touch-input" name="tecnico" id="selecttecnico">
                                            <option value="">Selecione o técnico</option>
                                            <?php foreach ($tecnicosOpcoes as $tecOpt): ?>
                                                <?php
                                                $optMatSafe = htmlspecialchars($tecOpt['matricula'], ENT_QUOTES, 'UTF-8');
                                                $optNomeSafe = htmlspecialchars($tecOpt['nome'], ENT_QUOTES, 'UTF-8');
                                                $selected = ($mattec !== '' && $mattec === $tecOpt['matricula']) ? ' selected' : '';
                                                ?>
                                                <option value="<?= $optMatSafe ?>" <?= $selected ?>><?= $optNomeSafe ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="origem">
                                            Origem <span class="text-danger">*</span>
                                        </label>
                                        <input class="form-control mobile-touch-input" type="text" name="origem" id="origem" value="<?= htmlspecialchars($origem, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: Rua Tanagra, 42 - Rio de Janeiro, RJ" required />
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="destino">
                                            Destino 1 <span class="text-danger">*</span>
                                        </label>
                                        <input class="form-control mobile-touch-input" type="text" name="destino" id="destino" value="<?= htmlspecialchars($destino, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: Av. Brasil, 1000 - Rio de Janeiro, RJ" required />
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="volta">Destino 2 (Opcional)</label>
                                        <input class="form-control mobile-touch-input" type="text" name="volta" id="volta" value="<?= htmlspecialchars($volta, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ex.: Rua Tanagra, 42 - Rio de Janeiro, RJ" />
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <button class="btn btn-success mobile-touch-btn px-4 w-100 w-sm-auto" type="submit" id="btnCalcularRota">
                                        <i class="fas fa-calculator"></i>
                                        <span>Confirmar</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php if ($exibirResultado): ?>
                        <div class="card card-custom mb-4">
                            <div class="card-body p-3 p-md-4">
                                <div class="mb-3 small text-dark">
                                    <div><strong>Nome Técnico:</strong> <?= htmlspecialchars($nometec, ENT_QUOTES, 'UTF-8') ?></div>
                                    <div><strong>Origem:</strong> <?= htmlspecialchars($origem, ENT_QUOTES, 'UTF-8') ?></div>
                                    <div><strong>Destino 1:</strong> <?= htmlspecialchars($destino, ENT_QUOTES, 'UTF-8') ?></div>
                                    <div><strong>Destino 2:</strong> <?= htmlspecialchars($volta !== '' ? $volta : '—', ENT_QUOTES, 'UTF-8') ?></div>
                                </div>

                                <?php if ($erroRota !== ''): ?>
                                    <div class="alert alert-warning mb-0" role="alert">
                                        <?= htmlspecialchars($erroRota, ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php else: ?>
                                    <form action="./control/cotarota.php" method="post" onsubmit="return validarEnvioCotaRota(this);">
                                        <div class="mb-3">
                                            <label class="form-label" for="ijust">
                                                Justificativa <span class="text-danger">*</span>
                                            </label>
                                            <textarea rows="4" class="form-control" name="justificativa" id="ijust" placeholder="Escreva a justificativa" required></textarea>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-striped table-bordered align-middle mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th class="text-nowrap">Km</th>
                                                        <th class="text-nowrap">Litro</th>
                                                        <th class="text-nowrap">Valor R$</th>
                                                        <th class="text-nowrap">Enviar</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td class="text-nowrap"><?= htmlspecialchars((string)$km, ENT_QUOTES, 'UTF-8') ?></td>
                                                        <td class="text-nowrap"><?= htmlspecialchars((string)$litros, ENT_QUOTES, 'UTF-8') ?></td>
                                                        <td class="text-nowrap fw-semibold">R$ <?= htmlspecialchars(number_format($valor, 2, ',', '.'), ENT_QUOTES, 'UTF-8') ?></td>
                                                        <td class="text-nowrap">
                                                            <button type="submit" class="btn btn-outline-success mobile-touch-btn px-3" title="Enviar solicitação de rota">
                                                                <span class="material-symbols-outlined">done</span>
                                                            </button>
                                                            <input type="hidden" name="matriculatec" value="<?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?>" />
                                                            <input type="hidden" name="valor" value="<?= htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8') ?>" />
                                                            <input type="hidden" name="kms" value="<?= htmlspecialchars((string)$km, ENT_QUOTES, 'UTF-8') ?>" />
                                                            <input type="hidden" name="origem" value="<?= htmlspecialchars($origem, ENT_QUOTES, 'UTF-8') ?>" />
                                                            <input type="hidden" name="destino1" value="<?= htmlspecialchars($destino, ENT_QUOTES, 'UTF-8') ?>" />
                                                            <input type="hidden" name="destino2" value="<?= htmlspecialchars($volta, ENT_QUOTES, 'UTF-8') ?>" />
                                                            <input type="hidden" name="matsup" value="<?= htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8') ?>" />
                                                            <input type="hidden" name="tipocota" value="rota" />
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </form>
                                <?php endif; ?>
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

    <script>
        let rotaCalculando = false;

        function validarCalculoRota() {
            if (rotaCalculando) return false;
            const btn = document.getElementById('btnCalcularRota');
            if (btn) {
                btn.disabled = true;
            }
            rotaCalculando = true;
            return true;
        }

        function validarEnvioCotaRota(form) {
            if (!form) return false;
            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
            }
            return true;
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="src/js/scripts.js"></script>
</body>

</html>