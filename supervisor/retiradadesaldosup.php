<?php
date_default_timezone_set('America/Sao_Paulo');
include_once './controleacesso.php';

$ultseg = date('Y-m-d', strtotime('-1 Monday'));

if (file_exists('../conecta05.php')) {
    include '../conecta05.php';
} elseif (file_exists('../../conecta05.php')) {
    include '../../conecta05.php';
} else {
    die('ERRO: Arquivo conecta05.php não encontrado');
}

if (!isset($conexao05) || !$conexao05) {
    die('ERRO CRÍTICO: Conexão com banco de dados não foi estabelecida.');
}

if (!app_db_ping($conexao05)) {
    die('ERRO CRÍTICO: Conexão com banco de dados perdida. Erro: ' . app_db_error());
}

include_once '../func/log.php';
include_once '../func/consultacartao.php';

header('Content-type: text/html; charset=utf-8');

$nome = $_SESSION['nome'] ?? ($nome ?? '');
$matricula = $_SESSION['matricula'] ?? ($matricula ?? '');

function normalizarTextoSaldo($valor)
{
 return $valor;
}

$matEsc = addslashes((string)$matricula);

$sqlSup = "SELECT idtbsupervisor, saldorem FROM bdcorp.tbsupervisor WHERE matricula = '$matEsc' LIMIT 1";
$resSup = app_query($conexao05, $sqlSup) or die(app_db_error($conexao05));
$rowSup = app_fetch_array($resSup);

$idtbsupervisor = is_array($rowSup) ? ($rowSup['idtbsupervisor'] ?? ($rowSup[0] ?? '')) : '';
$saldosupRaw = is_array($rowSup) ? ($rowSup['saldorem'] ?? ($rowSup[1] ?? '0,00')) : '0,00';
$saldosup = normalizarTextoSaldo($saldosupRaw);
if ($saldosup === '') {
    $saldosup = '0,00';
}

$linhasTecnicos = [];

if ($idtbsupervisor !== '' && $idtbsupervisor !== null) {
    $supEsc = addslashes((string)$idtbsupervisor);

    $sqlTec = "SELECT a.matricula, b.nome, b.codempresa, b.status
               FROM bdcorp.tbusuario a
               JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
               WHERE a.idtbsupervisor = '$supEsc'
                 AND a.perfil = 0
                 AND b.status <> 'Demitido'";
    $resTec = app_query($conexao05, $sqlTec) or die(app_db_error($conexao05));

    while ($rowTec = app_fetch_array($resTec)) {
        if (!is_array($rowTec)) {
            continue;
        }

        $matriculatec = trim(normalizarTextoSaldo($rowTec['matricula'] ?? ($rowTec[0] ?? '')));
        $nometec = trim(normalizarTextoSaldo($rowTec['nome'] ?? ($rowTec[1] ?? '')));
        $codemptec = trim(normalizarTextoSaldo($rowTec['codempresa'] ?? ($rowTec[2] ?? '')));

        if ($matriculatec === '') {
            continue;
        }

        $matTecEsc = addslashes($matriculatec);

        $sqlSaldo = "SELECT totalextra, idtbsaldo, saldo, orcsemanal
                     FROM bdfrota.tbsaldo
                     WHERE matricula = '$matTecEsc'
                     ORDER BY data DESC
                     LIMIT 1";
        $resSaldo = app_query($conexao05, $sqlSaldo) or die(app_db_error($conexao05));
        $rowSaldo = app_fetch_array($resSaldo);

        $idtbsaldo = is_array($rowSaldo) ? ($rowSaldo['idtbsaldo'] ?? ($rowSaldo[1] ?? '')) : '';
        $orcsemanalNum = is_array($rowSaldo) && isset($rowSaldo['orcsemanal'])
            ? round((float)$rowSaldo['orcsemanal'], 2)
            : (is_array($rowSaldo) && isset($rowSaldo[3]) ? round((float)$rowSaldo[3], 2) : 0.0);
        $orcsemanal = number_format($orcsemanalNum, 2, ',', '.');

        $sqlVeic = "SELECT placa FROM bdfrota.tbveiculo WHERE matcond = '$matTecEsc' LIMIT 1";
        $resVeic = app_query($conexao05, $sqlVeic) or die(app_db_error($conexao05));
        $rowVeic = app_fetch_array($resVeic);

        $placa = is_array($rowVeic) ? strtoupper(trim(normalizarTextoSaldo($rowVeic['placa'] ?? ($rowVeic[0] ?? '')))) : '';

        if ($placa !== '') {
            $saldocartaov = normalizarTextoSaldo(consultacartao($codemptec, $placa));

            if ($saldocartaov === 'Sem cartão vinculado' || $saldocartaov === '') {
                $desabilitado = true;
                $saldocartao = 0;
                $saldocartaovExibicao = 'Sem cartão vinculado';
            } else {
                $desabilitado = false;
                $saldocartaovExibicao = $saldocartaov;
                $saldocartaoLimpo = str_replace(['R$', ' '], '', $saldocartaov);
                if (strpos($saldocartaoLimpo, ',') !== false) {
                    $saldocartaoLimpo = str_replace('.', '', $saldocartaoLimpo);
                    $saldocartaoLimpo = str_replace(',', '.', $saldocartaoLimpo);
                }
                $saldocartao = is_numeric($saldocartaoLimpo) ? (float)$saldocartaoLimpo : 0;
            }

            $linhasTecnicos[] = [
                'matriculatec'         => $matriculatec,
                'nometec'              => $nometec,
                'placa'                => $placa,
                'orcsemanal'           => $orcsemanal,
                'saldocartaovExibicao' => $saldocartaovExibicao,
                'saldocartao'          => $saldocartao,
                'idtbsaldo'            => (string)$idtbsaldo,
                'codemptec'            => $codemptec,
                'desabilitado'         => $desabilitado,
            ];
        }
    }
}

if (isset($conexao05)) {
    app_db_close($conexao05);
}

$nomeSupervisorSafe = htmlspecialchars(normalizarTextoSaldo($nome), ENT_QUOTES, 'UTF-8');
$saldosupSafe = htmlspecialchars($saldosup, ENT_QUOTES, 'UTF-8');
$idtbsupervisorSafe = htmlspecialchars((string)$idtbsupervisor, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Retirada de Saldo" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Retirada de Saldo | Portal FFA</title>
  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.1.1/jquery.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-maskmoney/3.0.2/jquery.maskMoney.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css" />
  <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>
  <script src="https://cdn.datatables.net/plug-ins/1.13.4/sorting/date-eu.js"></script>
  <script type="text/javascript" src="https://cdn.datatables.net/responsive/2.2.3/js/dataTables.responsive.min.js"></script>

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

    #tabela1 {
      font-size: 0.88rem;
      width: 100% !important;
    }

    #tabela1 th,
    #tabela1 td {
      vertical-align: middle;
      white-space: nowrap;
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 0.92rem;
    }

    .mobile-touch-btn {
      min-height: 44px;
      min-width: 44px;
      font-weight: 600;
      font-size: 0.9rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
    }

    .retirada-box {
      min-width: 210px;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized">
  <?php include '../menu.php'; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-wallet me-2"></i>Retirada de Saldo
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Supervisor: <strong><?= $nomeSupervisorSafe ?></strong>
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm fs-6">
                <i class="fas fa-coins text-success me-1"></i>
                Saldo Retirado: <strong>R$ <?= $saldosupSafe ?></strong>
              </span>
            </div>
          </div>

          <!-- Card da Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-table me-2 text-primary"></i>Retirada de Saldo por Técnico
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabela1" class="table table-striped table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Matrícula</th>
                      <th>Nome</th>
                      <th>Placa</th>
                      <th>Orç. Semanal</th>
                      <th>Saldo Atual</th>
                      <th>Retirar (R$)</th>
                    </tr>
                  </thead>

                  <tbody>
                    <?php foreach ($linhasTecnicos as $tec): ?>
                      <?php
                      $matTecSafe = htmlspecialchars($tec['matriculatec'], ENT_QUOTES, 'UTF-8');
                      $nomeTecSafe = htmlspecialchars($tec['nometec'], ENT_QUOTES, 'UTF-8');
                      $placaSafe = htmlspecialchars($tec['placa'], ENT_QUOTES, 'UTF-8');
                      $orcSafe = htmlspecialchars($tec['orcsemanal'], ENT_QUOTES, 'UTF-8');
                      $saldoAtualExibSafe = htmlspecialchars($tec['saldocartaovExibicao'] ?? '', ENT_QUOTES, 'UTF-8');
                      $saldoAtualNumSafe = htmlspecialchars((string)$tec['saldocartao'], ENT_QUOTES, 'UTF-8');
                      $idSaldoSafe = htmlspecialchars($tec['idtbsaldo'], ENT_QUOTES, 'UTF-8');
                      $codEmpTecSafe = htmlspecialchars($tec['codemptec'], ENT_QUOTES, 'UTF-8');
                      $attrDisabled = $tec['desabilitado'] ? 'disabled' : '';
                      $radioId = 'remov_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $tec['matriculatec']);
                      ?>
                      <tr>
                        <td><?= $matTecSafe ?></td>
                        <td><?= $nomeTecSafe ?></td>
                        <td><span class="badge bg-secondary"><?= $placaSafe ?></span></td>
                        <td>R$ <?= $orcSafe ?></td>
                        <td><?= $saldoAtualExibSafe ?></td>
                        <td>
                          <div class="retirada-box">
                            <form action="./control/retiradadesaldosup.php" method="post" onsubmit="return confirmarRetiradaSaldo(this);">
                              <input type="hidden" name="matriculatec" value="<?= $matTecSafe ?>" />
                              <input type="hidden" name="saldoatual" value="<?= $saldoAtualNumSafe ?>" />
                              <input type="hidden" name="saldosup" value="<?= $saldosupSafe ?>" />
                              <input type="hidden" name="idtbsaldo" value="<?= $idSaldoSafe ?>" />
                              <input type="hidden" name="codemptec" value="<?= $codEmpTecSafe ?>" />
                              <input type="hidden" name="placa" value="<?= $placaSafe ?>" />
                              <input type="hidden" name="idtbsupervisor" value="<?= $idtbsupervisorSafe ?>" />
                              <input type="hidden" name="numeroCartao" value="" />

                              <div class="small mb-1">
                                <span class="text-muted fw-semibold">Tipo de Ação:</span><br />
                                <input type="radio" id="<?= htmlspecialchars($radioId, ENT_QUOTES, 'UTF-8') ?>" checked name="tipoacao" value="0" class="ms-1 me-1" <?= $attrDisabled ?> />
                                <label for="<?= htmlspecialchars($radioId, ENT_QUOTES, 'UTF-8') ?>" class="mb-0">Remover Saldo</label>
                              </div>

                              <div class="d-flex align-items-stretch gap-2 mt-1">
                                <input type="text" class="form-control form-control-sm numerico mobile-touch-input" name="valor" inputmode="decimal" placeholder="0,00" <?= $attrDisabled ?> required />
                                <button class="btn btn-outline-success mobile-touch-btn px-3" type="submit" <?= $attrDisabled ?> title="Confirmar retirada">
                                  <span class="material-symbols-outlined">done</span>
                                </button>
                              </div>
                            </form>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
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
    function confirmarRetiradaSaldo(form) {
      if (!form) return false;
      const inputValor = form.querySelector('input[name="valor"]');
      const valorLimpo = inputValor ? String(inputValor.value || '').trim() : '';
      if (valorLimpo === '' || valorLimpo === '0,00' || valorLimpo === '0.00') {
        alert('Informe um valor maior que zero para retirar.');
        if (inputValor) inputValor.focus();
        return false;
      }
      const btn = form.querySelector('button[type="submit"]');
      if (btn) {
        btn.disabled = true;
      }
      return true;
    }

    $(function () {
      if ($.fn.maskMoney) {
        $('.numerico').maskMoney({
          thousands: '.',
          decimal: ',',
          affixesStay: false
        });
      }
    });

    $(document).ready(function () {
      if ($.fn.DataTable) {
        $('#tabela1').DataTable({
          order: [[1, 'asc']],
          scrollX: true,
          language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.1/i18n/pt-BR.json'
          }
        });
      }
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>
</body>

</html>