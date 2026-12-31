<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nomeUsuario = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

include "../conecta.php";
include_once "../func/log.php";
header("Content-type: text/html; charset=utf-8");

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nomeUsuario;
$_SESSION['usuario'] = $usuariof;

function normalizarTextoRotasMat($valor)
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

function escapeSqlRotasMat($conn, $valor)
{
  $str = (string)$valor;
  if (function_exists('app_escape_string')) {
    return app_escape_string($conn, $str);
  }
  return addslashes($str);
}

function validarDataRotasMat($dataStr)
{
  $limpa = trim((string)$dataStr);
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $limpa)) {
    return '';
  }
  $dt = DateTime::createFromFormat('Y-m-d', $limpa);
  if (!$dt || $dt->format('Y-m-d') !== $limpa) {
    return '';
  }
  return $dt->format('Y-m-d');
}

$mattecGet = isset($_GET['mattec']) ? trim((string)$_GET['mattec']) : '';
$diaiGet = isset($_GET['diai']) ? trim((string)$_GET['diai']) : '';

$hojePost = isset($_POST['diai']) ? trim((string)$_POST['diai']) : '';
$mattecPost = isset($_POST['mattec']) ? trim((string)$_POST['mattec']) : '';

$filtrosFixos = ($mattecGet !== '' && $diaiGet !== '');
if ($filtrosFixos) {
  $mattec = $mattecGet;
  $dataSelecionada = validarDataRotasMat($diaiGet);
} else {
  $mattec = $mattecPost;
  $dataSelecionada = validarDataRotasMat($hojePost);
}

$usegunda = '';
if ($dataSelecionada !== '') {
  $dataReferencia = new DateTime($dataSelecionada);
  if ($dataReferencia->format('N') === '1') {
    $usegunda = $dataReferencia->format('Y-m-d');
  } else {
    $dataReferencia->modify('last monday');
    $usegunda = $dataReferencia->format('Y-m-d');
  }
}

$nomesDiasDaSemana = [
  1 => 'Segunda-feira',
  2 => 'Terça-feira',
  3 => 'Quarta-feira',
  4 => 'Quinta-feira',
  5 => 'Sexta-feira',
  6 => 'Sábado',
  7 => 'Domingo',
];

$semanasOpcoes = [];
$hojeTime = time();
$diaDaSemana = (int)date('w', $hojeTime);
$segundaAtual = ($diaDaSemana === 1) ? $hojeTime : strtotime('last Monday', $hojeTime);
for ($contador = 0; $contador < 4; $contador++) {
  $dataval = date('Y-m-d', $segundaAtual);
  $semanasOpcoes[] = [
    'value' => $dataval,
    'label' => date('d/m/Y', strtotime($dataval)),
  ];
  $segundaAtual = strtotime('-7 days', $segundaAtual);
}

$matriculasOpcoes = [];
$sqlMatriculas = "SELECT matricula, nome
                  FROM bdcorp.tbusuario
                  WHERE matricula IS NOT NULL
                    AND matricula != ''
                    AND nome IS NOT NULL
                    AND nome != ''
                    AND perfil = 0
                  ORDER BY nome";
$resMatriculas = app_query($sqlMatriculas) or die(app_db_error());
while ($rowM = app_fetch_array($resMatriculas)) {
  if (!is_array($rowM)) {
    continue;
  }
  $matOpt = trim((string)($rowM['matricula'] ?? ($rowM[0] ?? '')));
  $nomeOpt = trim(normalizarTextoRotasMat($rowM['nome'] ?? ($rowM[1] ?? '')));
  if ($matOpt !== '') {
    $matriculasOpcoes[] = [
      'matricula' => $matOpt,
      'nome'      => $nomeOpt !== '' ? $nomeOpt : $matOpt,
    ];
  }
}

$diasSemanaDados = [];
if ($mattec !== '' && $usegunda !== '') {
  $mattecEsc = escapeSqlRotasMat($conn ?? null, $mattec);

  $sqlFunc = "SELECT nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$mattecEsc' LIMIT 1";
  $resFunc = app_query($sqlFunc) or die(app_db_error());
  $rowFunc = app_fetch_array($resFunc);
  $nomeTecnico = is_array($rowFunc) ? trim(normalizarTextoRotasMat($rowFunc['nome'] ?? ($rowFunc[0] ?? ''))) : '';
  $ccusto = is_array($rowFunc) ? strtoupper(trim(normalizarTextoRotasMat($rowFunc['ccusto'] ?? ($rowFunc[1] ?? '')))) : '';

  if (strpos($ccusto, 'CLARO') !== false) {
    $tabela = 'bdfrota.tbosrotalatlong';
    $idCol = 'idtbosrotalatlong';
  } else {
    $tabela = 'bdfrota.tbosrota';
    $idCol = 'idtbosrota';
  }

  $dataInicial = new DateTime($usegunda);
  $dataFinal = new DateTime($usegunda);
  $dataFinal->modify('next sunday');

  while ($dataInicial <= $dataFinal) {
    $dataDia = $dataInicial->format('Y-m-d');
    $dataDiaEsc = escapeSqlRotasMat($conn ?? null, $dataDia);
    $diaSemanaNumero = (int)$dataInicial->format('N');
    $nomeDiaSemana = $nomesDiasDaSemana[$diaSemanaNumero] ?? '';

    $rotasDia = [];
    $sqlRotas = "SELECT DISTINCT
                    endereco,
                    bairro,
                    cidade,
                    data,
                    eta,
                    numero_de_ordem,
                    ROUND(kmrota, 1) AS kmrota_arred,
                    motivo,
                    foratoa,
                    latitude,
                    longitude,
                    $idCol AS id_reg
                 FROM $tabela
                 WHERE matricula = '$mattecEsc'
                   AND data = '$dataDiaEsc'
                 ORDER BY data, eta";
    $resRotas = app_query($sqlRotas) or die(app_db_error());
    while ($rowR = app_fetch_array($resRotas)) {
      if (!is_array($rowR)) {
        continue;
      }

      $dataRaw = trim((string)($rowR['data'] ?? ($rowR[3] ?? $dataDia)));
      $partesData = explode(' ', $dataRaw);
      $datat = $partesData[0] !== '' ? $partesData[0] : $dataDia;

      $endereco = trim(normalizarTextoRotasMat($rowR['endereco'] ?? ($rowR[0] ?? '')));
      $bairro = trim(normalizarTextoRotasMat($rowR['bairro'] ?? ($rowR[1] ?? '')));
      $cidade = trim(normalizarTextoRotasMat($rowR['cidade'] ?? ($rowR[2] ?? '')));
      $endcomp = trim(preg_replace('/\s+/', ' ', "$endereco $bairro $cidade"));

      $eta = trim((string)($rowR['eta'] ?? ($rowR[4] ?? '')));
      $osVal = trim(normalizarTextoRotasMat($rowR['numero_de_ordem'] ?? ($rowR[5] ?? '')));
      if ($osVal === '') {
        $osVal = trim(normalizarTextoRotasMat($rowR['motivo'] ?? ($rowR[7] ?? '')));
      }

      $kmRaw = $rowR['kmrota_arred'] ?? ($rowR[6] ?? 0);
      $kmrota = is_numeric($kmRaw) ? (float)$kmRaw : 0.0;

      $foratoa = (string)($rowR['foratoa'] ?? ($rowR[8] ?? '0'));
      if ($foratoa === '1') {
        $origem = 'MANUAL';
      } elseif (strtoupper($osVal) === 'CASA') {
        $origem = 'ANIEL';
      } else {
        $origem = 'TOA';
      }

      $latitude = trim((string)($rowR['latitude'] ?? ($rowR[9] ?? '')));
      $longitude = trim((string)($rowR['longitude'] ?? ($rowR[10] ?? '')));

      $rotasDia[] = [
        'datat'     => $datat,
        'endcomp'   => $endcomp,
        'eta'       => $eta,
        'os'        => $osVal,
        'latitude'  => $latitude,
        'longitude' => $longitude,
        'origem'    => $origem,
        'kmrota'    => $kmrota,
      ];
    }

    $kmsrodados = 0.0;
    $sqlKmDia = "SELECT ROUND(kmsrodados, 1) AS km_dia
                     FROM bdfrota.tbkmrodadosdia
                     WHERE matricula = '$mattecEsc'
                       AND dia = '$dataDiaEsc'
                     LIMIT 1";
    $resKmDia = app_query($sqlKmDia) or die(app_db_error());
    $rowKmDia = app_fetch_array($resKmDia);
    if (is_array($rowKmDia)) {
      $valKm = $rowKmDia['km_dia'] ?? ($rowKmDia[0] ?? 0);
      $kmsrodados = is_numeric($valKm) ? (float)$valKm : 0.0;
    }

    $temAlmoco = ($kmsrodados > 0);
    $dataAlmoco = !empty($rotasDia) ? $rotasDia[0]['datat'] : $dataDia;

    $ajusteManual = null;
    $sqlKmEdit = "SELECT kmsedit, posneg, matop, motivo
                      FROM bdfrota.tbkmdiarioedit
                      WHERE matricula = '$mattecEsc'
                        AND dataedit = '$dataDiaEsc'
                      LIMIT 1";
    $resKmEdit = app_query($sqlKmEdit) or die(app_db_error());
    if (app_num_rows($resKmEdit) >= 1) {
      $rowEdit = app_fetch_array($resKmEdit);
      if (is_array($rowEdit)) {
        $kmsedit = is_numeric($rowEdit['kmsedit'] ?? ($rowEdit[0] ?? 0)) ? (float)($rowEdit['kmsedit'] ?? $rowEdit[0]) : 0.0;
        $posneg = (string)($rowEdit['posneg'] ?? ($rowEdit[1] ?? '0'));
        if ($posneg === '1') {
          $sinal = '-';
          $kmsrodados -= $kmsedit;
        } else {
          $sinal = '+';
          $kmsrodados += $kmsedit;
        }
        $ajusteManual = [
          'matop'   => trim((string)($rowEdit['matop'] ?? ($rowEdit[2] ?? ''))),
          'motivo'  => trim(normalizarTextoRotasMat($rowEdit['motivo'] ?? ($rowEdit[3] ?? ''))),
          'sinal'   => $sinal,
          'kmsedit' => $kmsedit,
        ];
      }
    }

    $diasSemanaDados[] = [
      'dataDia'       => $dataDia,
      'nomeDiaSemana' => $nomeDiaSemana,
      'nomeTecnico'   => $nomeTecnico,
      'rotas'         => $rotasDia,
      'temAlmoco'     => $temAlmoco,
      'dataAlmoco'    => $dataAlmoco,
      'ajusteManual'  => $ajusteManual,
      'totalDia'      => $kmsrodados,
    ];

    $dataInicial->add(new DateInterval('P1D'));
  }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Relatório Deslocamento OS" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Relatório Deslocamento OS | Portal FFA</title>
  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
  <link href="src/css/styles.css" rel="stylesheet" />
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
    .row>[class*="col-"] {
      min-width: 0;
      box-sizing: border-box;
    }

    .page-wrapper {
      width: 100%;
      max-width: 1440px;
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
      font-size: 0.92rem;
    }

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.9rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
    }

    .numeric-input {
      display: none;
    }

    .table-rotas {
      font-size: 0.84rem;
    }

    .table-rotas th,
    .table-rotas td {
      vertical-align: middle;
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
  <?php
  include "../menu.php";
  include "../popupgercol.php";
  ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-route me-2"></i>Relatório Deslocamento OS
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulta semanal de rotas, endereços, origem e KM rodados por matrícula
              </p>
            </div>
          </div>

          <!-- Card Filtros -->
          <div class="card card-custom mb-3 mb-md-4" id="collapseExample4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Selecione a Data e a Matrícula
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="./rotaspmat.php" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-md-5">
                  <label for="diai" class="form-label">Semana</label>
                  <select class="form-select mobile-touch-input" name="diai" id="diai" <?= $filtrosFixos ? 'disabled' : '' ?>>
                    <option value="">Selecione a data</option>
                    <?php foreach ($semanasOpcoes as $sem): ?>
                      <?php $selSem = ($dataSelecionada !== '' && $dataSelecionada === $sem['value']) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($sem['value'], ENT_QUOTES, 'UTF-8') ?>" <?= $selSem ?>>
                        <?= htmlspecialchars($sem['label'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-4">
                  <label for="matricula" class="form-label">Matrícula</label>
                  <select class="form-select mobile-touch-input" name="mattec" id="matricula" <?= $filtrosFixos ? 'disabled' : '' ?>>
                    <option value="">Selecione a matrícula</option>
                    <?php foreach ($matriculasOpcoes as $matItem): ?>
                      <?php $selMat = ($mattec !== '' && $mattec === $matItem['matricula']) ? 'selected' : ''; ?>
                      <option value="<?= htmlspecialchars($matItem['matricula'], ENT_QUOTES, 'UTF-8') ?>" <?= $selMat ?>>
                        <?= htmlspecialchars($matItem['nome'] . ' (' . $matItem['matricula'] . ')', ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12 col-md-3 d-flex">
                  <?php if ($filtrosFixos): ?>
                    <button type="button" class="btn btn-secondary mobile-touch-btn flex-fill" disabled>
                      <i class="fas fa-lock"></i>
                      <span>Filtros Fixos</span>
                    </button>
                  <?php else: ?>
                    <button type="submit" class="btn btn-success mobile-touch-btn flex-fill">
                      <i class="fas fa-search"></i>
                      <span>Filtrar</span>
                    </button>
                  <?php endif; ?>
                </div>
              </form>
            </div>
          </div>

          <!-- Cards Diários -->
          <?php if ($mattec !== '' && $usegunda !== ''): ?>
            <?php foreach ($diasSemanaDados as $diaBloco): ?>
              <div class="card card-custom mb-3 mb-md-4">
                <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
                  <i class="fas fa-calendar-day me-2 text-primary"></i>
                  <?= htmlspecialchars($diaBloco['dataDia'] . ' - ' . $diaBloco['nomeDiaSemana'], ENT_QUOTES, 'UTF-8') ?>
                </div>

                <div class="card-body p-3 p-md-4">
                  <div class="table-responsive">
                    <table class="table table-bordered table-hover table-rotas align-middle mb-0">
                      <thead class="table-light">
                        <tr>
                          <th class="text-nowrap">Matrícula</th>
                          <th class="text-nowrap">Nome</th>
                          <th class="text-nowrap">Endereço</th>
                          <th class="text-nowrap">Dia</th>
                          <th class="text-nowrap">Hora</th>
                          <th class="text-nowrap">OS</th>
                          <th class="text-nowrap">Latitude</th>
                          <th class="text-nowrap">Longitude</th>
                          <th class="text-nowrap">Origem</th>
                          <th class="text-nowrap text-end">KM</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($diaBloco['rotas'] as $rota): ?>
                          <tr>
                            <td class="text-nowrap"><?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($diaBloco['nomeTecnico'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($rota['endcomp'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['datat'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['eta'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['os'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['latitude'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['longitude'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($rota['origem'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap text-end"><?= htmlspecialchars(number_format($rota['kmrota'], 1, '.', ''), ENT_QUOTES, 'UTF-8') ?></td>
                          </tr>
                        <?php endforeach; ?>

                        <?php if ($diaBloco['temAlmoco']): ?>
                          <tr class="table-light">
                            <td class="text-nowrap"><?= htmlspecialchars($mattec, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($diaBloco['nomeTecnico'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>-</td>
                            <td class="text-nowrap"><?= htmlspecialchars($diaBloco['dataAlmoco'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>-</td>
                            <td>ALMOÇO</td>
                            <td>-</td>
                            <td>-</td>
                            <td>ALMOÇO</td>
                            <td class="text-end">5.0</td>
                          </tr>
                        <?php endif; ?>

                        <?php if ($diaBloco['ajusteManual'] !== null): ?>
                          <tr class="table-warning">
                            <td><strong>Mat. Operador</strong></td>
                            <td colspan="8"><strong>Motivo</strong></td>
                            <td class="text-end"><strong>KMs</strong></td>
                          </tr>
                          <tr>
                            <td><?= htmlspecialchars($diaBloco['ajusteManual']['matop'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td colspan="8"><?= htmlspecialchars($diaBloco['ajusteManual']['motivo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end">
                              <?= htmlspecialchars($diaBloco['ajusteManual']['sinal'] . ' ' . number_format($diaBloco['ajusteManual']['kmsedit'], 1, '.', ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                          </tr>
                        <?php endif; ?>

                        <tr class="table-secondary">
                          <td colspan="8"></td>
                          <td><strong>Total</strong></td>
                          <td class="text-end"><strong><?= htmlspecialchars(number_format($diaBloco['totalDia'], 1, '.', ''), ENT_QUOTES, 'UTF-8') ?></strong></td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="card card-custom mb-4">
              <div class="card-body p-4 text-center text-muted">
                <i class="fas fa-route fa-2x mb-2 d-block text-primary"></i>
                Selecione a <strong>Semana</strong> e a <strong>Matrícula</strong> acima e clique em <strong>Filtrar</strong> para visualizar os deslocamentos.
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

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
  <script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>

  <script>
    function popmodalagt(dataDia, mattec) {
      const elMat = document.getElementById('mattec');
      const elDia = document.getElementById('datadia');
      if (elMat) elMat.value = mattec;
      if (elDia) elDia.value = dataDia;
    }

    document.addEventListener('DOMContentLoaded', function() {
      const radioAdicionar = document.getElementById('decisaoscol');
      const radioDiminuir = document.getElementById('decisaoncol');
      const numericInputDiv = document.querySelector('.numeric-input');

      if (radioAdicionar && numericInputDiv) {
        radioAdicionar.addEventListener('change', function() {
          numericInputDiv.style.display = 'block';
        });
      }

      if (radioDiminuir && numericInputDiv) {
        radioDiminuir.addEventListener('change', function() {
          numericInputDiv.style.display = 'block';
        });
      }

      const tabelaEl = document.getElementById('datatablesSimple');
      if (tabelaEl && typeof simpleDatatables !== 'undefined' && typeof simpleDatatables.DataTable === 'function') {
        new simpleDatatables.DataTable(tabelaEl);
      }

      if (typeof window.jQuery !== 'undefined') {
        $('#selectcoordenador').on('change', function() {
          const selectcoordenador = document.getElementById('selectcoordenador');
          const selectsupervisor = document.getElementById('selectsupervisor');
          const selecttecnico = document.getElementById('selecttecnico');
          if (!selectcoordenador || !selectsupervisor || !selecttecnico) return;

          const idcoordenador = selectcoordenador[selectcoordenador.selectedIndex].id;

          for (let i = 0; i < selectsupervisor.length; i++) {
            const idsupervisor = selectsupervisor.options[i].id;
            if (!idsupervisor.startsWith(idcoordenador)) {
              $(selectsupervisor.options[i]).attr('disabled', 'disabled').hide();
            } else {
              $(selectsupervisor.options[i]).removeAttr('disabled').show();
            }
          }

          for (let i = 0; i < selecttecnico.length; i++) {
            const idtecnico = selecttecnico.options[i].id;
            if (!idtecnico.startsWith(idcoordenador)) {
              $(selecttecnico.options[i]).attr('disabled', 'disabled').hide();
            } else {
              $(selecttecnico.options[i]).removeAttr('disabled').show();
            }
          }
        });

        $('#selectsupervisor').on('change', function() {
          const selectcoordenador = document.getElementById('selectcoordenador');
          const selectsupervisor = document.getElementById('selectsupervisor');
          const selecttecnico = document.getElementById('selecttecnico');
          if (!selectcoordenador || !selectsupervisor || !selecttecnico) return;

          const idsupervisor = selectsupervisor[selectsupervisor.selectedIndex].id;

          for (let i = 0; i < selecttecnico.length; i++) {
            const idtecnico = selecttecnico.options[i].id;
            if (!idtecnico.startsWith(idsupervisor)) {
              $(selecttecnico.options[i]).attr('disabled', 'disabled').hide();
            } else {
              $(selecttecnico.options[i]).removeAttr('disabled').show();
            }
          }

          const [coordenador] = idsupervisor.split('-');
          for (let i = 0; i < selectcoordenador.length; i++) {
            selectcoordenador[i].selected = (selectcoordenador[i].id === coordenador);
          }
        });

        $('#selecttecnico').on('change', function() {
          const selectcoordenador = document.getElementById('selectcoordenador');
          const selectsupervisor = document.getElementById('selectsupervisor');
          const selecttecnico = document.getElementById('selecttecnico');
          if (!selectcoordenador || !selectsupervisor || !selecttecnico) return;

          const idtecnico = selecttecnico[selecttecnico.selectedIndex].id;
          const [coordenador, supervisor] = idtecnico.split('-');

          for (let i = 0; i < selectcoordenador.length; i++) {
            selectcoordenador[i].selected = (selectcoordenador[i].id === coordenador);
          }

          for (let i = 0; i < selectsupervisor.length; i++) {
            selectsupervisor[i].selected = (selectsupervisor[i].id === coordenador + '-' + supervisor);
          }
        });
      }
    });
  </script>
</body>

</html>